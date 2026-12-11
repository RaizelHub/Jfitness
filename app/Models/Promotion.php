<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $discount_type
 * @property int $discount_value
 * @property int|null $rate_category_id
 * @property-read RateCategory|null $category
 */
#[Fillable(['name', 'description', 'discount_type', 'discount_value', 'starts_on', 'ends_on', 'active', 'rate_category_id'])]
class Promotion extends Model
{
    protected function casts(): array
    {
        return ['discount_value' => 'integer', 'active' => 'boolean'];
    }

    /** @param Builder<self> $query */
    public function scopeAvailable(Builder $query, string $date): void
    {
        $query->where('active', true)->where('starts_on', '<=', $date)->where('ends_on', '>=', $date);
    }

    /** @return BelongsToMany<ServiceOffering, $this> */
    public function offerings(): BelongsToMany
    {
        return $this->belongsToMany(ServiceOffering::class, 'promotion_offerings');
    }

    /** @return BelongsTo<RateCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RateCategory::class, 'rate_category_id');
    }
}
