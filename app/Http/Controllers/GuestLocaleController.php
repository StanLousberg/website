<?php

namespace App\Http\Controllers;

use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestLocaleController extends Controller
{
    public function __construct(private LocaleRegistry $locales) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in($this->locales->codes())],
        ]);

        return redirect()->back()->withCookie(
            cookie()->forever('guest_locale', $validated['locale'])
        );
    }
}
