<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'role' => UserRole::Cleaner,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'is_active' => true,
            'assigned_to_all_properties' => false,
            'email_verified_at' => now(),
            'password' => null,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'company_id' => null,
            'role' => UserRole::SuperAdmin,
        ]);
    }

    public function companyAdmin(): static
    {
        return $this->state(fn () => ['role' => UserRole::CompanyAdmin]);
    }

    public function cleaner(): static
    {
        return $this->state(fn () => ['role' => UserRole::Cleaner]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
