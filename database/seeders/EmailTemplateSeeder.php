<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\EmailTemplateTranslation;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        EmailTemplate::ensureDefaults();

        foreach ($this->translations() as $key => $locales) {
            $template = EmailTemplate::where('key', $key)->first();

            if (! $template) {
                continue;
            }

            foreach ($locales as $locale => $data) {
                EmailTemplateTranslation::firstOrCreate(
                    ['email_template_id' => $template->id, 'locale' => $locale],
                    ['subject' => $data['subject'], 'html' => $data['html']],
                );
            }
        }
    }

    /**
     * @return array<string, array<string, array{subject: string, html: string}>>
     */
    private function translations(): array
    {
        $font = 'font-family:Arial,Helvetica,sans-serif;';

        $buttonStyleDark = 'background-color:#18181b;padding:12px 24px;';
        $buttonTextStyle = $font.'font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;';

        return [
            'auth.password_reset' => [
                'nl' => [
                    'subject' => 'Stel je wachtwoord opnieuw in',
                    'html' => $this->passwordResetNl($font, $buttonStyleDark, $buttonTextStyle),
                ],
                'en' => [
                    'subject' => 'Reset your password',
                    'html' => $this->passwordResetEn($font, $buttonStyleDark, $buttonTextStyle),
                ],
            ],
            'auth.email_verification' => [
                'nl' => [
                    'subject' => 'Bevestig je e-mailadres',
                    'html' => $this->emailVerificationNl($font, $buttonStyleDark, $buttonTextStyle),
                ],
                'en' => [
                    'subject' => 'Verify your email address',
                    'html' => $this->emailVerificationEn($font, $buttonStyleDark, $buttonTextStyle),
                ],
            ],
            ...$this->notificationTranslations($font),
        ];
    }

    /**
     * @return array<string, array<string, array{subject: string, html: string}>>
     */
    private function notificationTranslations(string $font): array
    {
        $paragraph = $font.'margin:0 0 16px;font-size:15px;line-height:1.7;color:#3f3f46;';
        $small = $font.'margin:0;font-size:13px;line-height:1.6;color:#71717a;';
        $buttonStyleDark = 'background-color:#18181b;padding:12px 24px;';
        $buttonTextStyle = $font.'font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;';

        return [
            'auth.two_factor_reset' => $this->localized('Je 2FA is gereset', 'Your 2FA has been reset', 'Je tweefactorauthenticatie is uitgeschakeld door {actor_name}. Je kunt 2FA opnieuw instellen nadat je bent ingelogd.', 'Your two-factor authentication was reset by {actor_name}. You can set it up again after logging in.', $paragraph, $small),
            'auth.account_suspended' => $this->localized('Je account is geblokkeerd', 'Your account has been suspended', "Je account is geblokkeerd.\n\nReden: {reason}\nGeblokkeerd tot: {suspended_until}\n\nNeem contact op via {support_email} als je vragen hebt.", "Your account has been suspended.\n\nReason: {reason}\nSuspended until: {suspended_until}\n\nContact {support_email} if you have questions.", $paragraph, $small),
            'auth.account_unsuspended' => $this->localized('Je account is weer actief', 'Your account is active again', 'De blokkade van je account is opgeheven. Je kunt weer inloggen via {login_url}.', 'Your account is active again. You can log in at {login_url}.', $paragraph, $small),
            'auth.password_changed_by_admin' => $this->localized('Je wachtwoord is gewijzigd', 'Your password was changed', 'Het wachtwoord van je account is gewijzigd door {actor_name}. Had je dit niet verwacht? Gebruik dan de wachtwoordreset of neem contact op via {support_email}.', 'Your account password was changed by {actor_name}. If you did not expect this, use password reset or contact {support_email}.', $paragraph, $small),
            'auth.account_deleted' => $this->localized('Je account is verwijderd', 'Your account has been deleted', 'Je account ({user_email}) is verwijderd door {actor_name}. Neem contact op via {support_email} als je vragen hebt.', 'Your account ({user_email}) was deleted by {actor_name}. Contact {support_email} if you have questions.', $paragraph, $small),
            'auth.email_changed_by_admin' => $this->localized('Je e-mailadres is gewijzigd', 'Your email address was changed', 'Het e-mailadres van je account is door {actor_name} gewijzigd naar {user_email}. Bevestig je nieuwe e-mailadres voordat je verdergaat.', 'Your account email address was changed to {user_email} by {actor_name}. Verify your new email address before continuing.', $paragraph, $small),
            'auth.email_change_confirmation' => [
                'nl' => [
                    'subject' => 'Bevestig je nieuwe e-mailadres',
                    'html' => $this->emailChangeConfirmationNl($buttonStyleDark, $buttonTextStyle),
                ],
                'en' => [
                    'subject' => 'Confirm your new email address',
                    'html' => $this->emailChangeConfirmationEn($buttonStyleDark, $buttonTextStyle),
                ],
            ],
            'auth.email_change_requested' => $this->localized('Wijziging van je e-mailadres aangevraagd', 'Email address change requested', "Er is een aanvraag gestart om je e-mailadres te wijzigen naar {pending_email}.\n\nJe huidige e-mailadres blijft actief totdat het nieuwe e-mailadres is bevestigd. Was jij dit niet? Wijzig dan je wachtwoord en neem contact op met support.", "A request was started to change your email address to {pending_email}.\n\nYour current email address stays active until the new address is confirmed. If this was not you, change your password and contact support.", $paragraph, $small),
            'auth.email_change_completed' => $this->localized('Je e-mailadres is gewijzigd', 'Your email address was changed', "Je e-mailadres is gewijzigd naar {new_email}.\n\nWas jij dit niet? Neem direct contact op met support zodat we je account kunnen controleren.", "Your email address was changed to {new_email}.\n\nIf this was not you, contact support immediately so we can review your account.", $paragraph, $small),
            'auth.role_changed' => $this->localized('Je accountrol is gewijzigd', 'Your account role was changed', 'De rol van je account is gewijzigd door {actor_name}.', 'Your account role was changed by {actor_name}.', $paragraph, $small),
            'admin.notification_instant' => $this->localized('[{app_name}] {event_summary}', '[{app_name}] {event_summary}', "{event_summary}\n\nGebruiker: {user_name} ({user_email})\nUitgevoerd door: {actor_name}\nTijd: {occurred_at}", "{event_summary}\n\nUser: {user_name} ({user_email})\nChanged by: {actor_name}\nTime: {occurred_at}", $paragraph, $small),
            'admin.notification_digest_daily' => $this->localized('[{app_name}] Dagelijks adminoverzicht', '[{app_name}] Daily admin digest', "Dit is je dagelijkse adminoverzicht:\n\n{event_groups}", "This is your daily admin summary:\n\n{event_groups}", $paragraph, $small),
            'admin.notification_digest_weekly' => $this->localized('[{app_name}] Wekelijks adminoverzicht', '[{app_name}] Weekly admin digest', "Dit is je wekelijkse adminoverzicht:\n\n{event_groups}", "This is your weekly admin summary:\n\n{event_groups}", $paragraph, $small),
            'admin.notification_digest_monthly' => $this->localized('[{app_name}] Maandelijks adminoverzicht', '[{app_name}] Monthly admin digest', "Dit is je maandelijkse adminoverzicht:\n\n{event_groups}", "This is your monthly admin summary:\n\n{event_groups}", $paragraph, $small),
        ];
    }

    /**
     * @return array<string, array{subject: string, html: string}>
     */
    private function localized(string $subjectNl, string $subjectEn, string $bodyNl, string $bodyEn, string $paragraphStyle, string $smallStyle): array
    {
        return [
            'nl' => ['subject' => $subjectNl, 'html' => $this->body($bodyNl, $paragraphStyle, $smallStyle)],
            'en' => ['subject' => $subjectEn, 'html' => $this->body($bodyEn, $paragraphStyle, $smallStyle)],
        ];
    }

    private function body(string $body, string $paragraphStyle, string $smallStyle): string
    {
        return '<p style="'.$paragraphStyle.'">'.nl2br(e($body), false).'</p>';
    }

    private function passwordResetNl(string $font, string $buttonStyle, string $buttonTextStyle): string
    {
        return "<p style=\"margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."We hebben een aanvraag ontvangen om het wachtwoord van je account opnieuw in te stellen. Klik op de knop hieronder om een nieuw wachtwoord te kiezen.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Als je dit niet hebt aangevraagd, kun je dit bericht negeren. Je wachtwoord wordt niet gewijzigd.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">Wachtwoord opnieuw instellen</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."Deze link is 60 minuten geldig. Werkt de knop niet? Kopieer dan de onderstaande link naar je browser:<br>\n"
            ."<span style=\"color:#3f3f46;word-break:break-all;\">{url}</span>\n"
            .'</p>';
    }

    private function passwordResetEn(string $font, string $buttonStyle, string $buttonTextStyle): string
    {
        return "<p style=\"margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."We received a request to reset the password for your account. Click the button below to choose a new password.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."If you did not request this, you can safely ignore this message. Your password will not be changed.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">Reset password</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."This link expires in 60 minutes. If the button above does not work, copy the link below into your browser:<br>\n"
            ."<span style=\"color:#3f3f46;word-break:break-all;\">{url}</span>\n"
            .'</p>';
    }

    private function emailVerificationNl(string $font, string $buttonStyle, string $buttonTextStyle): string
    {
        return "<p style=\"margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Bedankt voor je registratie! Klik op de knop hieronder om je e-mailadres te bevestigen en je account te activeren.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Als je geen account hebt aangemaakt, kun je dit bericht negeren.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">E-mailadres bevestigen</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."Werkt de knop niet? Kopieer dan de onderstaande link naar je browser:<br>\n"
            ."<span style=\"color:#3f3f46;word-break:break-all;\">{url}</span>\n"
            .'</p>';
    }

    private function emailVerificationEn(string $font, string $buttonStyle, string $buttonTextStyle): string
    {
        return "<p style=\"margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Thank you for registering! Click the button below to verify your email address and activate your account.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."If you did not create an account, you can safely ignore this message.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">Verify email address</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."If the button above does not work, copy the link below into your browser:<br>\n"
            ."<span style=\"color:#3f3f46;word-break:break-all;\">{url}</span>\n"
            .'</p>';
    }

    private function emailChangeConfirmationNl(string $buttonStyle, string $buttonTextStyle): string
    {
        return "<p style=\"margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Je hebt gevraagd om je e-mailadres te wijzigen naar {pending_email}. Klik op de knop hieronder om dit nieuwe e-mailadres te bevestigen.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Je huidige e-mailadres blijft actief totdat je deze bevestiging hebt afgerond.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">Nieuw e-mailadres bevestigen</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."Deze link verloopt op {expires_at}. Werkt de knop niet? Kopieer dan de onderstaande link naar je browser:<br>\n"
            ."<span style=\"color:#3f3f46;word-break:break-all;\">{url}</span>\n"
            .'</p>';
    }

    private function emailChangeConfirmationEn(string $buttonStyle, string $buttonTextStyle): string
    {
        return "<p style=\"margin:0;padding:0 0 16px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."You asked to change your email address to {pending_email}. Click the button below to confirm this new email address.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Your current email address stays active until you complete this confirmation.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">Confirm new email address</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."This link expires at {expires_at}. If the button above does not work, copy the link below into your browser:<br>\n"
            ."<span style=\"color:#3f3f46;word-break:break-all;\">{url}</span>\n"
            .'</p>';
    }
}
