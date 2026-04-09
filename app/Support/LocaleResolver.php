<?php

namespace App\Support;

use App\Models\User;

class LocaleResolver
{
    public function resolve(?User $user): string
    {
        $availableLocales = config('app.available_locales', [config('app.locale')]);
        $preferredLocale = $user?->locale;

        if (is_string($preferredLocale) && in_array($preferredLocale, $availableLocales, true)) {
            return $preferredLocale;
        }

        return config('app.locale');
    }
}
