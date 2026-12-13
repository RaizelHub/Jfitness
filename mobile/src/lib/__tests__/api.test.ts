import assert from 'node:assert/strict';
import { afterEach, beforeEach, describe, it } from 'node:test';
import { ApiError, requestJson, requestMultipart } from '@/lib/api';

let fetchMock: typeof fetch;

function response(
    status: number,
    body: unknown,
): Response {
    return {
        status,
        ok: status >= 200 && status < 300,
        headers: new Headers({ 'Content-Type': 'application/json' }),
        json: async () => body,
    } as Response;
}

describe('mobile API transport', () => {
    beforeEach(() => {
        process.env.EXPO_PUBLIC_API_URL = 'https://api.example.test/api/v1';
        fetchMock = async () => {
            throw new Error('Unexpected fetch call');
        };
        fetchCalls.length = 0;
        globalThis.fetch = (input, init) => {
            fetchCalls.push([String(input), init ?? {}]);
            return fetchMock(input, init);
        };
    });

    afterEach(() => {
        // Restore the native fetch function after each test.
        globalThis.fetch = originalFetch;
    });

    it('sends member bearer and multipart proof without setting a JSON content type', async () => {
        fetchMock = async () => response(201, { data: { id: 41 } });
        const form = new FormData();
        form.append('payment_method_id', '3');

        const result = await requestMultipart<{ id: number }>(
                '/purchases/9/payments',
                'synthetic-token',
                form,
            );
        assert.deepEqual(result, { id: 41 });

        const [url, options] = fetchCalls[0];
        const headers = options.headers as Headers;
        assert.equal(url, 'https://api.example.test/api/v1/purchases/9/payments');
        assert.equal(headers.get('Authorization'), 'Bearer synthetic-token');
        assert.equal(headers.has('Content-Type'), false);
        assert.equal(options.body, form);
    });

    it('preserves field errors returned by Laravel', async () => {
        fetchMock = async () =>
            response(422, {
                code: 'validation_failed',
                message: 'Check the submitted fields.',
                errors: { evidence: ['Attach payment evidence.'] },
            });

        await assert.rejects(requestJson('/auth/me'), (error: unknown) => {
            assert.ok(error instanceof ApiError);
            assert.equal(error.status, 422);
            assert.equal(error.code, 'validation_failed');
            assert.deepEqual(error.fields, { evidence: ['Attach payment evidence.'] });
            return true;
        });
    });

    it('distinguishes a slow request timeout from an unavailable network', async () => {
        fetchMock = async () => {
            throw new TypeError('fetch failed');
        };
        await assert.rejects(requestJson('/dashboard'), (error: unknown) => {
            assert.ok(error instanceof ApiError);
            assert.equal(error.code, 'network_error');
            return true;
        });
    });
});

const originalFetch = globalThis.fetch;
const fetchCalls: [string, RequestInit][] = [];
