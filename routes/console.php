<?php

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveSignup;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\BloodRequestStatusUpdated;
use App\Notifications\DonorEligibleAgain;
use App\Notifications\DriveReminder;
use App\Notifications\RequestClosingSoon;
use App\Notifications\UnitsExpiringSoon;
use App\Support\CloseBloodRequest;
use App\Support\DataChecks;
use App\Support\Simulation\SimulatedWorld;
use App\Support\Stock\StockTransaction;
use App\Support\StockAlerts;
use App\Support\SystemHealth;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bloodlink:make-admin {email : Email of an existing account}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No account found with the email {$email}. Register it first, then run this again.");

        return 1;
    }

    if ($user->role === 'admin') {
        $this->info("{$user->name} ({$email}) is already an administrator.");

        return 0;
    }

    if ($user->donorProfile || $user->isOrganizationAccount()) {
        $this->error("{$email} has a donor card or manages an organization, so it cannot be made an administrator. Use a separate account.");

        return 1;
    }

    $user->update(['role' => 'admin']);
    AuditLog::record('Role Changed', "{$user->name} ({$user->email}) was given administrator access from the server command line.");

    $this->info("{$user->name} ({$email}) is now an administrator.");

    return 0;
})->purpose('Give an existing account the administrator role');

// There is deliberately no default administrator account. Whoever has a terminal on the server makes
// the first one here and chooses the password; it is never an option, so it stays out of shell history.
Artisan::command('bloodlink:create-admin', function () {
    if (! $this->input->isInteractive()) {
        $this->error('This command needs a terminal, because it asks for the password.');

        return 1;
    }

    $name = trim((string) $this->ask('Name'));
    $email = strtolower(trim((string) $this->ask('Email')));

    if (User::where('email', $email)->exists()) {
        $this->error("{$email} already has an account. To make it an administrator, run: php artisan bloodlink:make-admin {$email}");

        return 1;
    }

    $check = Validator::make(compact('name', 'email'), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
    ]);

    if ($check->passes()) {
        $password = (string) $this->secret('Password (hidden as you type)');

        $check = Validator::make([
            'password' => $password,
            'password_confirmation' => (string) $this->secret('Type the password again'),
        ], ['password' => ['required', 'confirmed', Password::defaults()]]);
    }

    if ($check->fails()) {
        foreach ($check->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'admin']);

    // Confirmed from the start: no email goes to an unconfirmed address, including the security alerts.
    $user->forceFill(['email_verified_at' => now()])->save();

    AuditLog::record('Account Created', "{$user->name} ({$user->email}) was created as an administrator from the server command line.");

    $this->info("{$user->name} ({$email}) is now an administrator. Sign in on the normal login page.");

    return 0;
})->purpose('Create the first (or another) administrator account');

Artisan::command('bloodlink:expire-units {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    $today = now()->localDate()->toDateString();

    $groups = BloodUnit::where('status', 'available')
        ->tap(SimulatedWorld::organizationRows($this->option('simulated-only')))
        ->whereDate('expires_at', '<', $today)
        ->selectRaw('organization_id, blood_type, count(*) as total')
        ->groupBy('organization_id', 'blood_type')
        ->get();

    foreach ($groups as $group) {
        StockTransaction::run($group->organization_id, function () use ($group, $today) {
            $ids = BloodUnit::where('organization_id', $group->organization_id)
                ->where('blood_type', $group->blood_type)
                ->where('status', 'available')
                ->whereDate('expires_at', '<', $today)
                ->lockForUpdate()
                ->pluck('id');

            if ($ids->isEmpty()) {
                return;
            }

            BloodUnit::whereIn('id', $ids)->update(['status' => 'expired']);

            $stock = BloodStock::where('organization_id', $group->organization_id)
                ->where('blood_type', $group->blood_type)
                ->lockForUpdate()
                ->first();

            if ($stock) {
                $stock->decrement('units_available', min($ids->count(), $stock->units_available));
            }

            StockMovement::create([
                'organization_id' => $group->organization_id,
                'blood_type' => $group->blood_type,
                'type' => 'DISCARD',
                'change' => -$ids->count(),
                'user_id' => null,
                'reference' => 'Expired (automatic)',
            ]);

            // Recorded by the system, so there is no signed-in user behind it.
            AuditLog::record('Units Expired', "{$ids->count()} {$group->blood_type} unit(s) of organization #{$group->organization_id} passed their expiry date and were taken out of stock.");
        });
    }

    $this->info($groups->sum('total').' expired unit(s) removed from stock.');

    return 0;
})->purpose('Mark blood units past their expiry date as expired and take them out of stock');

