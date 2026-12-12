<?php

use App\Models\ServiceOffering;
use App\Services\OfferingPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('publishes only current gym offerings with public price and identity fields', function () {
    $attributes = [
        'type' => 'day_pass',
        'base_price_cents' => 6000,
        'duration' => 1,
        'duration_unit' => 'days',
        'entry_privileges' => 'Synthetic gym access',
        'published' => true,
    ];
    $regular = ServiceOffering::create([...$attributes, 'name' => 'Demo day pass']);
    ServiceOffering::create([...$attributes, 'name' => 'Unpublished plan', 'published' => false]);
    ServiceOffering::create([...$attributes, 'name' => 'Archived plan'])->forceFill(['archived_at' => now()])->save();
    ServiceOffering::create([...$attributes, 'name' => 'Expired plan', 'available_until' => now(config('app.business_timezone'))->subDay()->toDateString()]);
    ServiceOffering::create([...$attributes, 'name' => 'Training package', 'type' => ServiceOffering::TRAINING_PACKAGE]);
    ServiceOffering::create([...$attributes, 'name' => 'Future plan', 'available_from' => now(config('app.business_timezone'))->addDay()->toDateString()]);

    $regular->update(['available_from' => OfferingPricing::businessDate()]);

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('welcome')
        ->where('offerings', [['id' => $regular->id, 'name' => 'Demo day pass', 'base_price_cents' => 6000]])
        ->where('androidRelease', null));
});

it('exposes Android release information only when a valid HTTPS URL is configured', function () {
    config(['jfitness.android.url' => 'http://example.test/jfitness.apk']);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('androidRelease', null));

    config([
        'jfitness.android.url' => 'https://example.test/jfitness.apk',
        'jfitness.android.version' => '1.0.0',
        'jfitness.android.information' => 'Demo release',
    ]);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('androidRelease.url', 'https://example.test/jfitness.apk')
        ->where('androidRelease.version', '1.0.0')
        ->where('androidRelease.information', 'Demo release'));
});
