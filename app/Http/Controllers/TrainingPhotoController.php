<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CoachProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingPhotoController extends Controller
{
    public function __invoke(Request $request, CoachProfile $coach): StreamedResponse
    {
        abort_unless($request->user()->role === UserRole::Admin || $coach->active, 404);
        abort_if($coach->photo_path === null || ! Storage::disk('local')->exists($coach->photo_path), 404);

        return Storage::disk('local')->response($coach->photo_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
