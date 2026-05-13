<?php

namespace App\Actions\Fortify;

use App\AdminNotificationEvent;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\EmailNotificationEventService;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        if (AppSetting::get('registration_enabled', '1') !== '1') {
            abort(403);
        }

        $input['username'] = Str::lower((string) ($input['username'] ?? ''));
        $input['name'] = Str::of((string) ($input['first_name'] ?? ''))
            ->append(' ')
            ->append((string) ($input['last_name'] ?? ''))
            ->trim()
            ->value();

        Validator::make(
            $input,
            [
                ...$this->profileRules(),
                'password' => $this->passwordRules(),
                'locale' => ['nullable', Rule::in(app(LocaleRegistry::class)->codes())],
                'legal_acceptance' => ['required', 'accepted'],
            ],
            [],
            [
                ...$this->profileAttributes(),
                'legal_acceptance' => __('pages.auth.register.legal_acceptance_label'),
            ],
        )->validate();

        $user = User::create([
            'name' => $input['name'],
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'password' => $input['password'],
            'locale' => $input['locale'] ?? null,
        ]);

        app(EmailNotificationEventService::class)->logAdminEvent(AdminNotificationEvent::UserRegistered, $user);

        return $user;
    }
}
