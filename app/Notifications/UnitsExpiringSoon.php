<?php

namespace App\Notifications;

use App\Models\Organization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells an organization's staff that bags in stock expire within config('blood.expiring_soon_days'),
 * so they can use or transfer them before they are wasted. Each bag is mentioned once.
 */
class UnitsExpiringSoon extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    /**
     * @param  array<string, int>  $byType  bags per blood type
     */
    public function __construct(
        protected Organization $organization,
        protected array $byType,
        protected string $soonest,
    ) {}

    public function toArray($notifiable): array
    {
        $total = array_sum($this->byType);
        $types = collect($this->byType)->map(fn ($n, $type) => "{$n} {$type}")->implode(', ');

        return [
            'title' => "{$total} bag".($total === 1 ? '' : 's').' at '.$this->organization->org_name.' expire within '.config('blood.expiring_soon_days').' days.',
            'subtitle' => "{$types}. The first expires on {$this->soonest}. Use them first or arrange a transfer.",
            'organization_id' => $this->organization->id,
            'link' => 'stock',
            'icon' => 'drop',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('organization.stock.index');
    }

    protected function mailAction(): string
    {
        return 'Open the stock page';
    }
}
