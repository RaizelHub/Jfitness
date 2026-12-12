<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE service_offerings DROP CONSTRAINT service_offerings_type_check, ADD CONSTRAINT service_offerings_type_check CHECK (type IN ('membership', 'day_pass', 'training_package'))");

        Schema::create('training_services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->enum('kind', ['group', 'personal']);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('coach_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('biography')->nullable();
            $table->text('specializations')->nullable();
            $table->text('qualifications')->nullable();
            $table->string('photo_path')->nullable();
            $table->json('availability');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('coach_training_service', function (Blueprint $table) {
            $table->foreignId('coach_profile_id')->constrained('coach_profiles')->restrictOnDelete();
            $table->foreignId('training_service_id')->constrained()->restrictOnDelete();
            $table->primary(['coach_profile_id', 'training_service_id']);
        });

        Schema::create('scheduled_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('training_service_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->integer('capacity');
            $table->bigInteger('fee_cents');
            $table->string('venue', 160);
            $table->text('equipment')->nullable();
            $table->boolean('open')->default(false);
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['coach_profile_id', 'starts_at', 'ends_at'], 'training_coach_schedule');
        });

        Schema::create('prepaid_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_offering_id')->unique()->constrained()->restrictOnDelete();
            $table->integer('credits');
            $table->timestamps();
        });

        Schema::create('prepaid_package_training_service', function (Blueprint $table) {
            $table->foreignId('prepaid_package_id')->constrained()->restrictOnDelete();
            $table->foreignId('training_service_id')->constrained()->restrictOnDelete();
            $table->primary(['prepaid_package_id', 'training_service_id'], 'prepaid_package_service_pk');
        });

        Schema::create('member_prepaid_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('prepaid_package_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_request_id')->unique()->constrained()->restrictOnDelete();
            $table->integer('credits_granted');
            $table->integer('credits_remaining');
            $table->dateTime('starts_at');
            $table->dateTime('expires_at');
            $table->json('snapshot');
            $table->timestamps();
            $table->index(['member_id', 'expires_at']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('membership_term_id')->nullable()->change();
            $table->foreignId('member_prepaid_package_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });

        Schema::create('session_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('scheduled_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('member_prepaid_package_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['reserved', 'attended', 'cancelled', 'missed'])->default('reserved');
            $table->string('policy_reference');
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_policy_reference')->nullable();
            $table->timestamps();
            $table->index(['scheduled_session_id', 'status']);
            $table->index(['member_prepaid_package_id', 'status']);
            $table->index(['member_id', 'created_at']);
        });

        Schema::create('attendance_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->enum('outcome', ['attended', 'missed']);
            $table->dateTime('recorded_at');
            $table->string('policy_reference');
        });

        Schema::create('session_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_outcome_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('member_prepaid_package_id')->constrained()->restrictOnDelete();
            $table->integer('balance_before');
            $table->integer('balance_after');
            $table->dateTime('deducted_at');
            $table->index(['member_prepaid_package_id', 'deducted_at'], 'prepaid_deduction_history');
        });

        DB::statement('ALTER TABLE scheduled_sessions ADD CONSTRAINT scheduled_session_bounds CHECK (ends_at > starts_at AND capacity > 0 AND fee_cents >= 0)');
        DB::statement('ALTER TABLE prepaid_packages ADD CONSTRAINT prepaid_package_positive CHECK (credits > 0)');
        DB::statement('ALTER TABLE member_prepaid_packages ADD CONSTRAINT member_package_balance CHECK (credits_granted > 0 AND credits_remaining BETWEEN 0 AND credits_granted AND expires_at > starts_at)');
        DB::statement('ALTER TABLE receipts ADD CONSTRAINT receipt_single_entitlement CHECK ((membership_term_id IS NULL) <> (member_prepaid_package_id IS NULL))');
        DB::statement('ALTER TABLE session_deductions ADD CONSTRAINT session_deduction_delta CHECK (balance_after >= 0 AND balance_before = balance_after + 1)');
        DB::statement("CREATE UNIQUE INDEX member_session_booking_unique ON session_bookings (member_id, scheduled_session_id) WHERE status <> 'cancelled'");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE receipts DROP CONSTRAINT receipt_single_entitlement');
        Schema::table('receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('membership_term_id')->nullable(false)->change();
            $table->dropConstrainedForeignId('member_prepaid_package_id');
        });

        Schema::dropIfExists('session_deductions');
        Schema::dropIfExists('attendance_outcomes');
        Schema::dropIfExists('session_bookings');
        Schema::dropIfExists('member_prepaid_packages');
        Schema::dropIfExists('prepaid_package_training_service');
        Schema::dropIfExists('prepaid_packages');
        Schema::dropIfExists('scheduled_sessions');
        Schema::dropIfExists('coach_training_service');
        Schema::dropIfExists('coach_profiles');
        Schema::dropIfExists('training_services');

        DB::statement("ALTER TABLE service_offerings DROP CONSTRAINT service_offerings_type_check, ADD CONSTRAINT service_offerings_type_check CHECK (type IN ('membership', 'day_pass'))");
    }
};
