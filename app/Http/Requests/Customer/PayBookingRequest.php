<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Requests/Customer/PayBookingRequest.php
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

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Payment step: deposit or full, and how to pay. Card fields are only used by the
 * simulated gateway (with Stripe, cards are typed on Stripe's own page). They are
 * excluded from flashed input in bootstrap/app.php, so they never reach the session.
 */
class PayBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only the customer who booked. Whether it still needs paying is answered by the controller
        // with a clear message (e.g. "already paid" after Back + Pay again), not a 403.
        return $this->user() !== null && $this->route('booking')?->customer_id === $this->user()->id;
    }

    public function rules(): array
    {
        $simulated = config('visions.payments.gateway') !== 'stripe';
        $card = $simulated && $this->input('method') === 'card';
        $cashapp = $simulated && $this->input('method') === 'cashapp';

        return [
            'option' => ['required', Rule::in(config('visions.pricing.allow_pay_in_full') ? ['deposit', 'full'] : ['deposit'])],
            'method' => ['required', Rule::in(config('visions.payments.methods'))],

            'card_name' => [Rule::requiredIf($card), 'nullable', 'string', 'max:100'],
            'card_number' => [Rule::requiredIf($card), 'nullable', 'string', 'regex:/^[0-9 ]{12,23}$/'],
            'card_expiry' => [Rule::requiredIf($card), 'nullable', 'string', 'regex:/^(0[1-9]|1[0-2]) ?\/ ?([0-9]{2})$/'],
            'card_cvc' => [Rule::requiredIf($card), 'nullable', 'string', 'regex:/^[0-9]{3,4}$/'],
            'cashtag' => [Rule::requiredIf($cashapp), 'nullable', 'string', 'regex:/^\$?[A-Za-z][A-Za-z0-9_-]{0,19}$/'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (config('visions.payments.gateway') === 'stripe' || $this->input('method') !== 'card') {
                return;
            }

            $errors = $validator->errors();
            $digits = preg_replace('/\D/', '', (string) $this->input('card_number'));
            if (! $errors->has('card_number') && ! self::luhn($digits)) {
                $errors->add('card_number', 'That card number is not valid. For a demo, use 4242 4242 4242 4242.');
            }

            if (! $errors->has('card_expiry')) {
                [$month, $year] = array_map('intval', explode('/', str_replace(' ', '', (string) $this->input('card_expiry'))));
                if (now()->startOfMonth()->gt(now()->setDate(2000 + $year, $month, 1)->startOfMonth())) {
                    $errors->add('card_expiry', 'This card has expired.');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'card_number.regex' => 'Enter the card number, 12 to 19 digits.',
            'card_expiry.regex' => 'Enter the expiry as MM / YY.',
            'card_cvc.regex' => 'Enter the 3 or 4 digit security code.',
            'cashtag.regex' => 'Enter your $Cashtag, for example $AmaMensah.',
        ];
    }

    public function attributes(): array
    {
        return ['card_name' => 'name on card', 'card_number' => 'card number', 'card_expiry' => 'expiry', 'card_cvc' => 'security code', 'cashtag' => '$Cashtag'];
    }

    /** The Luhn checksum every real card number passes. */
    public static function luhn(string $digits): bool
    {
        if (strlen($digits) < 12 || strlen($digits) > 19) {
            return false;
        }

        $sum = 0;
        foreach (str_split(strrev($digits)) as $i => $d) {
            $n = (int) $d * ($i % 2 ? 2 : 1);
            $sum += $n > 9 ? $n - 9 : $n;
        }

        return $sum % 10 === 0;
    }
}
