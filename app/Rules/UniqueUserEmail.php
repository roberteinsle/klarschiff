<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * E-mail addresses are stored lower-case, so uniqueness is checked against the
 * normalized value. A plain unique rule compares the raw input and lets
 * "Erika@Example.com" through when "erika@example.com" already exists.
 */
class UniqueUserEmail implements ValidationRule
{
    public function __construct(private readonly ?User $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = User::query()
            ->where('email', User::normalizeEmail($value))
            ->when($this->ignore?->exists, fn ($query) => $query->whereKeyNot($this->ignore?->getKey()))
            ->exists();

        if ($exists) {
            $fail(__('Diese E-Mail-Adresse wird bereits verwendet.'));
        }
    }
}
