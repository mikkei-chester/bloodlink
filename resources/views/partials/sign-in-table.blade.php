{{-- One row per sign-in attempt. $events is a paginator of App\Models\LoginEvent (with user loaded when $showAccount). --}}
@php
    $tabNames = ['donor' => 'Donor and requester', 'organization' => 'Organization', 'admin' => 'Administrator'];
    $showAccount = $showAccount ?? false;
@endphp
<div class="table-responsive">
    <table class="ob-table">
        <thead>
            <tr>
                <th scope="col">When</th>
                @if ($showAccount)<th scope="col">Account</th>@endif
                <th scope="col">Result</th>
                <th scope="col">Device</th>
                <th scope="col">IP address</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($events as $event)
                @php [$label, $colour] = \App\Models\LoginEvent::RESULTS[$event->result] ?? [$event->result, 'grey']; @endphp
                <tr>
                    <td style="white-space: nowrap;">
                        <div style="font-weight: 600;">{{ $event->created_at->toDisplay()->format('M j, Y') }}</div>
                        <div class="ob-muted" title="{{ $event->created_at->diffForHumans() }}">{{ $event->created_at->toDisplay()->format('g:i A') }}</div>
                    </td>
                    @if ($showAccount)
                        <td>
                            @if ($event->user)
                                @if (($accountLink ?? false) && auth()->user()->isAdmin())
                                    <a class="ad-name" href="{{ route('admin.users.show', $event->user) }}">{{ $event->user->name }}</a>
                                @else
                                    <span style="font-weight: 600;">{{ $event->user->name }}</span>
                                @endif
                                <div class="ob-muted">{{ ucfirst($event->user->accountType()) }}</div>
                            @else
                                <span class="ob-muted">{{ $event->email_attempted }}</span>
                                <div class="ob-muted">No account with this email</div>
                            @endif
                        </td>
                    @endif
                    <td>
                        <span class="ob-badge ob-badge-{{ $colour }}">{{ $label }}</span>
                        @if ($event->new_device)
                            <span class="ob-badge ob-badge-blue" title="This account had not signed in from this kind of device before.">New device</span>
                        @endif
                        @if ($event->wrongTab())
                            <span class="ob-badge ob-badge-grey" title="Chose the {{ $tabNames[$event->tab] ?? $event->tab }} tab; the account belongs to {{ $tabNames[$event->portal] ?? $event->portal }}.">Other tab</span>
                        @endif
                    </td>
                    <td>{{ $event->device ?: 'Unknown device' }}</td>
                    <td class="ob-muted" style="font-variant-numeric: tabular-nums;">{{ $event->ip ?: 'Unknown' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $showAccount ? 5 : 4 }}" class="text-center ob-muted py-4">{{ $emptyText ?? 'No sign-ins recorded yet.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
