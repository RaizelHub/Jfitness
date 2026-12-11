<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $channel
 * @property string $name
 * @property bool $active
 * @property bool $requires_reference
 * @property bool $requires_evidence
 * @property bool $unique_reference
 */
#[Fillable(['channel', 'name', 'instructions', 'active', 'requires_reference', 'requires_evidence', 'unique_reference'])]
class PaymentMethod extends Model
{
    public const CHANNELS = [
        'cash' => 'Cash',
        'gcash' => 'GCash',
        'maya' => 'Maya',
        'bank_transfer' => 'Bank transfer',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'requires_reference' => 'boolean',
            'requires_evidence' => 'boolean',
            'unique_reference' => 'boolean',
        ];
    }
}
