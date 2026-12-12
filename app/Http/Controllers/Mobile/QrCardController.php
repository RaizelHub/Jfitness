<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Responses\MobileResponse;
use App\Services\GymEntry;
use App\Services\MemberQrCards;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QrCardController extends Controller
{
    public function show(Request $request, MemberQrCards $cards): JsonResponse
    {
        $member = MobileMember::account($request);
        $card = $cards->card($member, $request->user());

        return MobileResponse::data([
            'name' => $request->user()->name,
            'number' => $member->number,
            'membership' => GymEntry::displayMembership($member, now()),
            'image_path' => $card?->payload === null ? null : route('api.v1.qr-card.image', absolute: false),
        ]);
    }

    public function image(Request $request, MemberQrCards $cards): Response
    {
        $payload = $cards->card(MobileMember::account($request), $request->user())?->payload;
        abort_if($payload === null, 404);

        $style = new RendererStyle(320, 4, fill: Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0)));
        $svg = (new Writer(new ImageRenderer($style, new SvgImageBackEnd)))->writeString($payload);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
