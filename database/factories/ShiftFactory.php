<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(2)->setTime(9, 0);

        return [
            'property_id' => Property::factory(),
            'company_id' => fn (array $attributes) => Property::query()->findOrFail($attributes['property_id'])->company_id,
            'cleaner_id' => null,
            'status' => ShiftStatus::Open,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(4),
            'notes' => null,
        ];
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn () => [
            'property_id' => $property->id,
            'company_id' => $property->company_id,
        ]);
    }

    public function assignedTo(User $cleaner): static
    {
        return $this->state(fn () => [
            'cleaner_id' => $cleaner->id,
            'status' => ShiftStatus::Assigned,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => ShiftStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }

    public function past(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subDays(2)->setTime(9, 0),
            'ends_at' => now()->subDays(2)->setTime(13, 0),
        ]);
    }
}
