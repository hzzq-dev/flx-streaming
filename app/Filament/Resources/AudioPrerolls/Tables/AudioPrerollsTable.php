<?php

namespace App\Filament\Resources\AudioPrerolls\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AudioPrerollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Campanha / Anunciante')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('station.name')
                    ->label('Emissora')
                    ->placeholder('Global (Todas)')
                    ->sortable(),

                TextColumn::make('target_type')
                    ->label('Alvo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'live_stream' => 'Ao vivo',
                        'episodes' => 'Episódios',
                        default => 'Todos',
                    }),

                TextColumn::make('cooldown_minutes')
                    ->label('Intervalo (min)')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('priority')
                    ->label('Prioridade')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),

                TextColumn::make('impressions_count')
                    ->label('Exibições')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('priority', 'desc')
            ->recordActions([
                EditAction::make()->label('Editar'),
            ]);
    }
}