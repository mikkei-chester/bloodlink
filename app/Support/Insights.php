<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\LoginEvent;
use App\Models\Organization;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What BloodLink's own records say about how requests, drive sign-ups, stock and sign-ins are going,
 * over the last N days, for one organization or (with no organization) the whole platform.
 *
 * Everything here is read from tables the app already keeps; nothing is estimated or predicted (the
 * demand forecast is a separate, labelled panel). The figures only describe; they never rank, delay
 * or refuse a request, a sign-up or a sign-in. A rate with too few cases behind it is returned as null,
 * and the page then says "not enough data" rather than showing a percentage of two people.
 */
class Insights
{
    /** A percentage built on fewer cases than this is not shown. */
    public const MIN_CASES = 5;

    public const PERIODS = [30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];

    public function __construct(private ?Organization $org, private int $days = 90)
    {
    }

    public static function period(mixed $value): int
    {
        return array_key_exists((int) $value, self::PERIODS) ? (int) $value : 90;
    }

    public function days(): int
    {
        return $this->days;
    }

    private function since(): Carbon
    {
        return now()->subDays($this->days);
    }

    private function percent(int $part, int $whole): ?int
    {
        return $whole >= self::MIN_CASES ? (int) round($part / $whole * 100) : null;
    }

    private function median(Collection $values): ?float
    {
        $values = $values->filter(fn ($v) => $v !== null)->sort()->values();
        $n = $values->count();

        if ($n === 0) {
            return null;
        }

        return $n % 2 ? (float) $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
    }

    /** Blood requests posted in the period. */
    public function requests(): array
    {
        $base = BloodRequest::query()
            ->when($this->org, fn ($q) => $q->where('organization_id', $this->org->id))
            ->where('created_at', '>=', $this->since());

        $byStatus = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $posted = (int) $byStatus->sum();
        $fulfilled = (int) ($byStatus['fulfilled'] ?? 0);
        $expired = (int) ($byStatus['expired'] ?? 0);

        $hours = (clone $base)->where('status', 'fulfilled')->whereNotNull('dispatched_at')->limit(5000)
            ->get(['created_at', 'dispatched_at'])
            ->map(fn ($r) => $r->created_at->diffInMinutes($r->dispatched_at, false) / 60);

        $byType = (clone $base)
            ->selectRaw("blood_type_needed as type, count(*) as posted, sum(status = 'fulfilled') as fulfilled, sum(status = 'expired') as expired")
            ->groupBy('blood_type_needed')
            ->orderByDesc('posted')
            ->get()
            ->map(fn ($r) => ['type' => $r->type, 'posted' => (int) $r->posted, 'fulfilled' => (int) $r->fulfilled, 'expired' => (int) $r->expired]);

        $waiting = BloodRequest::query()
            ->when($this->org, fn ($q) => $q->where('organization_id', $this->org->id))
            ->where('status', 'open')->where('priority_confirmed', false);

        $demo = (clone $base)
            ->where(fn ($q) => $q->where('notes', 'like', '[Demo history]%')
                ->orWhereHas('requester', fn ($r) => $r->where('email', 'like', '%@bloodlink.demo')))
            ->count();

        return [
            'posted' => $posted,
            'by_status' => $byStatus->all(),
            'fulfilled_percent' => $this->percent($fulfilled, $fulfilled + $expired),
            'closed' => $fulfilled + $expired,
            'median_hours_to_release' => $this->median($hours),
            'released_count' => $hours->count(),
            'by_type' => $byType,
            'waiting_for_priority' => (clone $waiting)->count(),
            'oldest_waiting' => (clone $waiting)->min('created_at') ? Carbon::parse((clone $waiting)->min('created_at')) : null,
            'demo' => $demo,
        ];
    }

