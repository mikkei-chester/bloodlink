<?php

namespace App\Console\Commands;

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Organization;
use App\Models\SimulationRun;
use App\Models\User;
use App\Support\Simulation\Cast;
use App\Support\Simulation\Simulator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * DEMO DATA ONLY. Builds a made-up platform with months of history by playing the real code forward
 * day by day (see App\Support\Simulation\Simulator; App\Support\Simulation\Cast lists who is in it).
 * Opt-in, and it only ever adds simulated rows:
 *
 *     php artisan bloodlink:simulate --days=548 --seed=2026
 *     php artisan bloodlink:simulate --on-map        (a demo database only)
 *     php artisan bloodlink:simulate --remove
 *
 * Never run it on a database that holds real data without asking the owner first.
 */
class SimulateCommand extends Command
{
    protected $signature = 'bloodlink:simulate
        {--days=548 : How many days of history to build, ending yesterday (default about 18 months; 60 or more starts on the first of a month)}
        {--seed=2026 : Same seed, same world}
        {--on-map : Put the simulated organizations and drives on the maps, where any member could pick them (demo databases only)}
        {--remove : Remove the simulated organizations, accounts and everything the simulation wrote}
        {--force : Do not ask for confirmation}';

    protected $description = 'Build simulated organizations and members with history by running the real code day by day, or remove them again';

    public function handle(): int
    {
        // The simulated accounts have a known password, so never on a live site (as DemoSeeder).
        if (app()->isProduction()) {
            $this->error('Refused: the simulation creates accounts with a known password and does not run in production.');

            return self::FAILURE;
        }

        return $this->option('remove') ? $this->remove() : $this->simulate();
    }

    private function simulate(): int
    {
        $days = (int) $this->option('days');
        $seed = (int) $this->option('seed');

        if ($days < 1 || $days > 1100) {
            $this->error('--days must be between 1 and 1100.');

            return self::FAILURE;
        }

        if ($seed < 0) {
            $this->error('--seed must be zero or more.');

            return self::FAILURE;
        }

        if (SimulationRun::exists()) {
            $this->error('A simulated world already exists. Remove it first with: php artisan bloodlink:simulate --remove');

            return self::FAILURE;
        }

        $this->line('This adds '.count(Cast::ORGANIZATIONS).' simulated organizations (with and without blood storage, some only applying), about 110 members and staff (sim.*@bloodlink.demo) and '.$days.' day(s) of history ending yesterday.');
        $this->line('It writes through the real code, so it adds bags, stock movements, requests, drives, notifications and audit entries. Real accounts and data are not changed, and no email is sent.');
        if ($this->option('on-map')) {
            $this->warn('--on-map shows these made-up organizations and drives to every member, who could send them a real request. Use it on a demo database only.');
        }

        if (! $this->option('force') && ! $this->confirm('Run it on the database "'.config('database.connections.'.config('database.default').'.database').'"?')) {
            $this->info('Nothing was done.');

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($days);
        $bar->start();

        // A long run starts on the first of a month, so its real length can be a little shorter.
        $run = (new Simulator($seed, $days, (bool) $this->option('on-map')))->run(function ($i, $total) use ($bar) {
            if ($bar->getMaxSteps() !== $total) {
                $bar->setMaxSteps($total);
            }
            $bar->advance();
        });

        $bar->finish();
        $this->newLine(2);

        $summary = $run->summary;
        $this->table(['', ''], collect([
            ['Simulated', "{$run->starts_on->toDateString()} to {$run->ends_on->toDateString()} ({$run->days} days, seed {$run->seed})"],
            ['Organizations', json_encode($summary['organizations'])],
            ['Accounts', $summary['accounts']],
            ['Requests', $summary['requests'].' '.json_encode($summary['requests_by_status'])],
            ['Bags recorded', $summary['bags_recorded'].' '.json_encode($summary['bags_by_status'])],
            ['Drives', $summary['drives']],
            ['Stock alerts opened', $summary['stock_alerts_opened']],
            ['Audit entries', $summary['audit_entries']],
        ])->all());

        // The ledger check from the plan: every counter must equal the bags available. Only the simulated
        // organizations', so something already wrong in other data does not report the run as failed.
        $code = Artisan::call('bloodlink:reconcile-stock', ['--simulated-only' => true]);
        $this->line(trim(Artisan::output()));

        $this->info('Sign in as '.Simulator::STAFF_EMAIL.' (password "'.Simulator::PASSWORD.'", Organization tab) to look around.');
        $this->line('The other organizations: '.collect(Cast::ORGANIZATIONS)->keys()->skip(1)->map(fn ($key) => "sim.{$key}")->implode(', ').' (same address ending and password).');

        return $code === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function remove(): int
    {
        if (! SimulationRun::exists() && ! User::whereNotNull('simulation_run_id')->exists()) {
            $this->info('There is no simulated world to remove.');

            return self::SUCCESS;
        }

        $userIds = User::whereNotNull('simulation_run_id')->pluck('id');
        $orgIds = Organization::whereIn('user_id', $userIds)->pluck('id');
        $requests = BloodRequest::where(fn ($q) => $q->whereIn('organization_id', $orgIds)->orWhereIn('requester_id', $userIds));

        $this->line('This deletes '.$userIds->count().' simulated account(s), '.$orgIds->count().' simulated organization(s) with '.BloodUnit::whereIn('organization_id', $orgIds)->count().' bag(s), '.$requests->count().' request(s) and everything else it wrote.');

        $strangers = (clone $requests)->whereNotIn('requester_id', $userIds)->count();
        if ($strangers > 0) {
            $this->warn("{$strangers} of those request(s) were posted by real accounts to a simulated organization; they are deleted with it.");
        }

        if (! $this->option('force') && ! $this->confirm('Delete them?')) {
            $this->info('Nothing was deleted.');

            return self::SUCCESS;
        }

        $removed = Simulator::remove();

        $this->info("Removed {$removed['accounts']} account(s), {$removed['requests']} request(s), {$removed['bags']} bag(s) and {$removed['audit_entries']} audit entr".($removed['audit_entries'] === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
