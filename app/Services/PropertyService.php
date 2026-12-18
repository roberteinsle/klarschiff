<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class PropertyService
{
    public const FIELDS = ['name', 'street', 'postal_code', 'city', 'notes', 'is_active'];

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Property
    {
        if (! $actor->can('create', Property::class)) {
            throw new AuthorizationException;
        }

        $companyId = $actor->isSuperAdmin() ? ($data['company_id'] ?? null) : $actor->company_id;

        if (blank($companyId)) {
            throw ValidationException::withMessages(['company_id' => __('Bitte wähle eine Firma.')]);
        }

        $property = new Property(Arr::only($data, self::FIELDS));
        $property->forceFill(['company_id' => (int) $companyId])->save();

        return $property;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Property $property, array $data): Property
    {
        if (! $actor->can('update', $property)) {
            throw new AuthorizationException;
        }

        // The company of a property never changes: assignments would point elsewhere.
        $property->fill(Arr::only($data, self::FIELDS))->save();

        return $property;
    }
}
