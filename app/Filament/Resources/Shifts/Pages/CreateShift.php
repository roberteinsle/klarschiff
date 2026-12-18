<?php

namespace App\Filament\Resources\Shifts\Pages;

use App\Filament\Concerns\MapsServiceErrors;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Models\User;
use App\Services\ShiftService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateShift extends CreateRecord
{
    use MapsServiceErrors;

    protected static string $resource = ShiftResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $actor */
        $actor = Auth::user();

        return $this->withFormErrors(fn () => app(ShiftService::class)->create($actor, $data));
    }
}
