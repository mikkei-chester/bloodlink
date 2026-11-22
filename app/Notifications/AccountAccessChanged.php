<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a person that an administrator suspended or reinstated their account, or their organization.
 *
 * Email only and sent straight away (not queued), like the password reset: a suspended person cannot
 * sign in to see a bell entry, so the email is the only way they hear why. It goes only to an address
 * its owner confirmed. The reason is the one the administrator wrote; it is shown to them, never to
 * anyone else.
 */
class AccountAccessChanged extends Notification
{
    /**
     * @param  'suspended'|'reinstated'  $kind
     * @param  string|null  $organizationName  set when the whole organization was suspended or reinstated
     */
    public function __construct(
        protected string $kind,
        protected ?string $organizationName = null,
        protected ?string $reason = null,
    ) {}

    public function via($notifiable): array
    {
        $confirmed = ! method_exists($notifiable, 'hasVerifiedEmail') || $notifiable->hasVerifiedEmail();

        return filled($notifiable->email) && $confirmed ? ['mail'] : [];
    }

    public function toMail($notifiable): MailMessage
    {
        $subject = $this->organizationName ?? 'your account';
        $mail = (new MailMessage)->greeting('Hello '.$notifiable->name.',');

        if ($this->kind === 'suspended') {
            $mail->subject($this->organizationName ? "{$this->organizationName} was suspended on BloodLink" : 'Your BloodLink account was suspended')
                ->line($this->organizationName
                    ? "An administrator suspended {$this->organizationName}. Its portal is closed, it no longer appears to donors or people requesting blood, and nobody on its team can use it for now."
                    : 'An administrator suspended your BloodLink account. You can no longer sign in for now.');

            if (filled($this->reason)) {
                $mail->line('Reason given: '.$this->reason);
            }

            return $mail
                ->line('Nothing has been deleted. If you think this is a mistake, please contact a BloodLink administrator.');
        }

        return $mail
            ->subject($this->organizationName ? "{$this->organizationName} was reinstated on BloodLink" : 'Your BloodLink account was reinstated')
            ->line($this->organizationName
                ? "An administrator reinstated {$this->organizationName}. Its portal is open again and everything is as you left it."
                : "An administrator reinstated {$subject}. You can sign in again, and everything is as you left it.")
            ->action('Sign in to BloodLink', route('login'));
    }
}
