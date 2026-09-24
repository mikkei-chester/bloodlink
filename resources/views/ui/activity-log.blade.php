<x-landingPage.sidebar heading="Activity Log" subheading="Track your recent activities and account actions">

    @php
        $activities = [
            ['icon' => 'box-arrow-in-right', 'label' => 'Logged In', 'desc' => 'You logged in to your account', 'color' => 'success'],
            ['icon' => 'file-earmark-plus', 'label' => 'Donation Request Posted', 'desc' => 'You posted a new donation request', 'color' => 'primary'],
            ['icon' => 'pencil-square', 'label' => 'Profile Updated', 'desc' => 'You updated your profile information', 'color' => 'warning'],
            ['icon' => 'droplet-fill', 'label' => 'Donation Completed', 'desc' => 'You completed a blood donation', 'color' => 'success'],
            ['icon' => 'box-arrow-right', 'label' => 'Logged Out', 'desc' => 'You logged out of your account', 'color' => 'danger'],
        ];
    @endphp

    <div class="card p-0">
        <table class="table mb-0 align-middle">
            <thead>
                <tr class="text-secondary small text-uppercase">
                    <th class="ps-3">Activity</th><th>Description</th><th class="pe-3">Date &amp; Time</th>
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
                        <td class="pe-3 text-secondary small">Aug 19, 2026 &middot; 8:49 AM</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-landingPage.sidebar>