type ErrorBody = {
    code?: string;
    message?: string;
    errors?: Record<string, string[]>;
};

type RequestOptions = {
    method?: 'GET' | 'POST';
    body?: object | FormData;
    bearer?: string;
};

const requestTimeoutMs = 30_000;

export class ApiError extends Error {
    constructor(
        readonly status: number,
        readonly code: string,
        message: string,
        readonly fields?: Record<string, string[]>,
        readonly retryAfter?: number,
    ) {
        super(message);
        this.name = 'ApiError';
    }
}

function baseUrl(): string {
    const configured = process.env.EXPO_PUBLIC_API_URL?.trim().replace(
        /\/+$/,
        '',
    );
    try {
        const url = new URL(configured ?? '');
        if (
            (url.protocol === 'https:' ||
                (__DEV__ && url.protocol === 'http:')) &&
            url.pathname === '/api/v1' &&
            !url.username &&
            !url.password &&
            !url.hash &&
            !url.search
        ) {
            return url.origin + url.pathname;
        }
    } catch {
        // Missing and invalid configuration use the same public error.
    }

    throw new ApiError(
        0,
        'api_not_configured',
        'The JFitness API address is unavailable.',
    );
}

async function request<T>(
    path: `/${string}`,
    options: RequestOptions = {},
    accept = 'application/json',
): Promise<
    { data: T; meta?: { current_page: number; last_page: number } } | undefined
> {
    const url = baseUrl() + path;
    const headers = new Headers({ Accept: accept });
    const multipartBody =
        typeof FormData !== 'undefined' && options.body instanceof FormData
            ? options.body
            : undefined;
    if (options.body !== undefined && !multipartBody) {
        headers.set('Content-Type', 'application/json');
    }
    if (options.bearer) {
        headers.set('Authorization', `Bearer ${options.bearer}`);
    }

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), requestTimeoutMs);
    try {
        const response = await fetch(url, {
            method: options.method ?? 'GET',
            headers,
            body:
                multipartBody ??
                (options.body === undefined
                    ? undefined
                    : JSON.stringify(options.body)),
            signal: controller.signal,
        });

        if (response.status === 204) {
            return undefined;
        }

        if (response.ok && accept === 'image/svg+xml') {
            const svg = await response.text();
            if (
                !response.headers.get('Content-Type')?.startsWith(accept) ||
                svg.length > 65_536 ||
                !/<svg\s/.test(svg)
            ) {
                throw new ApiError(
                    200,
                    'invalid_response',
                    'JFitness returned an invalid QR image.',
                );
            }
            return { data: svg as T };
        }

        const payload: unknown = await response.json().catch(() => null);
        if (!response.ok) {
            const error =
                payload && typeof payload === 'object'
                    ? (payload as ErrorBody)
                    : {};
            const retryAfter = response.headers.get('Retry-After');
            throw new ApiError(
                response.status,
                typeof error.code === 'string' ? error.code : 'request_failed',
                typeof error.message === 'string'
                    ? error.message
                    : 'JFitness could not complete the request.',
                error.errors,
                retryAfter !== null && /^\d+$/.test(retryAfter)
                    ? Number(retryAfter)
                    : undefined,
            );
        }

        if (!payload || typeof payload !== 'object' || !('data' in payload)) {
            throw new ApiError(
                response.status,
                'invalid_response',
                'JFitness returned an unexpected response.',
            );
        }

        return payload as {
            data: T;
            meta?: { current_page: number; last_page: number };
        };
    } catch (error) {
        if (error instanceof ApiError) {
            throw error;
        }

        if (controller.signal.aborted) {
            throw new ApiError(
                0,
                'request_timeout',
                'JFitness is taking too long to respond. Check the server connection and try again.',
            );
        }

        throw new ApiError(
            0,
            'network_error',
            'JFitness could not be reached.',
        );
    } finally {
        clearTimeout(timer);
    }
}

export async function requestJson<T>(
    path: `/${string}`,
    options?: RequestOptions,
) {
    return (await request<T>(path, options))?.data;
}

export async function requestMultipart<T>(
    path: `/${string}`,
    bearer: string,
    body: FormData,
) {
    const response = await request<T>(path, { method: 'POST', bearer, body });
    if (!response) {
        throw new ApiError(
            200,
            'invalid_response',
            'JFitness returned an unexpected response.',
        );
    }
    return response.data;
}

export async function requestPage<T>(path: `/${string}`, bearer: string) {
    const response = await request<T[]>(path, { bearer });
    if (!response?.meta || !Array.isArray(response.data)) {
        throw new ApiError(
            200,
            'invalid_response',
            'JFitness returned an unexpected response.',
        );
    }
    return { items: response.data, ...response.meta };
}

export type MemberProfile = {
    name: string;
    number: string;
    email: string;
    email_verified: true;
};

export const api = {
    requestJson,
    async membershipQrImage(bearer: string) {
        const image = await request<string>(
            '/qr-card/image',
            { bearer },
            'image/svg+xml',
        );
        if (!image)
            throw new ApiError(
                200,
                'invalid_response',
                'The QR image is unavailable.',
            );
        return image.data;
    },
    async currentMember(bearer: string): Promise<MemberProfile> {
        const profile = await requestJson<Partial<MemberProfile> | null>(
            '/auth/me',
            { bearer },
        );
        if (
            profile?.email_verified !== true ||
            typeof profile.name !== 'string' ||
            typeof profile.number !== 'string' ||
            typeof profile.email !== 'string'
        ) {
            throw new ApiError(
                403,
                'verification_required',
                'A verified member account is required.',
            );
        }

        return {
            name: profile.name,
            number: profile.number,
            email: profile.email,
            email_verified: true,
        };
    },
};
