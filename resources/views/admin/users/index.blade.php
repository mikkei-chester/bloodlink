<x-landingPage.adminSidebar heading="Users" subheading="All registered accounts">

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="GET" class="card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Search name or email...">
            </div>
            <div class="col-md-4">
                <select name="role" class="form-select">
                    <option value="">All roles</option>
                    <option value="donor" {{ request('role') === 'donor' ? 'selected' : '' }}>Donor</option>
                    <option value="requester" {{ request('role') === 'requester' ? 'selected' : '' }}>Requester</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100">Filter</button>
            </div>
        </div>
    </form>

    <div class="card p-0">
        <table class="table mb-0 align-middle">
            <thead>
                <tr class="text-secondary small text-uppercase">
                    <th class="ps-3">Name</th><th>Email</th><th>Role</th><th>Joined</th><th class="pe-3"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="ps-3">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td class="text-capitalize">{{ $user->role }}</td>
                        <td>{{ $user->created_at->format('M j, Y') }}</td>
                        <td class="pe-3">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-primary btn-sm">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $users->links() }}</div>

</x-landingPage.adminSidebar>