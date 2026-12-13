<?php

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\ServiceOffering;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\JFitnessRatesSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

test('official JFitness rates seeder is idempotent and seeds all six rates', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(JFitnessRatesSeeder::class);

    expect(ServiceOffering::query()->count())->toBe(6);

    $expected = [
        'Yearly Membership' => 20000,
        'Monthly' => 50000,
        'Non-Member (1st & 2nd Payment)' => 60000,
        'Regular Session' => 6000,
        'College' => 5000,
        'High School' => 4000,
    ];

    foreach ($expected as $name => $priceCents) {
        $offering = ServiceOffering::query()->where('name', $name)->first();
        expect($offering)->not->toBeNull()
            ->and($offering->base_price_cents)->toBe($priceCents)
            ->and($offering->published)->toBeTrue();
    }
});

test('seeder refuses to overwrite conflicting existing rate', function () {
    ServiceOffering::query()->create([
        'type' => 'membership',
        'name' => 'Monthly',
        'base_price_cents' => 55000,
        'duration' => 1,
        'duration_unit' => 'months',
        'entry_privileges' => 'Gym access',
        'published' => true,
    ]);

    expect(fn () => $this->seed(JFitnessRatesSeeder::class))
        ->toThrow(RuntimeException::class, 'Conflicting price for "Monthly"');

    expect(ServiceOffering::query()->where('name', 'Monthly')->value('base_price_cents'))->toBe(55000);
});

test('admin catalog and mobile API expose seeded offerings and preserve historical prices', function () {
    $this->seed(JFitnessRatesSeeder::class);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin)
        ->get(route('admin.membership.catalog'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('offerings', 6)
        );

    $memberUser = User::factory()->create(['role' => UserRole::Member]);
    $member = Member::query()->create([
        'user_id' => $memberUser->id,
        'member_number' => 'JF-2026-0001',
        'full_name' => $memberUser->name,
        'email' => $memberUser->email,
        'status' => 'active',
    ]);

    Sanctum::actingAs($memberUser, ['mobile:member']);

    $this->getJson('/api/v1/offerings')
        ->assertOk()
        ->assertJsonCount(6, 'data.offerings');

    $monthly = ServiceOffering::query()->where('name', 'Monthly')->firstOrFail();

    $this->postJson('/api/v1/purchase-requests', [
        'service_offering_id' => $monthly->id,
    ])->assertCreated();

    $request = PurchaseRequest::query()->where('member_id', $member->id)->firstOrFail();
    expect($request->quoted_price_cents)->toBe(50000);

    $monthly->update(['base_price_cents' => 55000]);
    expect($request->fresh()->quoted_price_cents)->toBe(50000);
});
