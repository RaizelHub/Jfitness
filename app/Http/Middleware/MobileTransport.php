<?php

namespace App\Http\Middleware;

use App\Http\Responses\MobileResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MobileTransport
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = app()->isProduction() && ! $request->isSecure()
            ? MobileResponse::error('https_required', 'Use HTTPS for the mobile API.', 426)
            : $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
