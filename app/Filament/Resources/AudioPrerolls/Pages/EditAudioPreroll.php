<?php

namespace App\Filament\Resources\AudioPrerolls\Pages;

use App\Filament\Resources\AudioPrerolls\AudioPrerollResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAudioPreroll extends EditRecord
{
    protected static string $resource = AudioPrerollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Excluir'),
        ];
    }
}