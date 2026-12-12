<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class SerializePasswordReset
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->input('email');
        if (! is_string($email) || strlen($email) > 255) {
            return $next($request);
        }

        return DB::transaction(function () use ($email, $request, $next): Response {
            // The mobile broker takes this same lock before validating and consuming the reset token.
            User::query()->whereIn('email', array_unique([$email, Str::lower($email)]))->orderBy('id')->lockForUpdate()->get(['id']);

            return $next($request);
        });
    }
}