Artisan::command('bloodlink:expire-requests {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    $today = now()->localDate()->toDateString();

    // A request is still good on its need-by date and closes the day after, the same rule as units.
    $requests = BloodRequest::with('requester')
        ->tap(SimulatedWorld::organizationRows($this->option('simulated-only')))
        ->whereIn('status', ['open', 'awaiting_stock'])
        ->whereNotNull('expires_at')
        ->whereDate('expires_at', '<', $today)
        ->get();

    $closed = 0;
    foreach ($requests as $bloodRequest) {
        // Released or cancelled since the list was read: leave it as it is.
        if (! CloseBloodRequest::handle($bloodRequest, 'expired')) {
            continue;
        }
        $closed++;

        $bloodRequest->requester?->notify(new BloodRequestStatusUpdated($bloodRequest, 'expired'));

        // Recorded by the system, so there is no signed-in user behind it.
        AuditLog::record('Request Expired', "Request #{$bloodRequest->id} passed its need-by date and was closed automatically.");
    }

    // Warn the requester, once, the day before the need-by date, so there is still time to ask another
    // facility. Requests posted today are skipped: the requester just chose that date.
    $tomorrow = now()->localDate()->addDay()->toDateString();
    $closing = BloodRequest::with('requester')
        ->tap(SimulatedWorld::organizationRows($this->option('simulated-only')))
        ->whereIn('status', ['open', 'awaiting_stock'])
        ->whereNull('closing_warned_at')
        ->whereDate('expires_at', $tomorrow)
        ->get()
        ->filter(fn ($r) => $r->created_at->toDisplay()->toDateString() < $today);

    foreach ($closing as $bloodRequest) {
        $bloodRequest->requester?->notify(new RequestClosingSoon($bloodRequest));
        $bloodRequest->update(['closing_warned_at' => now()]);
    }

    $this->info($closed.' request(s) past their need-by date closed, '.$closing->count().' requester(s) warned of tomorrow\'s need-by date.');

    return 0;
})->purpose('Close open and awaiting-stock requests whose need-by date has passed, and warn requesters the day before');

Artisan::command('bloodlink:update-drives {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    $today = now()->localDate();
    $mine = SimulatedWorld::organizationRows($this->option('simulated-only'));

    // A drive is ongoing on its date and completed from the day after. Cancelled drives are left alone.
    $started = DonationDrive::where('status', 'upcoming')
        ->tap($mine)
        ->whereDate('date', $today->toDateString())
        ->update(['status' => 'ongoing']);

    $finished = DonationDrive::whereIn('status', ['upcoming', 'ongoing'])
        ->tap($mine)
        ->whereDate('date', '<', $today->toDateString())
        ->update(['status' => 'completed']);

    // Remind everyone signed up for a drive that happens tomorrow, once.
    $signups = DriveSignup::with(['user', 'drive'])
        ->where('status', 'signed_up')
        ->whereNull('reminded_at')
        ->whereHas('drive', fn ($q) => $q->tap($mine)->where('status', 'upcoming')
            ->whereDate('date', $today->copy()->addDay()->toDateString()))
        ->get();

    foreach ($signups as $signup) {
        $signup->user?->notify(new DriveReminder($signup->drive));
        $signup->update(['reminded_at' => now()]);
    }

    // And again on the morning of the drive, once: not before blood.drive_reminders.same_day_from_hour
    // (Manila time) and not after the drive ends (its start time if no end, noon if neither), so a
    // computer that was off all morning does not send a reminder for a drive that is over. Members who
    // signed up today are skipped; they need no reminder. A sign-up row is only written when someone
    // signs up, cancels or is reminded the day before, so updated_at today means signed up today.
    $local = now()->toDisplay();
    $morning = collect();
    if ((int) $local->format('G') >= (int) config('blood.drive_reminders.same_day_from_hour')) {
        $morning = DriveSignup::with(['user', 'drive'])
            ->where('status', 'signed_up')
            ->whereNull('day_of_reminded_at')
            ->whereHas('drive', fn ($q) => $q->tap($mine)->whereIn('status', ['upcoming', 'ongoing'])
                ->whereDate('date', $today->toDateString()))
            ->get()
            ->filter(fn ($s) => $s->updated_at->toDisplay()->toDateString() < $today->toDateString()
                && $local->format('H:i') < substr($s->drive->end_time ?? $s->drive->start_time ?? '12:00', 0, 5));

        foreach ($morning as $signup) {
            $signup->user?->notify(new DriveReminder($signup->drive, 'today'));
            $signup->update(['day_of_reminded_at' => now()]);
        }
    }

    $this->info("{$started} drive(s) set to ongoing, {$finished} to completed, {$signups->count()} day-before and {$morning->count()} same-day reminder(s) sent.");

    return 0;
})->purpose('Move drives to ongoing or completed by date and remind members signed up for tomorrow and for today');

