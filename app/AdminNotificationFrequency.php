<?php

namespace App;

enum AdminNotificationFrequency
{
    case Instant;
    case Daily;
    case Weekly;
    case Monthly;
    case Never;

    public function value(): string
    {
        return match ($this) {
            self::Instant => 'instant',
            self::Daily => 'daily',
            self::Weekly => 'weekly',
            self::Monthly => 'monthly',
            self::Never => 'never',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Instant => 'Direct',
            self::Daily => 'Dagelijks',
            self::Weekly => 'Wekelijks',
            self::Monthly => 'Maandelijks',
            self::Never => 'Nooit',
        };
    }

    public static function default(): self
    {
        return self::Daily;
    }

    public static function fromValue(string $value): self
    {
        return match ($value) {
            'instant' => self::Instant,
            'weekly' => self::Weekly,
            'monthly' => self::Monthly,
            'never' => self::Never,
            default => self::Daily,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $frequency): string => $frequency->value(), self::cases());
    }
}
