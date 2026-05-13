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

        return [
            'auth.two_factor_reset' => $this->localized('Je 2FA is gereset', 'Your 2FA has been reset', 'Beste {user_name}, uw tweefactorauthenticatie is uitgeschakeld door {actor_name}. U kunt dit opnieuw instellen na het inloggen.', 'Hi {user_name}, your two-factor authentication was reset by {actor_name}. You can set it up again after logging in.', $paragraph, $small),
            'auth.account_suspended' => $this->localized('Je account is geblokkeerd', 'Your account has been suspended', "Beste {user_name}, uw account is geblokkeerd.\n\nReden: {reason}\nGeblokkeerd tot: {suspended_until}\n\nNeem contact op via {support_email} als u vragen heeft.", "Hi {user_name}, your account has been suspended.\n\nReason: {reason}\nSuspended until: {suspended_until}\n\nContact {support_email} if you have questions.", $paragraph, $small),
            'auth.account_unsuspended' => $this->localized('Je account is weer actief', 'Your account is active again', 'Beste {user_name}, uw account is weer actief. U kunt opnieuw inloggen via {login_url}.', 'Hi {user_name}, your account is active again. You can log in at {login_url}.', $paragraph, $small),
            'auth.password_changed_by_admin' => $this->localized('Je wachtwoord is gewijzigd', 'Your password was changed', 'Beste {user_name}, het wachtwoord van uw account is gewijzigd door {actor_name}. Als u dit niet verwachtte, gebruik dan de wachtwoord-reset of neem contact op via {support_email}.', 'Hi {user_name}, your account password was changed by {actor_name}. If you did not expect this, use password reset or contact {support_email}.', $paragraph, $small),
            'auth.account_deleted' => $this->localized('Je account is verwijderd', 'Your account has been deleted', 'Beste {user_name}, uw account ({user_email}) is verwijderd door {actor_name}. Neem contact op via {support_email} als u vragen heeft.', 'Hi {user_name}, your account ({user_email}) was deleted by {actor_name}. Contact {support_email} if you have questions.', $paragraph, $small),
            'auth.email_changed_by_admin' => $this->localized('Je e-mailadres is gewijzigd', 'Your email address was changed', 'Beste {user_name}, het e-mailadres van uw account is gewijzigd naar {user_email} door {actor_name}. Bevestig uw nieuwe e-mailadres voordat u verdergaat.', 'Hi {user_name}, your account email address was changed to {user_email} by {actor_name}. Verify your new email address before continuing.', $paragraph, $small),
            'auth.role_changed' => $this->localized('Je accountrol is gewijzigd', 'Your account role was changed', 'Beste {user_name}, de rol van uw account is gewijzigd door {actor_name}.', 'Hi {user_name}, your account role was changed by {actor_name}.', $paragraph, $small),
            'admin.notification_instant' => $this->localized('[{app_name}] {event_summary}', '[{app_name}] {event_summary}', "Beste {recipient_name},\n\n{event_summary}\n\nGebruiker: {user_name} ({user_email})\nUitgevoerd door: {actor_name}\nTijd: {occurred_at}", "Hi {recipient_name},\n\n{event_summary}\n\nUser: {user_name} ({user_email})\nChanged by: {actor_name}\nTime: {occurred_at}", $paragraph, $small),
            'admin.notification_digest_daily' => $this->localized('[{app_name}] Dagelijkse admin digest', '[{app_name}] Daily admin digest', "Beste {recipient_name},\n\nDit is uw dagelijkse admin-overzicht:\n\n{event_groups}", "Hi {recipient_name},\n\nThis is your daily admin summary:\n\n{event_groups}", $paragraph, $small),
            'admin.notification_digest_weekly' => $this->localized('[{app_name}] Wekelijkse admin digest', '[{app_name}] Weekly admin digest', "Beste {recipient_name},\n\nDit is uw wekelijkse admin-overzicht:\n\n{event_groups}", "Hi {recipient_name},\n\nThis is your weekly admin summary:\n\n{event_groups}", $paragraph, $small),
            'admin.notification_digest_monthly' => $this->localized('[{app_name}] Maandelijkse admin digest', '[{app_name}] Monthly admin digest', "Beste {recipient_name},\n\nDit is uw maandelijkse admin-overzicht:\n\n{event_groups}", "Hi {recipient_name},\n\nThis is your monthly admin summary:\n\n{event_groups}", $paragraph, $small),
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
            ."We hebben een aanvraag ontvangen om het wachtwoord van uw account opnieuw in te stellen. Klik op de knop hieronder om een nieuw wachtwoord te kiezen.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Als u dit niet heeft aangevraagd, kunt u dit bericht negeren. Uw wachtwoord wordt niet gewijzigd.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">Wachtwoord opnieuw instellen</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."Deze link is 60 minuten geldig. Werkt de knop niet? Kopieer dan de onderstaande link naar uw browser:<br>\n"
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
            ."Bedankt voor uw registratie! Klik op de knop hieronder om uw e-mailadres te bevestigen en uw account te activeren.\n"
            ."</p>\n"
            ."<p style=\"margin:0;padding:0 0 28px 0;font-size:15px;line-height:1.7;color:#3f3f46;\">\n"
            ."Als u geen account heeft aangemaakt, kunt u dit bericht negeren.\n"
            ."</p>\n"
            ."<table cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"margin-bottom:28px;\">\n"
            ."  <tr>\n"
            ."    <td bgcolor=\"#18181b\" style=\"{$buttonStyle}\">\n"
            ."      <a href=\"{url}\" style=\"{$buttonTextStyle}display:inline-block;\">E-mailadres bevestigen</a>\n"
            ."    </td>\n"
            ."  </tr>\n"
            ."</table>\n"
            ."<p style=\"margin:0;padding:0;font-size:13px;line-height:1.6;color:#71717a;\">\n"
            ."Werkt de knop niet? Kopieer dan de onderstaande link naar uw browser:<br>\n"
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
}
