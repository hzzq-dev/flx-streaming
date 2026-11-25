<?php

namespace App\Filament\Resources\RadioStations\Pages;

use App\Filament\Resources\RadioStations\RadioStationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRadioStation extends EditRecord
{
    protected static string $resource = RadioStationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Excluir'),
        ];
    }
}