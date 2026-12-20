<?php

namespace App\Filesystem;

use finfo;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCheckExistence;
use League\Flysystem\UnableToDeleteDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;
use RuntimeException;
use Throwable;

class VercelBlobAdapter implements FilesystemAdapter
{
    private string $storeId;

    public function __construct(private string $token, string $storeId)
    {
        if ($this->token === '' || $storeId === '') {
            throw new RuntimeException('Vercel Blob credentials are not configured.');
        }

        $this->storeId = str_starts_with($storeId, 'store_')
            ? substr($storeId, 6)
            : $storeId;
    }

    public function fileExists(string $path): bool
    {
        try {
            $response = $this->blobRequest('HEAD', $path);
        } catch (Throwable $exception) {
            throw UnableToCheckExistence::forLocation($path, $exception);
        }

        if ($response->status() === 404) {
            return false;
        }

        if (! $response->successful()) {
            throw UnableToCheckExistence::forLocation(
                $path,
                new RuntimeException('Vercel Blob returned HTTP '.$response->status().'.')
            );
        }

        return true;
    }

    public function directoryExists(string $path): bool
    {
        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $mimeType = $config->get('mimetype');
        if (! is_string($mimeType) || $mimeType === '') {
            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream';
        }

        try {
            $response = $this->apiRequest(
                'PUT',
                'https://vercel.com/api/blob/?'.http_build_query(['pathname' => $this->normalizePath($path)]),
                [
                    'x-vercel-blob-access' => 'private',
                    'x-content-type' => $mimeType,
                ],
                $contents
            );
            $this->ensureSuccessful($response);
        } catch (Throwable $exception) {
            throw UnableToWriteFile::atLocation($path, 'Vercel Blob upload failed.', $exception);
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        if (! is_resource($contents)) {
            throw UnableToWriteFile::atLocation($path, 'A readable stream is required.');
        }

        $body = stream_get_contents($contents);
        if ($body === false) {
            throw UnableToWriteFile::atLocation($path, 'Unable to read the upload stream.');
        }

        $this->write($path, $body, $config);
    }

    public function read(string $path): string
    {
        try {
            $response = $this->blobRequest('GET', $path);
            $this->ensureSuccessful($response);

            return $response->body();
        } catch (Throwable $exception) {
            throw UnableToReadFile::fromLocation($path, 'Vercel Blob download failed.', $exception);
        }
    }

    public function readStream(string $path)
    {
        $contents = $this->read($path);
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw UnableToReadFile::fromLocation($path, 'Unable to create a download stream.');
        }

        $written = fwrite($stream, $contents);
        if ($written !== strlen($contents)) {
            fclose($stream);
            throw UnableToReadFile::fromLocation($path, 'Unable to create a download stream.');
        }

        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        try {
            $url = $this->blobUrl($path);
            $response = $this->apiRequest(
                'POST',
                'https://vercel.com/api/blob/delete',
                ['Content-Type' => 'application/json'],
                json_encode(['urls' => [$url]], JSON_THROW_ON_ERROR)
            );
            $this->ensureSuccessful($response);
        } catch (Throwable $exception) {
            throw UnableToDeleteFile::atLocation($path, 'Vercel Blob deletion failed.', $exception);
        }
    }

    public function deleteDirectory(string $path): void
    {
        throw UnableToDeleteDirectory::atLocation(
            $path,
            'Deleting Vercel Blob directories is not supported.'
        );
    }

    public function createDirectory(string $path, Config $config): void {}

    public function setVisibility(string $path, string $visibility): void
    {
        if ($visibility !== 'private') {
            throw new RuntimeException('Vercel Blob storage is private-only.');
        }
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'private');
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->metadata($path, 'mimeType');
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->metadata($path, 'lastModified');
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->metadata($path, 'fileSize');
    }

    public function listContents(string $path, bool $deep): iterable
    {
        throw new RuntimeException('Vercel Blob directory listings are not supported.');
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
    }

    private function metadata(string $path, string $attribute): FileAttributes
    {
        try {
            $response = $this->blobRequest('HEAD', $path);
            $this->ensureSuccessful($response);
        } catch (Throwable $exception) {
            throw match ($attribute) {
                'mimeType' => UnableToRetrieveMetadata::mimeType($path, 'Vercel Blob metadata request failed.', $exception),
                'lastModified' => UnableToRetrieveMetadata::lastModified($path, 'Vercel Blob metadata request failed.', $exception),
                'fileSize' => UnableToRetrieveMetadata::fileSize($path, 'Vercel Blob metadata request failed.', $exception),
            };
        }

        return match ($attribute) {
            'mimeType' => new FileAttributes($path, null, null, null, $response->header('Content-Type')),
            'lastModified' => new FileAttributes(
                $path,
                null,
                null,
                $response->header('Last-Modified') ? (strtotime($response->header('Last-Modified')) ?: null) : null
            ),
            'fileSize' => new FileAttributes(
                $path,
                $response->header('Content-Length') !== null ? (int) $response->header('Content-Length') : null
            ),
        };
    }

    private function apiRequest(string $method, string $url, array $headers = [], ?string $body = null): Response
    {
        $request = Http::withToken($this->token)
            ->withHeaders([
                'x-api-version' => '13',
                'x-vercel-blob-store-id' => $this->storeId,
            ])
            ->withHeaders($headers)
            ->timeout(30);

        return $body === null
            ? $request->send($method, $url)
            : $request->send($method, $url, ['body' => $body]);
    }

    private function blobRequest(string $method, string $path): Response
    {
        return Http::withToken($this->token)
            ->timeout(30)
            ->send($method, $this->blobUrl($path));
    }

    private function blobUrl(string $path): string
    {
        $safePath = $this->normalizePath($path);
        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $safePath)));

        return 'https://'.$this->storeId.'.private.blob.vercel-storage.com/'.$encodedPath;
    }

    private function normalizePath(string $path): string
    {
        $path = ltrim($path, '/');
        $segments = explode('/', $path);

        if (
            $path === ''
            || str_contains($path, '//')
            || preg_match('/[\x00-\x1F\x7F]/', $path)
            || in_array('.', $segments, true)
            || in_array('..', $segments, true)
        ) {
            throw new RuntimeException('Invalid Vercel Blob pathname.');
        }

        return $path;
    }

    private function ensureSuccessful(Response $response): void
    {
        if (! $response->successful()) {
            throw new RuntimeException('Vercel Blob returned HTTP '.$response->status().'.');
        }
    }
}
