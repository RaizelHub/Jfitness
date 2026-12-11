<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DevelopmentAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('refuses development seeding in production', function () {
    app()->instance('env', 'production');

    expect(fn () => $this->seed(DevelopmentAccountSeeder::class))->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('users', 0);
});

it('creates verified local seed accounts without overwriting their credentials on a rerun', function () {
    app()->instance('env', 'local');
    config(['development.admin_password' => 'synthetic-admin-for-test', 'development.member_password' => 'synthetic-member-for-test']);
    $this->seed(DevelopmentAccountSeeder::class);

    $admin = User::query()->where('email', 'admin@jfitness.test')->sole();
    $member = User::query()->where('email', 'member@jfitness.test')->sole();

    expect($admin->role)->toBe(UserRole::Admin)
        ->and($member->role)->toBe(UserRole::Member)
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($member->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('synthetic-admin-for-test', $admin->password))->toBeTrue()
        ->and(Hash::check('synthetic-member-for-test', $member->password))->toBeTrue();

    config(['development.admin_password' => 'changed-admin-for-test']);
    $this->seed(DevelopmentAccountSeeder::class);
    $this->assertDatabaseCount('users', 2);
    expect($admin->fresh()->password)->toBe($admin->password);
});

it('provisions an admin only through the server console with verification still required', function () {
    $this->artisan('jfitness:create-admin', ['email' => 'NewAdmin@example.test'])
        ->expectsQuestion('Admin name', 'New Admin')
        ->expectsQuestion('Password', 'Synthetic-Admin-17')
        ->expectsQuestion('Confirm password', 'Synthetic-Admin-17')
        ->assertSuccessful();

    $user = User::query()->where('email', 'newadmin@example.test')->sole();

    expect($user->role)->toBe(UserRole::Admin)
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Hash::check('Synthetic-Admin-17', $user->password))->toBeTrue();
});
