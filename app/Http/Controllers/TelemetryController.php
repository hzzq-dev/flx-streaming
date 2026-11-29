<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TelemetryController
{
    public function ping(Request $request): JsonResponse
    {
        $data = $request->validate([
            'visitor_id'    => ['nullable', 'string', 'max:64'],
            'video_id'      => ['nullable', 'integer', 'exists:videos,id'],
            'is_watching'   => ['boolean'],
            'is_new_view'   => ['boolean'],
            'delta_seconds' => ['integer', 'min:0', 'max:30'],
        ]);

        // Identificador controlado no servidor (não confia no visitor_id enviado pelo cliente)
        $viewerKey = $request->user()
            ? 'u_' . $request->user()->id
            : 's_' . substr(sha1(($request->session()->getId() ?: (string) $request->ip()) . '|' . substr((string) $request->userAgent(), 0, 120)), 0, 32);

        // Registra ou atualiza presença em tempo real
        DB::table('active_viewers')->updateOrInsert(
            ['visitor_id' => $viewerKey],
            [
                'video_id'     => $data['video_id'] ?? null,
                'is_watching'  => (bool) ($data['is_watching'] ?? false),
                'last_seen_at' => now(),
            ]
        );

        // Contabiliza visualização e segundos assistidos com trava de tempo real no servidor
        if (! empty($data['video_id'])) {
            $videoId = (int) $data['video_id'];
            $nowTs = now()->timestamp;

            if (! empty($data['is_new_view'])) {
                $viewLockKey = "telemetry:view:{$viewerKey}:{$videoId}";
                if (Cache::add($viewLockKey, true, now()->addMinutes(30))) {
                    Video::where('id', $videoId)->increment('views_count');
                    DB::table('video_daily_stats')->upsert(
                        [['video_id' => $videoId, 'date' => now()->toDateString(), 'views_count' => 1, 'watch_seconds' => 0, 'created_at' => now(), 'updated_at' => now()]],
                        ['video_id', 'date'],
                        ['views_count' => DB::raw('views_count + 1'), 'updated_at' => now()]
                    );
                }
            }

            $requestedDelta = (int) ($data['delta_seconds'] ?? 0);
            $lastPingKey = "telemetry:ping:{$viewerKey}:{$videoId}";
            $lastPingTs = Cache::get($lastPingKey);
            Cache::put($lastPingKey, $nowTs, now()->addMinutes(10));

            if ($requestedDelta > 0) {
                $maxAllowed = is_numeric($lastPingTs)
                    ? max(0, min(30, $nowTs - (int) $lastPingTs))
                    : min(15, $requestedDelta);

                $delta = min($requestedDelta, $maxAllowed);

                if ($delta > 0) {
                    Video::where('id', $videoId)->increment('watch_seconds', $delta);
                    DB::table('video_daily_stats')->upsert(
                        [['video_id' => $videoId, 'date' => now()->toDateString(), 'views_count' => 0, 'watch_seconds' => $delta, 'created_at' => now(), 'updated_at' => now()]],
                        ['video_id', 'date'],
                        ['watch_seconds' => DB::raw('watch_seconds + ' . (int) $delta), 'updated_at' => now()]
                    );
                }
            }
        }

        // Limpeza automática de visitantes antigos
        if (random_int(1, 20) === 1) {
            DB::table('active_viewers')
                ->where('last_seen_at', '<', now()->subMinutes(10))
                ->delete();
        }

        return response()->json(['ok' => true]);
    }
}
