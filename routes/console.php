<?php

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DriveSignup;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\BloodRequestStatusUpdated;
use App\Notifications\DriveReminder;
use App\Support\StockAlerts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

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

    $this->info("{$user->name} ({$email}) is now an administrator.");

    return 0;
})->purpose('Give an existing account the administrator role');

Artisan::command('bloodlink:expire-units', function () {
    $today = now()->localDate()->toDateString();

    $groups = BloodUnit::where('status', 'available')
        ->whereDate('expires_at', '<', $today)
        ->selectRaw('organization_id, blood_type, count(*) as total')
        ->groupBy('organization_id', 'blood_type')
        ->get();

    foreach ($groups as $group) {
        DB::transaction(function () use ($group, $today) {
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

Artisan::command('bloodlink:expire-requests', function () {
    $today = now()->localDate()->toDateString();

    // A request is still good on its need-by date and closes the day after, the same rule as units.
    $requests = BloodRequest::with('requester')
        ->whereIn('status', ['open', 'awaiting_stock'])
        ->whereNotNull('expires_at')
        ->whereDate('expires_at', '<', $today)
        ->get();

    foreach ($requests as $bloodRequest) {
        $bloodRequest->update(['status' => 'expired']);

        $bloodRequest->requester?->notify(new BloodRequestStatusUpdated($bloodRequest, 'expired'));

        // Recorded by the system, so there is no signed-in user behind it.
        AuditLog::record('Request Expired', "Request #{$bloodRequest->id} passed its need-by date and was closed automatically.");
    }

    $this->info($requests->count().' request(s) past their need-by date closed.');

    return 0;
})->purpose('Close open and awaiting-stock requests whose need-by date has passed');

Artisan::command('bloodlink:update-drives', function () {
    $today = now()->localDate();

    // A drive is ongoing on its date and completed from the day after. Cancelled drives are left alone.
    $started = DonationDrive::where('status', 'upcoming')
        ->whereDate('date', $today->toDateString())
        ->update(['status' => 'ongoing']);

    $finished = DonationDrive::whereIn('status', ['upcoming', 'ongoing'])
        ->whereDate('date', '<', $today->toDateString())
        ->update(['status' => 'completed']);

    // Remind everyone signed up for a drive that happens tomorrow, once.
    $signups = DriveSignup::with(['user', 'drive'])
        ->where('status', 'signed_up')
        ->whereNull('reminded_at')
        ->whereHas('drive', fn ($q) => $q->where('status', 'upcoming')
            ->whereDate('date', $today->copy()->addDay()->toDateString()))
        ->get();

    foreach ($signups as $signup) {
        $signup->user?->notify(new DriveReminder($signup->drive));
        $signup->update(['reminded_at' => now()]);
    }

    $this->info("{$started} drive(s) set to ongoing, {$finished} to completed, {$signups->count()} reminder(s) sent.");

    return 0;
})->purpose('Move drives to ongoing or completed by date and remind members signed up for tomorrow');

Artisan::command('bloodlink:check-stock', function () {
    $checked = StockAlerts::checkAll();
    $open = StockAlert::open()->count();

    $this->info("{$checked} blood type stock level(s) checked, {$open} alert(s) open.");

    return 0;
})->purpose('Re-check every stock level so types that drift low without a stock change still raise an alert');

Schedule::command('bloodlink:update-drives')->dailyAt('00:05')->timezone(config('app.display_timezone'));
Schedule::command('bloodlink:expire-units')->dailyAt('00:10')->timezone(config('app.display_timezone'));
Schedule::command('bloodlink:expire-requests')->dailyAt('00:15')->timezone(config('app.display_timezone'));
Schedule::command('bloodlink:check-stock')->dailyAt('00:20')->timezone(config('app.display_timezone'));
