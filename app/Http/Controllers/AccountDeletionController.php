<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountDeletionController extends Controller
{
    public function pending(Request $request): View
    {
        return view('account.deletion-pending', ['user' => $request->user()]);
    }

    public function request(Request $request, AccountDeletionService $deletions): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $rules = ['confirmation' => ['required', 'accepted']];

        if ($user->google_id === null) {
            $rules['password'] = ['required', 'current_password'];
        }

        $request->validateWithBag('userDeletion', $rules);

        if ($user->google_id !== null && ! $this->hasRecentGoogleReauthentication($request, $user)) {
            return back()->withErrors([
                'identity' => 'Confirm your identity with Google before requesting account deletion.',
            ], 'userDeletion');
        }

        $scheduledAt = $deletions->requestDeletion($user);

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->getKey())
                ->delete();
        }

        $request->session()->forget('account_deletion_reauthenticated_at');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with(
            'status',
            'Account deletion is scheduled for '.$scheduledAt->toFormattedDateString().'. Sign in before then to cancel it.',
        );
    }

    public function cancel(Request $request, AccountDeletionService $deletions): RedirectResponse
    {
        $result = $deletions->cancelDeletion($request->user());

        if ($result === 'expired') {
            return redirect()->route('account.deletion.pending')
                ->withErrors(['deletion' => 'The recovery period has expired. Your account is queued for permanent deletion.']);
        }

        if ($result === 'not_pending') {
            return redirect()->route('dashboard')->with('status', 'Your account is already active.');
        }

        $request->user()->refresh();

        return redirect()->route('dashboard')->with('status', 'Account deletion cancelled. Your account is active again.');
    }

    private function hasRecentGoogleReauthentication(Request $request, User $user): bool
    {
        $confirmedAt = $request->session()->get('account_deletion_reauthenticated_at');

        return (int) $request->session()->get('account_deletion_reauth_user_id') === (int) $user->getKey()
            && is_int($confirmedAt)
            && $confirmedAt >= now()->subMinutes(5)->timestamp;
    }
}
