<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells an administrator that their account was just signed in to from a device it had not been
 * used from before ("Chrome on Windows" is the label LoginHistory keeps, never the full user agent).
 * If the real administrator did not do it, the password is in someone else's hands, so the message
 * says what to do. Sent only for administrator accounts.
 */
class AdminNewDeviceSignIn extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected string $device,
        protected ?string $ip,
        protected string $at,
    ) {}

    public function toArray($notifiable): array
    {
        $from = $this->ip ? " (address {$this->ip})" : '';

        return [
            'title' => "New sign-in to your administrator account from {$this->device}.",
            'subtitle' => "{$this->at}{$from}. If this was not you, change your password now and check the sign-in history.",
            'sign_ins' => true,
            'icon' => 'shield',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('admin.sign-ins.index');
    }

    protected function mailAction(): string
    {
        return 'See the sign-in history';
    }
}
