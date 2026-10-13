<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

use App\Models\AuditLog;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $users = User::with(['organization:id,user_id,org_name', 'donorProfile:id,user_id,blood_type'])
            ->when($request->q, fn ($q, $v) =>
                $q->where(fn ($qq) =>
                    $qq->where('name', 'like', "%{$v}%")
                       ->orWhere('email', 'like', "%{$v}%")
                ))
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $user->load(['organization', 'donorProfile'])
            ->loadCount(['bloodRequests', 'donations']);

        $driveDonations = \App\Models\DriveDonation::where('donor_id', $user->id)->where('attended', true)->count();

        return view('admin.users.show', compact('user', 'driveDonations'));
    }

    public function changeRole(Request $request, User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate([
            'role' => 'required|in:donor,requester,admin',
        ]);

        // An admin cannot demote themselves, and the last admin cannot be demoted.
        if ($user->role === 'admin' && $data['role'] !== 'admin') {
            $message = $user->id === auth()->id()
                ? 'You cannot remove your own administrator role.'
                : (User::where('role', 'admin')->count() <= 1 ? 'The last administrator cannot be demoted.' : null);

            if ($message) {
                return $request->wantsJson()
                    ? response()->json(['ok' => false, 'message' => $message], 422)
                    : back()->with('error', $message);
            }
        }

        // An admin is never also a donor or an organization account.
        if ($data['role'] === 'admin' && $user->role !== 'admin' && ($user->donorProfile || $user->isOrganizationAccount())) {
            $message = 'This account has a donor card or manages an organization, so it cannot be made an administrator.';

            return $request->wantsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : back()->with('error', $message);
        }

        $user->update(['role' => $data['role']]);

        AuditLog::record('Role Changed', "{$user->name} was changed to role: {$data['role']}.");

        return $request->wantsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', 'Role updated.');
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_if($user->id === auth()->id(), 403, 'You cannot delete your own account.');

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'The last administrator cannot be deleted.');
        }

        AuditLog::record('User Deleted', "{$user->name} ({$user->email}) was removed.");

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}