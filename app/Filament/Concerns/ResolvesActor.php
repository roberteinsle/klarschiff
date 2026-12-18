<?php

namespace App\Filament\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait ResolvesActor
{
    protected static function actor(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
