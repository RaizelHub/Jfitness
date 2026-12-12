<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $service_offering_id
 * @property int $credits
 * @property-read ServiceOffering $offering
 * @property-read Collection<int, TrainingService> $services
 */
#[Fillable(['service_offering_id', 'credits'])]
class PrepaidPackage extends Model
{
    /** @return BelongsTo<ServiceOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ServiceOffering::class, 'service_offering_id');
    }

    /** @return BelongsToMany<TrainingService, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(TrainingService::class, 'prepaid_package_training_service');
    }
}
