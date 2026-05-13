<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmailTemplateUpdateRequest;
use App\Mail\EmailTemplateTestMail;
use App\Models\AppSetting;
use App\Models\EmailLayout;
use App\Models\EmailTemplate;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminEmailsController extends Controller
{
    public function __construct(private LocaleRegistry $locales) {}

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();
        $availableCategories = EmailTemplate::query()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('subject', "%{$search}%")
                    ->orWhereLike('key', "%{$search}%");
            }))
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter(fn (?string $category): bool => in_array($category, ['account', 'customer', 'billing', 'system'], true))
            ->values()
            ->all();

        $category = $request->string('category')->trim()->lower()->value();
        $selectedCategory = in_array($category, $availableCategories, true) ? $category : '';

        $templates = EmailTemplate::query()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('subject', "%{$search}%")
                    ->orWhereLike('key', "%{$search}%");
            }))
            ->when(
                $selectedCategory !== '',
                fn ($query) => $query->where('category', $selectedCategory),
            )
            ->select([
                'id',
                'key',
                'name',
                'subject',
                'category',
                'enabled',
                'updated_at',
            ])
            ->orderBy('key')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (EmailTemplate $template): array => [
                'id' => $template->id,
                'key' => $template->key,
                'name' => $template->name,
                'subject' => $template->subject,
                'category' => $template->category,
                'enabled' => $template->enabled,
                'updatedAt' => $template->updated_at?->format('d M Y'),
            ]);

        return Inertia::render('admin/emails/Index', [
            'templates' => $templates,
            'availableCategories' => $availableCategories,
            'filters' => [
                'search' => $search,
                'category' => $selectedCategory,
            ],
        ]);
    }

    public function show(EmailTemplate $emailTemplate): Response
    {
        $emailTemplate->load('translations');

        $translations = $emailTemplate->translations
            ->keyBy('locale')
            ->map(fn ($t) => ['subject' => $t->subject, 'html' => $t->html])
            ->toArray();

        return Inertia::render('admin/emails/Show', [
            'template' => [
                'id' => $emailTemplate->id,
                'key' => $emailTemplate->key,
                'name' => $emailTemplate->name,
                'subject' => $emailTemplate->subject,
                'category' => $emailTemplate->category,
                'notificationClass' => $emailTemplate->notification_class,
                'enabled' => $emailTemplate->enabled,
                'createdAt' => $emailTemplate->created_at?->format('d M Y H:i'),
                'createdAtIso' => $emailTemplate->created_at?->toIso8601String(),
                'updatedAt' => $emailTemplate->updated_at?->format('d M Y H:i'),
                'updatedAtIso' => $emailTemplate->updated_at?->toIso8601String(),
                'html' => $emailTemplate->html,
                'translations' => $translations,
            ],
        ]);
    }

    public function update(EmailTemplateUpdateRequest $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $validated = $request->validated();

        $emailTemplate->translations()->updateOrCreate(
            ['locale' => $validated['locale']],
            ['subject' => $validated['subject'], 'html' => $validated['html']],
        );

        $emailTemplate->touch();

        return to_route('admin.emails.show', $emailTemplate);
    }

    public function sendTest(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'html' => ['nullable', 'string'],
            'locale' => ['nullable', 'string', Rule::in($this->locales->codes())],
        ]);

        $subject = $request->string('subject')->value();
        $html = $request->string('html')->value();
        $locale = $request->string('locale')->value() ?: app()->getLocale();
        $recipient = $request->user()->email;
        $variables = $this->testVariables($request);

        $layout = EmailLayout::forLocale($locale);
        $fullHtml = $this->replaceVariables($layout ? $layout->wrap($html) : $html, $variables);
        $subject = $this->replaceVariables($subject, $variables);

        Mail::to($recipient)->send(new EmailTemplateTestMail($subject, $fullHtml));

        return response()->json(['message' => 'ok']);
    }

    /**
     * @return array<string, string>
     */
    private function testVariables(Request $request): array
    {
        $user = $request->user();

        return [
            'app_name' => config('app.name'),
            'first_name' => $user->first_name ?: $user->display_name,
            'name' => $user->display_name,
            'recipient_name' => $user->display_name,
            'user_name' => 'Voorbeeld Gebruiker',
            'user_email' => 'gebruiker@example.com',
            'actor_name' => $user->display_name,
            'support_email' => AppSetting::contactEmail(),
            'login_url' => route('login'),
            'url' => url('/voorbeeld-link'),
            'reason' => 'Voorbeeldreden',
            'suspended_until' => now()->addWeek()->format('Y-m-d H:i'),
            'event_summary' => 'Voorbeeldgebeurtenis',
            'event_groups' => "Gebruikers: Voorbeeldgebeurtenis\nBeveiliging: Voorbeeldcontrole",
            'occurred_at' => now()->format('Y-m-d H:i'),
        ];
    }

    /**
     * @param  array<string, string>  $variables
     */
    private function replaceVariables(string $content, array $variables): string
    {
        return str_replace(
            collect($variables)->keys()->map(static fn (string $key): string => '{'.$key.'}')->all(),
            collect($variables)->values()->map(static fn (string $value): string => e($value))->all(),
            $content,
        );
    }
}
