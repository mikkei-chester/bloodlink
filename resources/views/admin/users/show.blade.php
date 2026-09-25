<x-landingPage.adminSidebar heading="User Detail" :subheading="$user->name">

    <div class="card p-4 mb-3" style="max-width: 520px;">
        <dl class="row small mb-0">
            <dt class="col-4 text-secondary">Name</dt><dd class="col-8">{{ $user->name }}</dd>
            <dt class="col-4 text-secondary">Email</dt><dd class="col-8">{{ $user->email }}</dd>
            <dt class="col-4 text-secondary">Role</dt><dd class="col-8 text-capitalize">{{ $user->role }}</dd>
            <dt class="col-4 text-secondary">City</dt><dd class="col-8">{{ $user->city ?? '—' }}</dd>
            <dt class="col-4 text-secondary">Joined</dt><dd class="col-8">{{ $user->created_at->format('F j, Y') }}</dd>
        </dl>
    </div>

    <div class="card p-4" style="max-width: 520px;">
        <p class="section-title">Change Role</p>
        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex gap-2">
            @csrf
            @method('PATCH')
            <select name="role" class="form-select">
                <option value="donor" {{ $user->role === 'donor' ? 'selected' : '' }}>Donor</option>
                <option value="requester" {{ $user->role === 'requester' ? 'selected' : '' }}>Requester</option>
                <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Admin</option>
            </select>
            <button class="btn btn-primary">Save</button>
        </form>

        @if ($user->id !== auth()->id())
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-3" onsubmit="return confirm('Delete this user permanently?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger btn-sm">Delete User</button>
            </form>
        @endif
    </div>

</x-landingPage.adminSidebar>    