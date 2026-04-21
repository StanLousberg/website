<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\TestCase;

class TwoFactorOnboardingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function guests_are_redirected_to_login(): void
    {
        $response = $this->get(route('two-factor.onboarding'));

        $response->assertRedirect(route('login'));
    }

    public function test_unverified_users_are_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('two-factor.onboarding'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_users_can_view_the_two_factor_onboarding_page(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('two-factor.onboarding', ['verified' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/TwoFactorOnboarding')
                ->where('recentlyVerified', true)
                ->where('requiresConfirmation', Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm'))
                ->where('twoFactorEnabled', false)
            );
    }

    public function test_verified_users_can_enable_two_factor_without_password_confirmation_from_onboarding(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('two-factor.onboarding', ['verified' => 1]))
            ->assertOk();

        $response = $this->from(route('two-factor.onboarding'))
            ->post(route('two-factor.enable'));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('two-factor.onboarding'));

        $user->refresh();

        $this->assertNotNull($user->two_factor_secret);
        $this->assertNotNull($user->two_factor_recovery_codes);
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_dashboard(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        $user = User::factory()->create();

        $user->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($user)
            ->get(route('two-factor.onboarding'))
            ->assertRedirect(route('dashboard'));
    }
}
