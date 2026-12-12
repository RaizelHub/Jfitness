<?php

namespace App\Services;

use App\Models\MembershipTerm;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class EntryPolicy
{
    /** @param list<array{offering_id: int, service_type: string, privileges: string, all_day: bool, windows: list<array{days: list<int>, opens: string, closes: string}>}> $rules */
    private function __construct(
        public string $reference,
        public int $repeatSeconds,
        private array $rules,
    ) {}

    public static function configured(): ?self
    {
        $mode = config('entry.mode');
        $repeat = filter_var(config('entry.repeat_seconds'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 86400]]);
        $reference = config('entry.approval_reference');

        if ($repeat === false) {
            return null;
        }

        if ($mode === 'synthetic') {
            $database = DB::connection()->getDatabaseName();
            $isolated = $database === ':memory:' || preg_match('/\Ajfitness_(?:entry|payment)_test_[a-f0-9]{12}(?:\.sqlite)?\z/', basename($database));

            if (! app()->environment('testing') || ! $isolated) {
                return null;
            }

            $reference = 'synthetic-test-only';
        } elseif ($mode !== 'approved' || ! is_string($reference) || trim($reference) === '' || strlen($reference) > 255) {
            return null;
        }

        $settings = config('entry.rules');
        $input = is_string($settings) ? json_decode($settings, true) : $settings;

        if (! is_array($input) || ! array_is_list($input) || $input === []) {
            return null;
        }

        $rules = [];

        foreach ($input as $rule) {
            if (! is_array($rule) || ! is_int($rule['offering_id'] ?? null) || $rule['offering_id'] < 1
                || ! in_array($rule['service_type'] ?? null, ['membership', 'day_pass'], true)
                || ! is_string($rule['privileges'] ?? null) || trim($rule['privileges']) === '') {
                return null;
            }

            $allDay = $rule['all_day'] ?? false;
            $windows = $rule['windows'] ?? [];

            if (! is_bool($allDay) || ! is_array($windows) || ! array_is_list($windows) || $allDay === ($windows !== [])) {
                return null;
            }

            $validatedWindows = [];

            foreach ($windows as $window) {
                if (! is_array($window) || ! is_array($window['days'] ?? null) || ! array_is_list($window['days']) || $window['days'] === []
                    || ! is_string($window['opens'] ?? null) || ! is_string($window['closes'] ?? null)
                    || ! self::validTime($window['opens']) || ! self::validTime($window['closes'], true)
                    || $window['opens'] >= $window['closes']) {
                    return null;
                }

                $days = [];

                foreach ($window['days'] as $day) {
                    if (! is_int($day) || $day < 1 || $day > 7) {
                        return null;
                    }

                    $days[] = $day;
                }

                $validatedWindows[] = ['days' => $days, 'opens' => $window['opens'], 'closes' => $window['closes']];
            }

            $rules[] = [
                'offering_id' => $rule['offering_id'],
                'service_type' => $rule['service_type'],
                'privileges' => $rule['privileges'],
                'all_day' => $allDay,
                'windows' => $validatedWindows,
            ];
        }

        return new self(trim($reference), $repeat, $rules);
    }

    public function allows(MembershipTerm $term, CarbonImmutable $at): bool
    {
        $local = $at->setTimezone('Asia/Manila');
        $day = $local->dayOfWeekIso;
        $time = $local->format('H:i');

        foreach ($this->rules as $rule) {
            if ($rule['offering_id'] === $term->service_offering_id
                && $rule['service_type'] === $term->service_type
                && $rule['privileges'] === ($term->snapshot['offering']['entry_privileges'] ?? null)
                && ($rule['all_day'] || array_any($rule['windows'], fn (array $window) => in_array($day, $window['days'], true)
                    && $time >= $window['opens'] && $time < $window['closes']))) {
                return true;
            }
        }

        return false;
    }

    private static function validTime(string $value, bool $end = false): bool
    {
        return ($end && $value === '24:00') || preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $value);
    }
}
