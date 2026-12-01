<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $privileged = [
            'is_admin' => (bool) ($data['is_admin'] ?? false),
            'is_vip' => (bool) ($data['is_vip'] ?? false),
            'vip_until' => $data['vip_until'] ?? null,
        ];
        unset($data['is_admin'], $data['is_vip'], $data['vip_until']);

        $modelClass = static::getModel();
        /** @var Model $record */
        $record = new $modelClass($data);
        $record->forceFill($privileged);
        $record->save();

        return $record;
    }
}