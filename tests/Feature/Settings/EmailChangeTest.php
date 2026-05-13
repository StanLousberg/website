<?php

namespace Tests\Feature\Settings;

use App\Mail\TemplatedMail;
use App\Models\User;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EmailTemplateSeeder::class);
    }

    public function test_user_can_request_email_change_with_valid_email_and_password(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)
            ->post(route('email.change.store'), [
                'email' => 'new@example.com',
                'password' => $this->validPassword(),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $user->refresh();

        $this->assertSame('old@example.com', $user->email);
        $this->assertSame('new@example.com', $user->pending_email);
        $this->assertNotNull($user->pending_email_token);
        $this->assertNotNull($user->pending_email_requested_at);
        $this->assertNotNull($user->pending_email_expires_at);

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('new@example.com'));
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('old@example.com'));
    }

    public function test_user_cannot_request_email_change_with_wrong_password(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)
            ->post(route('email.change.store'), [
                'email' => 'new@example.com',
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertNull($user->refresh()->pending_email);
        Mail::assertNothingSent();
    }

    public function test_user_cannot_request_existing_email_address(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)
            ->post(route('email.change.store'), [
                'email' => 'taken@example.com',
                'password' => $this->validPassword(),
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_user_cannot_request_their_current_email_address(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)
            ->post(route('email.change.store'), [
                'email' => 'old@example.com',
                'password' => $this->validPassword(),
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_cancel_pending_email_change(): void
    {
        $user = $this->userWithPendingEmailChange();

        $this->actingAs($user)
            ->delete(route('email.change.destroy'))
            ->assertRedirect(route('account.edit'));

        $user->refresh();

        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
        $this->assertNull($user->pending_email_requested_at);
        $this->assertNull($user->pending_email_expires_at);
    }

    public function test_user_can_resend_pending_email_confirmation(): void
    {
        Mail::fake();

        $user = $this->userWithPendingEmailChange();
        $oldTokenHash = $user->pending_email_token;

        $this->actingAs($user)
            ->post(route('email.change.resend'))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $this->assertNotSame($oldTokenHash, $user->refresh()->pending_email_token);
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('new@example.com'));
    }

    public function test_user_cannot_resend_confirmation_when_pending_email_is_taken(): void
    {
        Mail::fake();

        $user = $this->userWithPendingEmailChange();
        User::factory()->create(['email' => 'new@example.com']);

        $this->actingAs($user)
            ->post(route('email.change.resend'))
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('status', 'email-change-taken');

        Mail::assertNothingSent();
    }

    public function test_valid_token_confirms_email_change(): void
    {
        Mail::fake();

        $token = 'valid-token';
        $user = $this->userWithPendingEmailChange($token);

        $this->actingAs($user)
            ->get(route('email.change.confirm', ['token' => $token]))
            ->assertRedirect(route('account.edit'));

        $user->refresh();

        $this->assertSame('new@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
        $this->assertNull($user->pending_email_requested_at);
        $this->assertNull($user->pending_email_expires_at);

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('old@example.com'));
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = 'expired-token';
        $user = $this->userWithPendingEmailChange($token, ['pending_email_expires_at' => now()->subMinute()]);

        $this->actingAs($user)
            ->get(route('email.change.confirm', ['token' => $token]))
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('status', 'email-change-expired');

        $this->assertSame('old@example.com', $user->refresh()->email);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = $this->userWithPendingEmailChange('valid-token');

        $this->actingAs($user)
            ->get(route('email.change.confirm', ['token' => 'invalid-token']))
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('status', 'email-change-invalid');

        $this->assertSame('old@example.com', $user->refresh()->email);
    }

    public function test_pending_email_that_is_taken_before_confirmation_is_rejected(): void
    {
        $token = 'valid-token';
        $user = $this->userWithPendingEmailChange($token);
        User::factory()->create(['email' => 'new@example.com']);

        $this->actingAs($user)
            ->get(route('email.change.confirm', ['token' => $token]))
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('status', 'email-change-taken');

        $this->assertSame('old@example.com', $user->refresh()->email);
    }

    public function test_confirm_without_pending_email_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)
            ->get(route('email.change.confirm', ['token' => 'anything']))
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('status', 'email-change-missing');

        $this->assertSame('old@example.com', $user->refresh()->email);
    }

    public function test_pending_email_token_is_not_shared_with_frontend(): void
    {
        $user = $this->userWithPendingEmailChange();

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingEmailChange.email', 'new@example.com')
                ->missing('pendingEmailChange.token')
                ->missing('auth.user.pending_email_token'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithPendingEmailChange(string $token = 'pending-token', array $attributes = []): User
    {
        return User::factory()->create([
            'email' => 'old@example.com',
            'pending_email' => 'new@example.com',
            'pending_email_token' => Hash::make($token),
            'pending_email_requested_at' => now(),
            'pending_email_expires_at' => now()->addHour(),
            ...$attributes,
        ]);
    }
}
