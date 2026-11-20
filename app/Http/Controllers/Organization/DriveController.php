<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\DriveCancelled;
use App\Notifications\DriveDonationRecorded;
use App\Support\DonorAlerts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Donation drives: the list, creating one, its page and status, deleting it, logging and removing donations, and drive reports.
 */
class DriveController extends OrganizationController
{
    public function driveIndex()
    {
        $org = auth()->user()->organization;

        $drives = DonationDrive::where('organization_id', $org->id)
            ->withCount(['driveDonations', 'activeSignups'])
            ->orderBy('date', 'desc')
            ->get();

        return view('organization.drives.index', [
            'org' => $org,
            'drives' => $drives,
        ]);
    }

    public function createDrive()
    {
        return view('organization.drives.create', [
            'org' => auth()->user()->organization,
        ]);
    }

    public function storeDrive(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city' => 'required|string|max:255',
            'date' => 'required|date|after_or_equal:'.now()->localDate()->toDateString(),
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'max_signups' => 'nullable|integer|min:1|max:10000',
        ] + self::detailRules());

        $data['organization_id'] = $org->id;
        $drive = DonationDrive::create(collect($data)->except('blood_types')->all());
        $drive->setBloodTypes($data['blood_types'] ?? []);

        AuditLog::record('Drive Posted', "Posted drive \"{$drive->title}\" in {$drive->city} on {$drive->date->format('M j, Y')}.");

        // Fresh, so the status the database filled in is read. Donors are told by BloodLink, never by the organization.
        $told = DonorAlerts::forDrive($drive->fresh());

        return redirect()->route('organization.drives.show', $drive)->with('success', 'Donation drive posted.'
            .($told ? " {$told} donor".($told === 1 ? '' : 's')." in {$drive->city} ".($told === 1 ? 'was' : 'were').' told about it.' : ''));
    }

    public function driveShow(DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        $donations = $drive->driveDonations()->with('donor')->latest()->get();
        $attended = $donations->where('attended', true);
        $byType = $attended->groupBy('blood_type')->map->sum('units_donated');

        // Sign-ups, each with what became of it. Attendance is read from the logged donations:
        // a sign-up with no donation on a completed drive is a no-show.
        $loggedByDonor = $donations->whereNotNull('donor_id')->keyBy('donor_id');
        $signups = $drive->activeSignups()->with('user.donorProfile')->oldest()->get()
            ->map(function ($signup) use ($loggedByDonor, $drive) {
                $logged = $loggedByDonor->get($signup->user_id);

                $signup->outcome = match (true) {
                    $logged && $logged->attended => 'attended',
                    (bool) $logged, $drive->status === 'completed' => 'no_show',
                    default => 'signed_up',
                };

                return $signup;
            });

        $stats = [
            'unitsCollected' => $attended->sum('units_donated'),
            'donorsAttended' => $attended->count(),
            'noShows' => $donations->where('attended', false)->count()
                + $signups->filter(fn ($s) => $s->outcome === 'no_show' && ! $loggedByDonor->has($s->user_id))->count(),
            'totalLogged' => $donations->count(),
        ];

        return view('organization.drives.show', [
            'org' => $org,
            'drive' => $drive,
            'donations' => $donations,
            'signups' => $signups,
            'byType' => $byType,
            'stats' => $stats,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    /**
     * Validation for the details donors see, shared by posting a drive and editing it.
     */
    private static function detailRules(): array
    {
        return [
            'address' => 'nullable|string|max:255',
            'contact_name' => 'nullable|string|max:120',
            'contact_phone' => 'nullable|string|max:30',
            'donor_notes' => 'nullable|string|max:1000',
            'blood_types' => 'nullable|array',
            'blood_types.*' => 'in:A+,A-,B+,B-,AB+,AB-,O+,O-',
        ];
    }

    /**
     * Edit what donors see about a drive: description, address, contact, target blood types and notes.
     */
    public function updateDetails(Request $request, DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        $data = $request->validate(['description' => 'nullable|string|max:2000'] + self::detailRules());

        $drive->update(collect($data)->except('blood_types')->all());
        $drive->setBloodTypes($data['blood_types'] ?? []);

        AuditLog::record('Drive Updated', "Updated the details of drive \"{$drive->title}\".");

        return back()->with('success', 'Drive details saved.');
    }

    public function updateDriveStatus(Request $request, DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        $data = $request->validate([
            'status' => 'required|in:upcoming,ongoing,completed,cancelled',
        ]);

        $wasCancelled = $drive->status === 'cancelled';

        $drive->update($data);

        AuditLog::record('Drive Status Updated', "Drive \"{$drive->title}\" set to {$data['status']}.");

        // Tell everyone who signed up when a drive is called off.
        if ($data['status'] === 'cancelled' && ! $wasCancelled) {
            $drive->activeSignups()->with('user')->get()
                ->each(fn ($signup) => $signup->user?->notify(new DriveCancelled($drive)));
        }

        return back()->with('success', 'Drive status updated.');
    }

    public function deleteDrive(DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        // Check if drive has donations
        $donationCount = $drive->driveDonations()->count();

        if ($donationCount > 0) {
            return back()->with('error', "Cannot delete drive with {$donationCount} donation record(s). Remove donations first.");
        }

        // Deleting would silently drop the sign-ups; cancelling tells the people who signed up.
        $signupCount = $drive->activeSignups()->count();

        if ($signupCount > 0) {
            return back()->with('error', "{$signupCount} member(s) signed up for this drive. Set its status to Cancelled instead, so they are notified.");
        }

        $title = $drive->title;
        AuditLog::record('Drive Deleted', "Deleted donation drive \"{$title}\" ({$drive->city}, {$drive->date->format('M j, Y')}).");

        $drive->delete();

        return redirect()->route('organization.drives.index')->with('success', 'Drive deleted successfully.');
    }

    public function logDonation(Request $request, DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        if ($drive->status === 'cancelled') {
            return back()->with('error', 'Donations cannot be logged for a cancelled drive.');
        }

        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'donor_id' => [
                'nullable',
                'exists:users,id',
                Rule::unique('drive_donations', 'donor_id')->where('drive_id', $drive->id),
            ],
            'attended' => 'required|boolean',
            'walk_in_name' => 'nullable|string|max:255',
        ], [
            'donor_id.unique' => 'This donor has already been logged for this drive.',
        ]);

        if (! empty($data['donor_id']) && ! User::find($data['donor_id'])->isMember()) {
            return back()->withInput()->withErrors(['donor_id' => 'Admin and organization accounts cannot be logged as donors.']);
        }

        $data['drive_id'] = $drive->id;
        // One person gives one bag of whole blood per donation; the number is not typed in.
        $data['units_donated'] = (int) config('blood.bags_per_donation');

        DB::transaction(function () use ($org, $drive, $data) {
            $donation = DriveDonation::create($data);

            $donorLabel = $donation->donor_id ? "donor #{$donation->donor_id}" : ($data['walk_in_name'] ?? 'a walk-in');
            AuditLog::record('Donation Logged', "Logged {$data['units_donated']} bag of {$data['blood_type']} from {$donorLabel} at drive #{$drive->id}.");

            if ($data['attended']) {
                // One bag record per bag donated, expiring the shelf life after the drive.
                for ($i = 0; $i < $data['units_donated']; $i++) {
                    BloodUnit::create([
                        'organization_id' => $org->id,
                        'blood_type' => $data['blood_type'],
                        'source' => 'drive',
                        'donor_id' => $data['donor_id'] ?? null,
                        'drive_donation_id' => $donation->id,
                        'expires_at' => $drive->date->copy()->addDays(config('blood.shelf_life_days'))->toDateString(),
                        'status' => 'available',
                    ]);
                }

                BloodStock::firstOrCreate(
                    ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                    ['units_available' => 0]
                )->increment('units_available', $data['units_donated']);

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'type' => 'INTAKE',
                    'change' => $data['units_donated'],
                    'user_id' => auth()->id(),
                    'drive_id' => $drive->id,
                    'reference' => "donation drive · drive:#{$drive->id}",
                ]);

                if (! empty($data['donor_id'])) {
                    // Donating verifies the donor. A blood type already on their card is kept;
                    // the type logged here is only used when they have no card yet.
                    $profile = DonorProfile::firstOrNew(
                        ['user_id' => $data['donor_id']],
                        ['blood_type' => $data['blood_type']]
                    );

                    $profile->fill([
                        'verification_status' => 'approved',
                        'verified_at' => now(),
                        'verified_by' => auth()->id(),
                        // is_available is left alone: a new card defaults to available, and a donor who
                        // turned it off on their card keeps that choice.
                    ]);
                    // An older drive logged late never replaces a newer donation already on record
                    // (as Record intake does), or donor alerts would reach them inside their wait.
                    if (! $profile->last_donation_date || $profile->last_donation_date->lt($drive->date)) {
                        $profile->last_donation_date = $drive->date;
                    }
                    $profile->save();

                    // Tell the donor their donation is on record.
                    User::find($data['donor_id'])?->notify(new DriveDonationRecorded($donation));
                }
            }
        });

        return back()->with('success', 'Donation logged.');
    }

    public function deleteDonation(DonationDrive $drive, DriveDonation $donation)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);
        abort_unless($donation->drive_id === $drive->id, 404);

        $stockAdjusted = DB::transaction(function () use ($org, $drive, $donation) {
            $stockAdjusted = false;

            // If donation was marked attended, reverse the stock increment
            if ($donation->attended) {
                $stockEntry = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $donation->blood_type)
                    ->lockForUpdate()
                    ->first();

                // The unit records this donation added. Units logged since the ledger links were added carry
                // drive_donation_id; older ones are matched by donor, then by any drive unit of the type.
                $unitQuery = fn () => BloodUnit::where('organization_id', $org->id)
                    ->where('blood_type', $donation->blood_type)
                    ->where('source', 'drive')
                    ->where('status', 'available')
                    ->latest('id')
                    ->lockForUpdate();

                $unitIds = $unitQuery()
                    ->where('drive_donation_id', $donation->id)
                    ->limit($donation->units_donated)
                    ->pluck('id');

                if ($unitIds->count() < $donation->units_donated) {
                    $unitIds = $unitIds->merge(
                        $unitQuery()->whereNull('drive_donation_id')->where('donor_id', $donation->donor_id)
                            ->limit($donation->units_donated - $unitIds->count())->pluck('id')
                    );
                }

                if ($unitIds->count() < $donation->units_donated) {
                    $unitIds = $unitIds->merge(
                        $unitQuery()->whereNull('drive_donation_id')->whereNotIn('id', $unitIds)
                            ->limit($donation->units_donated - $unitIds->count())->pluck('id')
                    );
                }

                if ($stockEntry && $stockEntry->units_available >= $donation->units_donated && $unitIds->count() >= $donation->units_donated) {
                    BloodUnit::whereIn('id', $unitIds)->delete();
                    $stockEntry->decrement('units_available', $donation->units_donated);

                    StockMovement::create([
                        'organization_id' => $org->id,
                        'blood_type' => $donation->blood_type,
                        'type' => 'ADJUST',
                        'change' => -$donation->units_donated,
                        'user_id' => auth()->id(),
                        'drive_id' => $drive->id,
                        'reference' => "donation removed · drive:#{$drive->id}",
                    ]);

                    $stockAdjusted = true;
                }
            }

            $donorLabel = $donation->donor_id
                ? ($donation->donor->name ?? "donor #{$donation->donor_id}")
                : ($donation->walk_in_name ?? 'walk-in');

            AuditLog::record('Donation Removed', "Deleted {$donation->units_donated} unit(s) of {$donation->blood_type} from {$donorLabel} at drive \"{$drive->title}\"".($donation->attended && ! $stockAdjusted ? ' (stock not reduced).' : '.'));

            $donation->delete();

            return $stockAdjusted;
        });

        if (! $donation->attended) {
            return back()->with('success', 'Donation record removed.');
        }

        if (! $stockAdjusted) {
            return back()->with('success', "Donation record removed. Stock was not reduced, because fewer {$donation->blood_type} units remain than this donation added.");
        }

        return back()->with('success', 'Donation record removed and stock adjusted.');
    }

    public function driveReports(Request $request)
    {
        $org = auth()->user()->organization;

        $query = DonationDrive::where('organization_id', $org->id)
            ->withCount(['driveDonations as donors_attended' => fn ($q) => $q->where('attended', true)])
            ->withSum(['driveDonations as units_collected' => fn ($q) => $q->where('attended', true)], 'units_donated');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%')
                    ->orWhere('city', 'like', '%'.$request->search.'%');
            });
        }
        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->to);
        }

        $drives = $query->orderBy('date', 'desc')->get();

        $completedCount = $drives->where('status', 'completed')->count();

        $stats = [
            'totalDrives' => $drives->count(),
            'unitsCollected' => $drives->sum('units_collected'),
            'donorsReached' => $drives->sum('donors_attended'),
            'avgUnitsPerDrive' => $completedCount > 0
                ? round($drives->where('status', 'completed')->sum('units_collected') / $completedCount)
                : 0,
        ];

        return view('organization.drives.reports', [
            'org' => $org,
            'drives' => $drives,
            'stats' => $stats,
        ]);
    }
}
