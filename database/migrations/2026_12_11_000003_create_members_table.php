<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number', 24)->unique();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        DB::table('users')->where('role', 'member')->select('id', 'created_at')
            ->chunkById(500, function (Collection $accounts): void {
                $rows = $accounts->map(fn ($user) => [
                    'user_id' => $user->id,
                    'number' => 'JF-'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
                    'created_at' => $user->created_at ?? now(),
                    'updated_at' => now(),
                ]);

                DB::table('members')->insert($rows->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
