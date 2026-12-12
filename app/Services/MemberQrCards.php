<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberQrIdentifier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MemberQrCards
{
    public function card(Member $member, User $owner): ?MemberQrIdentifier
    {
        abort_unless($member->user_id === $owner->id, 403);
        Gate::forUser($owner)->authorize('manageQr', $member);

        $current = $member->qrIdentifiers()->latest('id')->first();

        if ($current !== null) {
            return $current->revoked_at === null ? $current : null;
        }

        return DB::transaction(function () use ($member, $owner): ?MemberQrIdentifier {
            $record = Member::query()->lockForUpdate()->findOrFail($member->id);
            abort_if($record->archived_at !== null, 403);
            $last = $record->qrIdentifiers()->latest('id')->lockForUpdate()->first();

            if ($last !== null) {
                return $last->revoked_at === null ? $last : null;
            }

            return $this->issue($record, $owner);
        }, attempts: 3);
    }

    public function replace(Member $member, User $actor): void
    {
        Gate::forUser($actor)->authorize('manageQr', $member);

        DB::transaction(function () use ($member, $actor): void {
            $record = Member::query()->lockForUpdate()->findOrFail($member->id);
            abort_if($record->archived_at !== null, 403);
            $this->revokeCurrent($record, $actor);
            $this->issue($record, $actor);
        }, attempts: 3);
    }

    public function revoke(Member $member, User $actor): void
    {
        Gate::forUser($actor)->authorize('manageQr', $member);

        DB::transaction(function () use ($member, $actor): void {
            $record = Member::query()->lockForUpdate()->findOrFail($member->id);

            $this->revokeCurrent($record, $actor);
        }, attempts: 3);
    }

    private function revokeCurrent(Member $member, User $actor): void
    {
        $member->qrIdentifiers()->where('active_member_id', $member->id)->update([
            'active_member_id' => null,
            'payload' => null,
            'revoked_at' => now(),
            'revoked_by' => $actor->id,
        ]);
    }

    private function issue(Member $member, User $actor): MemberQrIdentifier
    {
        $payload = MemberQrIdentifier::PREFIX.rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $identifier = new MemberQrIdentifier;
        $identifier->forceFill([
            'active_member_id' => $member->id,
            'digest' => hash('sha256', $payload),
            'payload' => $payload,
            'issued_by' => $actor->id,
        ]);
        $member->qrIdentifiers()->save($identifier);

        return $identifier;
    }
}
