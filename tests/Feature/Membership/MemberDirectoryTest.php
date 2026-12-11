<?php

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\RateCategory;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('provisions one member profile and a unique server-generated number at registration', function () {
    $other = User::factory()->create()->member;
    User::factory()->admin()->create();

    $this->post(route('register.store'), [
        'name' => 'Synthetic registrant', 'email' => 'sample-directory@example.test',
        'password' => 'synthetic-test-password', 'password_confirmation' => 'synthetic-test-password',
        'number' => 'custom-client-number',
    ])->assertRedirect();

    $account = User::query()->where('email', 'sample-directory@example.test')->sole();
    $member = $account->member;
    expect($member->number)->toMatch('/^JF-[0-9]{8,}$/')->not->toBe($other->number);
    expect(Member::provision($account)->id)->toBe($member->id);
    $this->assertDatabaseCount('members', 2);
});

it('enforces one member profile per account at the database layer', function () {
    $member = User::factory()->create()->member;

    expect(fn () => DB::table('members')->insert(['user_id' => $member->user_id, 'number' => 'JF-unrelated']))
        ->toThrow(QueryException::class);
});

it('enforces unique member numbers independently of the account id', function () {
    $member = User::factory()->create()->member;
    $admin = User::factory()->admin()->create();

    expect(fn () => DB::table('members')->insert(['user_id' => $admin->id, 'number' => $member->number]))
        ->toThrow(QueryException::class);
});

it('searches member names, email and member numbers and paginates on the server', function () {
    $matched = User::factory()->create(['name' => 'Directory Sample', 'email' => 'directory-case@example.test'])->member;
    User::factory(16)->create();
    $this->actingAs(User::factory()->admin()->create());

    foreach (['directory sample', 'directory-case@example.test', $matched->number] as $search) {
        $this->get(route('admin.members.index', ['search' => $search]))->assertInertia(fn (Assert $page) => $page
            ->component('admin/members/index')->has('members.data', 1)->where('members.data.0.id', $matched->id));
    }

    $this->get(route('admin.members.index'))->assertInertia(fn (Assert $page) => $page
        ->has('members.data', 15)->where('members.total', 17)->where('members.last_page', 2));
});

it('filters the directory by account, membership and approved rate', function () {
    $account = User::factory()->create()->member;
    $other = User::factory()->create()->member;
    $other->forceFill(['archived_at' => now()])->save();
    $rate = RateCategory::create(['name' => 'Demo approved category', 'active' => true]);
    DB::table('member_rate_verifications')->insert(['member_id' => $account->id, 'rate_category_id' => $rate->id, 'status' => 'approved']);
    DB::table('member_rate_verifications')->insert(['member_id' => $other->id, 'rate_category_id' => $rate->id, 'status' => 'pending']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.members.index', ['rate_category_id' => $rate->id, 'status' => 'none', 'account' => 'active']))
        ->assertInertia(fn (Assert $page) => $page->has('members.data', 1)->where('members.data.0.id', $account->id));
});

it('prevents members from reading other member details, reviewing rates or changing accounts', function () {
    $other = User::factory()->create()->member;
    $this->actingAs(User::factory()->create());
    $this->get(route('admin.members.show', $other))->assertForbidden();
    $this->patch(route('admin.members.update', $other), ['name' => 'Forbidden'])->assertForbidden();
    $this->post(route('admin.members.archive', $other), ['reason' => 'Forbidden'])->assertForbidden();
    $this->get(route('member.membership.index', ['tab' => 'history', 'member_id' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page->has('terms.data', 0)->where('memberNumber', auth()->user()->member->number));
});

it('allows audited name edits and rejects administrator changes to authentication attributes', function () {
    $member = User::factory()->create()->member;
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->patch(route('admin.members.update', $member), ['name' => 'Corrected name', 'role' => 'admin', 'email' => 'replacement@example.test'])
        ->assertSessionHasErrors(['role', 'email']);
    $this->patch(route('admin.members.update', $member), ['name' => 'Corrected name'])
        ->assertRedirect(route('admin.members.show', $member));

    expect($member->user->fresh()->name)->toBe('Corrected name')->and($member->user->fresh()->role)->toBe(UserRole::Member);
    $this->assertDatabaseHas('admin_audit_events', ['admin_id' => $admin->id, 'subject_id' => $member->id, 'action' => 'name_updated']);
});

it('archives the account without erasing the profile and blocks new sign-ins', function () {
    $user = User::factory()->create();
    $member = $user->member;
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.members.archive', $member), ['reason' => 'Synthetic account closure'])
        ->assertRedirect(route('admin.members.show', $member));
    $this->assertDatabaseHas('admin_audit_events', ['admin_id' => $admin->id, 'subject_id' => $member->id, 'action' => 'archived']);
    expect($member->fresh()->archived_at)->not->toBeNull()->and($user->fresh())->not->toBeNull();

    $this->actingAs($user)->get(route('member.membership.index'))->assertRedirect(route('login'));
    auth()->forgetGuards();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});
