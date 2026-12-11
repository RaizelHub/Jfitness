<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $type
 * @property string $name
 * @property int $base_price_cents
 * @property bool $published
 * @property CarbonImmutable|null $archived_at
 */
#[Fillable(['type', 'name', 'description', 'base_price_cents', 'duration', 'duration_unit', 'benefits', 'entry_privileges', 'available_from', 'available_until', 'published'])]
class ServiceOffering extends Model
{
    protected function casts(): array
    {
        return [
            'base_price_cents' => 'integer',
            'published' => 'boolean',
            'archived_at' => 'immutable_datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeAvailable(Builder $query, string $date): void
    {
        $query->where('published', true)->whereNull('archived_at')
            ->where(fn (Builder $dateRange) => $dateRange->whereNull('available_from')->orWhere('available_from', '<=', $date))
            ->where(fn (Builder $dateRange) => $dateRange->whereNull('available_until')->orWhere('available_until', '>=', $date));
    }

    /** @return HasMany<OfferingRate, $this> */
    public function rates(): HasMany
    {
        return $this->hasMany(OfferingRate::class);
    }

    /** @return BelongsToMany<Promotion, $this> */
    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_offerings');
    }
}
