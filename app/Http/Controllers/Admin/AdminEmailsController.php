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

        $templates = EmailTemplate::query()
            ->orderBy('key')
            ->get([
                'id',
                'key',
                'name',
                'subject',
                'category',
                'notification_class',
                'trigger_route',
                'enabled',
                'updated_at',
            ])
            ->map(fn (EmailTemplate $template): array => [
                'id' => $template->id,
                'key' => $template->key,
                'name' => $template->name,
                'subject' => $template->subject,
                'category' => $template->category,
                'notificationClass' => $template->notification_class,
                'triggerRoute' => $template->trigger_route,
                'enabled' => $template->enabled,
                'updatedAt' => $template->updated_at?->format('d M Y'),
            ]);

        return Inertia::render('admin/Emails', [
            'templates' => $templates,
        ]);
    }
}
