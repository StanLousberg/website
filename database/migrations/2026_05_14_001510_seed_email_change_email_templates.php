<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $keys = [
        'auth.email_change_confirmation',
        'auth.email_change_requested',
        'auth.email_change_completed',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        DB::table('email_templates')->upsert([
            [
                'key' => 'auth.email_change_confirmation',
                'name' => 'E-mailwijziging bevestigen',
                'subject' => 'Bevestig je nieuwe e-mailadres',
                'category' => 'account',
                'notification_class' => 'App\\Mail\\TemplatedMail',
                'trigger_route' => 'email.change.store',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'auth.email_change_requested',
                'name' => 'E-mailwijziging aangevraagd',
                'subject' => 'Er is een wijziging van je e-mailadres aangevraagd',
                'category' => 'account',
                'notification_class' => 'App\\Mail\\TemplatedMail',
                'trigger_route' => 'email.change.store',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'auth.email_change_completed',
                'name' => 'E-mailadres gewijzigd',
                'subject' => 'Je e-mailadres is gewijzigd',
                'category' => 'account',
                'notification_class' => 'App\\Mail\\TemplatedMail',
                'trigger_route' => 'email.change.confirm',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['key'], ['name', 'subject', 'category', 'notification_class', 'trigger_route']);

        foreach ($this->translations() as $key => $locales) {
            $templateId = DB::table('email_templates')->where('key', $key)->value('id');

            if ($templateId === null) {
                continue;
            }

            foreach ($locales as $locale => $translation) {
                DB::table('email_template_translations')->updateOrInsert(
                    ['email_template_id' => $templateId, 'locale' => $locale],
                    [
                        'subject' => $translation['subject'],
                        'html' => $translation['html'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $templateIds = DB::table('email_templates')
            ->whereIn('key', $this->keys)
            ->pluck('id');

        DB::table('email_template_translations')
            ->whereIn('email_template_id', $templateIds)
            ->delete();

        DB::table('email_templates')
            ->whereIn('key', $this->keys)
            ->delete();
    }

    /**
     * @return array<string, array<string, array{subject: string, html: string}>>
     */
    private function translations(): array
    {
        return [
            'auth.email_change_confirmation' => [
                'nl' => [
                    'subject' => 'Bevestig je nieuwe e-mailadres',
                    'html' => $this->confirmationHtml(
                        'Je hebt gevraagd om je e-mailadres te wijzigen naar {pending_email}. Klik op de knop hieronder om dit nieuwe e-mailadres te bevestigen.',
                        'Je huidige e-mailadres blijft actief totdat je deze bevestiging hebt afgerond.',
                        'Nieuw e-mailadres bevestigen',
                        'Deze link verloopt op {expires_at}. Werkt de knop niet? Kopieer dan de onderstaande link naar je browser:',
                    ),
                ],
                'en' => [
                    'subject' => 'Confirm your new email address',
                    'html' => $this->confirmationHtml(
                        'You asked to change your email address to {pending_email}. Click the button below to confirm this new email address.',
                        'Your current email address stays active until you complete this confirmation.',
                        'Confirm new email address',
                        'This link expires at {expires_at}. If the button above does not work, copy the link below into your browser:',
                    ),
                ],
            ],
            'auth.email_change_requested' => [
                'nl' => [
                    'subject' => 'Wijziging van je e-mailadres aangevraagd',
                    'html' => $this->paragraphHtml("Er is een aanvraag gestart om je e-mailadres te wijzigen naar {pending_email}.\n\nJe huidige e-mailadres blijft actief totdat het nieuwe e-mailadres is bevestigd. Was jij dit niet? Wijzig dan je wachtwoord en neem contact op met support."),
                ],
                'en' => [
                    'subject' => 'Email address change requested',
                    'html' => $this->paragraphHtml("A request was started to change your email address to {pending_email}.\n\nYour current email address stays active until the new address is confirmed. If this was not you, change your password and contact support."),
                ],
            ],
            'auth.email_change_completed' => [
                'nl' => [
                    'subject' => 'Je e-mailadres is gewijzigd',
                    'html' => $this->paragraphHtml("Je e-mailadres is gewijzigd naar {new_email}.\n\nWas jij dit niet? Neem direct contact op met support zodat we je account kunnen controleren."),
                ],
                'en' => [
                    'subject' => 'Your email address was changed',
                    'html' => $this->paragraphHtml("Your email address was changed to {new_email}.\n\nIf this was not you, contact support immediately so we can review your account."),
                ],
            ],
        ];
    }

    private function confirmationHtml(string $intro, string $note, string $button, string $expires): string
    {
        return '<p style="margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;">'.$intro.'</p>'
            .'<p style="margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;">'.$note.'</p>'
            .'<table cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;"><tr><td bgcolor="#18181b" style="background-color:#18181b;padding:12px 24px;"><a href="{url}" style="font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;display:inline-block;">'.$button.'</a></td></tr></table>'
            .'<p style="margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;">'.$expires.'<br><span style="color:#3f3f46;word-break:break-all;">{url}</span></p>';
    }

    private function paragraphHtml(string $body): string
    {
        return '<p style="font-family:Arial,Helvetica,sans-serif;margin:0 0 16px;font-size:15px;line-height:1.7;color:#3f3f46;">'.nl2br(e($body), false).'</p>';
    }
};
