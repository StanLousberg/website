<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestLocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(config('app.available_locales', []))],
        ]);

        return redirect()->back()->withCookie(
            cookie()->forever('guest_locale', $validated['locale'])
        );
    }
}
