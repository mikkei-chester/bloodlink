<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\StockAlert;
use App\Support\StockStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells an organization's staff (and, for the worst statuses, administrators) that a blood type has
 * fallen to low, critical or out of stock. It names no donor or requester. Whether to call donors is
 * left to the organization.
 */
class LowStockAlert extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected StockAlert $alert,
        protected Organization $organization,
        protected bool $worse = false,
        protected bool $forAdmin = false,
    ) {}

    public function toArray($notifiable): array
    {
        $label = strtolower(StockStatus::META[$this->alert->status][0]);
        $bags = $this->alert->units_on_hand;
        $days = $this->alert->days_of_supply !== null ? ", about {$this->alert->days_of_supply} days of supply" : '';

        return [
            'title' => "{$this->alert->blood_type} blood is {$label} at {$this->organization->org_name}".($this->worse ? ' and getting worse.' : '.'),
            // Just the facts: the next step (call donors, see the alerts) is the row's link and the email's
            // button, not a sentence repeated under every alert.
            'subtitle' => "{$bags} bag".($bags === 1 ? '' : 's')." on hand{$days}.",
            'organization_id' => $this->organization->id,
            'stock_alert_id' => $this->alert->id,
            'icon' => 'drop',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return $this->forAdmin ? route('admin.dashboard') : route('organization.stock.index');
    }

    protected function mailAction(): string
    {
        return $this->forAdmin ? 'Open the admin dashboard' : 'Open the stock page';
    }
}
