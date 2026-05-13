<?php

namespace App\Http\Requests\Admin;

use App\Models\AppSetting;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSettingsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $platformKeys = collect(AppSetting::footerSocialPlatforms())
            ->pluck('key')
            ->all();

        return [
            'default_locale' => ['sometimes', 'nullable', Rule::in(app(LocaleRegistry::class)->codes())],
            'registration_enabled' => ['sometimes', 'boolean'],
            'contact_email' => ['sometimes', 'required', 'string', 'email', 'max:255'],
            'social_links' => ['sometimes', 'array', 'size:'.count($platformKeys)],
            'social_links.*.key' => ['required_with:social_links', 'string', 'distinct', Rule::in($platformKeys)],
            'social_links.*.enabled' => ['required_with:social_links', 'boolean'],
            'social_links.*.url' => ['required_with:social_links', 'string', 'max:255', 'url'],
        ];
    }
}
