<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class EmailTemplate extends Model
{
    protected $fillable = [
        'key',
        'name',
        'subject',
        'html',
        'category',
        'notification_class',
        'trigger_route',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(EmailTemplateTranslation::class);
    }

    public function translationFor(string $locale): ?EmailTemplateTranslation
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    /**
     * @return array<int, array{key: string, name: string, subject: string, category: string, notification_class: string, trigger_route: string, enabled: bool, created_at: Carbon, updated_at: Carbon}>
     */
    public static function defaultTemplates(): array
    {
        $now = now();

        return [
            [
                'key' => 'auth.password_reset',
                'name' => 'Wachtwoord reset link',
                'subject' => 'Reset je wachtwoord',
                'category' => 'account',
                'notification_class' => 'Illuminate\\Auth\\Notifications\\ResetPassword',
                'trigger_route' => 'password.email',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'auth.email_verification',
                'name' => 'E-mail verificatie link',
                'subject' => 'Bevestig je e-mailadres',
                'category' => 'account',
                'notification_class' => 'Illuminate\\Auth\\Notifications\\VerifyEmail',
                'trigger_route' => 'verification.send',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];
    }

    public static function ensureDefaults(): void
    {
        static::query()->upsert(
            static::defaultTemplates(),
            ['key'],
            ['name', 'subject', 'category', 'notification_class', 'trigger_route', 'enabled', 'updated_at']
        );
    }
}
