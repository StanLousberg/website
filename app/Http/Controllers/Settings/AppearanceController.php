<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AppearanceUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    /**
     * Show the user's appearance settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Appearance', [
            'currentLocale' => $request->user()->locale ?? app()->getLocale(),
            'availableLocales' => collect(config('app.available_locales', []))
                ->map(fn (string $locale): array => [
                    'value' => $locale,
                    'label' => $this->localeLabel($locale),
                ])
                ->values()
                ->all(),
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

    private function localeLabel(string $locale): string
    {
        return match ($locale) {
            'nl' => 'Nederlands',
            'en' => 'English',
            default => strtoupper($locale),
        };
    }
}
