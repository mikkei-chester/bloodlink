<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginEvent;
use App\Support\LoginHistory;
use Illuminate\Http\Request;

/**
 * Sign-in attempts across every account, including attempts for an email that has no account.
 */
class SignInController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $result = array_key_exists($request->input('result'), LoginEvent::RESULTS) ? $request->input('result') : null;
        $days = in_array((int) $request->input('days'), [1, 7, 30, 90], true) ? (int) $request->input('days') : 30;
        $search = trim((string) $request->input('q', ''));

        $events = LoginEvent::with('user')
            ->where('created_at', '>=', now()->subDays($days))
            ->when($result, fn ($q) => $q->where('result', $result))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('email_attempted', 'like', "%{$search}%")
                ->orWhere('ip', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.sign-ins', [
            'events' => $events,
            'summary' => LoginHistory::summary(null),
            'result' => $result,
            'days' => $days,
            'search' => $search,
            'retention' => (int) config('security.login_history_days'),
        ]);
    }
}
