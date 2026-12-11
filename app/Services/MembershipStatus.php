<?php

namespace App\Services;

use App\Models\Member;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

class MembershipStatus
{
    public const VALUES = ['none', 'upcoming', 'active', 'expired'];

    /** @param Builder<Member> $members
     * @return Builder<Member>
     */
    public static function query(Builder $members, DateTimeInterface $at, ?string $status = null): Builder
    {
        $active = fn (Builder $terms) => $terms->where('starts_at', '<=', $at)->where('expires_at', '>', $at);
        $upcoming = fn (Builder $terms) => $terms->where('starts_at', '>', $at);
        $expired = fn (Builder $terms) => $terms->where('expires_at', '<=', $at);

        match ($status) {
            'active' => $members->whereHas('terms', $active),
            'upcoming' => $members->whereDoesntHave('terms', $active)->whereHas('terms', $upcoming),
            'expired' => $members->whereDoesntHave('terms', $active)->whereDoesntHave('terms', $upcoming)->whereHas('terms', $expired),
            'none' => $members->doesntHave('terms'),
            default => null,
        };

        return $members->withExists(['terms as has_active_term' => $active, 'terms as has_upcoming_term' => $upcoming, 'terms']);
    }

    public static function fromFlags(Member $member): string
    {
        return match (true) {
            (bool) $member->getAttribute('has_active_term') => 'active',
            (bool) $member->getAttribute('has_upcoming_term') => 'upcoming',
            (bool) $member->getAttribute('terms_exists') => 'expired',
            default => 'none',
        };
    }

    public static function for(Member $member): string
    {
        return self::fromFlags(self::query(Member::query()->whereKey($member->id), now())->firstOrFail());
    }
}
