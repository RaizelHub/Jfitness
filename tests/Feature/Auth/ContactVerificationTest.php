<?php

use App\Models\User;
use App\Notifications\ContactVerificationCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function deliveredContactCode(User $user): string
{
    $code = '';

    Notification::assertSentOnDemand(ContactVerificationCode::class, function ($notification, $channels, $recipient) use ($user, &$code): bool {
        if ($recipient->routeNotificationFor('mail') !== $user->email) {
            return false;
        }

        $code = $notification->code;

        return $channels === ['mail'];
    });

    return $code;
}

beforeEach(fn () => Notification::fake());

it('issues a code at registration and verifies the address once', function () {
    Event::fake([Verified::class]);

    $this->post(route('register.store'), [
        'name' => 'New member',
        'email' => 'new-member@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $user = User::query()->where('email', 'new-member@example.test')->sole();
    $code = deliveredContactCode($user);

    expect($code)->toMatch('/^[0-9]{6}$/');
    $this->assertDatabaseMissing('contact_verifications', ['code_hash' => $code]);
    $this->get(route('verification.notice'))->assertOk()->assertDontSee($code);
    $this->get(route('member.dashboard'))->assertRedirect(route('verification.notice'));

    $this->post(route('verification.verify'), ['code' => $code])->assertRedirect(route('member.dashboard'));
    $this->post(route('verification.verify'), ['code' => $code])->assertRedirect(route('member.dashboard'));
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertDatabaseMissing('contact_verifications', ['user_id' => $user->id]);
    Event::assertDispatchedTimes(Verified::class, 1);
});

it('rejects an expired verification code', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHasNoErrors();

    $this->travel(10)->minutes();
    $this->post(route('verification.verify'), ['code' => deliveredContactCode($user)])->assertSessionHasErrors('code');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('locks the code after five wrong attempts even if the correct code is submitted next', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHasNoErrors();
    $code = deliveredContactCode($user);
    $wrong = $code === '000000' ? '000001' : '000000';

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('verification.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
    }

    $this->assertDatabaseHas('contact_verifications', ['user_id' => $user->id, 'attempts' => 5]);
    $this->post(route('verification.verify'), ['code' => $code])->assertSessionHasErrors('code');
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('enforces a resend cooldown and an hourly account limit', function () {
    $this->actingAs(User::factory()->unverified()->create());
    $this->post(route('verification.send'))->assertSessionHasNoErrors();
    $this->post(route('verification.send'))->assertSessionHasErrors('resend');
    Notification::assertSentOnDemandOnce(ContactVerificationCode::class);

    for ($resend = 0; $resend < 3; $resend++) {
        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertSessionHasNoErrors();
    }

    $this->travel(61)->seconds();
    $this->post(route('verification.send'))->assertTooManyRequests();
    Notification::assertSentOnDemandTimes(ContactVerificationCode::class, 4);
});

it('invalidates a pending code when its email address changes', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'));
    $code = deliveredContactCode($user);

    $this->patch(route('profile.update'), ['name' => $user->name, 'email' => 'changed@example.test'])
        ->assertRedirect(route('verification.notice'));

    $this->assertDatabaseMissing('contact_verifications', ['user_id' => $user->id]);
    $this->post(route('verification.verify'), ['code' => $code])->assertSessionHasErrors('code');
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('does not send a code for a verified account', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('verification.send'))
        ->assertRedirect(route('admin.dashboard'));

    Notification::assertNothingSent();
});
