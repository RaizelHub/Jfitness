<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Requests\Mobile\PageRequest;
use App\Http\Resources\Mobile\GymVisitResource;
use App\Http\Resources\Mobile\ProfileResource;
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
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class QrCardController extends Controller
{
    public function show(Request $request, MemberQrCards $cards): JsonResponse
    {
        $member = MobileMember::account($request);
        $card = $cards->card($member, $request->user());

        return MobileResponse::data([
            'profile' => new ProfileResource($member),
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
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }

    public function visits(PageRequest $request): AnonymousResourceCollection
    {
        return GymVisitResource::collection(MobileMember::account($request)->gymVisits()
            ->latest('checked_in_at')->latest('id')
            ->paginate($request->size(), ['id', 'checked_in_at', 'business_date'])
            ->appends($request->safe()->only(['per_page'])));
    }

    public function recentVisits(Request $request): JsonResponse
    {
        $visits = MobileMember::account($request)->gymVisits()
            ->latest('checked_in_at')->latest('id')->limit(5)
            ->get(['id', 'checked_in_at', 'business_date']);

        return MobileResponse::data(['visits' => GymVisitResource::collection($visits)]);
    }
}
