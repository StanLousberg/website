<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\LocaleResolver;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Laravel\Fortify\Features;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private LocaleResolver $localeResolver,
        private LocaleRegistry $locales,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $stage = $this->resolveAuthStage($user);
        $currentLocale = $this->localeResolver->resolve($user, $request);
        $availableLocales = $this->locales->codes();
        $localeOptions = $this->locales->options();
        $defaultLocale = AppSetting::get('default_locale');
        $registrationEnabled = AppSetting::get('registration_enabled', '1') === '1';

        $showPicker = $user === null
            && $defaultLocale === null
            && ! $request->hasCookie('guest_locale');

        $showCookieConsent = ! $request->hasCookie('cookie_consent');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'stage' => $stage,
                'can' => [
                    'accessAdmin' => $stage === 'admin',
                    'register' => $registrationEnabled && Features::enabled(Features::registration()),
                ],
            ],
            'locale' => [
                'current' => $currentLocale,
                'fallback' => config('app.fallback_locale'),
                'available' => $availableLocales,
                'options' => $localeOptions,
                'showPicker' => $showPicker,
            ],
            'footer' => [
                'socialLinks' => AppSetting::footerSocialLinks(),
            ],
            'showCookieConsent' => $showCookieConsent,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    private function resolveAuthStage(?User $user): string
    {
        if ($user === null) {
            return 'unauthenticated';
        }

        return $user->hasRole('admin') ? 'admin' : 'authenticated';
    }
}
