<?php

namespace App\Filament\Resources\AudioPrerolls\Pages;

use App\Filament\Resources\AudioPrerolls\AudioPrerollResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAudioPrerolls extends ListRecords
{
    protected static string $resource = AudioPrerollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Pre-roll'),
        ];
    }
}