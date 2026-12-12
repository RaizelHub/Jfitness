<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\RateCategory;
use App\Services\AdminAudit;
use App\Services\MemberQrCards;
use App\Services\MembershipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Member::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(MembershipStatus::VALUES)],
            'rate_category_id' => ['nullable', 'integer', 'exists:rate_categories,id'],
            'account' => ['nullable', Rule::in(['active', 'archived'])],
        ]);

        $members = MembershipStatus::query(Member::query()->with('user:id,name,email,email_verified_at,created_at'), now(), $filters['status'] ?? null);

        if (! empty($filters['search'])) {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['search'])).'%';
            $members->where(fn (Builder $query) => $query
                ->whereRaw("LOWER(number) LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('user', fn (Builder $users) => $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$search])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$search])));
        }

        if (! empty($filters['rate_category_id'])) {
            $members->whereHas('verifications', fn (Builder $reviews) => $reviews
                ->where('rate_category_id', $filters['rate_category_id'])->where('status', 'approved'));
        }

        match ($filters['account'] ?? null) {
            'active' => $members->whereNull('archived_at'),
            'archived' => $members->whereNotNull('archived_at'),
            default => null,
        };

        return Inertia::render('admin/members/index', [
            'members' => $members->latest('id')->paginate(15)->withQueryString()
                ->through(fn (Member $member) => [
                    'id' => $member->id,
                    'number' => $member->number,
                    'user' => $member->user,
                    'archived_at' => $member->archived_at,
                    'membership_status' => MembershipStatus::fromFlags($member),
                ]),
            'filters' => $filters,
            'categories' => RateCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Member $member): Response
    {
        Gate::authorize('view', $member);

        return Inertia::render('admin/members/show', [
            'member' => $member->load('user:id,name,email,email_verified_at,created_at'),
            'membershipStatus' => MembershipStatus::for($member),
            'qrActive' => $member->qrIdentifiers()->whereNotNull('active_member_id')->exists(),
            'terms' => $member->terms()->latest('starts_at')->paginate(10, ['id', 'starts_at', 'expires_at', 'snapshot'], 'history_page'),
            'reviews' => $member->verifications()->with(['category:id,name,requires_identification', 'reviewer:id,name'])->latest()->get(),
            'audit' => DB::table('admin_audit_events')->join('users', 'users.id', '=', 'admin_audit_events.admin_id')
                ->where('subject_type', $member->getTable())->where('subject_id', $member->id)
                ->latest('admin_audit_events.id')->limit(25)
                ->get(['admin_audit_events.id', 'admin_audit_events.action', 'admin_audit_events.details', 'admin_audit_events.created_at', 'users.name as admin_name'])
                ->map(fn ($event) => [...(array) $event, 'details' => json_decode($event->details ?? '{}', true)]),
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['prohibited'],
            'role' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'archived_at' => ['prohibited'],
        ]);

        DB::transaction(function () use ($request, $member, $data): void {
            $record = Member::query()->lockForUpdate()->findOrFail($member->id);
            abort_if($record->archived_at !== null, 403);
            $user = $record->user()->lockForUpdate()->firstOrFail();
            $previous = $user->name;
            $user->name = $data['name'];

            if ($user->isDirty('name')) {
                $user->save();
                AdminAudit::record($request->user(), $record, 'name_updated', ['previous' => $previous, 'name' => $user->name]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Member details saved.']);

        return to_route('admin.members.show', $member);
    }

    public function archive(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($request, $member, $data): void {
            $record = Member::query()->lockForUpdate()->findOrFail($member->id);

            if ($record->archived_at !== null) {
                return;
            }

            $record->forceFill(['archived_at' => now()])->save();
            $record->user()->update(['remember_token' => null]);
            DB::table('sessions')->where('user_id', $record->user_id)->delete();
            AdminAudit::record($request->user(), $record, 'archived', ['reason' => $data['reason']]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Member account archived.']);

        return to_route('admin.members.show', $member);
    }

    public function replaceQr(Request $request, Member $member, MemberQrCards $cards): RedirectResponse
    {
        $cards->replace($member, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Membership QR replaced.']);

        return to_route('admin.members.show', $member);
    }

    public function revokeQr(Request $request, Member $member, MemberQrCards $cards): RedirectResponse
    {
        $cards->revoke($member, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Membership QR revoked.']);

        return to_route('admin.members.show', $member);
    }
}
