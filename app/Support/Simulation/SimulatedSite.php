<?php

namespace App\Support\Simulation;

use App\Models\Organization;
use App\Models\User;

/**
 * An approved organization while the simulation is running: its record, the people who work there and
 * what they still have to do. Nothing here is saved; it is gone when the run ends.
 */
class SimulatedSite
{
    /** The day its staff post their next drive, or null for none planned. */
    public ?string $nextDriveOn = null;

    /** The day its staff post the drives that are still to come when the run ends. */
    public ?string $aheadOn = null;

    /** @var array<int, string> request id => the date staff first look at it */
    public array $reviewOn = [];

    /** @var array<int, string> request id => the date it was first held for stock */
    public array $heldSince = [];

    /** @var array<int, string> stock alert id => the date staff restock that type */
    public array $restockOn = [];

    /**
     * @param  list<User>  $team  the owner first, then any staff
     * @param  array<string, mixed>  $plan  the organization's entry in Cast::ORGANIZATIONS
     */
    public function __construct(public readonly Organization $org, public readonly array $team, public readonly array $plan) {}

    public function storesBlood(): bool
    {
        return $this->plan['storage'];
    }

    /** Its activity next to the first blood bank; nothing without blood storage. */
    public function size(): float
    {
        return $this->plan['size'] ?? 0.0;
    }
}
