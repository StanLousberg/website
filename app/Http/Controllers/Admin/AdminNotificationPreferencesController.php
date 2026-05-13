<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminNotificationPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminNotificationPreferencesController extends Controller
{
    public function __construct(
        private readonly AdminNotificationPreferenceService $preferences,
    ) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Notifications', [
            'events' => $this->preferences->preferencesFor($request->user()),
            'frequencies' => $this->preferences->frequencyOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->preferences->save($request->user(), (array) $request->input('preferences', []));

        return to_route('notifications.edit')->with('success', trans('common.saved'));
    }
}