Artisan::command('bloodlink:reconcile-stock {--fix : Set each wrong counter to the bags actually available, with an ADJUST movement} {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    // The unit ledger is the truth: blood_stock.units_available must equal the available blood_units.
    // Every stock change writes both together, so a mismatch means something wrote one without the
    // other (or data was edited by hand). Report-only unless --fix is given.
    $today = now()->localDate()->toDateString();

    // The comparison itself is App\Support\DataChecks::stockMismatches(), also shown on the admin dashboard.
    $rows = DataChecks::stockMismatches();

    // Bags past their expiry but still counted: bloodlink:expire-units should have taken them out.
    $stale = BloodUnit::where('status', 'available')
        ->tap(SimulatedWorld::organizationRows($this->option('simulated-only')))
        ->whereDate('expires_at', '<', $today)
        ->count();

    if ($this->option('simulated-only')) {
        $simulated = SimulatedWorld::organizations()->pluck('id')->all();
        $rows = array_values(array_filter($rows, fn ($row) => in_array($row[0], $simulated)));
    }

    if ($rows === []) {
        $this->info('Every stock counter matches the bags available.'.($stale ? " {$stale} expired bag(s) are still counted; run bloodlink:expire-units." : ''));

        return $stale ? 1 : 0;
    }

    $this->table(['Organization', 'Blood type', 'Counter', 'Bags available', 'Difference'], $rows);
    if ($stale) {
        $this->warn("{$stale} expired bag(s) are still counted; run bloodlink:expire-units.");
    }

    if (! $this->option('fix')) {
        $this->error(count($rows).' counter(s) do not match. Nothing was changed; run again with --fix to correct them.');

        return 1;
    }

    foreach ($rows as [$orgId, $type, $counter, $available, $difference]) {
        StockTransaction::run($orgId, function () use ($orgId, $type, $counter, $available, $difference) {
            $stock = BloodStock::firstOrCreate(['organization_id' => $orgId, 'blood_type' => $type], ['units_available' => 0]);
            $stock->update(['units_available' => $available]);

            StockMovement::create([
                'organization_id' => $orgId,
                'blood_type' => $type,
                'type' => 'ADJUST',
                'change' => $difference,
                'user_id' => null,
                'reference' => "Reconciled: counter was {$counter}, bags available {$available}",
            ]);

            AuditLog::system('Stock Reconciled', "{$type} counter of organization #{$orgId} corrected from {$counter} to {$available} to match the bags available.");
        });
    }

    $this->info(count($rows).' counter(s) corrected.');

    return 0;
})->purpose('Check that every stock counter matches the bags actually available (report-only unless --fix)');

Artisan::command('bloodlink:expiring-alerts {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    // Bags still in stock that expire within the expiring-soon window, not yet mentioned to the
    // organization. Already expired bags are left to bloodlink:expire-units.
    $today = now()->localDate();
    $until = $today->copy()->addDays((int) config('blood.expiring_soon_days'))->toDateString();

    $units = BloodUnit::with('organization.user')
        ->tap(SimulatedWorld::organizationRows($this->option('simulated-only')))
        ->where('status', 'available')
        ->whereNull('expiry_alerted_at')
        ->whereDate('expires_at', '>=', $today->toDateString())
        ->whereDate('expires_at', '<=', $until)
        ->get();

    $told = 0;
    foreach ($units->groupBy('organization_id') as $bags) {
        $org = $bags->first()->organization;
        if (! $org) {
            continue;
        }

        $byType = $bags->countBy('blood_type')->sortKeys()->all();
        $soonest = $bags->min('expires_at')->format('M j, Y');

        Notification::send($org->teamUsers(), new UnitsExpiringSoon($org, $byType, $soonest));
        BloodUnit::whereIn('id', $bags->pluck('id'))->update(['expiry_alerted_at' => now()]);
        AuditLog::system('Expiry Alert', "{$bags->count()} bag(s) at {$org->org_name} expire by ".Carbon::parse($until)->format('M j, Y').'; staff were told.');
        $told++;
    }

    $this->info("{$units->count()} bag(s) expiring soon; {$told} organization(s) told.");

    return 0;
})->purpose('Tell organizations once about bags in stock that expire within the expiring-soon window');

Artisan::command('bloodlink:check-stock {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    $checked = StockAlerts::checkAll($this->option('simulated-only'));
    $open = StockAlert::open()->count();

    $this->info("{$checked} blood type stock level(s) checked, {$open} alert(s) open.");

    return 0;
})->purpose('Re-check every stock level so types that drift low without a stock change still raise an alert');

