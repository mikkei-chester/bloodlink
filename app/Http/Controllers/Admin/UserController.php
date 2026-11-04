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
            // Filter by account type. The stored donor/requester role means nothing on its own:
            // a donor is a member with a donor card, and an organization account is neither.
            ->when($request->type, fn ($q, $v) => match ($v) {
                'admin' => $q->where('role', 'admin'),
                // Organization staff count as organization accounts, like the account that registered it.
                'organization' => $q->where('role', '!=', 'admin')->where(fn ($w) => $w->whereHas('organization')->orWhereHas('staffMembership')),
                'member' => $q->where('role', '!=', 'admin')->whereDoesntHave('organization')->whereDoesntHave('staffMembership'),
                'donor' => $q->where('role', '!=', 'admin')->whereDoesntHave('organization')->whereDoesntHave('staffMembership')->whereHas('donorProfile'),
                default => $q,
            })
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

        // The only choice an admin makes here is whether the account has administrator access.
        // Taking it away sets the neutral default role every non-admin account has.
        $data = $request->validate([
            'role' => 'required|in:requester,admin',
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

        $granted = $data['role'] === 'admin';
        AuditLog::record('Role Changed', $granted
            ? "{$user->name} was given administrator access."
            : "{$user->name} no longer has administrator access.");

        return $request->wantsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', $granted ? 'Administrator access granted.' : 'Administrator access removed.');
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