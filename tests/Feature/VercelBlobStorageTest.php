<?php

namespace Tests\Feature;

use App\Filesystem\VercelBlobAdapter;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Config;
use League\Flysystem\UnableToWriteFile;
use RuntimeException;
use Tests\TestCase;

class VercelBlobStorageTest extends TestCase
{
    public function test_laravel_can_use_the_registered_private_blob_disk(): void
    {
        Http::fake(function (ClientRequest $request) {
            if ($request->method() === 'PUT') {
                return Http::response(['pathname' => 'company-logos/logo.png']);
            }

            if ($request->method() === 'GET') {
                return Http::response('company logo');
            }

            return Http::response([], 500);
        });
        config([
            'filesystems.disks.test_blob' => [
                'driver' => 'vercel_blob',
                'token' => 'test-token',
                'store_id' => 'store_test-store',
                'throw' => true,
            ],
        ]);
        Storage::forgetDisk('test_blob');

        $disk = Storage::disk('test_blob');
        $this->assertTrue($disk->put('company-logos/logo.png', 'company logo'));
        $this->assertSame('company logo', $disk->get('company-logos/logo.png'));
    }

    public function test_private_blobs_can_be_written_read_and_deleted(): void
    {
        Http::fake(function (ClientRequest $request) {
            if ($request->method() === 'PUT' && str_starts_with($request->url(), 'https://vercel.com/api/blob/')) {
                return Http::response([
                    'url' => 'https://test-store.private.blob.vercel-storage.com/member-documents/1/id.pdf',
                    'pathname' => 'member-documents/1/id.pdf',
                ]);
            }

            if ($request->method() === 'GET') {
                return Http::response('private document', 200, ['Content-Type' => 'application/pdf']);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/delete')) {
                return Http::response(['deleted' => true]);
            }

            return Http::response([], 500);
        });

        $adapter = new VercelBlobAdapter('test-token', 'store_test-store');
        $adapter->write('member-documents/1/id.pdf', 'private document', new Config([]));

        $this->assertSame('private document', $adapter->read('member-documents/1/id.pdf'));
        $adapter->delete('member-documents/1/id.pdf');

        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'PUT'
            && str_contains($request->url(), 'pathname=member-documents%2F1%2Fid.pdf')
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->hasHeader('x-vercel-blob-access', 'private')
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://test-store.private.blob.vercel-storage.com/')
            && $request->hasHeader('Authorization', 'Bearer test-token')
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/delete')
        );
    }

    public function test_invalid_blob_paths_are_rejected_without_uploading(): void
    {
        Http::preventStrayRequests();

        $adapter = new VercelBlobAdapter('test-token', 'test-store');

        try {
            $adapter->write('../private-file', 'contents', new Config([]));
            $this->fail('Invalid blob paths must not be uploaded.');
        } catch (UnableToWriteFile $exception) {
            $this->assertInstanceOf(RuntimeException::class, $exception->getPrevious());
        }
    }
}
