<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\EmailAddress;
use App\Support\TwoFactor;
use Illuminate\Console\Command;

class DisableAdminTwoFactor extends Command
{
    protected $signature = 'admin:disable-two-factor {email}';

    protected $description = 'Turn off two-factor authentication for an admin who lost their device';

    public function handle(TwoFactor $twoFactor): int
    {
        $user = User::query()
            ->where(EmailAddress::matches((string) $this->argument('email')))
            ->where('is_admin', true)
            ->first();

        if (! $user) {
            $this->error('No admin account has that email.');

            return self::FAILURE;
        }

        $twoFactor->disable($user);
        AuditLog::record('admin.two_factor_disabled', $user);

        $this->info('Two-factor authentication disabled. Change the password if the device was stolen.');

        return self::SUCCESS;
    }
}
