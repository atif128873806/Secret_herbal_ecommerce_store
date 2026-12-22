<?php

namespace App\Console\Commands;

use App\Support\LoginLockout;
use Illuminate\Console\Command;

class ClearAdminLockout extends Command
{
    protected $signature = 'admin:clear-lockout {email}';

    protected $description = 'Lift the failed sign-in lockout for an admin email';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        LoginLockout::clear(LoginLockout::ADMIN, $email);
        LoginLockout::clear(LoginLockout::TWO_FACTOR, $email);

        $this->info('Admin sign-in lockout cleared.');

        return self::SUCCESS;
    }
}
