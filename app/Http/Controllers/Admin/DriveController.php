<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationDrive;
use App\Models\Organization;
use App\Support\DriveBloodTypes;
use Illuminate\Http\Request;

/**
 * The administrator's read-only view of donation drives across every organization. Drives belong to
 * the organization that posted them; an administrator can look but not edit, cancel or log donations.
 * Only counts are shown for sign-ups and donations: who signed up or gave stays with the organization.
 */
class DriveController extends Controller
{
    public const STATUSES = [
        'upcoming' => ['Upcoming', 'ob-badge-blue'],
        'ongoing' => ['Ongoing', 'ob-badge-amber'],
        'completed' => ['Completed', 'ob-badge-green'],
        'cancelled' => ['Cancelled', 'ob-badge-grey'],
    ];

    private const PER_PAGE = 25;

    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $status = in_array($request->query('status'), array_keys(self::STATUSES), true) ? $request->query('status') : null;
        $organizationId = Organization::whereKey((int) $request->query('organization'))->value('id');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $filtered = fn () => DonationDrive::query()
            ->when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")));

        $counts = $filtered()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $drives = $filtered()
            ->with('organization:id,org_name')
            ->withCount([
                'activeSignups as signups_count',
                'driveDonations as attended_count' => fn ($q) => $q->where('attended', true),
            ])
            ->withSum(['driveDonations as bags_sum' => fn ($q) => $q->where('attended', true)], 'units_donated')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $organizations = Organization::whereIn('verification_status', ['approved', 'suspended'])
            ->orderBy('org_name')
            ->pluck('org_name', 'id');

        return view('admin.drives.index', [
            'drives' => $drives,
            'counts' => $counts,
            'status' => $status,
            'organizationId' => $organizationId,
            'search' => $search,
            'organizations' => $organizations,
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(DonationDrive $drive)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $drive->load(['organization.bloodStock', 'bloodTypes']);

        $attended = $drive->driveDonations()->where('attended', true);
        $stats = [
            'signedUp' => $drive->activeSignups()->count(),
            'cancelledSignups' => $drive->signups()->where('status', 'cancelled')->count(),
            'attended' => (clone $attended)->count(),
            'walkIns' => (clone $attended)->whereNull('donor_id')->count(),
            'bags' => (int) (clone $attended)->sum('units_donated'),
        ];

        // Attendance is read from the logged donations, as on the organization's page: on a completed
        // drive, a sign-up with no donation logged is a no-show, and so is a logged donor who did not give.
        $loggedDonorIds = $drive->driveDonations()->whereNotNull('donor_id')->pluck('donor_id');
        $stats['noShows'] = $drive->driveDonations()->where('attended', false)->count()
            + ($drive->status === 'completed'
                ? $drive->activeSignups()->whereNotIn('user_id', $loggedDonorIds)->count()
                : 0);

        $byType = $drive->driveDonations()->where('attended', true)
            ->selectRaw('blood_type, sum(units_donated) as bags')
            ->groupBy('blood_type')
            ->pluck('bags', 'blood_type');

        return view('admin.drives.show', [
            'drive' => $drive,
            'stats' => $stats,
            'byType' => $byType,
            'needed' => DriveBloodTypes::neededFor($drive),
            'statuses' => self::STATUSES,
        ]);
    }
}
