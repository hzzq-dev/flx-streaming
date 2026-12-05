<?php

namespace App\Filament\Widgets;

use App\Models\Video;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TopVideosWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Top Vídeos & Retenção';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 10;

    protected function resolveDateRange(): array
    {
        $period = $this->pageFilters['period'] ?? 'all';

        return match ($period) {
            'today' => [now()->toDateString(), now()->toDateString()],
            '7d' => [now()->subDays(6)->toDateString(), now()->toDateString()],
            '30d' => [now()->subDays(29)->toDateString(), now()->toDateString()],
            'custom' => [
                filled($this->pageFilters['start_date'] ?? null)
                    ? Carbon::parse($this->pageFilters['start_date'])->toDateString()
                    : now()->subDays(6)->toDateString(),
                filled($this->pageFilters['end_date'] ?? null)
                    ? Carbon::parse($this->pageFilters['end_date'])->toDateString()
                    : now()->toDateString(),
            ],
            default => [null, null],
        };
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                [$startDate, $endDate] = $this->resolveDateRange();

                if ($startDate && $endDate) {
                    $dailySub = DB::table('video_daily_stats')
                        ->selectRaw('video_id, SUM(views_count) as period_views, SUM(watch_seconds) as period_watch_seconds')
                        ->whereBetween('date', [$startDate, $endDate])
                        ->groupBy('video_id');

                    return Video::query()
                        ->where('videos.is_published', true)
                        ->leftJoinSub($dailySub, 'daily_stats', function ($join) {
                            $join->on('videos.id', '=', 'daily_stats.video_id');
                        })
                        ->select('videos.*')
                        ->selectRaw('COALESCE(daily_stats.period_views, 0) as display_views')
                        ->selectRaw('COALESCE(daily_stats.period_watch_seconds, 0) as display_watch_seconds')
                        ->orderByDesc('display_watch_seconds')
                        ->limit(10);
                }

                return Video::query()
                    ->where('is_published', true)
                    ->select('videos.*')
                    ->selectRaw('COALESCE(views_count, 0) as display_views')
                    ->selectRaw('COALESCE(watch_seconds, 0) as display_watch_seconds')
                    ->orderByDesc('watch_seconds')
                    ->limit(10);
            })
            ->columns([
                TextColumn::make('title')
                    ->label('Vídeo')
                    ->searchable()
                    ->limit(45),

                TextColumn::make('display_views')
                    ->label('Visualizações')
                    ->numeric(),

                TextColumn::make('display_watch_seconds')
                    ->label('Tempo Total Assistido')
                    ->formatStateUsing(fn ($state): string => gmdate('H:i:s', (int) $state)),

                TextColumn::make('avg_retention')
                    ->label('Média por View')
                    ->state(function (Video $record): string {
                        $views = (int) ($record->display_views ?? 0);
                        $seconds = (int) ($record->display_watch_seconds ?? 0);

                        if ($views <= 0) {
                            return '00:00';
                        }

                        $avg = (int) round($seconds / $views);

                        return $avg >= 3600 ? gmdate('H:i:s', $avg) : gmdate('i:s', $avg);
                    }),
            ])
            ->paginated(false);
    }
}
