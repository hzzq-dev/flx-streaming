<?php

namespace App\Filament\Widgets;

use App\Models\Video;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopVideosWidget extends BaseWidget
{
    protected static ?string $heading = 'Top Vídeos & Retenção';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Video::query()
                    ->where('is_published', true)
                    ->orderByDesc('watch_seconds')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Vídeo')
                    ->searchable()
                    ->limit(45),

                TextColumn::make('views_count')
                    ->label('Visualizações')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('watch_seconds')
                    ->label('Tempo Total Assistido')
                    ->formatStateUsing(fn (int $state): string => gmdate('H:i:s', $state))
                    ->sortable(),

                TextColumn::make('avg_retention')
                    ->label('Média por View')
                    ->state(function (Video $record): string {
                        if ($record->views_count <= 0) {
                            return '00:00';
                        }

                        $avg = (int) round($record->watch_seconds / $record->views_count);

                        return $avg >= 3600 ? gmdate('H:i:s', $avg) : gmdate('i:s', $avg);
                    }),
            ])
            ->paginated(false);
    }
}