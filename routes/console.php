<?php

use App\Support\Locales\LocaleRegistry;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('locales:clear', function () {
    LocaleRegistry::clearCache();

    $this->info('Locale cache cleared.');
})->purpose('Clear the locale registry cache');
