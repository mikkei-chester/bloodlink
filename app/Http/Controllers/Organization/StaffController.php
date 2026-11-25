<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Models\OrganizationStaff;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Support\SystemHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Staff accounts: everyone at the organization signs in as themselves, so the activity log can say who
 * did what. The owner (who registered the organization) and managers add, change and remove staff; anyone
 * on the staff can see the list. Removing someone blocks their sign-in but keeps their account, so their
 * past actions keep their name.
 */
class StaffController extends OrganizationController
{
    public function index()
    {
        $org = auth()->user()->organization;

        return view('organization.staff', [
            'org' => $org,
            'owner' => $org->user,
            'staff' => $org->staff()->with(['user', 'addedBy'])->orderByRaw('removed_at is not null')->orderBy('created_at')->get(),
            'canManage' => auth()->user()->canManageOrganization(),
            'roles' => OrganizationStaff::ROLES,
        ]);
    }

    public function store(Request $request)
    {
        $org = auth()->user()->organization;
        abort_unless(auth()->user()->canManageOrganization(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => 'required|in:'.implode(',', array_keys(OrganizationStaff::ROLES)),
        ], [
            'email.unique' => 'That email already has a BloodLink account. Each account is one kind only, so staff need an email not used for a member or another organization.',
        ]);

        $user = DB::transaction(function () use ($org, $data) {
            // A random password nobody knows: the person chooses their own from the emailed link.
            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make(Str::random(40)),
                'role' => 'requester',
                'city' => $org->city,
            ]);

            OrganizationStaff::create([
                'organization_id' => $org->id,
                'user_id' => $user->id,
                'role' => $data['role'],
                'added_by' => auth()->id(),
            ]);

            AuditLog::record('Staff Added', "Added {$user->name} ({$user->email}) to the staff as ".strtolower(OrganizationStaff::ROLES[$data['role']]).'.');

            return $user;
        });

        $sent = $this->sendInvitation($user);

        return redirect()->route('organization.staff.index')->with($sent ? 'success' : 'error', $sent
            ? "{$user->name} was added. They have been emailed a link to choose their password."
            : "{$user->name} was added, but the email could not be sent. They can use \"Forgot password\" on the sign-in page with {$user->email}.");
    }

    public function update(Request $request, OrganizationStaff $staff)
    {
        $this->authorizeChange($staff);

        $data = $request->validate(['role' => 'required|in:'.implode(',', array_keys(OrganizationStaff::ROLES))]);
        $staff->update(['role' => $data['role']]);

        AuditLog::record('Staff Role Changed', "{$staff->user->name} is now ".strtolower(OrganizationStaff::ROLES[$data['role']]).'.');

        return redirect()->route('organization.staff.index')->with('success', "{$staff->user->name} is now ".strtolower(OrganizationStaff::ROLES[$data['role']]).'.');
    }

    public function destroy(OrganizationStaff $staff)
    {
        $this->authorizeChange($staff);

        DB::transaction(function () use ($staff) {
            $staff->update(['removed_at' => now()]);
            // Signed out everywhere straight away, not at their next sign-in: their sessions end, and a new
            // remember token makes any "Remember me" cookie they hold worthless.
            DB::table(config('session.table', 'sessions'))->where('user_id', $staff->user_id)->delete();
            $staff->user->forceFill(['remember_token' => Str::random(60)])->save();
            AuditLog::record('Staff Removed', "Removed {$staff->user->name} ({$staff->user->email}) from the staff. They can no longer sign in.");
        });

        return redirect()->route('organization.staff.index')->with('success', "{$staff->user->name} was removed and signed out. Their past actions stay in the activity log.");
    }

    public function restore(OrganizationStaff $staff)
    {
        $this->authorizeChange($staff);

        $staff->update(['removed_at' => null]);
        AuditLog::record('Staff Restored', "Gave {$staff->user->name} access again as ".strtolower(OrganizationStaff::ROLES[$staff->role]).'.');

        return redirect()->route('organization.staff.index')->with('success', "{$staff->user->name} can sign in again.");
    }

    public function resend(OrganizationStaff $staff)
    {
        $this->authorizeChange($staff);
        abort_unless($staff->isActive(), 404);

        return redirect()->route('organization.staff.index')->with(...($this->sendInvitation($staff->user)
            ? ['success', "A new link was emailed to {$staff->user->email}."]
            : ['error', 'The email could not be sent. They can use "Forgot password" on the sign-in page.']));
    }

    /** Managers act on their own organization's staff only, and never on themselves. */
    private function authorizeChange(OrganizationStaff $staff): void
    {
        abort_unless(auth()->user()->canManageOrganization(), 403);
        abort_unless($staff->organization_id === auth()->user()->organization->id, 403);
        abort_if($staff->user_id === auth()->id(), 403, 'You cannot change your own staff access.');
    }

    /** Emails the set-your-password link. A mail failure is reported, never shown as an error page. */
    private function sendInvitation(User $user): bool
    {
        try {
            $user->notify(new StaffInvitation(auth()->user()->organization, auth()->user(), Password::createToken($user)));

            return true;
        } catch (\Throwable $e) {
            SystemHealth::markMailFailed($e);

            return false;
        }
    }
}
