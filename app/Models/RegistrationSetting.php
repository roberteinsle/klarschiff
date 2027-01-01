<?php

namespace App\Models;

use App\Enums\RegistrationMode;
use Illuminate\Database\Eloquent\Model;

/**
 * Registration settings of the installation. There is at most one row; read and
 * write it only through App\Services\Registration\RegistrationSettings.
 *
 * @property RegistrationMode $mode
 * @property string|null $inviter_name
 * @property string|null $inviter_last_name
 */
class RegistrationSetting extends Model
{
    protected $fillable = [
        'mode',
        'inviter_name',
        'inviter_last_name',
    ];

    protected function casts(): array
    {
        return [
            'mode' => RegistrationMode::class,
        ];
    }
}
