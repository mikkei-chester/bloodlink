<x-landingPage.adminSidebar heading="Audit Log" subheading="Track admin actions across the platform">

    <div class="card p-0">
        <table class="table mb-0 align-middle">
            <thead>
                <tr class="text-secondary small text-uppercase">
                    <th class="ps-3">Action</th><th>Description</th><th>By</th><th class="pe-3">When</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $log->action }}</td>
                        <td class="text-secondary small">{{ $log->description }}</td>
                        <td class="text-secondary small">{{ $log->admin->name ?? '—' }}</td>
                        <td class="pe-3 text-secondary small">{{ $log->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-secondary text-center py-4">No actions logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $logs->links() }}</div>

</x-landingPage.adminSidebar>