<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $name
 * @property bool $active
 * @property string|null $photo_path
 * @property list<array{day: int, opens: string, closes: string}> $availability
 * @property-read Collection<int, TrainingService> $services
 */
#[Fillable(['name', 'biography', 'specializations', 'qualifications', 'photo_path', 'availability', 'active'])]
#[Hidden(['photo_path'])]
class CoachProfile extends Model
{
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'availability' => 'array',
        ];
    }

    /** @return BelongsToMany<TrainingService, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(TrainingService::class, 'coach_training_service');
    }
}
