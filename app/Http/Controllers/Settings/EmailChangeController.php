<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreEmailChangeRequest;
use App\Models\User;
use App\Services\TemplatedEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmailChangeController extends Controller
{
    public function __construct(
        private readonly TemplatedEmailService $mail,
    ) {}

    public function store(StoreEmailChangeRequest $request): RedirectResponse
    {
        $this->createPendingEmailChange($request->user(), $request->validated('email'));

        return to_route('account.edit')->with('status', 'email-change-requested');
    }

    public function confirm(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();

        if (blank($user->pending_email)) {
            return to_route('account.edit')->with('status', 'email-change-missing');
        }

        if (blank($user->pending_email_token) || ! Hash::check($token, $user->pending_email_token)) {
            return to_route('account.edit')->with('status', 'email-change-invalid');
        }

        if ($user->pending_email_expires_at === null || $user->pending_email_expires_at->isPast()) {
            return to_route('account.edit')->with('status', 'email-change-expired');
        }

        if (User::query()->where('email', $user->pending_email)->where('id', '!=', $user->id)->exists()) {
            return to_route('account.edit')->with('status', 'email-change-taken');
        }

        $oldEmail = $user->email;

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'email' => $user->pending_email,
                'email_verified_at' => now(),
                'pending_email' => null,
                'pending_email_token' => null,
                'pending_email_requested_at' => null,
                'pending_email_expires_at' => null,
            ])->save();
        });

        $this->mail->sendToAddress($user->refresh(), $oldEmail, 'auth.email_change_completed', [
            'new_email' => $user->email,
        ]);

        return to_route('account.edit')->with('status', 'email-change-confirmed');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (blank($user->pending_email)) {
            throw ValidationException::withMessages([
                'email' => trans('pages.profile_settings.email_change.no_pending_error'),
            ]);
        }

        if (User::query()->where('email', $user->pending_email)->where('id', '!=', $user->id)->exists()) {
            return to_route('account.edit')->with('status', 'email-change-taken');
        }

        $this->createPendingEmailChange($user, $user->pending_email, notifyOldAddress: false);

        return to_route('account.edit')->with('status', 'email-change-resent');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'pending_email' => null,
            'pending_email_token' => null,
            'pending_email_requested_at' => null,
            'pending_email_expires_at' => null,
        ])->save();

        return to_route('account.edit')->with('status', 'email-change-cancelled');
    }

    private function createPendingEmailChange(User $user, string $email, bool $notifyOldAddress = true): void
    {
        $token = Str::random(64);
        $expiresAt = now()->addMinutes(60);

        $user->forceFill([
            'pending_email' => $email,
            'pending_email_token' => Hash::make($token),
            'pending_email_requested_at' => now(),
            'pending_email_expires_at' => $expiresAt,
        ])->save();

        $this->mail->sendToAddress($user, $email, 'auth.email_change_confirmation', [
            'url' => route('email.change.confirm', ['token' => $token]),
            'pending_email' => $email,
            'expires_at' => $expiresAt->timezone(config('app.timezone'))->format('d-m-Y H:i'),
        ]);

        if ($notifyOldAddress) {
            $this->mail->send($user, 'auth.email_change_requested', [
                'pending_email' => $email,
                'expires_at' => $expiresAt->timezone(config('app.timezone'))->format('d-m-Y H:i'),
            ]);
        }
    }
}
