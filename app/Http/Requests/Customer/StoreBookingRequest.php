<?php

namespace App\Http\Requests\Customer;

use App\Models\Stylist;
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
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 ()-]{6,24}$/'],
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
            'contact_phone.regex' => 'Enter a phone number, for example 024 123 4567.',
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
