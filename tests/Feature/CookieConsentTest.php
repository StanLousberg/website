<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CookieConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepting_cookie_consent_sets_cookie(): void
    {
        $response = $this->post(route('cookie-consent.store'), [
            'consent' => 'accepted',
        ]);

        $response->assertRedirect();
        $response->assertCookie('cookie_consent', 'accepted');
    }

    public function test_rejecting_cookie_consent_sets_cookie(): void
    {
        $response = $this->post(route('cookie-consent.store'), [
            'consent' => 'rejected',
        ]);

        $response->assertRedirect();
        $response->assertCookie('cookie_consent', 'rejected');
    }

    public function test_invalid_consent_value_returns_validation_error(): void
    {
        $response = $this->post(route('cookie-consent.store'), [
            'consent' => 'invalid',
        ]);

        $response->assertSessionHasErrors('consent');
    }

    public function test_missing_consent_returns_validation_error(): void
    {
        $response = $this->post(route('cookie-consent.store'), []);

        $response->assertSessionHasErrors('consent');
    }

    public function test_show_cookie_consent_prop_is_true_without_cookie(): void
    {
        $response = $this->get(route('home'));

        $response->assertInertia(fn (Assert $assert) => $assert->where('showCookieConsent', true));
    }

    public function test_show_cookie_consent_prop_is_false_with_cookie(): void
    {
        $response = $this->withCookie('cookie_consent', 'accepted')
            ->get(route('home'));

        $response->assertInertia(fn (Assert $assert) => $assert->where('showCookieConsent', false));
    }
}

