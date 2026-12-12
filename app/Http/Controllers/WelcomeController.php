<?php

namespace App\Http\Controllers;

use App\Models\ServiceOffering;
use App\Services\OfferingPricing;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('welcome', [
            'posterRates' => config('jfitness.gym_rates'),
            'offerings' => fn () => ServiceOffering::query()
                ->gymAccess()->available(OfferingPricing::businessDate())
                ->orderBy('name')->orderBy('id')->get(['id', 'name', 'base_price_cents']),
            'androidRelease' => $this->androidRelease(),
        ]);
    }

    /** @return array{url: string, version: string|null, information: string|null}|null */
    private function androidRelease(): ?array
    {
        $url = config('jfitness.android.url');

        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return null;
        }

        return [
            'url' => $url,
            'version' => config('jfitness.android.version'),
            'information' => config('jfitness.android.information'),
        ];
    }
}
