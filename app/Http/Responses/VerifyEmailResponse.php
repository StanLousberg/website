<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Features;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        $user = $request->user();

        if (
            $user !== null
            && Features::canManageTwoFactorAuthentication()
            && ! $user->hasEnabledTwoFactorAuthentication()
        ) {
            $request->session()->put('auth.password_confirmed_at', Date::now()->unix());

            return redirect()->route('two-factor.onboarding', ['verified' => 1]);
        }

        return redirect()->intended(route('dashboard', ['verified' => 1], absolute: false));
    }
}
