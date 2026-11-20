<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BloodStock;
use App\Models\Donation;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\Organization;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;

class LandingPageController extends Controller
{
    public function home()
    {
        return view('site.home', [
            'stats' => $this->stats() + [
                'upcomingDrives' => DonationDrive::upcoming()->whereIn('status', ['upcoming', 'ongoing'])->count(),
            ],
            'supply' => $this->supply(),
            'trend' => $this->stockTrend(),
        ]);
    }

    /**
     * Bags in stock per blood type at the end of each of the last 7 days (Manila time), across verified
     * organizations: today's counter minus every movement made after that day. Totals only, no personal data.
     *
     * @return array{labels: list<string>, series: array<string, list<int>>}
     */
    private function stockTrend(): array
    {
        $types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $tz = config('app.display_timezone');
        $days = collect(range(6, 0))->map(fn ($ago) => now()->localDate()->subDays($ago));
        $since = Carbon::parse($days->first()->toDateString(), $tz)->endOfDay()->utc();

        $current = BloodStock::whereHas('organization', fn ($q) => $q->verified())
            ->selectRaw('blood_type, sum(units_available) as total')
            ->groupBy('blood_type')
            ->pluck('total', 'blood_type');

        $movements = StockMovement::whereHas('organization', fn ($q) => $q->verified())
            ->where('created_at', '>', $since)
            ->get(['blood_type', 'change', 'created_at']);

        $series = [];
        foreach ($types as $type) {
            $series[$type] = $days->map(function ($day) use ($type, $tz, $current, $movements) {
                $endOfDay = Carbon::parse($day->toDateString(), $tz)->endOfDay()->utc();
                $later = $movements->where('blood_type', $type)->filter(fn ($m) => $m->created_at->gt($endOfDay))->sum('change');

                return max(0, (int) ($current[$type] ?? 0) - (int) $later);
            })->all();
        }

        return ['labels' => $days->map(fn ($d) => $d->format('D'))->all(), 'series' => $series];
    }

    public function about()
    {
        return view('site.about', ['stats' => $this->stats()]);
    }

    /**
     * Platform totals shown on the public pages.
     */
    private function stats(): array
    {
        $unitsDonated = (int) DriveDonation::where('attended', true)->sum('units_donated')
            + (int) Donation::sum('units');

        return [
            'unitsDonated' => $unitsDonated,
            'livesHelped' => $unitsDonated * 3, // same estimate as the donor dashboard
            'drives' => DonationDrive::count(),
            'donors' => DonorProfile::count(),
            'organizations' => Organization::verified()->count(),
            'cities' => Organization::verified()->whereNotNull('city')->distinct()->count('city'),
        ];
    }

    /**
     * Units in stock per blood type across verified organizations, as [type, status, percent, units].
     * Out of stock is Critical, fewer than config('blood.stock.low_units') is Low.
     */
    private function supply(): array
    {
        $totals = BloodStock::whereHas('organization', fn ($q) => $q->verified())
            ->selectRaw('blood_type, sum(units_available) as total')
            ->groupBy('blood_type')
            ->pluck('total', 'blood_type');

        $max = max(1, (int) $totals->max());

        return collect(['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'])
            ->map(function ($type) use ($totals, $max) {
                $units = (int) ($totals[$type] ?? 0);
                $status = $units === 0 ? 'Critical' : ($units < config('blood.stock.low_units') ? 'Low' : 'Stable');

                return [$type, $status, (int) round($units / $max * 100), $units];
            })
            ->all();
    }
}
