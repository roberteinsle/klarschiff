<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Ferienwohnung '.fake()->unique()->numberBetween(1, 99999),
            'street' => 'Musterstraße 1',
            'postal_code' => '12345',
            'city' => 'Musterstadt',
            'notes' => null,
            'is_active' => true,
        ];
    }
}
