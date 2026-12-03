<?php

namespace App\Filament\Resources\NewspaperEditionResource\Pages;

use App\Filament\Resources\NewspaperEditionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNewspaperEditions extends ListRecords
{
    protected static string $resource = NewspaperEditionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova edição'),
        ];
    }
}
