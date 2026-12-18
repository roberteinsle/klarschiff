<?php

namespace App\Filament\Resources\Shifts\Pages;

use App\Filament\Concerns\MapsServiceErrors;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditShift extends EditRecord
{
    use MapsServiceErrors;

    protected static string $resource = ShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ShiftResource::cancelAction(),
            ShiftResource::reopenAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * A cancelled shift is read-only until it is brought back.
     */
    protected function getFormActions(): array
    {
        /** @var Shift $shift */
        $shift = $this->getRecord();

        return $shift->isCancelled() ? [] : parent::getFormActions();
    }

    /**
     * The form edits date and times in local time; the record stores UTC timestamps.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Shift $shift */
        $shift = $this->getRecord();

        return [
            ...$data,
            'date' => $shift->localStart()->format('Y-m-d'),
            'start_time' => $shift->localStart()->format('H:i'),
            'end_time' => $shift->localEnd()->format('H:i'),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $actor */
        $actor = Auth::user();
        /** @var Shift $record */

        return $this->withFormErrors(fn () => app(ShiftService::class)->update($actor, $record, $data));
    }
}
