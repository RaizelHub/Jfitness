<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateGymAdmin extends Command
{
    protected $signature = 'jfitness:create-admin {email : Email address for a new account}';

    protected $description = 'Provision a new Gym Admin interactively from the authorized server console';

    public function handle(): int
    {
        $profile = Validator::make([
            'email' => Str::lower(trim((string) $this->argument('email'))),
            'name' => $this->ask('Admin name'),
        ], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($profile->fails()) {
            $this->error($profile->errors()->first());

            return self::FAILURE;
        }

        $password = Validator::make([
            'password' => $this->secret('Password', false),
            'password_confirmation' => $this->secret('Confirm password', false),
        ], [
            'password' => ['required', 'confirmed', 'max:72', Password::min(12)->letters()->numbers()->mixedCase()->symbols()],
        ]);

        if ($password->fails()) {
            $this->error($password->errors()->first());

            return self::FAILURE;
        }

        $admin = new User([...$profile->validated(), ...$password->validated()]);
        $admin->role = UserRole::Admin;
        $admin->save();

        $this->info('Gym Admin created. Sign in and request a code to verify the email address.');

        return self::SUCCESS;
    }
}
