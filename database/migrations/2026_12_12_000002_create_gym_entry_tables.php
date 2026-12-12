<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_qr_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('active_member_id')->nullable()->unique()->constrained('members')->restrictOnDelete();
            $table->char('digest', 64)->unique();
            $table->text('payload')->nullable();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gym_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->enum('method', ['qr', 'member_number']);
            $table->dateTime('checked_in_at');
            $table->date('business_date')->index();
            $table->index(['member_id', 'checked_in_at']);
        });

        Schema::create('entry_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('gym_visit_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->char('fingerprint', 64);
            $table->enum('method', ['qr', 'member_number']);
            $table->enum('decision', ['granted', 'denied', 'duplicate']);
            $table->string('reason', 50);
            $table->string('policy_reference', 255)->nullable();
            $table->dateTime('decided_at');
            $table->unique(['admin_id', 'request_id'], 'entry_attempt_admin_request_unique');
            $table->index(['decision', 'decided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entry_attempts');
        Schema::dropIfExists('gym_visits');
        Schema::dropIfExists('member_qr_identifiers');
    }
};
