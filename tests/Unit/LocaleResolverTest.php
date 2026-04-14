<?php

namespace Tests\Unit;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\LocaleResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LocaleResolverTest extends TestCase
{
    use RefreshDatabase;

    private LocaleResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new LocaleResolver;
    }

    public function test_returns_authenticated_user_locale_when_available(): void
    {
        $user = User::factory()->create(['locale' => 'nl']);

        $this->assertSame('nl', $this->resolver->resolve($user));
    }

    public function test_falls_back_to_guest_cookie_when_user_has_no_locale(): void
    {
        $user = User::factory()->create(['locale' => null]);

        $request = Request::create('/');
        $request->cookies->set('guest_locale', 'nl');

        $this->assertSame('nl', $this->resolver->resolve($user, $request));
    }

    public function test_falls_back_to_guest_cookie_when_no_user(): void
    {
        $request = Request::create('/');
        $request->cookies->set('guest_locale', 'nl');

        $this->assertSame('nl', $this->resolver->resolve(null, $request));
    }

    public function test_falls_back_to_admin_default_locale_when_no_cookie(): void
    {
        AppSetting::set('default_locale', 'nl');

        $request = Request::create('/');

        $this->assertSame('nl', $this->resolver->resolve(null, $request));
    }

    public function test_falls_back_to_app_locale_when_nothing_else_is_set(): void
    {
        AppSetting::set('default_locale', null);

        $request = Request::create('/');

        $this->assertSame(config('app.locale'), $this->resolver->resolve(null, $request));
    }

    public function test_user_locale_takes_priority_over_cookie(): void
    {
        $user = User::factory()->create(['locale' => 'nl']);

        $request = Request::create('/');
        $request->cookies->set('guest_locale', 'en');

        $this->assertSame('nl', $this->resolver->resolve($user, $request));
    }

    public function test_cookie_takes_priority_over_admin_default(): void
    {
        AppSetting::set('default_locale', 'nl');

        $user = User::factory()->create(['locale' => null]);
        $request = Request::create('/');
        $request->cookies->set('guest_locale', 'en');

        $this->assertSame('en', $this->resolver->resolve($user, $request));
    }

    public function test_unsupported_user_locale_is_ignored(): void
    {
        $user = User::factory()->create(['locale' => 'de']);
        AppSetting::set('default_locale', 'nl');

        $this->assertSame('nl', $this->resolver->resolve($user));
    }

    public function test_unsupported_cookie_locale_is_ignored(): void
    {
        AppSetting::set('default_locale', 'nl');

        $request = Request::create('/');
        $request->cookies->set('guest_locale', 'de');

        $this->assertSame('nl', $this->resolver->resolve(null, $request));
    }

    public function test_unsupported_admin_default_locale_is_ignored(): void
    {
        AppSetting::set('default_locale', 'de');

        $request = Request::create('/');

        $this->assertSame(config('app.locale'), $this->resolver->resolve(null, $request));
    }

    public function test_resolve_without_request_uses_user_locale(): void
    {
        $user = User::factory()->create(['locale' => 'nl']);

        $this->assertSame('nl', $this->resolver->resolve($user));
    }

    public function test_resolve_without_request_falls_back_to_admin_default(): void
    {
        AppSetting::set('default_locale', 'nl');

        $this->assertSame('nl', $this->resolver->resolve(null));
    }
}
