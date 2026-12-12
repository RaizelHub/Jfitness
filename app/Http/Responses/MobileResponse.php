<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MobileResponse
{
    /** @param array<string, mixed> $data */
    public static function data(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    public static function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['code' => $code, 'message' => $message], $status);
    }

    public static function renderError(Response $response, \Throwable $exception, Request $request): Response
    {
        if (! $request->is('api/v1', 'api/v1/*')) {
            return $response;
        }

        $status = $response->getStatusCode();
        $body = $response instanceof JsonResponse ? $response->getData(true) : null;
        if ($status === 422 && is_array($body['errors'] ?? null)) {
            $result = response()->json([
                'code' => 'validation_failed',
                'message' => 'Check the submitted fields.',
                'errors' => $body['errors'],
            ], $status);
        } else {
            [$code, $message] = match ($status) {
                401 => ['unauthenticated', 'Sign in to continue.'],
                403 => ['forbidden', 'You cannot access this resource.'],
                404 => ['not_found', 'The requested resource was not found.'],
                405 => ['method_not_allowed', 'This method is unavailable for the requested resource.'],
                413 => ['payload_too_large', 'The request exceeds the upload limit.'],
                429 => ['rate_limited', 'Too many requests. Try again later.'],
                default => $status >= 500 ? ['server_error', 'The request could not be completed.'] : ['request_failed', 'The request could not be completed.'],
            };
            $result = self::error($code, $message, $status);
        }

        foreach (['Allow', 'Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'WWW-Authenticate'] as $header) {
            if ($response->headers->has($header)) {
                $result->headers->set($header, $response->headers->all($header));
            }
        }

        return $result->header('Cache-Control', 'no-store, private');
    }
}
