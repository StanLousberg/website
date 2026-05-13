<?php

use App\Support\Locales\LocaleRegistry;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('locales:clear', function () {
    LocaleRegistry::clearCache();

    $this->info('Locale cache cleared.');
})->purpose('Clear the locale registry cache');

Schedule::command('notifications:send-admin-digests daily')->dailyAt('08:00');
Schedule::command('notifications:send-admin-digests weekly')->weeklyOn(1, '08:00');
Schedule::command('notifications:send-admin-digests monthly')->monthlyOn(1, '08:00');
