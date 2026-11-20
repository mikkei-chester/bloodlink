<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\DonorCall;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\DonationRecorded;
use App\Support\DemandForecast;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The unit ledger from the stock page: stock levels, movement history, intake, dispatch and per-unit actions. Units, counter and movement are always written together in one transaction.
 */
class StockController extends OrganizationController
{
    public function stock()
    {
        $org = auth()->user()->organization;

        $stock = BloodStock::where('organization_id', $org->id)->get()->keyBy('blood_type');

        // Only the latest few are shown here; the full history has its own page.
        $movements = StockMovement::with('actor')
            ->where('organization_id', $org->id)
            ->latest()
            ->limit(6)
            ->get();

        $movementTotal = StockMovement::where('organization_id', $org->id)->count();

        $expiringUnits = BloodUnit::with('donor')
            ->where('organization_id', $org->id)
            ->where('status', 'available')
            // Already expired units are included so they can be discarded.
            ->whereDate('expires_at', '<=', now()->localDate()->addDays(config('blood.expiring_soon_days'))->toDateString())
            ->orderBy('expires_at')
            ->orderBy('created_at')
            ->get();

        $stats = [
            'totalStock' => $stock->sum('units_available'),
            'expiringSoon' => $expiringUnits->count(),
            'unitsThisWeek' => (int) StockMovement::where('organization_id', $org->id)
                ->where('type', 'INTAKE')
                // Since Monday 00:00 Manila time (Monday in UTC starts at 08:00 here).
                ->where('created_at', '>=', now()->toDisplay()->startOfWeek()->utc())
                ->sum('change'),
            'wastage' => $this->wastage($org),
        ];

        return view('organization.stock.index', [
            'org' => $org,
            'stock' => $stock,
            'movements' => $movements,
            'movementTotal' => $movementTotal,
            'expiringUnits' => $expiringUnits,
            'stats' => $stats,
            'stockStatus' => $this->stockStatus($stock, $org),
            // Next month's expected requests against bags on hand (advisory, never used to rank requests).
            'openAlerts' => StockAlert::open()->where('organization_id', $org->id)
                ->orderByRaw("FIELD(status, 'out_of_stock', 'critical', 'low')")->latest('id')->get(),
            'outlook' => DemandForecast::outlook($org, $stock->map(fn ($s) => (int) $s->units_available)),
            'forecastDemo' => DemandForecast::demoRequests($org),
            // Donor calls still inside the cooldown, so the page can say when each type was last called.
            'recentCalls' => DonorCall::where('organization_id', $org->id)
                ->where('created_at', '>=', now()->subHours((int) config('blood.donor_alerts.call_cooldown_hours')))
                ->latest()->get()->unique('blood_type')->keyBy('blood_type'),
            'bloodTypes' => $this->bloodTypes,
            'mismatches' => self::counterMismatches($org),
        ]);
    }

    /**
     * Units discarded (expired or unusable) against units taken in over the wastage window.
     */
    private function wastage($org): array
    {
        $since = now()->subDays(config('blood.wastage_window_days'));
        $totals = StockMovement::where('organization_id', $org->id)
            ->whereIn('type', ['INTAKE', 'DISCARD'])
            ->where('created_at', '>=', $since)
            ->selectRaw('type, sum(abs(`change`)) as units')
            ->groupBy('type')
            ->pluck('units', 'type');

        $intake = (int) ($totals['INTAKE'] ?? 0);
        $discarded = (int) ($totals['DISCARD'] ?? 0);

        return [
            'discarded' => $discarded,
            'intake' => $intake,
            'percent' => $intake > 0 ? round($discarded / $intake * 100, 1) : null,
            'days' => (int) config('blood.wastage_window_days'),
        ];
    }