Artisan::command('bloodlink:export-demand {--path=ml/data/bloodlink_demand.csv : Where to write the CSV} {--organization= : Only requests sent to this organization id}', function () {
    // Totals only, for the optional forecasting experiment in ml/: bags requested per blood type per
    // month (the month the request was posted, as on the demand chart). No names, contacts or request
    // ids leave the database. demo_bags is the part that came from the demo seeders, so it can be
    // left out; the current month is still running and is not included.
    $tz = config('app.display_timezone');
    $types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    $requests = BloodRequest::query()
        ->when($this->option('organization'), fn ($q, $id) => $q->where('organization_id', $id))
        ->with('requester:id,email')
        ->get(['created_at', 'blood_type_needed', 'units_needed', 'notes', 'requester_id']);

    $current = now()->tz($tz)->format('Y-m');
    $totals = [];
    foreach ($requests as $request) {
        $month = $request->created_at->tz($tz)->format('Y-m');
        if ($month >= $current) {
            continue;
        }
        $demo = str_starts_with((string) $request->notes, '[Demo history]')
            || str_ends_with((string) $request->requester?->email, '@bloodlink.demo');
        $totals[$month][$request->blood_type_needed]['bags'] = ($totals[$month][$request->blood_type_needed]['bags'] ?? 0) + $request->units_needed;
        $totals[$month][$request->blood_type_needed]['demo'] = ($totals[$month][$request->blood_type_needed]['demo'] ?? 0) + ($demo ? $request->units_needed : 0);
    }

    $path = base_path($this->option('path'));
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    $out = fopen($path, 'w');
    fputcsv($out, ['month', 'blood_type', 'bags', 'demo_bags'], escape: '');

    // Every month from the first to the last complete one, with zeros where nothing was asked for.
    $months = 0;
    if ($totals) {
        $month = CarbonImmutable::createFromFormat('Y-m-d', min(array_keys($totals)).'-01', $tz);
        while ($month->format('Y-m') < $current) {
            foreach ($types as $type) {
                $row = $totals[$month->format('Y-m')][$type] ?? [];
                fputcsv($out, [$month->format('Y-m'), $type, $row['bags'] ?? 0, $row['demo'] ?? 0], escape: '');
            }
            $month = $month->addMonth();
            $months++;
        }
    }
    fclose($out);

    AuditLog::record('Demand Exported', "Monthly demand totals for {$months} month(s) were exported for the forecasting experiment (no personal data).");
    $this->info("{$months} month(s) of demand written to {$this->option('path')}.");

    return 0;
})->purpose('Export bags requested per blood type per month (totals only) for the ml/ forecasting experiment');

Artisan::command('bloodlink:eligibility-reminders {--simulated-only : Act only on the simulated bank and accounts of bloodlink:simulate}', function () {
    // Donors whose waiting time after their last donation is over, told once per donation: a reminder
    // sent before the last donation belongs to an earlier one. Only available donors with a card that is
    // not rejected, and only members (the account rule), the same people DonorAlerts may call.
    $months = (int) config('blood.donation_interval_months');
    $eligibleFrom = now()->localDate()->subMonths($months)->toDateString();

    $profiles = DonorProfile::with('user')
        ->tap(SimulatedWorld::memberRows($this->option('simulated-only')))
        ->where('verification_status', '!=', 'rejected')
        ->where('is_available', true)
        ->whereNotNull('last_donation_date')
        ->whereDate('last_donation_date', '<=', $eligibleFrom)
        // By date: a reminder on the day of a later donation still belongs to the earlier one.
        ->where(fn ($q) => $q->whereNull('eligibility_reminded_at')->orWhereRaw('DATE(eligibility_reminded_at) <= last_donation_date'))
        ->get()
        // A suspended member is skipped and not marked, so they are reminded after being reinstated.
        ->filter(fn ($profile) => $profile->user?->isMember() && ! $profile->user->isSuspended());

    foreach ($profiles as $profile) {
        $profile->user->notify(new DonorEligibleAgain($profile));
        $profile->update(['eligibility_reminded_at' => now()]);
    }

    $this->info($profiles->count().' donor(s) told they can donate again.');

    return 0;
})->purpose('Tell donors, once per donation, that their waiting time is over and they can donate again');

// Hourly, not once at midnight: a computer that is off or asleep at 00:05 (a development laptop, a
// small clinic's PC) would otherwise skip the day. Every job only acts on what is still due (drives by
// date, bags and requests past their dates, alerts that changed, reminders and expiry notices marked as
// sent), so running again within the day changes nothing. Still five minutes apart, in Manila time.
// Each run stamps the time for the admin dashboard's System health card (App\Support\SystemHealth).
foreach (['bloodlink:update-drives' => 5, 'bloodlink:expire-units' => 10, 'bloodlink:expire-requests' => 15, 'bloodlink:check-stock' => 20, 'bloodlink:expiring-alerts' => 25, 'bloodlink:eligibility-reminders' => 30] as $command => $minute) {
    Schedule::command($command)->hourlyAt($minute)->timezone(config('app.display_timezone'))->withoutOverlapping()
        ->after(fn () => SystemHealth::markSchedulerRan());
}
