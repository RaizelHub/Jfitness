<?php

namespace App\Services;

use App\Models\CoachProfile;
use App\Models\ScheduledSession;
use App\Models\TrainingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrainingSchedule
{
    /** @param array<string, mixed> $input */
    public function save(?ScheduledSession $session, array $input): ScheduledSession
    {
        $starts = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', (string) $input['local_start'], 'Asia/Manila')?->utc();
        if ($starts === null) {
            throw ValidationException::withMessages(['local_start' => 'Choose a valid Manila date and time.']);
        }
        $ends = $starts->addMinutes((int) $input['duration']);
        $coachId = (int) $input['coach_profile_id'];

        return DB::transaction(function () use ($session, $input, $starts, $ends, $coachId): ScheduledSession {
            $coaches = CoachProfile::query()->whereIn('id', [$coachId, $session->coach_profile_id ?? $coachId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $coach = $coaches->get($coachId);
            $record = $session === null ? new ScheduledSession : ScheduledSession::query()->lockForUpdate()->findOrFail($session->id);
            $service = TrainingService::query()->findOrFail((int) $input['training_service_id']);

            if ($session !== null && ($session->coach_profile_id !== $record->coach_profile_id || ! $this->editable($record))) {
                throw ValidationException::withMessages(['local_start' => 'Only upcoming sessions with no reservation history can be rescheduled.']);
            }

            if ($coach === null || ! $coach->active || ! $service->active || ! $coach->services()->whereKey($service->id)->exists()) {
                throw ValidationException::withMessages(['coach_profile_id' => 'Select an active coach assigned to this active training service.']);
            }

            if ($starts->lte(now()) || ! self::covers($coach->availability, $starts, $ends)) {
                throw ValidationException::withMessages(['local_start' => 'Schedule a future session inside the coach’s Manila availability.']);
            }

            if ($service->kind === 'personal' && (int) $input['capacity'] !== 1) {
                throw ValidationException::withMessages(['capacity' => 'Individual training requires exactly one slot.']);
            }

            if (ScheduledSession::query()->where('coach_profile_id', $coachId)->whereNull('cancelled_at')
                ->when($record->exists, fn (Builder $query) => $query->whereKeyNot($record->id))
                ->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->exists()) {
                throw ValidationException::withMessages(['local_start' => 'This time conflicts with another session for the coach.']);
            }

            $record->fill([
                'coach_profile_id' => $coachId,
                'training_service_id' => $service->id,
                'title' => $input['title'],
                'starts_at' => $starts,
                'ends_at' => $ends,
                'capacity' => $input['capacity'],
                'fee_cents' => CatalogMoney::minorUnits((string) $input['fee']),
                'venue' => $input['venue'],
                'equipment' => $input['equipment'] ?? null,
                'open' => $input['open'],
            ])->save();

            return $record;
        }, attempts: 3);
    }

    public function editable(ScheduledSession $session): bool
    {
        return $session->cancelled_at === null && $session->starts_at->gt(now()) && ! $session->bookings()->exists();
    }

    public function changeAvailability(ScheduledSession $session, string $action): void
    {
        DB::transaction(function () use ($session, $action): void {
            CoachProfile::query()->lockForUpdate()->findOrFail($session->coach_profile_id);
            $record = ScheduledSession::query()->lockForUpdate()->findOrFail($session->id);
            if ($record->coach_profile_id !== $session->coach_profile_id || $record->cancelled_at !== null || $record->starts_at->lte(now())) {
                throw ValidationException::withMessages(['action' => 'Only an upcoming session can change availability.']);
            }

            if ($action === 'cancel') {
                if (! $this->editable($record)) {
                    throw ValidationException::withMessages(['action' => 'This session has booking history. Close reservations to preserve the records.']);
                }
                $record->cancelled_at = now();
            }

            if ($action === 'open' && (! $record->coach->active || ! $record->service->active
                || ! $record->coach->services()->whereKey($record->training_service_id)->exists()
                || ! self::covers($record->coach->availability, $record->starts_at, $record->ends_at))) {
                throw ValidationException::withMessages(['action' => 'Confirm the assigned coach, service and availability before opening reservations.']);
            }

            $record->open = $action === 'open';
            $record->save();
        }, attempts: 3);
    }

    /** @param list<array{day: int, opens: string, closes: string}> $windows */
    public static function covers(array $windows, CarbonImmutable $starts, CarbonImmutable $ends): bool
    {
        $cursor = $starts->setTimezone('Asia/Manila');
        $end = $ends->setTimezone('Asia/Manila');
        while ($cursor->lt($end)) {
            $date = $cursor->startOfDay();
            $time = $cursor->format('H:i');
            $until = $time;

            foreach ($windows as $window) {
                if ($window['day'] === $cursor->dayOfWeekIso && $window['opens'] <= $time && $window['closes'] > $until) {
                    $until = $window['closes'];
                }
            }

            if ($until <= $time) {
                return false;
            }

            [$hour, $minute] = array_map('intval', explode(':', $until));
            $cursor = $date->addHours($hour)->addMinutes($minute);
        }

        return true;
    }
}
