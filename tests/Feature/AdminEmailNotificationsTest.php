<?php

namespace Tests\Feature;

use App\Actions\Fortify\CreateNewUser;
use App\AdminNotificationEvent;
use App\AdminNotificationFrequency;
use App\Mail\TemplatedMail;
use App\Models\AdminEmailNotificationPreference;
use App\Models\EmailNotificationDelivery;
use App\Models\EmailNotificationEvent;
use App\Models\User;
use App\Services\AdminNotificationPreferenceService;
use App\Services\EmailNotificationEventService;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminEmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_admin_preference_is_daily(): void
    {
        $admin = $this->makeAdmin();

        $frequency = app(AdminNotificationPreferenceService::class)
            ->frequencyFor($admin, AdminNotificationEvent::UserRegistered);

        $this->assertSame(AdminNotificationFrequency::Daily, $frequency);
    }

    public function test_admin_notification_preferences_are_in_user_settings(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('notifications.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Notifications')
                ->has('events')
                ->has('frequencies')
            );
    }

    public function test_non_admin_cannot_open_notification_preferences(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('notifications.edit'))
            ->assertForbidden();
    }

    public function test_user_gets_mail_when_suspended(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $user), ['reason' => 'Policy'])
            ->assertRedirect(route('admin.users.show', $user));

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_user_gets_mail_when_unsuspended(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $user = User::factory()->create(['suspended_at' => now()]);

        $this->actingAs($admin)
            ->patch(route('admin.users.unsuspend', $user))
            ->assertRedirect(route('admin.users.show', $user));

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_user_gets_mail_when_two_factor_is_reset(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $user = User::factory()->create(['two_factor_confirmed_at' => now()]);

        $this->actingAs($admin)
            ->delete(route('admin.users.two-factor.destroy', $user))
            ->assertRedirect(route('admin.users.show', $user));

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_password_changed_by_admin_mail_does_not_include_password(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $user = User::factory()->create();
        $password = 'Changed-password-123!';

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name ?? '',
                'username' => $user->username,
                'email' => $user->email,
                'role' => 'gebruiker',
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertRedirect(route('admin.users.show', $user));

        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $mail) use ($user, $password): bool {
            return $mail->hasTo($user->email) && ! str_contains($mail->render(), $password);
        });
    }

    public function test_admin_event_is_logged_when_new_user_registers(): void
    {
        $this->seed(EmailTemplateSeeder::class);

        app(CreateNewUser::class)->create([
            'first_name' => 'New',
            'last_name' => 'User',
            'username' => 'new-user',
            'email' => 'new@example.com',
            'password' => 'Valid-password-123!',
            'password_confirmation' => 'Valid-password-123!',
            'legal_acceptance' => '1',
        ]);

        $this->assertDatabaseHas('email_notification_events', [
            'event_key' => AdminNotificationEvent::UserRegistered->value(),
            'audience' => 'admin',
        ]);
    }

    public function test_instant_admin_mail_is_sent_for_instant_preference(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $actor = User::factory()->create();
        AdminEmailNotificationPreference::create([
            'user_id' => $admin->id,
            'event_key' => AdminNotificationEvent::UserSuspended->value(),
            'frequency' => AdminNotificationFrequency::Instant->value(),
        ]);

        app(EmailNotificationEventService::class)->logAdminEvent(AdminNotificationEvent::UserSuspended, User::factory()->create(), $actor);

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($admin->email));
        $this->assertDatabaseHas('email_notification_deliveries', [
            'recipient_user_id' => $admin->id,
            'frequency' => AdminNotificationFrequency::Instant->value(),
        ]);
    }

    public function test_actor_does_not_receive_instant_admin_mail_for_own_action(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $actor = $this->makeAdmin();
        $otherAdmin = $this->makeAdmin();

        foreach ([$actor, $otherAdmin] as $admin) {
            AdminEmailNotificationPreference::create([
                'user_id' => $admin->id,
                'event_key' => AdminNotificationEvent::UserSuspended->value(),
                'frequency' => AdminNotificationFrequency::Instant->value(),
            ]);
        }

        app(EmailNotificationEventService::class)->logAdminEvent(AdminNotificationEvent::UserSuspended, User::factory()->create(), $actor);

        Mail::assertNotSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($actor->email));
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($otherAdmin->email));
    }

    public function test_daily_digest_sends_one_mail_with_multiple_events(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $this->logDigestEvent(AdminNotificationEvent::UserRegistered);
        $this->logDigestEvent(AdminNotificationEvent::UserSuspended);

        $this->artisan('notifications:send-admin-digests daily')->assertExitCode(0);

        Mail::assertSent(TemplatedMail::class, 1);
        $this->assertSame(2, EmailNotificationDelivery::where('recipient_user_id', $admin->id)->count());
    }

    public function test_empty_digest_does_not_send_mail(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $this->makeAdmin();

        $this->artisan('notifications:send-admin-digests daily')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_delivery_records_prevent_duplicate_digest_mails(): void
    {
        $this->seed(EmailTemplateSeeder::class);
        Mail::fake();

        $admin = $this->makeAdmin();
        $event = $this->logDigestEvent(AdminNotificationEvent::UserRegistered);

        EmailNotificationDelivery::create([
            'notification_event_id' => $event->id,
            'recipient_user_id' => $admin->id,
            'frequency' => AdminNotificationFrequency::Daily->value(),
            'delivered_at' => now(),
        ]);

        $this->artisan('notifications:send-admin-digests daily')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function logDigestEvent(AdminNotificationEvent $event): EmailNotificationEvent
    {
        return EmailNotificationEvent::create([
            'event_key' => $event->value(),
            'audience' => 'admin',
            'subject_user_id' => User::factory()->create()->id,
            'payload' => [
                'event_summary' => $event->label(),
                'event_category' => $event->category(),
            ],
            'occurred_at' => now(),
        ]);

    }
}
