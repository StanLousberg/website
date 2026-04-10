<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuestLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_set_locale_cookie(): void
    {
        $response = $this->post(route('locale.store'), ['locale' => 'en']);

        $response->assertRedirect();
        $response->assertCookie('guest_locale');

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($c) => $c->getName() === 'guest_locale');
        $this->assertEquals('en', $cookie->getValue());
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->post(route('locale.store'), ['locale' => 'xx'])
            ->assertSessionHasErrors('locale');
    }

    public function test_locale_from_cookie_is_used_when_no_default(): void
    {
        AppSetting::set('default_locale', null);

        $this->withCookie('guest_locale', 'en')
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale.current', 'en')
                ->where('locale.showPicker', false)
            );
    }
}
