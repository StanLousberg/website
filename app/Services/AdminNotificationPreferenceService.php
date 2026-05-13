<?php

namespace App\Services;

use App\AdminNotificationEvent;
use App\AdminNotificationFrequency;
use App\Models\AdminEmailNotificationPreference;
use App\Models\User;
use Illuminate\Validation\Rule;

class AdminNotificationPreferenceService
{
    /**
     * @return array<int, array{key: string, label: string, description: string, category: string, frequency: string}>
     */
    public function preferencesFor(User $admin): array
    {
        $stored = AdminEmailNotificationPreference::query()
            ->where('user_id', $admin->id)
            ->pluck('frequency', 'event_key');

        return collect(AdminNotificationEvent::cases())
            ->map(fn (AdminNotificationEvent $event): array => [
                'key' => $event->value(),
                'label' => $event->label(),
                'description' => $event->description(),
                'category' => $event->category(),
                'frequency' => (string) ($stored[$event->value()] ?? AdminNotificationFrequency::default()->value()),
            ])
            ->all();
    }

    public function frequencyFor(User $admin, AdminNotificationEvent|string $event): AdminNotificationFrequency
    {
        $eventKey = $event instanceof AdminNotificationEvent ? $event->value() : $event;

        $frequency = AdminEmailNotificationPreference::query()
            ->where('user_id', $admin->id)
            ->where('event_key', $eventKey)
            ->value('frequency');

        return AdminNotificationFrequency::fromValue((string) ($frequency ?? AdminNotificationFrequency::default()->value()));
    }

    /**
     * @param  array<string, string>  $preferences
     */
    public function save(User $admin, array $preferences): void
    {
        validator(
            ['preferences' => $preferences],
            [
                'preferences' => ['required', 'array'],
                'preferences.*' => ['required', Rule::in(AdminNotificationFrequency::values())],
            ],
        )->validate();

        foreach (AdminNotificationEvent::cases() as $event) {
            $frequency = $preferences[$event->value()] ?? AdminNotificationFrequency::default()->value();

            AdminEmailNotificationPreference::query()->updateOrCreate(
                ['user_id' => $admin->id, 'event_key' => $event->value()],
                ['frequency' => $frequency],
            );
        }
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function frequencyOptions(): array
    {
        return collect(AdminNotificationFrequency::cases())
            ->map(static fn (AdminNotificationFrequency $frequency): array => [
                'value' => $frequency->value(),
                'label' => $frequency->label(),
            ])
            ->all();
    }
}
