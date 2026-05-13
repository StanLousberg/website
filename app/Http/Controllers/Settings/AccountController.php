<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Show the user's account settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Account', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'pendingEmailChange' => [
                'email' => $request->user()->pending_email,
                'requestedAt' => $request->user()->pending_email_requested_at?->toIso8601String(),
                'expiresAt' => $request->user()->pending_email_expires_at?->toIso8601String(),
            ],
            'status' => $request->session()->get('status'),
        ]);
    }
}
