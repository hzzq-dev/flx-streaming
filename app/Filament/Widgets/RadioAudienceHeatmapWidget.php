<?php

namespace App\Filament\Widgets;

use App\Models\RadioSchedule;
use App\Models\RadioStation;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RadioAudienceHeatmapWidget extends Widget
{
    protected string $view = 'filament.widgets.radio-audience-heatmap-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 5;

    public string $stationId = 'all';

    public int $days = 7;

    public string $metric = 'unique_listeners';

    public function getStationsProperty(): array
    {
        return RadioStation::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();
    }

    public function getHeatmapDataProperty(): array
    {
        $days = in_array($this->days, [7, 14, 30], true) ? $this->days : 7;
        $metric = in_array($this->metric, ['unique_listeners', 'peak_listeners', 'plays_count'], true)
            ? $this->metric
            : 'unique_listeners';

        $endDate = now()->startOfDay();
        $startDate = $endDate->copy()->subDays($days - 1);

        $matrix = [];
        if (Schema::hasTable('radio_hourly_stats')) {
            $query = DB::table('radio_hourly_stats')
                ->whereBetween('stat_date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($this->stationId !== 'all' && ctype_digit($this->stationId)) {
                $query->where('radio_station_id', (int) $this->stationId);
            }

            $rows = $query
                ->selectRaw("stat_date, hour, SUM({$metric}) as total_value")
                ->groupBy('stat_date', 'hour')
                ->get();

            foreach ($rows as $row) {
                $matrix[(string) $row->stat_date][(int) $row->hour] = (int) $row->total_value;
            }
        }

        // Mapeia grade de programas quando uma emissora específica está selecionada
        $scheduleByDayHour = [];
        if ($this->stationId !== 'all' && ctype_digit($this->stationId)) {
            $schedules = RadioSchedule::query()
                ->where('radio_station_id', (int) $this->stationId)
                ->where('is_active', true)
                ->get(['program_name', 'day_of_week', 'start_time', 'end_time']);

            foreach ($schedules as $sch) {
                $startH = (int) substr((string) $sch->start_time, 0, 2);
                $endH = (int) substr((string) $sch->end_time, 0, 2);
                $endM = (int) substr((string) $sch->end_time, 3, 2);
                $lastH = $endM > 0 ? $endH : ($endH - 1);

                $dayKeys = ($sch->day_of_week === null || $sch->day_of_week === '')
                    ? [0, 1, 2, 3, 4, 5, 6]
                    : [(int) $sch->day_of_week];

                $hoursRange = [];
                if ($startH <= $lastH) {
                    for ($h = $startH; $h <= min(23, $lastH); $h++) {
                        $hoursRange[] = $h;
                    }
                } else {
                    for ($h = $startH; $h <= 23; $h++) {
                        $hoursRange[] = $h;
                    }
                    for ($h = 0; $h <= min(23, max(0, $lastH)); $h++) {
                        $hoursRange[] = $h;
                    }
                }

                foreach ($dayKeys as $d) {
                    foreach ($hoursRange as $h) {
                        $scheduleByDayHour[$d][$h] ??= (string) $sch->program_name;
                    }
                }
            }
        }

        $maxValue = 0;
        $totalSum = 0;
        $peakInfo = null;

        $months = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];
        $weekdays = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];

        $dateList = [];
        for ($cursor = $startDate->copy(); $cursor->lte($endDate); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $dateList[] = [
                'date' => $dateStr,
                'label' => $cursor->format('d') . ' ' . ($months[(int) $cursor->format('n')] ?? $cursor->format('M')),
                'full' => $cursor->format('d/m/Y') . ' (' . ($weekdays[(int) $cursor->dayOfWeek] ?? '') . ')',
                'dow' => (int) $cursor->dayOfWeek,
            ];
            for ($h = 0; $h < 24; $h++) {
                $v = $matrix[$dateStr][$h] ?? 0;
                $totalSum += $v;
                if ($v > $maxValue) {
                    $maxValue = $v;
                    $peakInfo = [
                        'value' => $v,
                        'label' => $cursor->format('d/m') . ' às ' . str_pad((string) $h, 2, '0', STR_PAD_LEFT) . 'h',
                    ];
                }
            }
        }

        $metricLabel = match ($metric) {
            'peak_listeners' => 'Pico simultâneo',
            'plays_count' => 'Plays iniciados',
            default => 'Ouvintes únicos',
        };

        $rowsOut = [];
        foreach ($dateList as $dInfo) {
            $cells = [];
            for ($h = 0; $h < 24; $h++) {
                $val = $matrix[$dInfo['date']][$h] ?? 0;
                $hourLabel = str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00';
                $program = $scheduleByDayHour[$dInfo['dow']][$h] ?? null;

                $tooltip = $dInfo['full'] . ' • ' . $hourLabel . '–' . str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':59'
                    . "\n" . $metricLabel . ': ' . number_format($val, 0, ',', '.');
                if ($program) {
                    $tooltip .= "\nPrograma: " . $program;
                }

                $cells[] = [
                    'value' => $val,
                    'formatted' => self::formatCompact($val),
                    'bg' => self::colorForValue($val, $maxValue),
                    'fg' => $val === 0 ? '#374151' : '#18181b',
                    'tooltip' => $tooltip,
                ];
            }

            $rowsOut[] = [
                'label' => $dInfo['label'],
                'full' => $dInfo['full'],
                'cells' => $cells,
            ];
        }

        return [
            'hours' => array_map(fn (int $h): string => str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00', range(0, 23)),
            'rows' => $rowsOut,
            'max' => $maxValue,
            'maxFormatted' => self::formatCompact($maxValue),
            'total' => $totalSum,
            'peak' => $peakInfo,
            'metricLabel' => $metricLabel,
        ];
    }

    private static function formatCompact(int $value): string
    {
        if ($value >= 1000000) {
            return rtrim(rtrim(number_format($value / 1000000, 1, '.', ''), '0'), '.') . 'M';
        }
        if ($value >= 10000) {
            return (string) round($value / 1000) . 'K';
        }
        if ($value >= 1000) {
            return rtrim(rtrim(number_format($value / 1000, 1, '.', ''), '0'), '.') . 'K';
        }

        return (string) $value;
    }

    private static function colorForValue(int $value, int $max): string
    {
        if ($value <= 0 || $max <= 0) {
            return '#9ca3af';
        }

        $ratio = min(1.0, max(0.0, $value / $max));
        // Curva suave para diferenciar bem valores baixos do zero mantendo os picos quentes
        $t = 0.06 + (0.94 * pow($ratio, 0.72));

        // Paleta fiel ao mapa de calor (azul-petróleo -> verde -> amarelo -> laranja -> coral)
        $stops = [
            [0.00, [112, 151, 156]],
            [0.20, [75, 164, 170]],
            [0.45, [118, 179, 134]],
            [0.70, [227, 187, 74]],
            [0.88, [234, 146, 73]],
            [1.00, [235, 114, 78]],
        ];

        for ($i = 0; $i < count($stops) - 1; $i++) {
            [$p1, $c1] = $stops[$i];
            [$p2, $c2] = $stops[$i + 1];
            if ($t >= $p1 && $t <= $p2) {
                $local = ($p2 - $p1) > 0 ? ($t - $p1) / ($p2 - $p1) : 0;
                $r = (int) round($c1[0] + ($c2[0] - $c1[0]) * $local);
                $g = (int) round($c1[1] + ($c2[1] - $c1[1]) * $local);
                $b = (int) round($c1[2] + ($c2[2] - $c1[2]) * $local);

                return sprintf('#%02x%02x%02x', $r, $g, $b);
            }
        }

        return '#eb724e';
    }
}
