<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Video;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StreamingStats extends StatsOverviewWidget
{
    // Atualiza os números automaticamente a cada 10 segundos
    protected ?string $pollingInterval = '10s';

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $cutoff = now()->subSeconds(45);

        $onlineTotal = DB::table('active_viewers')
            ->where('last_seen_at', '>=', $cutoff)
            ->count();

        $watchingNow = DB::table('active_viewers')
            ->where('last_seen_at', '>=', $cutoff)
            ->where('is_watching', true)
            ->count();

        $totalViews = (int) Video::sum('views_count');
        $totalSeconds = (int) Video::sum('watch_seconds');
        $publishedVideos = Video::where('is_published', true)->count();
        $subscribersCount = User::where('is_admin', false)->count();

        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $formattedWatchTime = $hours > 0
            ? number_format($hours, 0, ',', '.') . "h {$minutes}min"
            : "{$minutes} min";

        return [
            Stat::make('Online agora', number_format($onlineTotal, 0, ',', '.'))
                ->description("{$watchingNow} assistindo vídeo neste momento")
                ->descriptionIcon('heroicon-m-signal')
                ->color($onlineTotal > 0 ? 'success' : 'gray'),

            Stat::make('Visualizações totais', number_format($totalViews, 0, ',', '.'))
                ->description('Reproduções iniciadas')
                ->descriptionIcon('heroicon-m-eye')
                ->color('info'),

            Stat::make('Tempo assistido', $formattedWatchTime)
                ->description('Total acumulado no catálogo')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Vídeos publicados', number_format($publishedVideos, 0, ',', '.'))
                ->description('Títulos ativos na vitrine')
                ->descriptionIcon('heroicon-m-film')
                ->color('primary'),

            Stat::make('Assinantes cadastrados', number_format($subscribersCount, 0, ',', '.'))
                ->description('Total de contas gratuitas')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),
        ];
    }
}