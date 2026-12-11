<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $rate_category_id
 * @property int $price_cents
 * @property-read RateCategory $category
 */
#[Fillable(['rate_category_id', 'price_cents'])]
class OfferingRate extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['price_cents' => 'integer'];
    }

    /** @return BelongsTo<RateCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RateCategory::class, 'rate_category_id');
    }
}
