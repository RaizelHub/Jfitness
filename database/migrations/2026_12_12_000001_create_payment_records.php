<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE purchase_requests DROP CONSTRAINT purchase_requests_status_check, ADD CONSTRAINT purchase_requests_status_check CHECK (status IN ('pending_payment', 'paid'))");
        } else {
            Schema::table('purchase_requests', function (Blueprint $table) {
                $table->enum('status', ['pending_payment', 'paid'])->default('pending_payment')->change();
            });
        }

        Schema::table('membership_terms', function (Blueprint $table) {
            $table->enum('service_type', ['membership', 'day_pass'])->default('membership');
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->enum('channel', ['cash', 'gcash', 'maya', 'bank_transfer'])->unique();
            $table->string('name', 100);
            $table->text('instructions')->nullable();
            $table->boolean('active')->default(false);
            $table->boolean('requires_reference')->default(false);
            $table->boolean('requires_evidence')->default(false);
            $table->boolean('unique_reference')->default(false);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['pending', 'confirmed', 'rejected'])->default('pending');
            $table->unsignedBigInteger('amount_cents');
            $table->string('reference', 100)->nullable();
            $table->char('reference_key', 64)->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_mime', 60)->nullable();
            $table->json('method_snapshot');
            $table->dateTime('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->unique(['payment_method_id', 'reference_key'], 'payment_reference_unique');
            $table->index(['status', 'created_at']);
            $table->index(['purchase_request_id', 'status']);
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('purchase_request_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('membership_term_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number', 32)->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->date('business_date')->index();
            $table->dateTime('confirmed_at');
            $table->json('snapshot');
            $table->timestamps();
        });

        Schema::create('payment_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['pending', 'confirmed', 'rejected']);
            $table->text('reason')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_history');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_methods');

        Schema::table('membership_terms', function (Blueprint $table) {
            $table->dropColumn('service_type');
        });

        // Keep the widened purchase status domain so existing paid state is preserved.
    }
};
