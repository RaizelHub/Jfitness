<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a session for both portals', function () {
    $this->get(route('admin.home'))->assertRedirect(route('login'));
    $this->get(route('member.home'))->assertRedirect(route('login'));
});

it('requires verification before accessing the member portal', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('member.home'))
        ->assertRedirect(route('verification.notice'));
});

it('admits verified users to the member portal and denies admin access', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('member.home'))->assertOk();
    $this->get(route('admin.home'))->assertForbidden();
});
