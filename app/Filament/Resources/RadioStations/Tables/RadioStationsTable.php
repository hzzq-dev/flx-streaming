<?php

namespace App\Filament\Resources\RadioStations\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RadioStationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Capa')
                    ->disk('public')
                    ->circular(),

                TextColumn::make('name')
                    ->label('Emissora')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('live_format')
                    ->label('Formato')
                    ->badge(),

                IconColumn::make('is_live_enabled')
                    ->label('Ao vivo')
                    ->boolean(),

                IconColumn::make('is_published')
                    ->label('Publicado')
                    ->boolean(),

                TextColumn::make('plays_count')
                    ->label('Reproduções')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->defaultPaginationPageOption(50)
            ->recordActions([
                EditAction::make()->label('Editar'),
            ]);
    }
}