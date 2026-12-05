<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesDashboardPeriod;
use App\Models\Video;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class VideoStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ResolvesDashboardPeriod;

    protected ?string $heading = 'Vídeos';

    protected ?string $pollingInterval = '30s';

    protected static ?int $sort = 2;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $compactAttrs = $this->compactStatAttributes();
        [$start, $end, $periodLabel] = $this->resolveDateRange();

        if ($start && $end) {
            $stats = DB::table('video_daily_stats')
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(watch_seconds), 0) as seconds')
                ->first();

            $totalViews = (int) ($stats->views ?? 0);
            $totalSeconds = (int) ($stats->seconds ?? 0);
            $viewsDesc = "Vídeos ({$periodLabel})";
            $timeDesc = "Assistido ({$periodLabel})";
        } else {
            $totalViews = (int) Video::sum('views_count');
            $totalSeconds = (int) Video::sum('watch_seconds');
            $viewsDesc = 'Reproduções de vídeo';
            $timeDesc = 'Acumulado no catálogo';
        }

        $publishedVideos = Video::where('is_published', true)->count();

        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $formattedWatchTime = $hours > 0
            ? number_format($hours, 0, ',', '.') . "h {$minutes}min"
            : "{$minutes} min";

        return [
            Stat::make('Visualizações', number_format($totalViews, 0, ',', '.'))
                ->description($viewsDesc)
                ->descriptionIcon('heroicon-m-eye')
                ->color('info')
                ->extraAttributes($compactAttrs),

            Stat::make('Tempo assistido', $formattedWatchTime)
                ->description($timeDesc)
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->extraAttributes($compactAttrs),

            Stat::make('Vídeos publicados', number_format($publishedVideos, 0, ',', '.'))
                ->description('Títulos na vitrine')
                ->descriptionIcon('heroicon-m-film')
                ->color('primary')
                ->extraAttributes($compactAttrs),
        ];
    }
}
