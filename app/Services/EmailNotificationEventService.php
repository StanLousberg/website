<?php

namespace App\Services;

use App\AdminNotificationEvent;
use App\AdminNotificationFrequency;
use App\Models\AppSetting;
use App\Models\EmailNotificationDelivery;
use App\Models\EmailNotificationEvent as NotificationEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

class EmailNotificationEventService
{
    public function __construct(
        private readonly AdminNotificationPreferenceService $preferences,
        private readonly TemplatedEmailService $mail,
    ) {}

    /**
     * @param  array<string, string|null>  $payload
     */
    public function logAdminEvent(AdminNotificationEvent $event, ?User $subject = null, ?User $actor = null, array $payload = []): NotificationEvent
    {
        $notificationEvent = NotificationEvent::query()->create([
            'event_key' => $event->value(),
            'audience' => 'admin',
            'subject_user_id' => $subject?->id,
            'actor_user_id' => $actor?->id,
            'payload' => $this->payload($event, $subject, $actor, $payload),
            'occurred_at' => now(),
        ]);

        $this->sendInstantAdminNotifications($notificationEvent, $event, $actor);

        return $notificationEvent;
    }

    /**
     * @param  array<string, string|null>  $extra
     * @return array<string, string>
     */
    public function payload(AdminNotificationEvent $event, ?User $subject = null, ?User $actor = null, array $extra = []): array
    {
        $base = [
            'event_label' => $event->label(),
            'event_category' => $event->category(),
            'event_summary' => $this->summary($event, $subject, $actor, $extra),
            'user_name' => $subject?->display_name ?? (string) ($extra['user_name'] ?? ''),
            'user_email' => $subject?->email ?? (string) ($extra['user_email'] ?? ''),
            'actor_name' => $actor?->display_name ?? (string) ($extra['actor_name'] ?? 'Systeem'),
            'occurred_at' => now()->format('Y-m-d H:i'),
        ];

        return collect([...$base, ...$extra])
            ->map(static fn (?string $value): string => (string) $value)
            ->all();
    }

    private function sendInstantAdminNotifications(NotificationEvent $notificationEvent, AdminNotificationEvent $event, ?User $actor): void
    {
        if (! Role::query()->where('name', 'admin')->exists()) {
            return;
        }

        User::role('admin')
            ->get()
            ->each(function (User $admin) use ($notificationEvent, $event, $actor): void {
                if ($actor !== null && $admin->is($actor)) {
                    return;
                }

                if ($this->preferences->frequencyFor($admin, $event) !== AdminNotificationFrequency::Instant) {
                    return;
                }

                if ($this->mail->send($admin, 'admin.notification_instant', [
                    ...$this->mailVariables($notificationEvent),
                    'recipient_name' => $admin->display_name,
                ])) {
                    EmailNotificationDelivery::query()->firstOrCreate([
                        'notification_event_id' => $notificationEvent->id,
                        'recipient_user_id' => $admin->id,
                        'frequency' => AdminNotificationFrequency::Instant->value(),
                    ], [
                        'delivered_at' => now(),
                    ]);
                }
            });
    }

    /**
     * @return array<string, string>
     */
    public function mailVariables(NotificationEvent $event): array
    {
        $payload = $event->payload ?? [];
        $occurredAt = $event->occurred_at instanceof Carbon
            ? $event->occurred_at->format('Y-m-d H:i')
            : (string) ($payload['occurred_at'] ?? '');

        return [
            'app_name' => config('app.name'),
            'support_email' => AppSetting::contactEmail(),
            'login_url' => route('login'),
            'recipient_name' => '',
            'event_summary' => (string) ($payload['event_summary'] ?? ''),
            'event_groups' => (string) ($payload['event_groups'] ?? ''),
            'user_name' => (string) ($payload['user_name'] ?? ''),
            'user_email' => (string) ($payload['user_email'] ?? ''),
            'actor_name' => (string) ($payload['actor_name'] ?? ''),
            'occurred_at' => $occurredAt,
        ];
    }

    /**
     * @param  array<string, string|null>  $extra
     */
    private function summary(AdminNotificationEvent $event, ?User $subject, ?User $actor, array $extra): string
    {
        $user = $subject?->display_name ?? $extra['user_name'] ?? 'Onbekende gebruiker';
        $admin = $actor?->display_name ?? $extra['actor_name'] ?? 'Systeem';

        return match ($event) {
            AdminNotificationEvent::UserRegistered => "{$user} heeft zich geregistreerd.",
            AdminNotificationEvent::UserSuspended => "{$user} is geblokkeerd door {$admin}.",
            AdminNotificationEvent::UserUnsuspended => "De blokkade van {$user} is opgeheven door {$admin}.",
            AdminNotificationEvent::UserPasswordChanged => "Het wachtwoord van {$user} is gewijzigd door {$admin}.",
            AdminNotificationEvent::UserTwoFactorReset => "2FA voor {$user} is gereset door {$admin}.",
            AdminNotificationEvent::UserDeleted => "{$user} is verwijderd door {$admin}.",
            AdminNotificationEvent::AdminRoleAssigned => "{$user} heeft adminrechten gekregen van {$admin}.",
            AdminNotificationEvent::AdminRoleRemoved => "Adminrechten van {$user} zijn verwijderd door {$admin}.",
            AdminNotificationEvent::UserEmailChanged => "Het e-mailadres van {$user} is gewijzigd door {$admin}.",
        };
    }
}
