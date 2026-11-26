<?php

namespace App\Support\Simulation;

use App\Models\Organization;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which rows belong to the simulated world of bloodlink:simulate: its accounts and the organizations
 * they own.
 *
 * The scheduled commands take --simulated-only and narrow their queries with these. The simulator runs
 * them with the clock set in the past, so without it they would act on real organizations and donors:
 * backdated alerts and notifications, and requests or bags closed early.
 */
class SimulatedWorld
{
    /** For ->tap() on a query of rows that belong to an organization. Does nothing unless $only. */
    public static function organizationRows(bool $only): Closure
    {
        return function (Builder $query) use ($only) {
            if ($only) {
                $query->whereIn($query->qualifyColumn('organization_id'), self::organizations()->select('id'));
            }
        };
    }

    /** For ->tap() on a query of rows that belong to a member. Does nothing unless $only. */
    public static function memberRows(bool $only): Closure
    {
        return function (Builder $query) use ($only) {
            if ($only) {
                $query->whereIn($query->qualifyColumn('user_id'), self::users()->select('id'));
            }
        };
    }

    /** The simulated organizations, as a query. */
    public static function organizations(): Builder
    {
        return Organization::query()->whereIn('user_id', self::users()->select('id'));
    }

    private static function users(): Builder
    {
        return User::query()->whereNotNull('simulation_run_id');
    }
}
