<?php

namespace App\Filament\Resources\AudioPrerolls;

use App\Filament\Resources\AudioPrerolls\Pages\CreateAudioPreroll;
use App\Filament\Resources\AudioPrerolls\Pages\EditAudioPreroll;
use App\Filament\Resources\AudioPrerolls\Pages\ListAudioPrerolls;
use App\Filament\Resources\AudioPrerolls\Schemas\AudioPrerollForm;
use App\Filament\Resources\AudioPrerolls\Tables\AudioPrerollsTable;
use App\Models\AudioPreroll;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class AudioPrerollResource extends Resource
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Rádios & Áudio';
protected static ?string $model = AudioPreroll::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'Pre-roll de Áudio';

    protected static ?string $pluralModelLabel = 'Pre-rolls de Áudio';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return AudioPrerollForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AudioPrerollsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAudioPrerolls::route('/'),
            'create' => CreateAudioPreroll::route('/create'),
            'edit' => EditAudioPreroll::route('/{record}/edit'),
        ];
    }
}