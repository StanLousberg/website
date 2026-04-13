<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminEmailsController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        EmailTemplate::ensureDefaults();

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
                'trigger_route',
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
                'triggerRoute' => $template->trigger_route,
                'enabled' => $template->enabled,
                'updatedAt' => $template->updated_at?->format('d M Y'),
            ]);

        return Inertia::render('admin/Emails', [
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
        return Inertia::render('admin/EmailTemplate', [
            'template' => [
                'id' => $emailTemplate->id,
                'key' => $emailTemplate->key,
                'name' => $emailTemplate->name,
                'subject' => $emailTemplate->subject,
                'category' => $emailTemplate->category,
                'notificationClass' => $emailTemplate->notification_class,
                'triggerRoute' => $emailTemplate->trigger_route,
                'enabled' => $emailTemplate->enabled,
                'createdAt' => $emailTemplate->created_at?->format('d M Y H:i'),
                'createdAtIso' => $emailTemplate->created_at?->toIso8601String(),
                'updatedAt' => $emailTemplate->updated_at?->format('d M Y H:i'),
                'updatedAtIso' => $emailTemplate->updated_at?->toIso8601String(),
            ],
        ]);
    }
}
