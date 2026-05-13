<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\Request;

class LocaleResolver
{
    public function __construct(private ?LocaleRegistry $locales = null) {}

    public function resolve(?User $user, ?Request $request = null): string
    {
        $availableLocales = $this->locales()->codes();

        // 1. Authenticated user's saved locale
        $preferredLocale = $user?->locale;
        if (is_string($preferredLocale) && in_array($preferredLocale, $availableLocales, true)) {
            return $preferredLocale;
        }

        // 2. Guest cookie preference
        if ($request !== null) {
            $cookieLocale = $request->cookie('guest_locale');
            if (is_string($cookieLocale) && in_array($cookieLocale, $availableLocales, true)) {
                return $cookieLocale;
            }
        }

        // 3. Admin-configured default locale
        $defaultLocale = AppSetting::get('default_locale');
        if (is_string($defaultLocale) && in_array($defaultLocale, $availableLocales, true)) {
            return $defaultLocale;
        }

        // 4. Application fallback
        return config('app.locale');
    }

    private function locales(): LocaleRegistry
    {
        return $this->locales ??= app(LocaleRegistry::class);
    }
}
