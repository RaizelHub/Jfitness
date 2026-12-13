<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('allows admin web login and public recovery while restricting members to the app', function () {
    config(['jfitness.legacy_member_web' => false]);
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->get(route('register'))->assertNotFound();
    $this->post(route('register.store'))->assertNotFound();
    $this->get(route('password.request'))->assertOk();
    $this->get(route('password.reset', ['token' => str_repeat('a', 64), 'email' => $member->email]))
        ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
    $this->post(route('login.store'), ['email' => $member->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($member)->get(route('member.dashboard'))->assertRedirect(route('home'));
    $this->assertGuest();
    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
});

it('ignores a supplied role and verification date during public registration', function () {
    $this->post(route('register.store'), [
        'name' => 'Member',
        'email' => 'member@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
        'email_verified_at' => now()->toDateTimeString(),
    ])->assertRedirect();

    $user = User::query()->where('email', 'member@example.test')->sole();
    expect($user->role)->toBe(UserRole::Member)
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('password', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('signs an admin in with remember me and regenerates the session', function () {
    $admin = User::factory()->admin()->create();
    $this->withSession(['marker' => 'before-login', 'url.intended' => route('member.dashboard')]);
    $sessionId = session()->getId();

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password', 'remember' => true])
        ->assertRedirect(route('admin.dashboard'))
        ->assertCookie(Auth::guard('web')->getRecallerName())
        ->assertSessionHas('marker', 'before-login');

    $this->assertAuthenticatedAs($admin);
    expect(session()->getId())->not->toBe($sessionId);
});

it('sends a member to their own dashboard regardless of the requested portal', function () {
    $member = User::factory()->create();

    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $member->email, 'password' => 'password'])
        ->assertRedirect(route('member.dashboard'));
    $this->assertAuthenticatedAs($member);
});

it('updates only the current member profile and ignores privileged fields', function () {
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($member)->patch(route('profile.update'), [
        'name' => 'Updated Name',
        'email' => $member->email,
        'role' => 'admin',
        'id' => $admin->id,
        'email_verified_at' => null,
    ])->assertRedirect(route('member.profile'));

    expect($member->fresh()->role)->toBe(UserRole::Member)
        ->and($member->fresh()->name)->toBe('Updated Name')
        ->and($member->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($admin->fresh()->name)->toBe($admin->name);
});

it('invalidates session data at logout and blocks the former session from the portal', function () {
    $this->actingAs(User::factory()->create())->withSession(['private-marker' => true]);
    $this->post(route('logout'))->assertRedirect(route('home'))->assertSessionMissing('private-marker');
    $this->assertGuest();
    $this->get(route('member.dashboard'))->assertRedirect(route('login'));
});

it('lets an admin reset their password and return to the admin portal', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->post(route('password.email'), ['email' => $admin->email])->assertSessionHasNoErrors();
    $token = Notification::sent($admin, ResetPassword::class)->sole()->token;

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $admin->email,
        'password' => 'new-synthetic-password',
        'password_confirmation' => 'new-synthetic-password',
    ])->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'new-synthetic-password'])
        ->assertRedirect(route('admin.dashboard'));
    expect($admin->fresh()->role)->toBe(UserRole::Admin);
});
