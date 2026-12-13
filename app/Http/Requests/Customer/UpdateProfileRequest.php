<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Requests/Customer/UpdateProfileRequest.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the form request rules, messages and after() checks.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the validation policy (limits, required fields, US phone
 *     format) and the tampered-input cases I found. I also reviewed, tested and debugged this
 *     file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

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
