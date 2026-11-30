<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Notifications\BloodRequestStatusUpdated;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The steps of a blood request as the requester sees them on My Requests, with the date of each step
 * where it is known. Dates come from the request (filed, dispatched) and from the status notifications
 * the requester was sent (priority confirmed, waiting for stock, expired), since those moments are not
 * stored on the request itself.
 */
class RequestProgress
{
    /** Older notifications have no event key; their titles start with these words. */
    private const TITLE_EVENTS = [
        'The blood bank set your request' => 'priority_confirmed',
        'Your request is waiting for stock' => 'awaiting_stock',
        'Your request has expired' => 'expired',
        'Great news' => 'dispatched',
    ];

    /**
     * The status notifications a user received, grouped by request id, each as event => when.
     *
     * @return Collection<int, array<string, Carbon>>
     */
    public static function eventsFor($user): Collection
    {
        return $user->notifications()
            ->where('type', BloodRequestStatusUpdated::class)
            ->oldest()
            ->get()
            ->groupBy(fn ($n) => $n->data['request_id'] ?? 0)
            ->map(fn ($notes) => $notes->mapWithKeys(fn ($n) => [self::eventOf($n->data) => $n->created_at])
                ->except([''])
                ->all());
    }

    /**
     * @param  array<string, Carbon>  $events
     * @return array<int, array{label: string, detail: string, state: 'done'|'current'|'todo'|'closed', date: string|null}>
     */
    public static function steps(BloodRequest $request, array $events): array
    {
        $date = fn ($at) => $at?->toDisplay()->format('M j, Y');
        $confirmed = (bool) $request->priority_confirmed;
        $status = $request->status;

        $steps = [[
            'label' => 'Sent to the blood bank',
            'detail' => 'Your request and document reached '.($request->organization->org_name ?? 'the blood bank').'.',
            'state' => 'done',
            'date' => $date($request->created_at),
        ], [
            'label' => 'Priority confirmed',
            'detail' => $confirmed ? 'The blood bank reviewed your document and set the priority.' : 'The blood bank reviews your document and sets the priority.',
            'state' => $confirmed ? 'done' : ($status === 'open' ? 'current' : 'todo'),
            'date' => $confirmed ? $date($events['priority_confirmed'] ?? null) : null,
        ]];

        if ($status === 'awaiting_stock' || isset($events['awaiting_stock'])) {
            $steps[] = [
                'label' => 'Waiting for stock',
                'detail' => $status === 'awaiting_stock' ? 'Not enough bags yet. They are released as soon as stock arrives.' : 'The blood bank waited for enough bags.',
                'state' => $status === 'awaiting_stock' ? 'current' : 'done',
                'date' => $date($events['awaiting_stock'] ?? null),
            ];
        }

        $steps[] = match ($status) {
            'fulfilled' => ['label' => 'Bags released', 'detail' => 'Arrange pickup with the blood bank.', 'state' => 'done', 'date' => $date($request->dispatched_at)],
            'expired' => ['label' => 'Closed', 'detail' => 'The need-by date passed before the bags were released.', 'state' => 'closed', 'date' => $date($events['expired'] ?? $request->updated_at)],
            'cancelled' => ['label' => 'Cancelled', 'detail' => 'You cancelled this request.', 'state' => 'closed', 'date' => $date($request->updated_at)],
            default => ['label' => 'Bags released', 'detail' => 'You will be told here and by email when they are ready.', 'state' => 'todo', 'date' => null],
        };

        return $steps;
    }

    /**
     * Where a request in progress stands, in a few words, for the dashboard strip. Three steps: sent,
     * reviewed (priority set), released. "done" counts the finished ones.
     *
     * @return array{label: string, hint: string, done: int, of: int}
     */
    public static function summary(BloodRequest $request): array
    {
        return match (true) {
            $request->status === 'awaiting_stock' => ['label' => 'Waiting for stock', 'hint' => 'Released as soon as enough bags arrive.', 'done' => 2, 'of' => 3],
            (bool) $request->priority_confirmed => ['label' => 'Priority set', 'hint' => 'Being prepared for release. You will be told when it is ready.', 'done' => 2, 'of' => 3],
            default => ['label' => 'Being reviewed', 'hint' => 'The blood bank is checking your document.', 'done' => 1, 'of' => 3],
        };
    }

    private static function eventOf(array $data): string
    {
        if (isset($data['event'])) {
            return $data['event'];
        }
        foreach (self::TITLE_EVENTS as $start => $event) {
            if (str_starts_with($data['title'] ?? '', $start)) {
                return $event;
            }
        }

        return '';
    }
}
