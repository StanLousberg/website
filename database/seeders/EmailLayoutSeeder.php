<?php

namespace Database\Seeders;

use App\Models\EmailLayout;
use Illuminate\Database\Seeder;

class EmailLayoutSeeder extends Seeder
{
    public function run(): void
    {
        $appName = config('app.name');
        $year = now()->year;

        foreach ($this->layouts($appName, $year) as $locale => $data) {
            EmailLayout::updateOrCreate(
                ['locale' => $locale],
                ['header_html' => $data['header'], 'footer_html' => $data['footer']],
            );
        }
    }

    /**
     * @return array<string, array{header: string, footer: string}>
     */
    private function layouts(string $appName, int $year): array
    {
        $font = 'font-family:Arial,Helvetica,sans-serif;';
        $initial = strtoupper(mb_substr($appName, 0, 1));

        // XHTML doctype + html/head/body open — bgcolor attribute as fallback for email clients ignoring body styles
        $outerOpen = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">'
            .'<html xmlns="http://www.w3.org/1999/xhtml">'
            .'<head>'
            .'<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            .'<meta name="viewport" content="width=device-width,initial-scale=1.0">'
            .'</head>'
            .'<body style="margin:0;padding:0;" bgcolor="#f4f4f5">'
            .'<table width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f4f5" style="background-color:#f4f4f5;">'
            .'<tr><td align="center" style="padding:40px 20px;">'
            .'<table width="600" cellpadding="0" cellspacing="0" border="0">';

        // Logo row — letter initial badge + app name text (no SVG for email client compatibility)
        $logoRow = '<tr>'
            .'<td bgcolor="#ffffff" style="background-color:#ffffff;padding:24px 40px;">'
            .'<table cellpadding="0" cellspacing="0" border="0">'
            .'<tr>'
            .'<td bgcolor="#18181b" width="36" height="36" align="center" valign="middle" style="background-color:#18181b;width:36px;height:36px;text-align:center;vertical-align:middle;">'
            .'<span style="'.$font.'font-size:20px;font-weight:bold;color:#ffffff;">'.$initial.'</span>'
            .'</td>'
            .'<td style="padding-left:10px;" valign="middle">'
            .'<span style="'.$font.'font-size:17px;font-weight:bold;color:#18181b;">'.$appName.'</span>'
            .'</td>'
            .'</tr>'
            .'</table>'
            .'</td></tr>';

        // Hairline divider between logo and content area
        $dividerRow = '<tr><td bgcolor="#e4e4e7" height="1" style="background-color:#e4e4e7;font-size:1px;line-height:1px;">&nbsp;</td></tr>';

        // Content area opens — padding:0 on bottom so the template content starts flush
        $contentOpen = '<tr>'
            .'<td bgcolor="#ffffff" style="background-color:#ffffff;padding:36px 40px 0;'.$font.'">';

        $greetingNl = '<p style="margin:0;padding:0 0 20px 0;font-size:15px;line-height:1.7;color:#3f3f46;">Hallo {first_name},</p>';
        $greetingEn = '<p style="margin:0;padding:0 0 20px 0;font-size:15px;line-height:1.7;color:#3f3f46;">Hello {first_name},</p>';

        $contentClose = '</td></tr>';

        // Sign-off blocks — use padding instead of margin for spacing, border-top as visual separator
        $signOffNl = '<table width="100%" cellpadding="0" cellspacing="0" border="0">'
            .'<tr><td style="padding:28px 0 36px;border-top:1px solid #e4e4e7;'.$font.'">'
            .'<p style="margin:0;padding:0 0 4px 0;font-size:15px;line-height:1.7;color:#3f3f46;">Met vriendelijke groet,</p>'
            .'<p style="margin:0;padding:0;font-size:15px;font-weight:bold;color:#18181b;">Het '.$appName.' team</p>'
            .'</td></tr>'
            .'</table>';

        $signOffEn = '<table width="100%" cellpadding="0" cellspacing="0" border="0">'
            .'<tr><td style="padding:28px 0 36px;border-top:1px solid #e4e4e7;'.$font.'">'
            .'<p style="margin:0;padding:0 0 4px 0;font-size:15px;line-height:1.7;color:#3f3f46;">Kind regards,</p>'
            .'<p style="margin:0;padding:0;font-size:15px;font-weight:bold;color:#18181b;">The '.$appName.' team</p>'
            .'</td></tr>'
            .'</table>';

        // Outer footer rows — bgcolor attribute + background-color style for maximum compatibility
        $outerFooterNl = '<tr>'
            .'<td bgcolor="#f9fafb" align="center" style="background-color:#f9fafb;padding:20px 40px;border-top:1px solid #e4e4e7;">'
            .'<p style="margin:0;padding:0;'.$font.'font-size:12px;line-height:1.6;color:#71717a;text-align:center;">'
            .'&copy; '.$year.' '.$appName.'. Alle rechten voorbehouden.<br>'
            .'Je ontvangt deze e-mail omdat je een account hebt bij '.$appName.'.'
            .'</p>'
            .'</td></tr>';

        $outerFooterEn = '<tr>'
            .'<td bgcolor="#f9fafb" align="center" style="background-color:#f9fafb;padding:20px 40px;border-top:1px solid #e4e4e7;">'
            .'<p style="margin:0;padding:0;'.$font.'font-size:12px;line-height:1.6;color:#71717a;text-align:center;">'
            .'&copy; '.$year.' '.$appName.'. All rights reserved.<br>'
            .'You receive this email because you have an account with '.$appName.'.'
            .'</p>'
            .'</td></tr>';

        $outerClose = '</table></td></tr></table></body></html>';

        return [
            'nl' => [
                'header' => $outerOpen.$logoRow.$dividerRow.$contentOpen.$greetingNl,
                'footer' => $signOffNl.$contentClose.$outerFooterNl.$outerClose,
            ],
            'en' => [
                'header' => $outerOpen.$logoRow.$dividerRow.$contentOpen.$greetingEn,
                'footer' => $signOffEn.$contentClose.$outerFooterEn.$outerClose,
            ],
        ];
    }
}
