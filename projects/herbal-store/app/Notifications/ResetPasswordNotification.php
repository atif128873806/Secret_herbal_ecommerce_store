<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    use Queueable;

    /**
     * Build the branded password reset email.
     */
    public function toMail($notifiable): MailMessage
    {
        $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset your Secret Herbals password')
            ->greeting('Reset your password')
            ->line('We received a request to reset the password for your Secret Herbals account.')
            ->action('Choose a new password', $this->resetUrl($notifiable))
            ->line("This secure link expires in {$expire} minutes and can be used once.")
            ->line('If you did not request a password reset, you can safely ignore this email — your password will not change.')
            ->salutation("— Secret Herbals");
    }
}
