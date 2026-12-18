<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Operator details for the imprint and privacy policy. There is at most one row;
 * read and write it only through App\Services\Legal\LegalPages.
 *
 * @property array<string, mixed>|null $details
 */
class LegalSetting extends Model
{
    protected $fillable = [
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }
}
