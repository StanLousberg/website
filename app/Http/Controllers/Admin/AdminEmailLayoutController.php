<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmailLayoutUpdateRequest;
use App\Mail\EmailTemplateTestMail;
use App\Models\EmailLayout;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminEmailLayoutController extends Controller
{
    public function __construct(private LocaleRegistry $locales) {}

    public function edit(Request $request): Response
    {
        $availableLocales = $this->locales->codes();

        $layouts = EmailLayout::whereIn('locale', $availableLocales)
            ->get()
            ->keyBy('locale')
            ->map(fn ($l) => ['header_html' => $l->header_html, 'footer_html' => $l->footer_html])
            ->toArray();

        return Inertia::render('admin/emails/Layout', [
            'layouts' => $layouts,
        ]);
    }

    public function update(EmailLayoutUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        EmailLayout::updateOrCreate(
            ['locale' => $validated['locale']],
            ['header_html' => $validated['header_html'], 'footer_html' => $validated['footer_html']],
        );

        return to_route('admin.emails.layout');
    }

    public function sendTest(Request $request): JsonResponse
    {
        $request->validate([
            'locale' => ['required', 'string', Rule::in($this->locales->codes())],
        ]);

        $locale = $request->string('locale')->value();
        $recipient = $request->user()->email;

        $layout = EmailLayout::forLocale($locale);

        $placeholderBody = $this->testEmailBody($locale);
        $fullHtml = $layout ? $this->replaceVariables($layout->wrap($placeholderBody), $request) : $placeholderBody;

        $subject = $locale === 'nl'
            ? 'E-mail layout voorbeeld'
            : 'Email layout preview';

        Mail::to($recipient)->send(new EmailTemplateTestMail($subject, $fullHtml));

        return response()->json(['message' => 'ok']);
    }

    private function testEmailBody(string $locale): string
    {
        $appName = config('app.name');

        if ($locale === 'nl') {
            return '<p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#3f3f46;">Dit is een voorbeelde-mail om te laten zien hoe uw e-mailsjablonen er in de praktijk uitzien.</p>'
                .'<p style="margin:0 0 24px;font-size:15px;line-height:1.7;color:#3f3f46;">De header en footer om dit blok heen worden automatisch toegevoegd aan elk e-mailsjabloon dat via <strong>'.$appName.'</strong> wordt verzonden.</p>'
                .'<table cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;"><tr><td style="background-color:#18181b;border-radius:6px;padding:12px 24px;"><span style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">Voorbeeldknop</span></td></tr></table>'
                .'<p style="margin:0;font-size:13px;line-height:1.6;color:#a1a1aa;">Dit is een automatisch gegenereerde testmail. U kunt dit bericht veilig negeren.</p>';
        }

        return '<p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#3f3f46;">This is a sample email to demonstrate how your email templates will look in practice.</p>'
            .'<p style="margin:0 0 24px;font-size:15px;line-height:1.7;color:#3f3f46;">The header and footer around this block are automatically added to every email template sent through <strong>'.$appName.'</strong>.</p>'
            .'<table cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;"><tr><td style="background-color:#18181b;border-radius:6px;padding:12px 24px;"><span style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">Example button</span></td></tr></table>'
            .'<p style="margin:0;font-size:13px;line-height:1.6;color:#a1a1aa;">This is an automatically generated test email. You can safely ignore this message.</p>';
    }

    private function replaceVariables(string $content, Request $request): string
    {
        $user = $request->user();

        return str_replace(
            ['{first_name}', '{name}', '{recipient_name}'],
            [e($user->first_name ?: $user->display_name), e($user->display_name), e($user->display_name)],
            $content,
        );
    }
}
