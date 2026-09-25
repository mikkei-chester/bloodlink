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

        $users = User::query()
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

        return view('admin.users.show', compact('user'));
    }

    public function changeRole(Request $request, User $user)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate([
            'role' => 'required|in:donor,requester,admin',
        ]);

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

        AuditLog::record('User Deleted', "{$user->name} ({$user->email}) was removed.");

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}