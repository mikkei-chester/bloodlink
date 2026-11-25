<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The "confirm your email" message, in BloodLink's words. Like the password reset it is email only and
 * sent straight away, not queued. User::sendEmailVerificationNotification catches a sending failure, so
 * signing up still works and the person can ask for another link from the banner.
 */
class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.verification.expire', 60);
        $lasts = $minutes % 60 === 0
            ? trans_choice('{1} 1 hour|[2,*] :count hours', intdiv($minutes, 60))
            : "{$minutes} minutes";

        $until = $notifiable->isOrganizationAccount()
            ? 'Until you do, BloodLink sends you no other emails and cannot approve your organization.'
            : 'Until you do, BloodLink sends you no other emails, and you cannot post a blood request, offer to help, sign up for a drive or submit a donor card.';

        return (new MailMessage)
            ->subject('Confirm your email for BloodLink')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Please confirm that this is your email address. '.$until)
            ->action('Confirm my email', $this->verificationUrl($notifiable))
            ->line("The link works for {$lasts}; if you are asked to sign in, use this account. You can ask for a new one after signing in.")
            ->line('If you did not create a BloodLink account, ignore this email.');
    }
}
