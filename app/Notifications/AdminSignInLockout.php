<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells an administrator that sign-in to their account was locked after repeated wrong passwords,
 * which usually means someone is guessing it. Sent once per lockout window (LoginHistory::record
 * holds it to one an hour), never for each wrong password, so it cannot turn into spam.
 */
class AdminSignInLockout extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected string $device,
        protected ?string $ip,
        protected string $at,
    ) {}

    public function toArray($notifiable): array
    {
        $from = $this->ip ? ", address {$this->ip}" : '';

        return [
            'title' => 'Sign-in to your administrator account was locked after repeated wrong passwords.',
            'subtitle' => "Latest attempt {$this->at} ({$this->device}{$from}). If this was not you, someone may be guessing your password: check the sign-in history and consider changing it.",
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
