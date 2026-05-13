<?php

namespace App\Http\Requests\Admin;

use App\Support\Locales\LocaleRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmailTemplateUpdateRequest extends FormRequest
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
        return [
            'locale' => ['required', 'string', Rule::in(app(LocaleRegistry::class)->codes())],
            'subject' => ['required', 'string', 'max:255'],
            'html' => ['nullable', 'string'],
        ];
    }
}
