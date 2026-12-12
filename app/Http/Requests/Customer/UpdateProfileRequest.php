<?php

namespace App\Http\Requests\Customer;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'phone' => ['required', 'string', 'max:32', Phone::rule()],
            'saved_address' => ['nullable', 'string', 'max:255'],
            // Changing where the account's emails or house calls go needs the password.
            'current_password' => ['bail', Rule::requiredIf(fn () => $this->changesSensitiveDetails()), 'nullable', 'string', 'current_password'],
        ];
    }

    /** The email or the saved (house-call) address is being changed. */
    public function changesSensitiveDetails(): bool
    {
        $user = $this->user();

        $text = fn (string $key) => is_string($this->input($key)) ? trim($this->input($key)) : '';

        return strtolower($text('email')) !== strtolower((string) $user->email)
            || $text('saved_address') !== trim((string) $user->saved_address);
    }

    public function messages(): array
    {
        return [
            'phone.regex' => Phone::message(),
            'current_password.required' => 'Enter your current password to change your email or saved address.',
            'current_password.current_password' => 'That password is not right.',
        ];
    }
}
