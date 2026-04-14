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
                EmailTemplateTranslation::updateOrCreate(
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
        ];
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
