<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AccessRequested;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/** Public "Request access" form (replaces self-registration). */
class AccessRequestController extends Controller
{
    public const SENT_MESSAGE = 'Thanks! Your request has been sent. You\'ll get an email if you\'re given access.';

    public function create(): View
    {
        return view('pages.auth.request-access');
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: bots fill in the hidden "website" field. Pretend it worked.
        if (filled($request->input('website'))) {
            return back()->with('status', __(self::SENT_MESSAGE));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        Notification::route('mail', config('services.access_requests.to'))
            ->notify(new AccessRequested(
                $data['name'],
                $data['email'],
                $data['reason'],
                User::where('email', $data['email'])->exists(),
            ));

        // Same answer whether or not they already have an account.
        return back()->with('status', __(self::SENT_MESSAGE));
    }
}
