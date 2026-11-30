<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DriveDonation;
use App\Models\User;
use App\Notifications\AccountAccessChanged;
use App\Support\AccountDeletion;
use App\Support\SystemHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $users = User::with(['organization:id,user_id,org_name', 'donorProfile:id,user_id,blood_type'])
            ->when($request->q, fn ($q, $v) => $q->where(fn ($qq) => $qq->where('name', 'like', "%{$v}%")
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

        $driveDonations = DriveDonation::where('donor_id', $user->id)->where('attended', true)->count();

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

    /**
     * Admin: suspend a member account (a donor and/or requester). They are signed out everywhere at
     * once, cannot sign in until reinstated, and are left out of donor alerts and donor search.
     * Nothing is deleted. Administrators are not suspended here (remove the role first) and an
     * organization is suspended as a whole from the Organizations page.
     */
    public function suspend(Request $request, User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate(['reason' => 'required|string|min:5|max:1000']);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        if ($user->role === 'admin') {
            return back()->with('error', 'An administrator account cannot be suspended. Remove the administrator role first.');
        }

        if ($user->isOrganizationAccount()) {
            return back()->with('error', 'This is an organization account. Suspend the organization from the Organizations page instead.');
        }

        if ($user->isSuspended()) {
            return back()->with('error', "{$user->name} is already suspended.");
        }

        DB::transaction(function () use ($user, $data) {
            $user->forceFill([
                'suspended_at' => now(),
                'suspension_reason' => $data['reason'],
                'suspended_by' => auth()->id(),
            ])->save();
            $user->endSessions();

            AuditLog::record('Account Suspended', "{$user->name} ({$user->email}) was suspended. Reason: {$data['reason']}");
        });

        try {
            $user->notifyNow(new AccountAccessChanged('suspended', null, $data['reason']));
        } catch (\Throwable $e) {
            SystemHealth::markMailFailed($e);   // the suspension is saved; a mail server that is down must not hide that
        }

        return back()->with('success', "{$user->name} was suspended and signed out.");
    }

    /**
     * Admin: reinstate a suspended member. Everything is as they left it.
     */
    public function reinstate(User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        if (! $user->isSuspended()) {
            return back()->with('error', "{$user->name} is not suspended.");
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['suspended_at' => null, 'suspension_reason' => null, 'suspended_by' => null])->save();

            AuditLog::record('Account Reinstated', "{$user->name} ({$user->email}) was reinstated.");
        });

        try {
            $user->notifyNow(new AccountAccessChanged('reinstated'));
        } catch (\Throwable $e) {
            SystemHealth::markMailFailed($e);
        }

        return back()->with('success', "{$user->name} was reinstated and can sign in again.");
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_if($user->id === auth()->id(), 403, 'You cannot delete your own account.');

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'The last administrator cannot be deleted.');
        }

        if ($organization = $user->organizationThatKeepsThisAccount()) {
            return back()->with('error', "{$organization->org_name} has records that must be kept, so its owner's account cannot be deleted. Suspend the organization instead.");
        }

        DB::transaction(function () use ($user) {
            AccountDeletion::closeOpenRequests($user);
            AuditLog::record('User Deleted', "{$user->name} ({$user->email}) was removed.");

            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
