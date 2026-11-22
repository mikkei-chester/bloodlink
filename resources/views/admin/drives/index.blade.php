<x-layouts.admin heading="Drives" subheading="Donation drives across every organization">

    @php
        $isFiltered = $status || $organizationId || $search !== '';
        $tabs = ['' => ['All', $counts->sum()]];
        foreach ($statuses as $key => [$label]) {
            $tabs[$key] = [$label, (int) ($counts[$key] ?? 0)];
        }
        // Tabs keep the other filters, so a count always matches what the tab then shows.
        $keep = array_filter(['organization' => $organizationId, 'q' => $search], fn ($v) => $v !== null && $v !== '');
    @endphp

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Drives</h1>
                <p class="ob-head-sub">
                    {{ number_format($drives->total()) }} drive{{ $drives->total() === 1 ? '' : 's' }}{{ $isFiltered ? ' match the filters' : ' posted by organizations' }}.
                    Read-only: each organization runs its own drives, and only counts are shown here.
                </p>
            </div>
        </div>

        @include('admin.partials.ui')

        <div class="ob-panel">
            <div class="ad-tabs mb-3">
                @foreach ($tabs as $key => [$label, $count])
                    <a href="{{ route('admin.drives.index', $keep + ($key ? ['status' => $key] : [])) }}" class="ad-tab {{ ($status ?? '') === $key ? 'active' : '' }}" @if (($status ?? '') === $key) aria-current="true" @endif>
                        {{ $label }} <span class="cnt">{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.drives.index') }}" class="ad-toolbar mt-0">
                @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <input type="search" name="q" class="ob-input form-control search" value="{{ $search }}" placeholder="Drive title, city or address..." aria-label="Search by drive title, city or address">
                <select name="organization" class="ob-input form-select" style="width:auto; max-width:16rem;" aria-label="Organization">
                    <option value="">Any organization</option>
                    @foreach ($organizations as $id => $name)
                        <option value="{{ $id }}" @selected($organizationId === $id)>{{ $name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('admin.drives.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Drive</th>
                            <th>Organization</th>
                            <th>When</th>
                            <th>Signed up</th>
                            <th>Attended</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($drives as $drive)
                            @php [$statusLabel, $statusClass] = $statuses[$drive->status] ?? [ucfirst($drive->status), 'ob-badge-grey']; @endphp
                            <tr id="drive-{{ $drive->id }}">
                                <td>
                                    <a href="{{ route('admin.drives.show', $drive) }}" class="ad-name">{{ $drive->title }}</a>
                                    <div class="ob-muted">{{ $drive->city ?: 'No city given' }}</div>
                                </td>
                                <td>{{ $drive->organization->org_name ?? 'Deleted organization' }}</td>
                                <td>
                                    {{ $drive->date->format('M j, Y') }}
                                    <div class="ob-muted">{{ $drive->timeRange() }}</div>
                                </td>
                                <td>{{ $drive->signups_count }}@if ($drive->max_signups) <span class="ob-muted">of {{ $drive->max_signups }}</span>@endif</td>
                                <td>{{ $drive->attended_count }}@if ((int) $drive->bags_sum > 0) <span class="ob-muted">&middot; {{ (int) $drive->bags_sum }} bag{{ (int) $drive->bags_sum === 1 ? '' : 's' }}</span>@endif</td>
                                <td><span class="ob-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.drives.show', $drive) }}" class="ob-btn ob-btn-sm">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center ob-muted py-4">{{ $isFiltered ? 'No drives match these filters.' : 'No donation drives have been posted yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 ob-pagination">{{ $drives->links() }}</div>

    </div>

</x-layouts.admin>
