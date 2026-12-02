<?php

namespace App\Filament\Widgets;

use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RadioListener;
use App\Models\User;
use App\Models\Video;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StreamingStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = '10s';

    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function resolveDateRange(): array
    {
        $period = $this->pageFilters['period'] ?? 'all';

        return match ($period) {
            'today' => [now()->startOfDay(), now()->endOfDay(), 'Hoje'],
            '7d' => [now()->subDays(6)->startOfDay(), now()->endOfDay(), 'Últimos 7 dias'],
            '30d' => [now()->subDays(29)->startOfDay(), now()->endOfDay(), 'Últimos 30 dias'],
            'custom' => [
                filled($this->pageFilters['start_date'] ?? null)
                    ? Carbon::parse($this->pageFilters['start_date'])->startOfDay()
                    : now()->subDays(6)->startOfDay(),
                filled($this->pageFilters['end_date'] ?? null)
                    ? Carbon::parse($this->pageFilters['end_date'])->endOfDay()
                    : now()->endOfDay(),
                'Período selecionado',
            ],
            default => [null, null, 'Total acumulado'],
        };
    }

    protected function getStats(): array
    {
        $compactAttrs = [
            'style' => 'padding: 0.85rem 1rem;',
        ];

        $cutoff = now()->subSeconds(45);

        $onlineTotal = DB::table('active_viewers')
            ->where('last_seen_at', '>=', $cutoff)
            ->count();

        $watchingNow = DB::table('active_viewers')
            ->where('last_seen_at', '>=', $cutoff)
            ->where('is_watching', true)
            ->count();

        $radioCutoff = now()->subSeconds(60);

        $radioListenersNow = RadioListener::where('last_seen_at', '>=', $radioCutoff)
            ->distinct('listener_key')
            ->count('listener_key');

        $activeRadioStations = RadioListener::where('last_seen_at', '>=', $radioCutoff)
            ->distinct('radio_station_id')
            ->count('radio_station_id');

        $radioDesc = $radioListenersNow > 0
            ? 'Em ' . $activeRadioStations . ($activeRadioStations === 1 ? ' emissora agora' : ' emissoras agora')
            : 'Nenhuma emissora agora';

        [$start, $end, $periodLabel] = $this->resolveDateRange();

        if ($start && $end) {
            $stats = DB::table('video_daily_stats')
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(watch_seconds), 0) as seconds')
                ->first();

            $totalViews = (int) ($stats->views ?? 0);
            $totalSeconds = (int) ($stats->seconds ?? 0);
            $subscribersCount = User::where('is_admin', false)
                ->whereBetween('created_at', [$start, $end])
                ->count();
            $viewsDesc = "Vídeos ({$periodLabel})";
            $timeDesc = "Assistido ({$periodLabel})";
            $subsLabel = 'Novos assinantes';
            $subsDesc = "Cadastros ({$periodLabel})";
        } else {
            $totalViews = (int) Video::sum('views_count');
            $totalSeconds = (int) Video::sum('watch_seconds');
            $subscribersCount = User::where('is_admin', false)->count();
            $viewsDesc = 'Reproduções de vídeo';
            $timeDesc = 'Acumulado no catálogo';
            $subsLabel = 'Assinantes';
            $subsDesc = 'Contas gratuitas';
        }

        $publishedVideos = Video::where('is_published', true)->count();

        $publishedPlaylists = Playlist::where('is_published', true)->count();
        $publishedTracks = PlaylistTrack::where('is_published', true)->count();
        $aiTracks = PlaylistTrack::where('is_published', true)
            ->where('is_ai_generated', true)
            ->count();

        $trackPlays = (int) PlaylistTrack::sum('plays_count');
        $playlistPlays = (int) Playlist::sum('plays_count');
        $totalPlaylistPlays = $trackPlays > 0 ? $trackPlays : $playlistPlays;

        $playlistPlaysDesc = ($trackPlays > 0 && $playlistPlays > 0 && $playlistPlays !== $trackPlays)
            ? number_format($playlistPlays, 0, ',', '.') . ' sessões nas playlists'
            : 'Reproduções acumuladas';

        $playlistsCatalogDesc = $aiTracks > 0
            ? number_format($publishedTracks, 0, ',', '.') . " faixas ({$aiTracks} IA)"
            : number_format($publishedTracks, 0, ',', '.') . ' faixas publicadas';

        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $formattedWatchTime = $hours > 0
            ? number_format($hours, 0, ',', '.') . "h {$minutes}min"
            : "{$minutes} min";

        return [
            Stat::make('Online agora', number_format($onlineTotal, 0, ',', '.'))
                ->description("{$watchingNow} assistindo vídeo")
                ->descriptionIcon('heroicon-m-signal')
                ->color($onlineTotal > 0 ? 'success' : 'gray')
                ->extraAttributes($compactAttrs),

            Stat::make('Ouvintes rádios', number_format($radioListenersNow, 0, ',', '.'))
                ->description($radioDesc)
                ->descriptionIcon('heroicon-m-radio')
                ->color($radioListenersNow > 0 ? 'success' : 'gray')
                ->extraAttributes($compactAttrs),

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

            Stat::make('Plays playlists', number_format($totalPlaylistPlays, 0, ',', '.'))
                ->description($playlistPlaysDesc)
                ->descriptionIcon('heroicon-m-musical-note')
                ->color('info')
                ->extraAttributes($compactAttrs),

            Stat::make('Playlists ativas', number_format($publishedPlaylists, 0, ',', '.'))
                ->description($playlistsCatalogDesc)
                ->descriptionIcon('heroicon-m-queue-list')
                ->color('primary')
                ->extraAttributes($compactAttrs),

            Stat::make('Vídeos publicados', number_format($publishedVideos, 0, ',', '.'))
                ->description('Títulos na vitrine')
                ->descriptionIcon('heroicon-m-film')
                ->color('primary')
                ->extraAttributes($compactAttrs),

            Stat::make($subsLabel, number_format($subscribersCount, 0, ',', '.'))
                ->description($subsDesc)
                ->descriptionIcon('heroicon-m-users')
                ->color('success')
                ->extraAttributes($compactAttrs),
        ];
    }
}