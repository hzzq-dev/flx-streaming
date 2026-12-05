<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesDashboardPeriod;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RadioListener;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AudioStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ResolvesDashboardPeriod;

    protected ?string $heading = 'Rádios e Playlists';

    protected ?string $pollingInterval = '10s';

    protected static ?int $sort = 3;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $compactAttrs = $this->compactStatAttributes();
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

        return [
            Stat::make('Ouvintes rádios', number_format($radioListenersNow, 0, ',', '.'))
                ->description($radioDesc)
                ->descriptionIcon('heroicon-m-radio')
                ->color($radioListenersNow > 0 ? 'success' : 'gray')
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
        ];
    }
}
