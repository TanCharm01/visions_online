<?php

namespace App\Http\Requests\Studio;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A stylist's service: name, category, price in dollars, duration in hours, and up to 6 add-ons. */
class ServiceRequest extends FormRequest
{
    public const MAX_ADDONS = 6;

    public function authorize(): bool
    {
        return $this->user()?->stylist !== null;
    }

    protected function prepareForValidation(): void
    {
        // Drop add-on rows the stylist left completely empty.
        $this->merge([
            'addons' => collect((array) $this->input('addons', []))
                ->filter(fn ($row) => is_array($row) && (trim((string) ($row['name'] ?? '')) !== '' || trim((string) ($row['price'] ?? '')) !== ''))
                ->values()->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(config('visions.catalogue.categories'))],
            'price' => ['required', 'numeric', 'min:1', 'max:5000', 'decimal:0,2'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:12', 'multiple_of:0.25'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'addons' => ['array', 'max:'.self::MAX_ADDONS],
            'addons.*.name' => ['required', 'string', 'max:60'],
            'addons.*.price' => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'hours.multiple_of' => 'Use steps of 15 minutes, like 2.5 or 3.25 hours.',
            'addons.*.name.required' => 'Give each add-on a name.',
            'addons.*.price.required' => 'Give each add-on a price (0 if free).',
            'addons.max' => 'A service can have at most '.self::MAX_ADDONS.' add-ons.',
        ];
    }

    public function attributes(): array
    {
        return ['price' => 'starting price', 'hours' => 'duration'];
    }

    /** Service columns, in cents and minutes. */
    public function serviceData(): array
    {
        return [
            'name' => trim($this->input('name')),
            'category' => $this->input('category'),
            'price' => Money::toMinor($this->input('price')),
            'duration_min' => (int) round((float) $this->input('hours') * 60),
            'description' => filled($this->input('description')) ? trim($this->input('description')) : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /** @return list<array{name:string, price:int}> */
    public function addonData(): array
    {
        return collect($this->input('addons', []))
            ->map(fn ($row) => ['name' => trim($row['name']), 'price' => Money::toMinor($row['price'])])
            ->all();
    }
}
