<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Requests/Customer/StoreBookingRequest.php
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

use App\Models\Stylist;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checkout step 1: contact details and, for house calls, the address. The quote
 * (service, length, add-ons, where, date, time) travels in hidden fields and is
 * checked again by Quote::fromInput and BookingService, never trusted from the form.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    public function rules(): array
    {
        /** @var Stylist $stylist */
        $stylist = $this->route('stylist');
        $areas = $stylist->coverageList()->push($stylist->area)->unique()->values()->all();
        $house = $this->input('mode') === 'house_call';

        return [
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_email' => ['required', 'email:rfc', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30', Phone::rule()],
            'address_line' => [Rule::requiredIf($house), 'nullable', 'string', 'max:200'],
            'address_area' => [Rule::requiredIf($house), 'nullable', Rule::in($areas)],
            'access_notes' => ['nullable', 'string', 'max:200'],

            'service' => ['required', 'integer'],
            'length' => ['required', 'string'],
            'addons' => ['array'],
            'addons.*' => ['integer'],
            'mode' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_phone.regex' => Phone::message(),
            'address_line.required' => 'Tell your stylist where to come.',
            'address_area.in' => 'Choose one of the areas this stylist travels to.',
        ];
    }

    public function attributes(): array
    {
        return [
            'contact_name' => 'full name',
            'contact_email' => 'email',
            'contact_phone' => 'phone number',
            'address_line' => 'street address',
            'address_area' => 'area',
        ];
    }
}
