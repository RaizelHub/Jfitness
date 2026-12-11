<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a session for both portals', function () {
    foreach (['admin.dashboard', 'admin.profile', 'member.dashboard', 'member.profile', 'verification.notice'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});

it('requires verification before accessing the member portal', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('member.dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->get(route('member.profile'))->assertRedirect(route('verification.notice'));
    $this->get(route('profile.edit'))->assertOk();
});

it('admits verified users to the member portal and denies admin access', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('member.dashboard'))->assertOk();
    $this->get(route('member.profile'))->assertOk();
    $this->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('admin.profile'))->assertForbidden();
});

it('admits verified admins to their own portal', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.profile'))->assertOk();
    $this->get(route('member.dashboard'))->assertForbidden();
    $this->get(route('member.profile'))->assertForbidden();
});
