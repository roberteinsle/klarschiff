<?php

namespace Database\Factories;

use App\Models\ChecklistItem;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistItem>
 */
class ChecklistItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'company_id' => fn (array $attributes) => Property::query()->findOrFail($attributes['property_id'])->company_id,
            'section' => 'Küche',
            'title' => 'Arbeitsflächen abwischen',
            'hint' => null,
            'requires_photo' => false,
            'position' => 0,
        ];
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn () => [
            'property_id' => $property->id,
            'company_id' => $property->company_id,
        ]);
    }
}
