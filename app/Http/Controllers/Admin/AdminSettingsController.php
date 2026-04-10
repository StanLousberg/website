<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminSettingsUpdateRequest;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('admin/Settings', [
            'availableLocales' => config('app.available_locales', []),
            'currentDefaultLocale' => AppSetting::get('default_locale'),
            'registrationEnabled' => AppSetting::get('registration_enabled', '1') === '1',
        ]);
    }

    public function update(AdminSettingsUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        AppSetting::set('default_locale', $validated['default_locale']);
        AppSetting::set('registration_enabled', $validated['registration_enabled'] ? '1' : '0');

        return to_route('admin.settings');
    }
}