    /** Drive sign-ups for drives dated in the period (cancelled drives left out). */
    public function driveSignups(): array
    {
        $today = now()->localDate()->toDateString();
        $from = $this->since()->localDate()->toDateString();

        $base = DB::table('drive_signups as s')
            ->join('donation_drives as d', 'd.id', '=', 's.drive_id')
            ->where('d.date', '>=', $from)
            ->where('d.status', '!=', 'cancelled')
            ->when($this->org, fn ($q) => $q->where('d.organization_id', $this->org->id));

        $total = (clone $base)->count();
        $cancelled = (clone $base)->where('s.status', 'cancelled')->count();

        // Drives that are over: who signed up and who then donated (attended is read from drive_donations).
        $past = (clone $base)->where('s.status', 'signed_up')->where('d.date', '<', $today);
        $attendedQuery = fn ($q) => $q->whereExists(fn ($e) => $e->selectRaw('1')->from('drive_donations as dd')
            ->whereColumn('dd.drive_id', 's.drive_id')->whereColumn('dd.donor_id', 's.user_id')->where('dd.attended', 1));

        $expected = (clone $past)->count();
        $attended = $attendedQuery(clone $past)->count();

        $reminded = (clone $past)->whereNotNull('s.reminded_at');
        $remindedExpected = (clone $reminded)->count();
        $remindedAttended = $attendedQuery(clone $reminded)->count();
        $unreminded = (clone $past)->whereNull('s.reminded_at');
        $unremindedExpected = (clone $unreminded)->count();
        $unremindedAttended = $attendedQuery(clone $unreminded)->count();

        $donations = DB::table('drive_donations as dd')
            ->join('donation_drives as d', 'd.id', '=', 'dd.drive_id')
            ->where('d.date', '>=', $from)->where('d.date', '<=', $today)
            ->where('dd.attended', 1)
            ->when($this->org, fn ($q) => $q->where('d.organization_id', $this->org->id));
        $donationRows = (clone $donations)->count();
        $bags = (int) (clone $donations)->sum('dd.units_donated');

        // Drives with a sign-up limit: how much of it was taken.
        $limited = DonationDrive::query()
            ->when($this->org, fn ($q) => $q->where('organization_id', $this->org->id))
            ->where('date', '>=', $from)->where('status', '!=', 'cancelled')->whereNotNull('max_signups')
            ->withCount(['signups as taken' => fn ($q) => $q->where('status', 'signed_up')])
            ->get();
        $capacity = (int) $limited->sum('max_signups');

        $drives = DonationDrive::query()
            ->when($this->org, fn ($q) => $q->where('organization_id', $this->org->id))
            ->where('date', '>=', $from)->where('date', '<', $today)->where('status', '!=', 'cancelled')
            ->count();

        return [
            'drives_held' => $drives,
            'signups' => $total,
            'cancelled' => $cancelled,
            'cancel_percent' => $this->percent($cancelled, $total),
            'expected' => $expected,
            'attended' => $attended,
            'no_shows' => $expected - $attended,
            'show_up_percent' => $this->percent($attended, $expected),
            'walk_ups' => max(0, $donationRows - $attended),
            'bags' => $bags,
            'fill_percent' => $this->percent((int) $limited->sum(fn ($d) => min($d->taken, $d->max_signups)), $capacity),
            'limited_drives' => $limited->count(),
            'reminded' => ['cases' => $remindedExpected, 'percent' => $this->percent($remindedAttended, $remindedExpected)],
            'unreminded' => ['cases' => $unremindedExpected, 'percent' => $this->percent($unremindedAttended, $unremindedExpected)],
        ];
    }

    /** Stock changes and alerts in the period. */
    public function stock(): array
    {
        $since = $this->since();
        $org = fn ($q) => $q->when($this->org, fn ($w) => $w->where('organization_id', $this->org->id));

        $moves = $org(StockMovement::query())->where('created_at', '>=', $since)
            ->selectRaw('type, sum(abs(`change`)) as bags, count(*) as n')->groupBy('type')->get()->keyBy('type');

        $intake = (int) ($moves['INTAKE']->bags ?? 0);
        $discarded = (int) ($moves['DISCARD']->bags ?? 0);

        $sources = $org(BloodUnit::query())->where('created_at', '>=', $since)
            ->selectRaw('source, count(*) as n')->groupBy('source')->pluck('n', 'source');

        $alerts = $org(StockAlert::query())->where('created_at', '>=', $since);
        $resolved = (clone $alerts)->whereNotNull('resolved_at')->limit(2000)->get(['created_at', 'resolved_at'])
            ->map(fn ($a) => $a->created_at->diffInMinutes($a->resolved_at, false) / 60);
        $alertTypes = (clone $alerts)->selectRaw('blood_type, count(*) as n')->groupBy('blood_type')->orderByDesc('n')->limit(3)->pluck('n', 'blood_type');

        return [
            'intake' => $intake,
            'dispatched' => (int) ($moves['DISPATCH']->bags ?? 0),
            'discarded' => $discarded,
            'wastage_percent' => $intake >= self::MIN_CASES ? round($discarded / $intake * 100, 1) : null,
            'corrections' => (int) ($moves['ADJUST']->n ?? 0),
            'sources' => $sources->all(),
            'alerts_opened' => (clone $alerts)->count(),
            'alerts_open_now' => $org(StockAlert::query())->whereNull('resolved_at')->count(),
            'median_alert_hours' => $this->median($resolved),
            'alert_types' => $alertTypes->all(),
        ];
    }

