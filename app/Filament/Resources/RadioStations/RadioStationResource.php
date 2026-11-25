<?php

namespace App\Filament\Resources\RadioStations;

use App\Filament\Resources\RadioStations\Pages\CreateRadioStation;
use App\Filament\Resources\RadioStations\Pages\EditRadioStation;
use App\Filament\Resources\RadioStations\Pages\ListRadioStations;
use App\Filament\Resources\RadioStations\RelationManagers\EpisodesRelationManager;
use App\Filament\Resources\RadioStations\RelationManagers\SchedulesRelationManager;
use App\Filament\Resources\RadioStations\Schemas\RadioStationForm;
use App\Filament\Resources\RadioStations\Tables\RadioStationsTable;
use App\Models\RadioStation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RadioStationResource extends Resource
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Rádios & Áudio';
protected static ?string $model = RadioStation::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-radio';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Emissora';

    protected static ?string $pluralModelLabel = 'Emissoras';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return RadioStationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RadioStationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            EpisodesRelationManager::class,
            SchedulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRadioStations::route('/'),
            'create' => CreateRadioStation::route('/create'),
            'edit' => EditRadioStation::route('/{record}/edit'),
        ];
    }
}
