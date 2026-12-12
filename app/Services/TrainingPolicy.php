<?php

namespace App\Services;

use App\Support\DisposableDatabase;
use Carbon\CarbonImmutable;

final readonly class TrainingPolicy
{
    private function __construct(
        public string $reference,
        public ?int $cancellationMinutes,
        public bool $recordMissed,
    ) {}

    public static function configured(): ?self
    {
        $mode = config('training.mode');
        $reference = config('training.approval_reference');

        if ($mode === 'synthetic' && DisposableDatabase::configured()) {
            $reference = 'synthetic-test-only';
        } elseif ($mode !== 'approved' || ! is_string($reference) || trim($reference) === '' || strlen($reference) > 255) {
            return null;
        }

        if (config('training.validity_rule') !== 'confirmation_to_expiry_by_session_start') {
            return null;
        }

        $minutes = filter_var(config('training.cancellation_minutes'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 525600]]);

        return new self(trim($reference), $minutes === false ? null : $minutes, config('training.missed_rule') === 'record_only');
    }

    public function canCancel(CarbonImmutable $at, CarbonImmutable $start): bool
    {
        return $this->cancellationMinutes !== null && $at->lt($start) && $at->lte($start->subMinutes($this->cancellationMinutes));
    }
}
