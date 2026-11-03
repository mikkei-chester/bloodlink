<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The password reset email, in BloodLink's words. Unlike the other notifications it is email only (no
 * bell entry: the person cannot sign in) and is sent straight away rather than queued, so the link
 * arrives even when no queue worker is running. PasswordResetLinkController catches a sending failure,
 * so the page answers the same either way.
 */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Reset your BloodLink password')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Someone asked to reset the password for your BloodLink account. Choose a new one with the button below.')
            ->action('Choose a new password', $this->resetUrl($notifiable))
            ->line("The link works for {$minutes} minutes and only once.")
            ->line('If you did not ask for this, ignore this email. Your password stays the same.');
    }
}
