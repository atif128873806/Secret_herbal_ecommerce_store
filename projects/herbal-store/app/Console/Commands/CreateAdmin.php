<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {password?} {--name=Store Admin} {--update : Update an existing user instead of failing}';

    protected $description = 'Create the single store admin account (or update an existing one with --update)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = $this->argument('password');
        if (! is_string($password) || strlen($password) < 8) {
            $this->error('Provide a password of at least 8 characters.');

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();
        if ($existing && ! $this->option('update')) {
            $this->error('A user with this email already exists. Use --update to make it the admin and reset the password.');

            return self::FAILURE;
        }

        $user = $existing ?: new User;
        $user->forceFill([
            'name' => $existing?->name ?: (string) $this->option('name'),
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
        ])->save();

        User::query()->whereKeyNot($user->id)->where('is_admin', true)->update(['is_admin' => false]);

        $this->info($existing ? 'Admin account updated.' : 'Admin account created.');

        return self::SUCCESS;
    }
}