    /** What was done, from the audit log: by kind, by action and by person. */
    public function activity(): array
    {
        $base = AuditLog::query()
            ->when($this->org, fn ($q) => $q->whereIn('admin_id', $this->org->teamUserIds()))
            ->where('created_at', '>=', $this->since());

        $people = (clone $base)->whereNotNull('admin_id')
            ->selectRaw('admin_id, count(*) as n')->groupBy('admin_id')->orderByDesc('n')->limit(5)->pluck('n', 'admin_id');
        $names = User::whereIn('id', $people->keys())->pluck('name', 'id');

        return [
            'total' => (clone $base)->count(),
            'by_category' => AuditCategories::counts($base),
            'top_actions' => (clone $base)->selectRaw('action, count(*) as n')->groupBy('action')->orderByDesc('n')->limit(6)->pluck('n', 'action')->all(),
            'top_people' => $people->mapWithKeys(fn ($n, $id) => [$names[$id] ?? 'Deleted account' => $n])->all(),
            'by_system' => $this->org ? 0 : (clone $base)->where('by_system', true)->count(),
        ];
    }

    /**
     * Sign-ins for the platform (admin) or this organization's team. Empty team means nothing to show.
     */
    public function signIns(): array
    {
        $ids = $this->org?->teamUserIds();
        $summary = LoginHistory::summary($ids, $this->days);
        $successes = LoginEvent::query()->where('result', LoginEvent::SUCCESS)
            ->when($ids !== null, fn ($q) => $q->whereIn('user_id', $ids));

        $out = [
            'summary' => $summary,
            'active_7' => (clone $successes)->where('created_at', '>=', now()->subDays(7))->distinct()->count('user_id'),
            'active_30' => (clone $successes)->where('created_at', '>=', now()->subDays(30))->distinct()->count('user_id'),
        ];

        if ($this->org) {
            // Team members who have not signed in for 30 days (or never since the record began).
            $recent = (clone $successes)->where('created_at', '>=', now()->subDays(30))->pluck('user_id')->unique();
            $out['dormant'] = $this->org->teamUsers()->reject(fn ($u) => $recent->contains($u->id))->pluck('name')->values()->all();
        } else {
            $out['most_failed'] = LoginEvent::with('user')
                ->whereIn('result', [LoginEvent::FAILED, LoginEvent::LOCKED])
                ->where('created_at', '>=', $this->since())
                ->selectRaw('user_id, email_attempted, count(*) as n')
                ->groupBy('user_id', 'email_attempted')->orderByDesc('n')->limit(5)->get()
                ->map(fn ($r) => ['who' => $r->user?->name ?? ($r->email_attempted.' (no account)'), 'n' => (int) $r->n]);
        }

        return $out;
    }

    /** One row per approved organization, for the admin comparison. Platform view only. */
    public function organizations(): Collection
    {
        $since = $this->since();

        $requests = BloodRequest::where('created_at', '>=', $since)
            ->selectRaw("organization_id, count(*) as posted, sum(status = 'fulfilled') as fulfilled, sum(status = 'expired') as expired")
            ->groupBy('organization_id')->get()->keyBy('organization_id');

        $hours = BloodRequest::where('created_at', '>=', $since)->where('status', 'fulfilled')->whereNotNull('dispatched_at')
            ->get(['organization_id', 'created_at', 'dispatched_at'])
            ->groupBy('organization_id')
            ->map(fn ($rows) => $this->median($rows->map(fn ($r) => $r->created_at->diffInMinutes($r->dispatched_at, false) / 60)));

        $moves = StockMovement::where('created_at', '>=', $since)->whereIn('type', ['INTAKE', 'DISCARD'])
            ->selectRaw('organization_id, type, sum(abs(`change`)) as bags')->groupBy('organization_id', 'type')->get()
            ->groupBy('organization_id');

        $openAlerts = StockAlert::whereNull('resolved_at')->selectRaw('organization_id, count(*) as n')->groupBy('organization_id')->pluck('n', 'organization_id');

        return Organization::where('verification_status', 'approved')->orderBy('org_name')->get()->map(function ($org) use ($requests, $hours, $moves, $openAlerts) {
            $r = $requests[$org->id] ?? null;
            $m = ($moves[$org->id] ?? collect())->pluck('bags', 'type');
            $closed = (int) ($r->fulfilled ?? 0) + (int) ($r->expired ?? 0);
            $intake = (int) ($m['INTAKE'] ?? 0);

            return [
                'id' => $org->id,
                'name' => $org->org_name,
                'posted' => (int) ($r->posted ?? 0),
                'fulfilled_percent' => $this->percent((int) ($r->fulfilled ?? 0), $closed),
                'median_hours' => $hours[$org->id] ?? null,
                'wastage_percent' => $intake >= self::MIN_CASES ? round((int) ($m['DISCARD'] ?? 0) / $intake * 100, 1) : null,
                'open_alerts' => (int) ($openAlerts[$org->id] ?? 0),
            ];
        });
    }

    /** "3 h 20 min", "2.4 days": hours in the unit that reads best. */
    public static function duration(?float $hours): string
    {
        if ($hours === null) {
            return 'Not enough data';
        }
        if ($hours < 1) {
            return max(1, (int) round($hours * 60)).' min';
        }
        if ($hours < 48) {
            return rtrim(rtrim(number_format($hours, 1), '0'), '.').' h';
        }

        return number_format($hours / 24, 1).' days';
    }
}
