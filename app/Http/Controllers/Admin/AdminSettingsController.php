<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminSettingsUpdateRequest;
use App\Models\AppSetting;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    public function __construct(private LocaleRegistry $locales) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('admin/Settings', [
            'availableLocales' => $this->locales->options(),
            'currentDefaultLocale' => AppSetting::get('default_locale'),
            'registrationEnabled' => AppSetting::get('registration_enabled', '1') === '1',
            'contactEmail' => AppSetting::contactEmail(),
            'footerSocialLinks' => AppSetting::footerSocialLinks(),
        ]);
    }

    public function update(AdminSettingsUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (array_key_exists('default_locale', $validated)) {
            AppSetting::set('default_locale', $validated['default_locale']);
        }

        if (array_key_exists('registration_enabled', $validated)) {
            AppSetting::set('registration_enabled', $validated['registration_enabled'] ? '1' : '0');
        }

        if (array_key_exists('contact_email', $validated)) {
            AppSetting::set('contact_email', $validated['contact_email']);
        }

        if (array_key_exists('social_links', $validated)) {
            AppSetting::setFooterSocialLinks($validated['social_links']);
        }

        return to_route('admin.settings');
    }
}
