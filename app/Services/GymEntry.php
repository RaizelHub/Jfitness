<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\EntryAttempt;
use App\Models\GymVisit;
use App\Models\Member;
use App\Models\MemberQrIdentifier;
use App\Models\MembershipTerm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class GymEntry
{
    /** @return array<string, mixed> */
    public function preview(User $admin, string $method, string $identifier): array
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        [$member, $reason] = $this->resolve($method, $identifier, $this->findQr($method, $identifier));
        $at = now();
        [$eligibility, $term] = $this->assess($member, $reason, $at, EntryPolicy::configured());

        return [
            'reason' => $eligibility,
            'member' => self::memberDetails($member),
            'term' => self::termDetails($term, $at),
        ];
    }

    /** @return array<string, mixed> */
    public function checkIn(User $admin, string $method, string $identifier, string $requestId): array
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        $requestId = strtolower($requestId);
        $identifier = $method === 'member_number' ? strtoupper($identifier) : $identifier;
        $fingerprint = hash_hmac('sha256', $method.'|'.$identifier, config('app.key'));
        $qr = $this->findQr($method, $identifier);

        return DB::transaction(function () use ($admin, $method, $identifier, $requestId, $fingerprint, $qr): array {
            $identity = ['admin_id' => $admin->id, 'request_id' => $requestId];
            $inserted = DB::table('entry_attempts')->insertOrIgnore([
                ...$identity,
                'method' => $method,
                'fingerprint' => $fingerprint,
                'decision' => 'denied',
                'reason' => 'invalid_identifier',
                'decided_at' => now(),
            ]);
            $attempt = EntryAttempt::query()->where($identity)->lockForUpdate()->firstOrFail();

            if ($inserted === 0) {
                abort_unless(hash_equals($attempt->fingerprint, $fingerprint), 409, 'This request ID has already been used with different scan details.');

                return [
                    'decision' => $attempt->gym_visit_id !== null ? 'duplicate' : 'denied',
                    'reason' => $attempt->gym_visit_id !== null ? 'already_recorded' : $attempt->reason,
                    'visit_id' => $attempt->gym_visit_id,
                    'recorded_at' => $attempt->visit?->checked_in_at->toIso8601String(),
                    'member' => null,
                    'term' => null,
                    'replayed' => true,
                ];
            }

            [$member, $reason] = $this->resolve($method, $identifier, $qr, lock: true);
            $at = now();
            $policy = EntryPolicy::configured();
            [$reason, $term] = $this->assess($member, $reason, $at, $policy);
            $decision = 'denied';
            $visit = null;

            if ($reason === 'eligible' && $term !== null && $member !== null && $policy !== null) {
                $visit = $member->gymVisits()->where('checked_in_at', '>', $at->subSeconds($policy->repeatSeconds))
                    ->latest('checked_in_at')->latest('id')->lockForUpdate()->first();

                if ($visit !== null) {
                    $decision = 'duplicate';
                    $reason = 'recently_recorded';
                } else {
                    $visit = new GymVisit;
                    $visit->forceFill([
                        'membership_term_id' => $term->id,
                        'admin_id' => $admin->id,
                        'method' => $method,
                        'checked_in_at' => $at,
                        'business_date' => self::reportingDate($at),
                    ]);
                    $member->gymVisits()->save($visit);
                    $decision = 'granted';
                    $reason = 'authorized';
                }
            }

            $attempt->forceFill([
                'member_id' => $member?->id,
                'gym_visit_id' => $visit?->id,
                'decision' => $decision,
                'reason' => $reason,
                'policy_reference' => $policy?->reference,
                'decided_at' => $at,
            ])->save();

            return [
                'decision' => $decision,
                'reason' => $reason,
                'visit_id' => $visit?->id,
                'recorded_at' => $visit?->checked_in_at->toIso8601String(),
                'member' => self::memberDetails($member),
                'term' => self::termDetails($term, $at),
                'replayed' => false,
            ];
        }, attempts: 3);
    }

    public static function reportingDate(CarbonImmutable $at): string
    {
        return $at->setTimezone('Asia/Manila')->toDateString();
    }

    private function findQr(string $method, string $identifier): ?MemberQrIdentifier
    {
        if ($method !== 'qr' || ! preg_match('/\A'.preg_quote(MemberQrIdentifier::PREFIX, '/').'[A-Za-z0-9_-]{43}\z/', $identifier)) {
            return null;
        }

        return MemberQrIdentifier::query()->where('digest', hash('sha256', $identifier))->first();
    }

    /** @return array{Member|null, string|null} */
    private function resolve(string $method, string $identifier, ?MemberQrIdentifier $qr, bool $lock = false): array
    {
        if ($method === 'member_number' && preg_match('/\AJF-[0-9]{8,20}\z/', strtoupper($identifier))) {
            $member = Member::query()->where('number', strtoupper($identifier))->when($lock, fn ($query) => $query->lockForUpdate())->first();

            return [$member, $member === null ? 'invalid_identifier' : null];
        }

        if ($qr === null) {
            return [null, 'invalid_identifier'];
        }

        $member = Member::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($qr->member_id);

        if ($lock) {
            $qr = $member->qrIdentifiers()->lockForUpdate()->findOrFail($qr->id);
        }

        return $qr->revoked_at !== null ? [null, 'revoked_identifier'] : [$member, null];
    }

    /** @return array{string, MembershipTerm|null} */
    private function assess(?Member $member, ?string $reason, CarbonImmutable $at, ?EntryPolicy $policy): array
    {
        if ($member === null) {
            return [$reason ?? 'invalid_identifier', null];
        }

        if ($member->archived_at !== null || $member->user->role !== UserRole::Member) {
            return ['inactive_account', null];
        }

        $confirmed = self::confirmedTerms($member);
        $active = (clone $confirmed)->activeAt($at)->oldest('expires_at')->oldest('id')->get();

        if ($active->isNotEmpty()) {
            if ($policy === null) {
                return ['policy_unconfigured', $active->first()];
            }

            $allowed = $active->first(fn (MembershipTerm $term) => $policy->allows($term, $at));

            return $allowed !== null ? ['eligible', $allowed] : ['privilege_denied', $active->first()];
        }

        $upcoming = (clone $confirmed)->where('starts_at', '>', $at)->oldest('starts_at')->first();

        if ($upcoming !== null) {
            return ['upcoming', $upcoming];
        }

        $expired = $confirmed->where('expires_at', '<=', $at)->latest('expires_at')->first();

        if ($expired !== null) {
            return ['expired', $expired];
        }

        return ['no_confirmed_entitlement', null];
    }

    /** @return HasMany<MembershipTerm, Member> */
    private static function confirmedTerms(Member $member): HasMany
    {
        return $member->entitlements()
            ->whereHas('purchase', fn ($purchase) => $purchase->where('status', 'paid'))
            ->whereHas('receipt', fn ($receipt) => $receipt
                ->whereColumn('receipts.purchase_request_id', 'membership_terms.purchase_request_id')
                ->whereHas('payment', fn ($payment) => $payment->where('status', 'confirmed')
                    ->whereColumn('payments.purchase_request_id', 'receipts.purchase_request_id')));
    }

    /** @return array<string, mixed>|null */
    public static function displayMembership(Member $member, CarbonImmutable $at): ?array
    {
        $terms = self::confirmedTerms($member)->where('service_type', 'membership');
        $term = (clone $terms)->activeAt($at)->latest('expires_at')->first()
            ?? (clone $terms)->where('starts_at', '>', $at)->oldest('starts_at')->first()
            ?? $terms->latest('expires_at')->first();

        return self::termDetails($term, $at);
    }

    /** @return array<string, mixed>|null */
    public static function termDetails(?MembershipTerm $term, CarbonImmutable $at): ?array
    {
        if ($term === null) {
            return null;
        }

        return [
            'name' => $term->snapshot['offering']['name'] ?? 'Gym entitlement',
            'service_type' => $term->service_type,
            'status' => $term->starts_at->gt($at) ? 'upcoming' : ($term->expires_at->gt($at) ? 'active' : 'expired'),
            'starts_at' => $term->starts_at->toIso8601String(),
            'expires_at' => $term->expires_at->toIso8601String(),
        ];
    }

    /** @return array{number: string, name: string}|null */
    private static function memberDetails(?Member $member): ?array
    {
        return $member === null ? null : ['number' => $member->number, 'name' => $member->user->name];
    }
}
