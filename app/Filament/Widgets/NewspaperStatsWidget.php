<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesDashboardPeriod;
use App\Models\NewspaperEdition;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class NewspaperStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ResolvesDashboardPeriod;

    protected ?string $heading = 'Jornal Digital';

    protected ?string $pollingInterval = '30s';

    protected static ?int $sort = 4;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $compactAttrs = $this->compactStatAttributes();
        [$start, $end, $periodLabel] = $this->resolveDateRange();

        $publishedEditions = NewspaperEdition::published()->count();
        $publishedNewspaperPages = (int) NewspaperEdition::published()->sum('pages_count');
        $latestEdition = NewspaperEdition::published()
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->first();

        if ($start && $end) {
            try {
                $newsStats = DB::table('newspaper_daily_stats')
                    ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                    ->selectRaw('COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(read_seconds), 0) as seconds')
                    ->first();
                $newspaperViews = (int) ($newsStats->views ?? 0);
                $newspaperReadSeconds = (int) ($newsStats->seconds ?? 0);
                $newspaperUniqueReaders = (int) DB::table('newspaper_reader_daily_stats')
                    ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                    ->where('read_seconds', '>', 0)
                    ->distinct()
                    ->count('reader_key');
            } catch (\Throwable) {
                $newspaperViews = 0;
                $newspaperReadSeconds = 0;
                $newspaperUniqueReaders = 0;
            }
            $newspaperViewsDesc = "Leituras ({$periodLabel})";
            $newspaperReadTimeDesc = "Jornal ({$periodLabel})";
        } else {
            $newspaperViews = (int) NewspaperEdition::sum('views_count');
            try {
                $newspaperReadSeconds = (int) NewspaperEdition::sum('read_seconds');
                $newspaperUniqueReaders = (int) DB::table('newspaper_reader_daily_stats')
                    ->where('read_seconds', '>', 0)
                    ->distinct()
                    ->count('reader_key');
            } catch (\Throwable) {
                $newspaperReadSeconds = 0;
                $newspaperUniqueReaders = 0;
            }
            $newspaperViewsDesc = $latestEdition
                ? 'Última (' . $latestEdition->formattedDate() . '): ' . number_format($latestEdition->views_count, 0, ',', '.')
                : 'Leituras acumuladas';
            $newspaperReadTimeDesc = 'Acumulado nas edições';
        }

        $formattedNewspaperReadTime = $this->formatReadDuration($newspaperReadSeconds);
        $avgNewspaperReadSeconds = $newspaperUniqueReaders > 0
            ? (int) round($newspaperReadSeconds / $newspaperUniqueReaders)
            : 0;
        $formattedAvgNewspaperReadTime = $this->formatReadDuration($avgNewspaperReadSeconds);
        $newspaperAvgDesc = $newspaperUniqueReaders > 0
            ? number_format($newspaperUniqueReaders, 0, ',', '.') . ($newspaperUniqueReaders === 1 ? ' leitor único' : ' leitores únicos')
            : 'Sem leituras registradas';

        $newspaperEditionsDesc = $publishedNewspaperPages > 0
            ? number_format($publishedNewspaperPages, 0, ',', '.') . ' páginas' . ($latestEdition ? ' • ' . $latestEdition->formattedDate() : '')
            : 'Nenhuma edição publicada';

        return [
            Stat::make('Leituras do jornal', number_format($newspaperViews, 0, ',', '.'))
                ->description($newspaperViewsDesc)
                ->descriptionIcon('heroicon-m-newspaper')
                ->color('info')
                ->extraAttributes($compactAttrs),

            Stat::make('Tempo de leitura', $formattedNewspaperReadTime)
                ->description($newspaperReadTimeDesc)
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->extraAttributes($compactAttrs),

            Stat::make('Média por leitor', $formattedAvgNewspaperReadTime)
                ->description($newspaperAvgDesc)
                ->descriptionIcon('heroicon-m-user-circle')
                ->color('success')
                ->extraAttributes($compactAttrs),

            Stat::make('Edições do jornal', number_format($publishedEditions, 0, ',', '.'))
                ->description($newspaperEditionsDesc)
                ->descriptionIcon('heroicon-m-book-open')
                ->color('primary')
                ->extraAttributes($compactAttrs),
        ];
    }
}
