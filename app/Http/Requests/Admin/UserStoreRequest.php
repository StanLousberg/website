<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ProfileValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserStoreRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, \Illuminate\Contracts\Validation\Rule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $role = mb_strtolower((string) $this->input('role'));

        return [
            'first_name' => $this->nameRules(),
            'last_name' => $role === 'admin' ? ['nullable', 'string', 'max:255'] : $this->nameRules(),
            'username' => $this->usernameRules(),
            'email' => $this->emailRules(),
            'role' => [
                'required',
                'string',
                Rule::in([
                    'gebruiker',
                    ...Role::query()->pluck('name')->map(static fn (string $name): string => mb_strtolower($name))->all(),
                ]),
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->profileAttributes();
    }
}
