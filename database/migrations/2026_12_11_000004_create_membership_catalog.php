<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_offerings', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['membership', 'day_pass']);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('base_price_cents');
            $table->unsignedSmallInteger('duration');
            $table->enum('duration_unit', ['hours', 'days', 'weeks', 'months']);
            $table->text('benefits')->nullable();
            $table->text('entry_privileges');
            $table->date('available_from')->nullable();
            $table->date('available_until')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'published', 'archived_at']);
        });

        Schema::create('rate_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('requires_identification')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('offering_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('rate_category_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('price_cents');
            $table->unique(['service_offering_id', 'rate_category_id']);
        });

        Schema::create('member_rate_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('rate_category_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->boolean('identification_checked')->default(false);
            $table->timestamps();
            $table->unique(['member_id', 'rate_category_id'], 'member_category_verification_unique');
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->enum('discount_type', ['fixed', 'percentage']);
            $table->unsignedBigInteger('discount_value');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('active')->default(false);
            $table->foreignId('rate_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['active', 'starts_on', 'ends_on']);
        });

        Schema::create('promotion_offerings', function (Blueprint $table) {
            $table->foreignId('promotion_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_offering_id')->constrained()->restrictOnDelete();
            $table->primary(['promotion_id', 'service_offering_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_offerings');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('member_rate_verifications');
        Schema::dropIfExists('offering_rates');
        Schema::dropIfExists('rate_categories');
        Schema::dropIfExists('service_offerings');
    }
};
