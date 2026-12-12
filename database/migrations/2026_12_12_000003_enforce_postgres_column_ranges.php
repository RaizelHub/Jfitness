<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array RANGES = [
        'contact_verifications' => ['attempts' => 'BETWEEN 0 AND 255'],
        'service_offerings' => ['base_price_cents' => '>= 0', 'duration' => 'BETWEEN 0 AND 65535'],
        'offering_rates' => ['price_cents' => '>= 0'],
        'promotions' => ['discount_value' => '>= 0'],
        'purchase_requests' => ['base_price_cents' => '>= 0', 'total_cents' => '>= 0'],
        'admin_audit_events' => ['subject_id' => '>= 0'],
        'payments' => ['amount_cents' => '>= 0'],
        'receipts' => ['amount_cents' => '>= 0'],
        'jobs' => [
            'attempts' => 'BETWEEN 0 AND 65535',
            'reserved_at' => 'BETWEEN 0 AND 4294967295',
            'available_at' => 'BETWEEN 0 AND 4294967295',
            'created_at' => 'BETWEEN 0 AND 4294967295',
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('service_offerings', function (Blueprint $table) {
            $table->integer('duration')->change();
        });
        Schema::table('jobs', function (Blueprint $table) {
            $table->integer('attempts')->change();
            $table->bigInteger('reserved_at')->nullable()->change();
            $table->bigInteger('available_at')->change();
            $table->bigInteger('created_at')->change();
        });

        foreach (self::RANGES as $table => $columns) {
            foreach ($columns as $column => $test) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$column}_range CHECK ({$column} {$test})");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::RANGES as $table => $columns) {
            foreach (array_keys($columns) as $column) {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_{$column}_range");
            }
        }

        // Retain wider storage so a rollback preserves existing values.
    }
};
