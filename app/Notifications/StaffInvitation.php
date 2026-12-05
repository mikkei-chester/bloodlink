<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells someone they were added to an organization's staff, with a link to choose their password. Like
 * the password reset it is email only (they cannot sign in yet, so a bell entry would never be seen) and
 * sent straight away. The link is a password reset token; once it lapses they use "Forgot password".
 * `welcome=1` only changes the page's wording to "Choose your password" (they never had one).
 */
class StaffInvitation extends Notification
{
    public function __construct(
        protected Organization $organization,
        protected User $addedBy,
        protected string $token,
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject("You were added to {$this->organization->org_name} on BloodLink")
            ->greeting('Hello '.$notifiable->name.',')
            ->line("{$this->addedBy->name} added you to the staff of {$this->organization->org_name} on BloodLink, where it manages blood requests, stock and donation drives.")
            ->line('Choose a password to sign in. Use the Organization tab on the sign-in page.')
            ->action('Choose your password', route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset(), 'welcome' => 1]))
            ->line("The button works for {$minutes} minutes. After that, use \"Forgot password\" on the sign-in page with this email address.")
            ->line('Not expecting this? You can ignore it; nobody can sign in as you without choosing a password.');
    }
}
