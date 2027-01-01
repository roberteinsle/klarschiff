<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Models\InvitationRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationRequest>
 */
class InvitationRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => 'Erika',
            'last_name' => 'Mustermann',
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'message' => 'Vom Sommerfest in Musterstadt.',
            'status' => InvitationStatus::Pending,
        ];
    }

    public function unconfirmed(string $token): static
    {
        return $this->state(fn () => [
            'status' => InvitationStatus::Unconfirmed,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(7),
        ]);
    }

    public function invited(string $token): static
    {
        return $this->state(fn () => [
            'status' => InvitationStatus::Invited,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(7),
            'decided_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn () => [
            'status' => InvitationStatus::Declined,
            'decided_at' => now(),
        ]);
    }
}
