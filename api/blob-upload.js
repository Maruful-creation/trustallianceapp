import { handleUpload } from '@vercel/blob/client';

const imageTypes = ['image/jpeg', 'image/png', 'image/webp'];
const documentTypes = [...imageTypes, 'application/pdf'];
const maximumImageSize = 2 * 1024 * 1024;
const maximumDocumentSize = 5 * 1024 * 1024;

function policyForField(field) {
    if (['profile_image', 'signature_image'].includes(field)) {
        return { allowedContentTypes: imageTypes, maximumSizeInBytes: maximumImageSize };
    }

    if (field === 'nid_document' || /^nominees\[\d+\]\[nid_document\]$/.test(field)) {
        return { allowedContentTypes: documentTypes, maximumSizeInBytes: maximumDocumentSize };
    }

    if (/^nominees\[\d+\]\[photo\]$/.test(field)) {
        return { allowedContentTypes: imageTypes, maximumSizeInBytes: maximumImageSize };
    }

    return null;
}

async function authenticatedUser(request) {
    const cookie = request.headers.get('cookie');
    const appUrl = process.env.APP_URL;

    if (!cookie || !appUrl) {
        throw new Error('Authenticated application session is required.');
    }

    const response = await fetch(new URL('/blob-upload/authorization', appUrl), {
        headers: { cookie },
        cache: 'no-store',
    });

    if (!response.ok) {
        throw new Error('Blob upload is not authorized.');
    }

    return response.json();
}

function assertUserPath(pathname, userId) {
    const prefix = `member-documents/users/${userId}/`;
    const filename = pathname.startsWith(prefix) ? pathname.slice(prefix.length) : '';

    if (!filename || filename.includes('/') || filename.includes('..')) {
        throw new Error('Invalid Blob upload path.');
    }
}

export default async function handler(request) {
    if (request.method !== 'POST') {
        return new Response('Method not allowed', { status: 405 });
    }

    try {
        const body = await request.json();
        const response = await handleUpload({
            body,
            request,
            onBeforeGenerateToken: async (pathname, clientPayload) => {
                const user = await authenticatedUser(request);
                const payload = JSON.parse(clientPayload || '{}');
                const policy = policyForField(payload.field);

                if (!policy) {
                    throw new Error('Unsupported member document field.');
                }

                assertUserPath(pathname, user.user_id);

                return {
                    ...policy,
                    addRandomSuffix: true,
                    tokenPayload: JSON.stringify({
                        userId: String(user.user_id),
                        field: payload.field,
                    }),
                };
            },
            onUploadCompleted: async ({ blob, tokenPayload }) => {
                const payload = JSON.parse(tokenPayload || '{}');
                if (!policyForField(payload.field)) {
                    throw new Error('Unsupported member document field.');
                }
                assertUserPath(blob.pathname, payload.userId);
            },
        });

        return Response.json(response);
    } catch {
        return Response.json({ error: 'The file upload could not be authorized or completed.' }, { status: 400 });
    }
}
