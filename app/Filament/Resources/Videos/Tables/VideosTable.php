<?php

namespace App\Filament\Resources\Videos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class VideosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->striped()
            ->columns([
                ImageColumn::make('thumb')
                    ->label('Capa')
                    ->state(function ($record): ?string {
                        $src = $record->backdrop_src ?: $record->poster_src;

                        if (! $src) {
                            return null;
                        }

                        return str_starts_with($src, 'http')
                            ? $src
                            : request()->getSchemeAndHttpHost() . '/' . ltrim($src, '/');
                    })
                    ->imageHeight(40)
                    ->extraImgAttributes(['class' => 'rounded-md object-cover aspect-video w-16']),

                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('category.name')
                    ->label('Categoria')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('duration')
                    ->label('Duração')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('ad_format')
                    ->label('Formato')
                    ->searchable()
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric(thousandsSeparator: '.')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(),

                ToggleColumn::make('is_featured')
                    ->label('Destaque'),

                ToggleColumn::make('is_spotlight')
                    ->label('Exclusivos'),

                ToggleColumn::make('is_published')
                    ->label('Publicado'),

                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                // Colunas técnicas preservadas (ocultas por padrão, ativáveis no ícone de colunas)
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('video_url')
                    ->label('URL do vídeo')
                    ->searchable()
                    ->limit(35)
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('poster_url')
                    ->label('Pôster')
                    ->searchable()
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('backdrop_url')
                    ->label('Imagem de fundo')
                    ->searchable()
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Excluir selecionados'),
                ]),
            ]);
    }
}