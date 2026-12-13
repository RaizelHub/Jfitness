<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Default JFitness payment channels (idempotent by unique channel).
     *
     * @return list<array{
     *     channel: 'cash'|'gcash'|'maya'|'bank_transfer',
     *     name: string,
     *     instructions: string,
     *     active: bool,
     *     requires_reference: bool,
     *     requires_evidence: bool,
     *     unique_reference: bool,
     * }>
     */
    public static function defaultMethods(): array
    {
        return [
            [
                'channel' => 'cash',
                'name' => 'Front-desk cash',
                'instructions' => 'Pay in cash at the JFitness Gym front desk and wait for staff confirmation.',
                'active' => true,
                'requires_reference' => false,
                'requires_evidence' => false,
                'unique_reference' => false,
            ],
            [
                'channel' => 'gcash',
                'name' => 'GCash',
                'instructions' => 'Send payment to the gym-approved GCash account (details to be confirmed by administrator) and upload your receipt screenshot with reference number.',
                'active' => true,
                'requires_reference' => true,
                'requires_evidence' => true,
                'unique_reference' => true,
            ],
        ];
    }

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::defaultMethods() as $method) {
                PaymentMethod::query()->firstOrCreate(
                    ['channel' => $method['channel']],
                    $method,
                );
            }
        });
    }
}
