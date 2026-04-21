<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class TwoFactorOnboardingController extends Controller
{
    /**
     * Show the post-verification two-factor onboarding page.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            return to_route('dashboard');
        }

        if ($request->user()?->hasEnabledTwoFactorAuthentication()) {
            return to_route('dashboard');
        }

        if ($request->boolean('verified')) {
            $request->session()->put('auth.password_confirmed_at', Date::now()->unix());
        }

        return Inertia::render('auth/TwoFactorOnboarding', [
            'recentlyVerified' => $request->boolean('verified'),
            'requiresConfirmation' => Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm'),
            'twoFactorEnabled' => $request->user()?->hasEnabledTwoFactorAuthentication() ?? false,
        ]);
    }
}
