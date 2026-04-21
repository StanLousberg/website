<?php

namespace Tests\Feature\Auth;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_new_users_receive_a_verification_notification(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Fallback User',
            'email' => 'fallback@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ]);

        $user = User::where('email', 'fallback@example.com')->firstOrFail();

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_requires_name(): void
    {
        $this->post(route('register.store'), [
            'name' => '',
            'email' => 'test@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ])->assertSessionHasErrors('name');

        $this->assertGuest();
    }

    public function test_registration_requires_valid_email(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_requires_unique_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'existing@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_requires_password_confirmation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_registration_screen_returns_404_when_registration_disabled(): void
    {
        AppSetting::set('registration_enabled', '0');

        $this->get(route('register'))->assertNotFound();
    }

    public function test_registration_is_blocked_when_registration_disabled(): void
    {
        AppSetting::set('registration_enabled', '0');

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ])->assertForbidden();

        $this->assertGuest();
    }

    public function test_registration_requires_a_strong_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }
}
