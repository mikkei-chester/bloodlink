<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notify;

/**
 * Tells administrators that something new is waiting for their review: an organization's application
 * (new or sent again after a rejection) or a member's donor card. Without it an administrator only finds
 * out by opening the dashboard, and an application can wait for days unnoticed.
 *
 * A donor card waiting for review stops nothing (the donor is still alerted, can offer help and sign up
 * for drives, and the card is approved at their first recorded donation); an organization cannot work
 * until it is approved, so that one matters more.
 */
class ReviewWaiting extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    /** Which review page it belongs to: 'organizations' or 'donors'. */
    public function __construct(
        protected string $review,
        protected string $title,
        protected string $subtitle,
    ) {}

    /** Tell every administrator. */
    public static function toAdmins(string $review, string $title, string $subtitle): void
    {
        $admins = User::where('role', 'admin')->get();

        if ($admins->isNotEmpty()) {
            Notify::send($admins, new self($review, $title, $subtitle));
        }
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'review' => $this->review,
            'icon' => 'tray',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route("admin.{$this->review}.index", ['status' => 'pending']);
    }

    protected function mailAction(): string
    {
        return $this->review === 'organizations' ? 'Review organizations' : 'Review donor cards';
    }
}
