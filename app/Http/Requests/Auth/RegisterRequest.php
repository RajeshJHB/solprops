<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $turnstileEnabled = filled(config('services.turnstile.secret_key'));

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    $user = User::where('email', $value)->first();
                    if ($user && $user->hasVerifiedEmail()) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
            'portfolio_nickname' => [
                'required',
                'string',
                'max:100',
                Rule::unique('property_managers', 'nickname'),
            ],
            'cf-turnstile-response' => [
                Rule::requiredIf($turnstileEnabled),
                ...($turnstileEnabled ? [new Turnstile] : []),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cf-turnstile-response.required' => 'Please complete the security check.',
            'portfolio_nickname.unique' => 'That portfolio nickname is already taken.',
        ];
    }
}
