<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('rate_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('promotion_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('purpose', ['purchase', 'renewal']);
            $table->enum('status', ['pending_payment'])->default('pending_payment');
            $table->unsignedBigInteger('base_price_cents');
            $table->unsignedBigInteger('total_cents');
            $table->json('snapshot');
            $table->timestamps();
            $table->index(['member_id', 'service_offering_id', 'status']);
        });

        Schema::create('membership_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('expires_at');
            $table->json('snapshot');
            $table->timestamps();
            $table->index(['member_id', 'starts_at', 'expires_at']);
        });

        Schema::create('admin_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('subject_type', 100);
            $table->unsignedBigInteger('subject_id');
            $table->string('action', 80);
            $table->json('details')->nullable();
            $table->timestamp('created_at');
            $table->index(['subject_type', 'subject_id', 'created_at'], 'admin_events_subject_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_events');
        Schema::dropIfExists('membership_terms');
        Schema::dropIfExists('purchase_requests');
    }
};
