<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $total_cents
 * @property array<string, mixed> $snapshot
 */
class PurchaseRequest extends Model
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'base_price_cents' => 'integer', 'total_cents' => 'integer'];
    }
}
