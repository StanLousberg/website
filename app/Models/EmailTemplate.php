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

        $templates = [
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
            ['key' => 'auth.two_factor_reset', 'name' => '2FA-reset door admin', 'subject' => 'Je 2FA is gereset', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.two-factor.destroy', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.account_suspended', 'name' => 'Account geblokkeerd', 'subject' => 'Je account is geblokkeerd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.suspend', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.account_unsuspended', 'name' => 'Blokkade opgeheven', 'subject' => 'Je account is weer actief', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.unsuspend', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.password_changed_by_admin', 'name' => 'Wachtwoord gewijzigd door admin', 'subject' => 'Je wachtwoord is gewijzigd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.update', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.account_deleted', 'name' => 'Account verwijderd', 'subject' => 'Je account is verwijderd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.destroy', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.email_changed_by_admin', 'name' => 'E-mailadres gewijzigd door admin', 'subject' => 'Je e-mailadres is gewijzigd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.update', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.email_change_confirmation', 'name' => 'E-mailwijziging bevestigen', 'subject' => 'Bevestig je nieuwe e-mailadres', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'email.change.store', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.email_change_requested', 'name' => 'E-mailwijziging aangevraagd', 'subject' => 'Er is een wijziging van je e-mailadres aangevraagd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'email.change.store', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.email_change_completed', 'name' => 'E-mailadres gewijzigd', 'subject' => 'Je e-mailadres is gewijzigd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'email.change.confirm', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'auth.role_changed', 'name' => 'Rol gewijzigd', 'subject' => 'Je accountrol is gewijzigd', 'category' => 'account', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.users.update', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'admin.notification_instant', 'name' => 'Directe adminmelding', 'subject' => '[{app_name}] {event_summary}', 'category' => 'system', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'admin.notification.event', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'admin.notification_digest_daily', 'name' => 'Dagelijks adminoverzicht', 'subject' => '[{app_name}] Dagelijks adminoverzicht', 'category' => 'system', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'notifications:send-admin-digests daily', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'admin.notification_digest_weekly', 'name' => 'Wekelijks adminoverzicht', 'subject' => '[{app_name}] Wekelijks adminoverzicht', 'category' => 'system', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'notifications:send-admin-digests weekly', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'admin.notification_digest_monthly', 'name' => 'Maandelijks adminoverzicht', 'subject' => '[{app_name}] Maandelijks adminoverzicht', 'category' => 'system', 'notification_class' => 'App\\Mail\\TemplatedMail', 'trigger_route' => 'notifications:send-admin-digests monthly', 'enabled' => true, 'created_at' => $now, 'updated_at' => $now],
        ];

        return $templates;
    }

    public static function ensureDefaults(): void
    {
        static::query()->toBase()->upsert(
            static::defaultTemplates(),
            ['key'],
            ['name', 'subject', 'category', 'notification_class', 'trigger_route']
        );
    }
}
