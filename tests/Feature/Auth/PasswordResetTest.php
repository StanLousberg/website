<?php

namespace Tests\Feature\Auth;

use App\Mail\TemplatedMail;
use App\Models\EmailTemplate;
use App\Models\User;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
    }

    public function test_reset_password_link_screen_can_be_rendered()
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_reset_password_link_can_be_requested()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get(route('password.reset', $notification->token));

            $response->assertOk();

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => $this->updatedValidPassword(),
                'password_confirmation' => $this->updatedValidPassword(),
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => $this->updatedValidPassword(),
            'password_confirmation' => $this->updatedValidPassword(),
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_reset_password_email_is_sent_using_template(): void
    {
        $this->seed(EmailTemplateSeeder::class);

        $user = User::factory()->create(['locale' => 'nl']);

        // Sending without Mail::fake() ensures Symfony Mailer validates the To header.
        // Without ->to() on the Mailable, this would throw and result in a 500 error.
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasNoErrors();
    }

    public function test_templated_mail_builds_subject_and_content_without_errors(): void
    {
        $this->seed(EmailTemplateSeeder::class);

        $template = EmailTemplate::where('key', 'auth.password_reset')
            ->with('translations')
            ->firstOrFail();

        $mail = new TemplatedMail($template, 'nl', [
            'url' => 'https://example.com/reset/token',
            'name' => 'Jan de Vries',
        ]);

        $envelope = $mail->envelope();
        $content = $mail->content();

        $this->assertNotEmpty($envelope->subject);
        $this->assertInstanceOf(Content::class, $content);
    }

    public function test_templated_mail_escapes_html_in_replaced_variables(): void
    {
        $this->seed(EmailTemplateSeeder::class);

        $template = EmailTemplate::where('key', 'auth.password_reset')
            ->with('translations')
            ->firstOrFail();

        $mail = new TemplatedMail($template, 'nl', [
            'url' => 'https://example.com/reset?token="bad"&x=<tag>',
            'name' => '<img src=x onerror=alert(1)>',
        ]);

        $rendered = $mail->render();

        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $rendered);
        $this->assertStringContainsString('&quot;bad&quot;', $rendered);
        $this->assertStringContainsString('&lt;tag&gt;', $rendered);
    }

    public function test_password_reset_requires_a_strong_password(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertSessionHasErrors('password');

            return true;
        });
    }
}
