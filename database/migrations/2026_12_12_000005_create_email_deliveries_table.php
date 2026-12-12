<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 64)->unique();
            $table->string('template', 32);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->json('context')->nullable();
            $table->text('reset_token')->nullable();
            $table->enum('status', ['queued', 'accepted', 'delivered', 'failed'])->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->uuid('provider_id')->nullable()->unique();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('failed_at')->nullable();
            $table->string('failure', 255)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_deliveries');
    }
};
