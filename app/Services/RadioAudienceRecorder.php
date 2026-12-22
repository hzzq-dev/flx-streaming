<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class RadioAudienceRecorder
{
    public static function recordPlay(int $stationId, ?Carbon $at = null): void
    {
        if ($stationId <= 0) {
            return;
        }

        try {
            $now = $at ?: now();
            $date = $now->toDateString();
            $hour = (int) $now->format('G');
            $ts = $now->toDateTimeString();

            DB::table('radio_hourly_stats')->upsert(
                [[
                    'radio_station_id' => $stationId,
                    'stat_date' => $date,
                    'hour' => $hour,
                    'unique_listeners' => 0,
                    'peak_listeners' => 0,
                    'plays_count' => 1,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]],
                ['radio_station_id', 'stat_date', 'hour'],
                [
                    'plays_count' => DB::raw('plays_count + 1'),
                    'updated_at' => $ts,
                ]
            );
        } catch (Throwable) {
            // Nunca interrompe a reprodução em caso de erro de telemetria
        }
    }

    public static function recordHeartbeat(int $stationId, string $listenerKey, int $activeCount, ?Carbon $at = null): void
    {
        $listenerKey = substr(trim($listenerKey), 0, 100);
        if ($stationId <= 0 || $listenerKey === '') {
            return;
        }

        try {
            $now = $at ?: now();
            $date = $now->toDateString();
            $hour = (int) $now->format('G');
            $ts = $now->toDateTimeString();

            $inserted = DB::table('radio_hourly_listener_hits')->insertOrIgnore([
                'radio_station_id' => $stationId,
                'stat_date' => $date,
                'hour' => $hour,
                'listener_key' => $listenerKey,
            ]);

            $incUnique = $inserted > 0 ? 1 : 0;
            $peak = max(1, $activeCount);
            $peakExpr = DB::getDriverName() === 'sqlite'
                ? "MAX(peak_listeners, {$peak})"
                : "GREATEST(peak_listeners, {$peak})";

            DB::table('radio_hourly_stats')->upsert(
                [[
                    'radio_station_id' => $stationId,
                    'stat_date' => $date,
                    'hour' => $hour,
                    'unique_listeners' => $incUnique,
                    'peak_listeners' => $peak,
                    'plays_count' => 0,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]],
                ['radio_station_id', 'stat_date', 'hour'],
                [
                    'unique_listeners' => DB::raw('unique_listeners + ' . (int) $incUnique),
                    'peak_listeners' => DB::raw($peakExpr),
                    'updated_at' => $ts,
                ]
            );

            // Limpa chaves auxiliares antigas (> 2 dias) mantendo o histórico agregado intacto
            if (random_int(1, 50) === 1) {
                DB::table('radio_hourly_listener_hits')
                    ->where('stat_date', '<', $now->copy()->subDays(2)->toDateString())
                    ->delete();
            }
        } catch (Throwable) {
            // Nunca interrompe o heartbeat em caso de erro de telemetria
        }
    }
}
