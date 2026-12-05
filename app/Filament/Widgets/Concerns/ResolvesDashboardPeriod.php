<?php

namespace App\Filament\Widgets\Concerns;

use Carbon\Carbon;

trait ResolvesDashboardPeriod
{
    protected function compactStatAttributes(): array
    {
        return [
            'style' => 'padding: 0.85rem 1rem;',
        ];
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

    protected function formatReadDuration(int $sec): string
    {
        if ($sec <= 0) {
            return '0s';
        }
        if ($sec < 60) {
            return "{$sec}s";
        }

        $h = intdiv($sec, 3600);
        $m = intdiv($sec % 3600, 60);
        $s = $sec % 60;

        if ($h > 0) {
            return number_format($h, 0, ',', '.') . "h {$m}min";
        }

        return $s > 0 ? sprintf('%dmin %02ds', $m, $s) : "{$m} min";
    }
}
