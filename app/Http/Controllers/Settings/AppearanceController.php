<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AppearanceUpdateRequest;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    public function __construct(private LocaleRegistry $locales) {}

    /**
     * Show the user's appearance settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Appearance', [
            'currentLocale' => $request->user()->locale ?? app()->getLocale(),
            'availableLocales' => $this->locales->options(),
        ]);
    }

    /**
     * Update the user's appearance preferences.
     */
    public function update(AppearanceUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'locale' => $request->validated('locale'),
        ]);

        return to_route('appearance.edit');
    }
}
