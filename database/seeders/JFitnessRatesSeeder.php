<?php

namespace Database\Seeders;

use App\Models\ServiceOffering;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class JFitnessRatesSeeder extends Seeder
{
    /**
     * Official JFitness Gym rates (amounts in PHP centavos).
     *
     * @return list<array{
     *     type: 'membership'|'day_pass',
     *     name: string,
     *     base_price_cents: int,
     *     duration: int,
     *     duration_unit: 'hours'|'days'|'weeks'|'months',
     *     description: string,
     *     entry_privileges: string,
     * }>
     */
    public static function officialRates(): array
    {
        return [
            [
                'type' => 'membership',
                'name' => 'Yearly Membership',
                'base_price_cents' => 20000,
                'duration' => 12,
                'duration_unit' => 'months',
                'description' => 'Official yearly membership fee. Does not assume gym access without an active plan or session pass.',
                'entry_privileges' => 'Membership registration only; gym access requires an active monthly plan or day pass unless confirmed by administrator.',
            ],
            [
                'type' => 'membership',
                'name' => 'Monthly',
                'base_price_cents' => 50000,
                'duration' => 1,
                'duration_unit' => 'months',
                'description' => 'Official monthly membership plan.',
                'entry_privileges' => 'Gym access during posted operating hours.',
            ],
            [
                'type' => 'membership',
                'name' => 'Non-Member (1st & 2nd Payment)',
                'base_price_cents' => 60000,
                'duration' => 1,
                'duration_unit' => 'months',
                'description' => 'Pending administrator confirmation of eligibility and billing rules for Non-Member 1st & 2nd payment.',
                'entry_privileges' => 'Gym access subject to administrator-confirmed Non-Member billing rules.',
            ],
            [
                'type' => 'day_pass',
                'name' => 'Regular Session',
                'base_price_cents' => 6000,
                'duration' => 1,
                'duration_unit' => 'days',
                'description' => 'Official regular single-session rate.',
                'entry_privileges' => 'Single-day gym session access.',
            ],
            [
                'type' => 'day_pass',
                'name' => 'College',
                'base_price_cents' => 5000,
                'duration' => 1,
                'duration_unit' => 'days',
                'description' => 'Pending administrator confirmation of College student eligibility and ID verification rules.',
                'entry_privileges' => 'Single-day gym session access subject to College rate eligibility.',
            ],
            [
                'type' => 'day_pass',
                'name' => 'High School',
                'base_price_cents' => 4000,
                'duration' => 1,
                'duration_unit' => 'days',
                'description' => 'Pending administrator confirmation of High School student eligibility and ID verification rules.',
                'entry_privileges' => 'Single-day gym session access subject to High School rate eligibility.',
            ],
        ];
    }

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::officialRates() as $rate) {
                $existing = ServiceOffering::query()
                    ->where('type', $rate['type'])
                    ->where('name', $rate['name'])
                    ->first();

                if ($existing !== null) {
                    if ($existing->base_price_cents !== $rate['base_price_cents']) {
                        throw new RuntimeException(sprintf(
                            'Conflicting price for "%s" (%s): existing %d cents vs official %d cents.',
                            $rate['name'],
                            $rate['type'],
                            $existing->base_price_cents,
                            $rate['base_price_cents'],
                        ));
                    }

                    continue;
                }

                ServiceOffering::query()->create([
                    ...$rate,
                    'published' => true,
                ]);
            }
        });
    }
}