    public function stockMovements(Request $request)
    {
        $org = auth()->user()->organization;

        $types = ['INTAKE', 'DISPATCH', 'DISCARD', 'ADJUST'];
        $type = in_array($request->input('type'), $types, true) ? $request->input('type') : null;
        $bloodType = in_array($request->input('blood_type'), $this->bloodTypes, true) ? $request->input('blood_type') : null;

        $movements = StockMovement::with('actor')
            ->where('organization_id', $org->id)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($bloodType, fn ($q) => $q->where('blood_type', $bloodType))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('organization.stock.movements', [
            'org' => $org,
            'movements' => $movements,
            'types' => $types,
            'type' => $type,
            'bloodType' => $bloodType,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function recordIntake(Request $request)
    {
        $org = auth()->user()->organization;

        // Sources: walk_in is a donor without a BloodLink account (name typed by staff), drive is a
        // registered member found by search (the stored value keeps its old name; donations at one of
        // the organization's drives are logged from the drive's page), transfer is bags from another
        // facility, named by staff (picked from BloodLink's verified facilities or typed).
        $today = now()->localDate();
        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units' => 'required|integer|min:1|max:100',
            'source' => 'nullable|string|in:drive,walk_in,transfer',
            'reference_id' => 'nullable|required_if:source,drive|prohibited_unless:source,drive|integer',
            'transfer_from' => 'nullable|required_if:source,transfer|string|max:120',
            'walk_in_name' => 'nullable|string|max:255',
            'collected_on' => 'nullable|date|before_or_equal:'.$today->toDateString().'|after:'.$today->copy()->subYear()->toDateString(),
            'expires_at' => 'nullable|date|before:'.$today->copy()->addYear()->toDateString(),
            'volume_ml' => 'nullable|integer|min:'.config('blood.bag_volume_min_ml').'|max:'.config('blood.bag_volume_max_ml'),
        ], [
            'reference_id.required_if' => 'Choose the registered member who gave the blood, or pick "Walk-in donor" instead.',
            'reference_id.prohibited_unless' => 'A transfer is recorded by the facility\'s name, not a number.',
            'transfer_from.required_if' => 'Say which facility the bags came from.',
        ]);

        $source = $data['source'] ?? 'walk_in';
        $volume = (int) ($data['volume_ml'] ?? config('blood.bag_volume_ml'));
        $units = (int) $data['units'];

        // Without an expiry date from the bag's label, the bag keeps the configured shelf life from the
        // day it was collected (today unless staff say otherwise). Bags already past it are refused.
        $collectedOn = isset($data['collected_on']) ? Carbon::parse($data['collected_on']) : $today;
        $expiresAt = $data['expires_at'] ?? $collectedOn->copy()->addDays(config('blood.shelf_life_days'))->toDateString();
        if ($expiresAt <= $today->toDateString()) {
            return back()->withInput()->withErrors(['expires_at' => 'These bags would already be expired. Check the collection date or the expiry date on the label.']);
        }

        // A registered donor must be a member; admin and organization accounts are never credited.
        // A transfer names the facility it came from, never a donor.
        $donorId = null;
        $reference = null;
        if ($source === 'drive') {
            if (! User::find($data['reference_id'])?->isMember()) {
                return back()->withInput()->withErrors(['reference_id' => 'Only a BloodLink member can be recorded as the donor.']);
            }
            // One person gives one bag per donation, as on a drive; more bags at once go in as a walk-in or transfer.
            if ($units !== (int) config('blood.bags_per_donation')) {
                return back()->withInput()->withErrors(['units' => 'A member gives one bag per donation. Record each donation on its own.']);
            }
            $donorId = (int) $data['reference_id'];
            $reference = 'registered donor';
        } elseif ($source === 'transfer') {
            $reference = 'Transfer from '.self::facilityName($data['transfer_from']);
        } elseif ($source === 'walk_in' && filled($data['walk_in_name'] ?? null)) {
            $reference = 'walk-in: '.trim($data['walk_in_name']);
        }

        $donation = null;
        $numbers = DB::transaction(function () use ($org, $data, $source, $expiresAt, $donorId, $reference, $units, $volume, $collectedOn, &$donation) {
            // A registered member's bag is a donation of theirs: it goes into their Donation History,
            // dashboard count and certificates like a drive or request donation, and the bag links to it.
            if ($donorId) {
                $donation = Donation::create([
                    'donor_id' => $donorId,
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'units' => $units,
                    'donation_date' => $collectedOn->toDateString(),
                    'location' => $org->facility_address ?: $org->org_name,
                ]);
            }

            $numbers = [];
            for ($i = 0; $i < $units; $i++) {
                $numbers[] = BloodUnit::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'volume_ml' => $volume,
                    'source' => $source,
                    'donor_id' => $donorId,
                    'donation_id' => $donation?->id,
                    'expires_at' => $expiresAt,
                    'status' => 'available',
                ])->unit_number;
            }

            $stock = BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            );
            $stock->increment('units_available', $data['units']);

            if ($donorId) {
                // Same as a drive donation: giving blood verifies the donor and starts their waiting
                // period, so "Call donors" and request alerts skip them until they can give again.
                // A blood type already on their card is kept, and an older collection date never
                // replaces a newer donation already on record.
                $profile = DonorProfile::firstOrNew(['user_id' => $donorId], ['blood_type' => $data['blood_type']]);
                $profile->fill([
                    'verification_status' => 'approved',
                    'verified_at' => now(),
                    'verified_by' => auth()->id(),
                ]);
                if (! $profile->last_donation_date || $profile->last_donation_date->lt($collectedOn)) {
                    $profile->last_donation_date = $collectedOn->toDateString();
                }
                // is_available is left alone: a new card defaults to available, and a donor who turned it off keeps that choice.
                $profile->save();
            }

            $via =['walk_in' => 'a walk-in donor', 'drive' => 'a registered donor', 'transfer' => 'a transfer'][$source]
                .($source === 'transfer' ? ' from '.self::facilityName($data['transfer_from']) : '');
            AuditLog::record('Stock Intake', "Added {$data['units']} bag(s) of {$data['blood_type']} from {$via} (".self::bagRange($numbers).').');

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type' => $data['blood_type'],
                'type' => 'INTAKE',
                'change' => $units,
                'user_id' => auth()->id(),
                'reference' => $reference ?? str_replace('_', ' ', $source),
            ]);

            return $numbers;
        });

        $donation?->donor?->notify(new DonationRecorded($donation));

        return back()->with('success', "Added {$units} bag(s) of {$data['blood_type']} to stock: ".self::bagRange($numbers).'.');
    }

    /**
     * The transfer facility picker on Record intake and Log dispatch: verified facilities other than
     * this one, by name or city. Staff may also type a facility that is not on BloodLink.
     */
    public function searchFacilities(Request $request)
    {
        $org = auth()->user()->organization;

        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $facilities = Organization::where('verification_status', 'approved')
            ->whereKeyNot($org->id)
            ->where(fn ($query) => $query->where('org_name', 'like', '%'.$q.'%')->orWhere('city', 'like', '%'.$q.'%'))
            ->orderBy('org_name')
            ->limit(10)
            ->get(['id', 'org_name', 'city']);

        return response()->json($facilities->map(fn (Organization $f) => [
            'name' => $f->org_name,
            'city' => $f->city,
            'label' => self::facilityName($f->org_name.($f->city ? ", {$f->city}" : '')),
        ])->values());
    }

    /**
     * A facility name as staff typed or picked it, with spaces tidied, for a movement's reference.
     */
    private static function facilityName(string $name): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', $name)), 120, '');
    }

    /**
     * "BL-3-2026-000012" for one bag, "BL-3-2026-000012 to BL-3-2026-000014" for several.
     */
    private static function bagRange(array $numbers): string
    {
        return count($numbers) > 1 ? reset($numbers).' to '.end($numbers) : (string) reset($numbers);
    }

    public function recordDispatch(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units' => 'required|integer|min:1|max:100',
            'reason' => 'required|in:hospital_order,expired_discarded,transfer',
            // Bags for a BloodLink request are issued from the request's page, which checks the
            // priority, issues the whole request, closes it and tells the requester. Doing it here
            // left the request open, so the same request could take bags twice.
            'request_id' => 'prohibited',
            'transfer_to' => 'nullable|required_if:reason,transfer|string|max:120',
        ], [
            'request_id.prohibited' => 'Bags for a BloodLink request are issued from that request\'s page.',
            'transfer_to.required_if' => 'Say which facility the bags are going to.',
        ]);

        $units = (int) $data['units'];
        $movementType = $data['reason'] === 'expired_discarded' ? 'DISCARD' : 'DISPATCH';
        $unitStatus = $data['reason'] === 'expired_discarded' ? 'expired' : 'used';

        $reasonLabels = [
            'hospital_order' => 'Hospital Order',
            'expired_discarded' => 'Expired/Discarded',
            'transfer' => 'Transfer',
        ];
        $reasonLabel = $reasonLabels[$data['reason']];
        $reference = $data['reason'] === 'transfer'
            ? 'Transfer to '.self::facilityName($data['transfer_to'])
            : $reasonLabel;

        try {
            DB::transaction(function () use ($org, $data, $units, $movementType, $unitStatus, $reference) {
                // FIFO: soonest expiry first, then earliest intake. Orders and transfers only take
                // unexpired units; a discard takes expired units too, and takes those first.
                $batch = BloodUnit::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->where('status', 'available')
                    ->when($data['reason'] !== 'expired_discarded', fn ($q) => $q->whereDate('expires_at', '>=', now()->localDate()->toDateString()))
                    ->orderBy('expires_at')
                    ->orderBy('created_at')
                    ->lockForUpdate()
                    ->limit($units)
                    ->get();

                if ($batch->count() < $units) {
                    throw new \RuntimeException(
                        "Not enough non-expired {$data['blood_type']} stock. Available: {$batch->count()}, requested: {$units}."
                    );
                }

                BloodUnit::whereIn('id', $batch->pluck('id'))->update(['status' => $unitStatus]);

                $stock = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->units_available < $units) {
                    throw new \RuntimeException(
                        "Stock count for {$data['blood_type']} is out of sync or too low."
                    );
                }

                $stock->decrement('units_available', $units);

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'type' => $movementType,
                    'change' => -$units,
                    'user_id' => auth()->id(),
                    'reference' => $reference,
                ]);

                AuditLog::record('Stock '.ucfirst(strtolower($movementType)), "Removed {$units} unit(s) of {$data['blood_type']} from stock ({$reference}).");
            });
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->with('stock_tab', 'dispatch');
        }

        return back()
            ->with('success', "Logged {$movementType}: {$units} unit(s) of {$data['blood_type']} ({$reasonLabel}).")
            ->with('stock_tab', 'dispatch');
    }

    public function recordUnitAction(Request $request, BloodUnit $unit)
    {
        $org = auth()->user()->organization;
        abort_unless($unit->organization_id === $org->id, 403);

        $data = $request->validate([
            'action' => 'required|in:discard,priority_dispatch',
        ]);

        if ($unit->status !== 'available') {
            return back()
                ->with('error', "Bag {$unit->unit_number} is no longer available.")
                ->with('open_expiring_panel', true);
        }

        $isDiscard = $data['action'] === 'discard';

        if (! $isDiscard && $unit->expires_at->lt(now()->localDate())) {
            return back()
                ->with('error', "Bag {$unit->unit_number} has expired and can only be discarded.")
                ->with('open_expiring_panel', true);
        }

        $movementType = $isDiscard ? 'DISCARD' : 'DISPATCH';
        $unitStatus = $isDiscard ? 'expired' : 'used';
        $reference = $isDiscard ? 'Expired/Discarded' : 'Priority Dispatch';

        try {
            DB::transaction(function () use ($org, $unit, $movementType, $unitStatus, $reference) {
                $locked = BloodUnit::whereKey($unit->id)
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->first();

                if (! $locked) {
                    throw new \RuntimeException("Bag {$unit->unit_number} is no longer available.");
                }

                $locked->update(['status' => $unitStatus]);

                $stock = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $locked->blood_type)
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->units_available < 1) {
                    throw new \RuntimeException("Stock count for {$locked->blood_type} is out of sync or too low.");
                }

                $stock->decrement('units_available');

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type' => $locked->blood_type,
                    'type' => $movementType,
                    'change' => -1,
                    'user_id' => auth()->id(),
                    'reference' => "{$reference} · unit:#{$locked->id}",
                ]);

                AuditLog::record('Stock '.ucfirst(strtolower($movementType)), "Removed bag {$locked->unit_number} ({$locked->blood_type}) from stock ({$reference}).");
            });
        } catch (\RuntimeException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->with('open_expiring_panel', true);
        }

        $label = $isDiscard ? 'Discarded' : 'Priority dispatched';

        return back()
            ->with('success', "{$label} 1 bag of {$unit->blood_type} ({$unit->unit_number}).")
            ->with('open_expiring_panel', true);
    }

    /**
     * Why a bag found missing or unusable in a physical count is taken out of stock.
     */
    public const CORRECTION_REASONS = [
        'missing' => 'Missing',
        'damaged' => 'Damaged or leaking',
        'mislabelled' => 'Mislabelled',
        'other' => 'Other',
    ];

    /**
     * The count page: one blood type's bags on hand, to compare with the shelf and take out the ones
     * that are not there. Bags found that the system does not know about go through Record intake.
     */
    public function count(Request $request)
    {
        $org = auth()->user()->organization;

        $bloodType = in_array($request->input('blood_type'), $this->bloodTypes, true) ? $request->input('blood_type') : $this->bloodTypes[0];

        $bags = BloodUnit::with('donor')
            ->where('organization_id', $org->id)
            ->where('blood_type', $bloodType)
            ->where('status', 'available')
            ->orderBy('expires_at')
            ->orderBy('unit_number')
            ->get();

        return view('organization.stock.count', [
            'org' => $org,
            'bloodType' => $bloodType,
            'bags' => $bags,
            'mismatches' => self::counterMismatches($org),
            'bagsByType' => BloodUnit::where('organization_id', $org->id)->where('status', 'available')
                ->selectRaw('blood_type, count(*) as total')->groupBy('blood_type')->pluck('total', 'blood_type'),
            'reasons' => self::CORRECTION_REASONS,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function correctCount(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'unit_ids' => 'required|array|min:1|max:200',
            'unit_ids.*' => 'integer|distinct',
            'reason' => 'required|in:'.implode(',', array_keys(self::CORRECTION_REASONS)),
            'note' => 'nullable|required_if:reason,other|string|max:150',
        ], [
            'unit_ids.required' => 'Tick the bags that are not on the shelf or cannot be used.',
            'note.required_if' => 'Say what happened when the reason is Other.',
        ]);

        $ids = array_map('intval', $data['unit_ids']);
        $note = trim((string) ($data['note'] ?? ''));
        $reason = self::CORRECTION_REASONS[$data['reason']].($note !== '' ? ": {$note}" : '');

        try {
            $numbers = DB::transaction(function () use ($org, $data, $ids, $reason) {
                $batch = BloodUnit::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->where('status', 'available')
                    ->whereIn('id', $ids)
                    ->orderBy('unit_number')
                    ->lockForUpdate()
                    ->get();

                if ($batch->count() !== count($ids)) {
                    throw new \RuntimeException('Some of those bags are no longer in your '.$data['blood_type'].' stock. Nothing was changed; check the list again.');
                }

                $stock = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->units_available < $batch->count()) {
                    throw new \RuntimeException("The {$data['blood_type']} counter is lower than the bags listed. Fix the counter first, then correct the count.");
                }

                BloodUnit::whereIn('id', $batch->pluck('id'))->update(['status' => 'removed']);
                $stock->decrement('units_available', $batch->count());

                $numbers = $batch->pluck('unit_number')->all();
                $shown = count($numbers) > 3
                    ? implode(', ', array_slice($numbers, 0, 3)).' and '.(count($numbers) - 3).' more'
                    : implode(', ', $numbers);

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'type' => 'ADJUST',
                    'change' => -$batch->count(),
                    'user_id' => auth()->id(),
                    'reference' => Str::limit("Count corrected ({$reason}) · {$shown}", 255, ''),
                ]);

                AuditLog::record('Stock Corrected', "Took {$batch->count()} {$data['blood_type']} bag(s) out of stock after a count ({$reason}): ".implode(', ', $numbers).'.');

                return $numbers;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('organization.stock.count', ['blood_type' => $data['blood_type']])
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $n = count($numbers);

        return redirect()->route('organization.stock.count', ['blood_type' => $data['blood_type']])
            ->with('success', "Took {$n} {$data['blood_type']} bag".($n === 1 ? '' : 's').' out of stock ('.self::CORRECTION_REASONS[$data['reason']].').');
    }

    /**
     * Sets one type's counter to the bags actually available, as bloodlink:reconcile-stock --fix
     * does, but for this organization only and in the staff member's name.
     */
    public function fixCounter(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
        ]);
        $type = $data['blood_type'];

        $result = DB::transaction(function () use ($org, $type) {
            $stock = BloodStock::where('organization_id', $org->id)->where('blood_type', $type)->lockForUpdate()->first()
                ?? BloodStock::create(['organization_id' => $org->id, 'blood_type' => $type, 'units_available' => 0]);

            $available = BloodUnit::where('organization_id', $org->id)
                ->where('blood_type', $type)
                ->where('status', 'available')
                ->lockForUpdate()
                ->count();
            $counter = (int) $stock->units_available;

            if ($counter === $available) {
                return null;
            }

            $stock->update(['units_available' => $available]);

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type' => $type,
                'type' => 'ADJUST',
                'change' => $available - $counter,
                'user_id' => auth()->id(),
                'reference' => "Counter corrected: was {$counter}, bags available {$available}",
            ]);

            AuditLog::record('Stock Counter Corrected', "{$type} counter corrected from {$counter} to {$available} to match the bags available.");

            return [$counter, $available];
        });

        $back = redirect()->route('organization.stock.count', ['blood_type' => $type]);

        return $result === null
            ? $back->with('success', "The {$type} counter already matches the bags available.")
            : $back->with('success', "The {$type} counter now says {$result[1]} (it said {$result[0]}).");
    }

    /**
     * Blood types whose counter does not equal the available bags: [type => [counter, bags]].
     */
    public static function counterMismatches($org): array
    {
        $bags = BloodUnit::where('organization_id', $org->id)->where('status', 'available')
            ->selectRaw('blood_type, count(*) as total')->groupBy('blood_type')->pluck('total', 'blood_type');
        $counters = BloodStock::where('organization_id', $org->id)->pluck('units_available', 'blood_type');

        $mismatches = [];
        foreach ($counters->keys()->merge($bags->keys())->unique()->sort() as $type) {
            $counter = (int) ($counters[$type] ?? 0);
            $available = (int) ($bags[$type] ?? 0);
            if ($counter !== $available) {
                $mismatches[$type] = [$counter, $available];
            }
        }

        return $mismatches;
    }
}
