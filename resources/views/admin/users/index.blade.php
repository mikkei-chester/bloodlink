<x-layouts.admin heading="Users" subheading="All registered accounts">

    @php
        $isFiltered = request()->anyFilled(['q', 'type']);
    @endphp

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Users</h1>
                <p class="ob-head-sub">{{ number_format($users->total()) }} account{{ $users->total() === 1 ? '' : 's' }}{{ $isFiltered ? ' match the filters' : ' registered' }}. Each one is a member, an organization account or an administrator.</p>
            </div>
        </div>

        @include('admin.partials.ui')

        <div class="ob-panel">
            <form method="GET" action="{{ route('admin.users.index') }}" class="ad-toolbar mt-0">
                <input type="search" name="q" class="ob-input form-control search" value="{{ request('q') }}" placeholder="Search by name or email..." aria-label="Search by name or email">
                <select name="type" class="ob-input form-select" style="width:auto;" aria-label="Account type">
                    <option value="">All accounts</option>
                    <option value="member" @selected(request('type') === 'member')>Members</option>
                    <option value="donor" @selected(request('type') === 'donor')>Members with a donor card</option>
                    <option value="organization" @selected(request('type') === 'organization')>Organization accounts</option>
                    <option value="admin" @selected(request('type') === 'admin')>Administrators</option>
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('admin.users.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th>Type</th>
                            <th>Joined</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>
                                    <div class="ad-who">
                                        <x-avatar :user="$user" class="ad-initial" />
                                        <div style="min-width:0;">
                                            <a href="{{ route('admin.users.show', $user) }}" class="ad-name">{{ $user->name }}</a>
                                            @if ($user->isSuspended())<span class="ob-badge ob-badge-amber ms-1"><i class="ph-fill ph-pause-circle"></i> Suspended</span>@endif
                                            <div class="ob-muted">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($user->role === 'admin')
                                        <span class="ob-badge ob-badge-red"><i class="ph ph-shield"></i> Administrator</span>
                                    @elseif ($user->organization)
                                        <span class="ob-badge ob-badge-blue"><i class="ph ph-buildings"></i> Organization</span>
                                        <div class="ob-muted mt-1">{{ $user->organization->org_name }}</div>
                                    @else
                                        <span class="ob-badge ob-badge-grey"><i class="ph ph-user"></i> Member</span>
                                        @if ($user->donorProfile)
                                            <div class="ob-muted mt-1">Donor card, {{ $user->donorProfile->blood_type }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ $user->created_at->toDisplay()->format('M j, Y') }}</td>
                                <td class="text-end"><a href="{{ route('admin.users.show', $user) }}" class="ob-btn ob-btn-sm">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center ob-muted py-4">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 ob-pagination">{{ $users->links() }}</div>

    </div>

</x-layouts.admin>
