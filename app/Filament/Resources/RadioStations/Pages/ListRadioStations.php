<?php

namespace App\Filament\Resources\RadioStations\Pages;

use App\Filament\Resources\RadioStations\RadioStationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRadioStations extends ListRecords
{
    protected static string $resource = RadioStationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova Emissora'),
        ];
    }
}