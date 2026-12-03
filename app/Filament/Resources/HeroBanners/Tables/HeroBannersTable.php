<?php

namespace App\Filament\Resources\HeroBanners\Tables;

use App\Models\HeroBanner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HeroBannersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->description(fn (HeroBanner $record) => $record->headline),

                TextColumn::make('schedule_status')
                    ->label('Status')
                    ->state(fn (HeroBanner $record): string => $record->scheduleStatus())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'No ar' => 'success',
                        'Agendado' => 'info',
                        'Expirado' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('display_seconds')
                    ->label('Tempo')
                    ->formatStateUsing(fn ($state): string => filled($state) ? "{$state}s" : '8s')
                    ->placeholder('8s')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('starts_at')
                    ->label('Entrada')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Imediata')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('ends_at')
                    ->label('Saída')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sem limite')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->alignCenter()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}