<x-landingPage.adminSidebar heading="Audit Log" subheading="Track admin and system actions">

    @php
        $activities = [
            ['icon' => 'patch-check-fill', 'label' => 'Organization Approved', 'desc' => 'Rivera Hospital was approved', 'color' => 'success', 'time' => '2 hours ago'],
            ['icon' => 'person-check-fill', 'label' => 'Donor Verified', 'desc' => 'Rene Baterbonia\'s donor card was approved', 'color' => 'success', 'time' => '5 hours ago'],
            ['icon' => 'x-circle-fill', 'label' => 'Organization Rejected', 'desc' => 'Unverified clinic registration rejected', 'color' => 'danger', 'time' => '1 day ago'],
            ['icon' => 'shield-lock-fill', 'label' => 'Role Changed', 'desc' => 'User promoted to admin', 'color' => 'warning', 'time' => '2 days ago'],
            ['icon' => 'trash-fill', 'label' => 'User Deleted', 'desc' => 'Inactive test account removed', 'color' => 'danger', 'time' => '3 days ago'],
        ];
    @endphp

    <div class="alert alert-warning small">
        This page currently shows placeholder entries — there's no <code>audit_logs</code> table yet to record real admin actions. Let me know when you want this wired up for real.
    </div>

    <div class="card p-0">
        <table class="table mb-0 align-middle">
            <thead>
                <tr class="text-secondary small text-uppercase">
                    <th class="ps-3">Action</th><th>Description</th><th class="pe-3">When</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($activities as $a)
                    <tr>
                        <td class="ps-3">
                            <i class="bi bi-{{ $a['icon'] }} text-{{ $a['color'] }} me-2"></i>
                            <span class="fw-semibold">{{ $a['label'] }}</span>
                        </td>
                        <td class="text-secondary small">{{ $a['desc'] }}</td>
                        <td class="pe-3 text-secondary small">{{ $a['time'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</x-landingPage.adminSidebar>