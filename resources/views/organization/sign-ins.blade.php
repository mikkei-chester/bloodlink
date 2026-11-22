<x-layouts.organization heading="Team sign-ins" subheading="When your team last signed in, and any failed attempts">

    @include('organization.partials.ui')

    <div class="ob" style="max-width: 62rem; margin: 0 auto;">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Team sign-ins</h1>
                <p class="ob-head-sub">Sign-ins by the people who work for {{ $org->org_name }}, kept for {{ $retention }} days. Visible to the owner and managers only.</p>
            </div>
        </div>

        @include('partials.sign-in-summary')

        <div class="ob-panel mb-3">
            <div class="ob-panel-head">
                <h2 class="ob-panel-title"><i class="ph ph-users"></i> Your team</h2>
                <a href="{{ route('organization.staff.index') }}" class="ob-link">Manage staff</a>
            </div>
            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Last signed in</th><th scope="col">Failed attempts (30 days)</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($team as $member)
                            @php
                                $last = $lastByUser[$member->id] ?? null;
                                $last = $last ? \Illuminate\Support\Carbon::parse($last) : null;
                                $failed = (int) ($failedByUser[$member->id] ?? 0);
                            @endphp
                            <tr>
                                <td style="font-weight: 600;">{{ $member->name }}</td>
                                <td>{{ ucfirst($member->organizationRole() ?? 'staff') }}</td>
                                <td>
                                    @if ($last)
                                        {{ $last->toDisplay()->format('M j, Y g:i A') }}
                                        @if ($last->lt(now()->subDays(30)))
                                            <span class="ob-badge ob-badge-amber">Over 30 days ago</span>
                                        @endif
                                    @else
                                        <span class="ob-muted">Not recorded yet</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($failed > 0)
                                        <span class="ob-badge ob-badge-amber">{{ $failed }}</span>
                                    @else
                                        <span class="ob-muted">None</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ob-panel">
            <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-clock-counter-clockwise"></i> Every attempt</h2></div>
            @include('partials.sign-in-table', ['showAccount' => true, 'emptyText' => 'No sign-ins recorded for your team yet.'])
        </div>

        <div class="mt-3 ob-pagination">{{ $events->links() }}</div>
    </div>

</x-layouts.organization>
