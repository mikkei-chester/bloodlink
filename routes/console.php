<?php

use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\StockMovement;
use App\Models\User;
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
        });
    }

    $this->info($groups->sum('total') . ' expired unit(s) removed from stock.');

    return 0;
})->purpose('Mark blood units past their expiry date as expired and take them out of stock');

Schedule::command('bloodlink:expire-units')->dailyAt('00:10')->timezone(config('app.display_timezone'));
