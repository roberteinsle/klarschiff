<?php

namespace App\Filament\Resources\MailSettings\Pages;

use App\Filament\Resources\MailSettings\MailSettingResource;
use App\Models\MailSetting;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class CreateMailSetting extends CreateRecord
{
    protected static string $resource = MailSettingResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $actor */
        $actor = Auth::user();

        $setting = new MailSetting(Arr::except($data, ['company_id']));
        // Company admins only ever configure their own company.
        $setting->forceFill([
            'company_id' => $actor->isSuperAdmin() ? ($data['company_id'] ?? null) : $actor->company_id,
        ])->save();

        return $setting;
    }
}
