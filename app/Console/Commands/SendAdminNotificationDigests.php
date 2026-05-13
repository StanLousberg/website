<?php

namespace App\Console\Commands;

use App\AdminNotificationEvent;
use App\AdminNotificationFrequency;
use App\Models\EmailNotificationDelivery;
use App\Models\EmailNotificationEvent;
use App\Models\User;
use App\Services\AdminNotificationPreferenceService;
use App\Services\EmailNotificationEventService;
use App\Services\TemplatedEmailService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('notifications:send-admin-digests {frequency : daily, weekly, or monthly}')]
#[Description('Send pending admin notification digests.')]
class SendAdminNotificationDigests extends Command
{
    public function __construct(
        private readonly AdminNotificationPreferenceService $preferences,
        private readonly EmailNotificationEventService $events,
        private readonly TemplatedEmailService $mail,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $frequency = AdminNotificationFrequency::fromValue((string) $this->argument('frequency'));

        if (! in_array($frequency, [AdminNotificationFrequency::Daily, AdminNotificationFrequency::Weekly, AdminNotificationFrequency::Monthly], true)) {
            $this->error('Frequency must be daily, weekly, or monthly.');

            return self::FAILURE;
        }

        $templateKey = 'admin.notification_digest_'.$frequency->value();
        $sent = 0;

        User::role('admin')->get()->each(function (User $admin) use ($frequency, $templateKey, &$sent): void {
            $eventKeys = collect(AdminNotificationEvent::cases())
                ->filter(fn (AdminNotificationEvent $event): bool => $this->preferences->frequencyFor($admin, $event) === $frequency)
                ->map(static fn (AdminNotificationEvent $event): string => $event->value())
                ->values();

            if ($eventKeys->isEmpty()) {
                return;
            }

            $events = EmailNotificationEvent::query()
                ->where('audience', 'admin')
                ->whereIn('event_key', $eventKeys)
                ->whereDoesntHave('deliveries', fn ($query) => $query
                    ->where('recipient_user_id', $admin->id)
                    ->where('frequency', $frequency->value()))
                ->orderBy('occurred_at')
                ->get();

            if ($events->isEmpty()) {
                return;
            }

            $eventGroups = $events
                ->groupBy(fn (EmailNotificationEvent $event): string => AdminNotificationEvent::fromValue($event->event_key)?->category() ?? 'Overig')
                ->map(fn ($group, string $category): string => $category.': '.$group
                    ->map(fn (EmailNotificationEvent $event): string => (string) ($event->payload['event_summary'] ?? $event->event_key))
                    ->implode(' | '))
                ->implode("\n");

            if ($this->mail->send($admin, $templateKey, [
                ...$this->events->mailVariables($events->last()),
                'recipient_name' => $admin->display_name,
                'event_groups' => $eventGroups,
            ])) {
                $events->each(fn (EmailNotificationEvent $event): EmailNotificationDelivery => EmailNotificationDelivery::query()->firstOrCreate([
                    'notification_event_id' => $event->id,
                    'recipient_user_id' => $admin->id,
                    'frequency' => $frequency->value(),
                ], [
                    'delivered_at' => now(),
                ]));

                $sent++;
            }
        });

        $this->info("Sent {$sent} {$frequency->value()} digest mail(s).");

        return self::SUCCESS;
    }
}
