<?php

namespace App\Http\Responses;

use App\Http\Middleware\EnsureActiveMember;
use Laravel\Fortify\Contracts\LoginResponse;
use Symfony\Component\HttpFoundation\Response;

class PortalLoginResponse implements LoginResponse
{
    public function toResponse($request): Response
    {
        return app(EnsureActiveMember::class)->handle($request, fn ($request) => $request->wantsJson()
            ? response()->json(['two_factor' => false])
            : to_route($request->user()->role->dashboardRoute()));
    }
}
