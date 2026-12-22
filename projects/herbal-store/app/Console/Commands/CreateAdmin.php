<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\EmailAddress;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {password? : Omit to be prompted (keeps it out of shell history)} {--name=Store Admin} {--update : Update an existing user instead of failing}';

    protected $description = 'Create the single store admin account (or update an existing one with --update)';

    public function handle(): int
    {
        $email = EmailAddress::normalize($this->argument('email'));
        $password = $this->argument('password');

        if ($password === null) {
            $password = $this->secret('Password (at least 12 characters)');

            if ($password !== $this->secret('Confirm password')) {
                $this->error('The passwords do not match.');

                return self::FAILURE;
            }
        } else {
            $this->warn('A password given on the command line can be saved in shell history. Omit it to be prompted instead.');
        }

        if (! is_string($password) || mb_strlen($password) < 12) {
            $this->error('Provide a password of at least 12 characters.');

            return self::FAILURE;
        }

        $existing = User::query()->where(EmailAddress::matches($email))->first();
        if ($existing && ! $this->option('update')) {
            $this->error('A user with this email already exists. Use --update to make it the admin and reset the password.');

            return self::FAILURE;
        }

        $user = $existing ?: (new User)->forceFill(['email' => $email]);
        $user->forceFill([
            'name' => $existing?->name ?: (string) $this->option('name'),
            'password' => $password,
            'remember_token' => Str::random(60),
            'is_admin' => true,
        ])->save();

        User::query()->whereKeyNot($user->id)->where('is_admin', true)->update(['is_admin' => false]);

        if ($existing) {
            AuditLog::record('admin.password_changed', $user);
        }

        $this->info($existing ? 'Admin account updated.' : 'Admin account created.');

        return self::SUCCESS;
    }
}
