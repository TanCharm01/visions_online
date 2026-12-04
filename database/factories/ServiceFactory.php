<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Stylist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stylist_id' => Stylist::factory(),
            'name' => 'Knotless Braids',
            'category' => 'Braids',
            'description' => 'Feather-light braids that start flat at the root.',
            'price' => 65000,
            'duration_min' => 360,
            'art_key' => 'knotless',
            'is_active' => true,
            'sort' => 0,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
