<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property bool $active
 * @property bool $requires_identification
 */
#[Fillable(['name', 'description', 'requires_identification', 'active'])]
class RateCategory extends Model
{
    protected function casts(): array
    {
        return ['requires_identification' => 'boolean', 'active' => 'boolean'];
    }
}
