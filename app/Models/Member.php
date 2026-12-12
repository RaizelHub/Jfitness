<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $number
 * @property CarbonImmutable|null $archived_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'number'])]
class Member extends Model
{
    protected function casts(): array
    {
        return ['archived_at' => 'immutable_datetime'];
    }

    public static function provision(User $user): self
    {
        return self::query()->firstOrCreate(['user_id' => $user->id], [
            'number' => 'JF-'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<MembershipTerm, $this> */
    public function terms(): HasMany
    {
        return $this->entitlements()->where('service_type', 'membership');
    }

    /** @return HasMany<MembershipTerm, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(MembershipTerm::class);
    }

    /** @return HasMany<MemberRateVerification, $this> */
    public function verifications(): HasMany
    {
        return $this->hasMany(MemberRateVerification::class);
    }

    /** @return HasMany<PurchaseRequest, $this> */
    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    /** @return HasMany<MemberQrIdentifier, $this> */
    public function qrIdentifiers(): HasMany
    {
        return $this->hasMany(MemberQrIdentifier::class);
    }

    /** @return HasMany<GymVisit, $this> */
    public function gymVisits(): HasMany
    {
        return $this->hasMany(GymVisit::class);
    }

    /** @return HasMany<MemberPrepaidPackage, $this> */
    public function prepaidPackages(): HasMany
    {
        return $this->hasMany(MemberPrepaidPackage::class);
    }
}
