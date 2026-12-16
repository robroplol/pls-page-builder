<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Lets an invited user set their password (invite links last 7 days, single use). */
class InvitationController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request, string $token): View
    {
        $email = (string) $request->query('email', '');
        $user = User::where('email', $email)->first();

        $valid = $user?->hasPendingInvite()
            && Password::broker('invites')->tokenExists($user, $token);

        return view('pages.auth.accept-invitation', compact('token', 'email', 'valid'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => $this->passwordRules(),
        ]);

        $invalid = fn () => back()->withInput($request->only('email'))
            ->withErrors(['email' => __('This invite link is invalid or has expired. Ask an admin to send you a new one.')]);

        if (! User::where('email', $request->input('email'))->first()?->hasPendingInvite()) {
            return $invalid();
        }

        $accepted = null;
        $status = Password::broker('invites')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$accepted) {
                $user->forceFill([
                    'password' => $password,
                    'invited_at' => null,
                    'email_verified_at' => $user->email_verified_at ?? now(), // they proved they own it
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                $accepted = $user;
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return $invalid();
        }

        Auth::login($accepted);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Welcome to PLS Page Builder! Your password is set.');
    }
}
