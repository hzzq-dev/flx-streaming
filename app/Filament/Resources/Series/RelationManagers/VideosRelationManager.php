<?php

namespace App\Filament\Resources\Series\RelationManagers;

use App\Filament\Resources\Videos\VideoResource;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class VideosRelationManager extends RelationManager
{
    protected static string $relationship = 'videos';

    protected static ?string $title = 'Capítulos da Série';

    protected static ?string $modelLabel = 'Capítulo';

    protected static ?string $pluralModelLabel = 'Capítulos';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('episode_number')
            ->striped()
            ->columns([
                TextColumn::make('episode_label')
                    ->label('Cap.')
                    ->state(function ($record): string {
                        $season = $record->season_number ? 'T' . $record->season_number . ' · ' : '';
                        $ep = $record->episode_number ?? $record->sort_order ?? '—';

                        return $season . 'Ep. ' . $ep;
                    })
                    ->badge()
                    ->color('warning'),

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
                    ->badge()
                    ->color('gray'),

                TextColumn::make('duration')
                    ->label('Duração')
                    ->placeholder('—'),

                TextColumn::make('ad_format')
                    ->label('Formato')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric(thousandsSeparator: '.')
                    ->sortable()
                    ->alignCenter(),

                ToggleColumn::make('is_published')
                    ->label('Publicado'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Editar vídeo')
                    ->url(fn ($record): string => VideoResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}