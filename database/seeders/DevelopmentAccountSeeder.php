<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DevelopmentAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Development accounts can only be seeded in the local environment.');
        }

        DB::transaction(function () {
            $this->createAccount(UserRole::Admin, 'Demo Admin', config('development.admin_password'));
            $this->createAccount(UserRole::Member, 'Demo Member', config('development.member_password'));
        });
    }

    private function createAccount(UserRole $role, string $name, ?string $password): void
    {
        if ($password === null || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Set both development passwords to 12–72 bytes before seeding.');
        }

        $email = $role->value.'@jfitness.test';
        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            if ($existing->role !== $role || ! $existing->hasVerifiedEmail()) {
                throw new RuntimeException('A demo address is already registered. Existing accounts are protected.');
            }

            return;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->forceFill(['email_verified_at' => now()])->save();
    }
}
