<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesDashboardPeriod;
use App\Models\User;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StreamingStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ResolvesDashboardPeriod;

    protected ?string $heading = 'Geral';

    protected ?string $pollingInterval = '10s';

    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 2;
    }

    protected function getStats(): array
    {
        $compactAttrs = $this->compactStatAttributes();
        $cutoff = now()->subSeconds(45);

        $onlineTotal = DB::table('active_viewers')
            ->where('last_seen_at', '>=', $cutoff)
            ->count();

        $watchingNow = DB::table('active_viewers')
            ->where('last_seen_at', '>=', $cutoff)
            ->where('is_watching', true)
            ->count();

        [$start, $end, $periodLabel] = $this->resolveDateRange();

        if ($start && $end) {
            $subscribersCount = User::where('is_admin', false)
                ->whereBetween('created_at', [$start, $end])
                ->count();
            $subsLabel = 'Novos assinantes';
            $subsDesc = "Cadastros ({$periodLabel})";
        } else {
            $subscribersCount = User::where('is_admin', false)->count();
            $subsLabel = 'Assinantes';
            $subsDesc = 'Contas gratuitas';
        }

        return [
            Stat::make('Online agora', number_format($onlineTotal, 0, ',', '.'))
                ->description("{$watchingNow} assistindo vídeo")
                ->descriptionIcon('heroicon-m-signal')
                ->color($onlineTotal > 0 ? 'success' : 'gray')
                ->extraAttributes($compactAttrs),

            Stat::make($subsLabel, number_format($subscribersCount, 0, ',', '.'))
                ->description($subsDesc)
                ->descriptionIcon('heroicon-m-users')
                ->color('success')
                ->extraAttributes($compactAttrs),
        ];
    }
}
