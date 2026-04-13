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
        $category = $request->string('category')->trim()->lower()->value();

        $templates = EmailTemplate::query()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('subject', "%{$search}%")
                    ->orWhereLike('key', "%{$search}%");
            }))
            ->when(
                in_array($category, ['account', 'customer', 'billing', 'system'], true),
                fn ($query) => $query->where('category', $category),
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
            'filters' => [
                'search' => $search,
                'category' => $category,
            ],
        ]);
    }
}
