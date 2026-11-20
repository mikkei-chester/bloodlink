<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sends a notification to the dashboard bell and, unless the person turned it off under Account
 * Settings, by email too. The email repeats the bell's title and subtitle and links to the page it is
 * about. The bell entry is written straight away; the email waits for the queue worker
 * (`composer dev` runs one), so a slow mail server never holds up a page.
 *
 * A notification using this trait implements ShouldQueue and may override mailUrl() and mailAction().
 */
trait AlsoSentByEmail
{
    use Queueable;

    public function via($notifiable): array
    {
        // Only to an address its owner has confirmed: someone who signed up with another person's
        // email must not make BloodLink write to that person. The bell entry is written either way.
        $confirmed = ! method_exists($notifiable, 'hasVerifiedEmail') || $notifiable->hasVerifiedEmail();

        return ($notifiable->email_notifications ?? true) && filled($notifiable->email) && $confirmed
            ? ['database', 'mail']
            : ['database'];
    }

    /**
     * The bell entry is never queued.
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toMail($notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        $mail = (new MailMessage)
            ->subject($data['title'])
            ->greeting('Hello '.$notifiable->name.',')
            ->line($data['title']);

        if (filled($data['subtitle'] ?? null)) {
            $mail->line($data['subtitle']);
        }

        if ($url = $this->mailUrl($notifiable)) {
            $mail->action($this->mailAction(), $url);
        }

        return $mail->line('You can turn these emails off under Account Settings in BloodLink.');
    }

    /**
     * The page the email's button opens.
     */
    protected function mailUrl($notifiable): ?string
    {
        return route('dashboard');
    }

    protected function mailAction(): string
    {
        return 'Open BloodLink';
    }
}
