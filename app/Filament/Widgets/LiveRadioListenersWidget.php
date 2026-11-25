<?php

namespace App\Filament\Widgets;

use App\Models\RadioListener;
use App\Models\RadioStation;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LiveRadioListenersWidget extends TableWidget
{
    protected static ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 10;

    public function getHeading(): string
    {
        $cutoff = now()->subSeconds(60);

        $totalActive = RadioListener::where('last_seen_at', '>=', $cutoff)
            ->distinct('listener_key')
            ->count('listener_key');

        return 'Rádios Ao Vivo Agora — ' . $totalActive . ' ' . ($totalActive === 1 ? 'ouvinte' : 'ouvintes');
    }

    public function table(Table $table): Table
    {
        $cutoff = now()->subSeconds(60);

        return $table
            ->query(function () use ($cutoff): Builder {
                return RadioStation::query()
                    ->where('is_published', true)
                    ->withCount([
                        'listeners as live_listeners_count' => fn (Builder $query) => $query->where('last_seen_at', '>=', $cutoff),
                    ])
                    ->orderByDesc('live_listeners_count')
                    ->orderBy('sort_order')
                    ->orderBy('name');
            })
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Emissora')
                    ->searchable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('live_listeners_count')
                    ->label('Ouvindo agora')
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state): string => (int) $state . ' ' . ((int) $state === 1 ? 'ouvinte' : 'ouvintes')),
                Tables\Columns\TextColumn::make('plays_count')
                    ->label('Total de plays')
                    ->numeric()
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
