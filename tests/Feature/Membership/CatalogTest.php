<?php

use App\Models\Promotion;
use App\Models\RateCategory;
use App\Models\ServiceOffering;
use App\Models\User;
use App\Services\OfferingPricing;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function membershipOfferingForm(array $attributes = []): array
{
    return [
        'type' => 'membership',
        'name' => 'Demo studio plan',
        'price' => '1250.50',
        'duration' => 2,
        'duration_unit' => 'weeks',
        'benefits' => 'Synthetic benefits',
        'entry_privileges' => 'Synthetic staffed hours',
        'published' => true,
        ...$attributes,
    ];
}

function catalogOffering(array $attributes = []): ServiceOffering
{
    return ServiceOffering::create([
        'type' => 'membership', 'name' => 'Demo studio plan', 'base_price_cents' => 125050,
        'duration' => 2, 'duration_unit' => 'weeks', 'published' => true, 'entry_privileges' => 'Demo entry',
        ...$attributes,
    ]);
}

it('creates and edits plans and day passes with exact centavo prices', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->post(route('admin.offerings.store'), membershipOfferingForm())->assertRedirect();
    $offering = ServiceOffering::query()->sole();
    expect($offering->base_price_cents)->toBe(125050);

    $this->patch(route('admin.offerings.update', $offering), membershipOfferingForm(['name' => 'Changed demo plan', 'price' => '1999.01', 'published' => false]))
        ->assertRedirect(route('admin.offerings.show', $offering));
    expect($offering->fresh()->base_price_cents)->toBe(199901)->and($offering->fresh()->published)->toBeFalse();

    $this->post(route('admin.offerings.store'), membershipOfferingForm(['type' => 'day_pass', 'name' => 'Demo pass', 'duration' => 6, 'duration_unit' => 'hours']))
        ->assertRedirect();
    $this->assertDatabaseHas('service_offerings', ['type' => 'day_pass', 'duration' => 6, 'duration_unit' => 'hours']);
});

it('rejects invalid price, duration and inverted availability inputs', function () {
    $this->actingAs(User::factory()->admin()->create());

    foreach (['-1', '10.999', '1e4', '100000000.00'] as $price) {
        $this->post(route('admin.offerings.store'), membershipOfferingForm(['price' => $price, 'duration' => 0]))
            ->assertSessionHasErrors(['price', 'duration']);
    }

    $this->post(route('admin.offerings.store'), membershipOfferingForm(['available_from' => '2027-01-02', 'available_until' => '2027-01-01']))
        ->assertSessionHasErrors('available_until');
    $this->assertDatabaseCount('service_offerings', 0);
});

it('uses Manila dates and hides unpublished, archived and future offerings', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 16:00:00', 'UTC'));
    $available = catalogOffering(['available_from' => '2026-12-11', 'available_until' => '2026-12-11']);
    $unpublished = catalogOffering(['published' => false]);
    $future = catalogOffering(['available_from' => '2026-12-12']);
    $toArchive = catalogOffering();
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.offerings.archive', $toArchive))->assertRedirect();

    $this->actingAs(User::factory()->create())->get(route('member.membership.index', ['tab' => 'plans']))
        ->assertInertia(fn (Assert $page) => $page->has('offerings.data', 1)->where('offerings.data.0.id', $available->id));

    foreach ([$unpublished, $future, $toArchive] as $hidden) {
        $this->get(route('member.membership.offering', $hidden))->assertNotFound();
        $this->post(route('member.membership.purchase', $hidden), ['price_option' => 'base', 'expected_price_cents' => $hidden->base_price_cents, 'purpose' => 'purchase'])
            ->assertSessionHasErrors('price_option');
    }
});

it('configures categories and per-offering prices with administrator access only', function () {
    $offering = catalogOffering();
    $member = User::factory()->create();
    $this->actingAs($member)->post(route('admin.rates.store'), ['name' => 'Forbidden', 'active' => 1, 'requires_identification' => 0])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.rates.store'), ['name' => 'Demo reduced rate', 'active' => 1, 'requires_identification' => 1])->assertRedirect();
    $category = RateCategory::query()->sole();

    $this->put(route('admin.offerings.rates.save', $offering), ['rate_category_id' => $category->id, 'price' => '999.75'])->assertRedirect();
    $this->assertDatabaseHas('offering_rates', ['service_offering_id' => $offering->id, 'price_cents' => 99975]);
    $this->delete(route('admin.offerings.rates.remove', [$offering, $category]))->assertRedirect();
    $this->assertDatabaseCount('offering_rates', 0);
});

it('rejects invalid promotions and ignores a fixed discount that later exceeds the base price', function () {
    $offering = catalogOffering(['base_price_cents' => 10000]);
    $this->actingAs(User::factory()->admin()->create());
    $data = [
        'name' => 'Demo promotion', 'starts_on' => OfferingPricing::businessDate(),
        'ends_on' => OfferingPricing::businessDate(), 'active' => true, 'offering_ids' => [$offering->id],
    ];

    $this->post(route('admin.promotions.store'), [...$data, 'discount_type' => 'percentage', 'amount' => '100.01'])->assertSessionHasErrors('amount');
    $this->post(route('admin.promotions.store'), [...$data, 'discount_type' => 'fixed', 'amount' => '100.01'])->assertSessionHasErrors('amount');
    $this->post(route('admin.promotions.store'), [...$data, 'discount_type' => 'fixed', 'amount' => '0'])->assertSessionHasErrors('amount');
    $this->post(route('admin.promotions.store'), [...$data, 'discount_type' => 'fixed', 'amount' => '90'])->assertRedirect();
    $promotion = Promotion::query()->sole();
    $offering->update(['base_price_cents' => 8000]);

    $this->actingAs(User::factory()->create())
        ->get(route('member.membership.index', ['tab' => 'promotions']))
        ->assertInertia(fn (Assert $page) => $page->has('promotions.data', 0));
    $this->post(route('member.membership.purchase', $offering), [
        'price_option' => 'promotion:'.$promotion->id, 'expected_price_cents' => 0, 'purpose' => 'purchase',
    ])->assertSessionHasErrors('price_option');
    $this->assertDatabaseCount('purchase_requests', 0);
});
