<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\LoginEvent;
use App\Support\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every account's own sign-in history: its successful sign-ins and the failed attempts made against it.
 * Nobody else's attempts are ever listed here.
 */
class SignInHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('profile.sign-ins', [
            'layout' => 'layouts.'.$user->accountType(),
            'events' => LoginEvent::where('user_id', $user->id)->latest('created_at')->latest('id')->paginate(20),
            'summary' => LoginHistory::summary([$user->id]),
            'days' => (int) config('security.login_history_days'),
        ]);
    }
}
