<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TelemetryController
{
    public function ping(Request $request): JsonResponse
    {
        $data = $request->validate([
            'visitor_id'    => ['required', 'string', 'max:64'],
            'video_id'      => ['nullable', 'integer', 'exists:videos,id'],
            'is_watching'   => ['boolean'],
            'is_new_view'   => ['boolean'],
            'delta_seconds' => ['integer', 'min:0', 'max:30'],
        ]);

        // Registra ou atualiza presença em tempo real
        DB::table('active_viewers')->updateOrInsert(
            ['visitor_id' => $data['visitor_id']],
            [
                'video_id'     => $data['video_id'] ?? null,
                'is_watching'  => (bool) ($data['is_watching'] ?? false),
                'last_seen_at' => now(),
            ]
        );

        // Contabiliza visualização e segundos assistidos no vídeo
        if (! empty($data['video_id'])) {
            if (! empty($data['is_new_view'])) {
                Video::where('id', $data['video_id'])->increment('views_count');
                \Illuminate\Support\Facades\DB::table('video_daily_stats')->upsert(
                    [['video_id' => $data['video_id'], 'date' => now()->toDateString(), 'views_count' => 1, 'watch_seconds' => 0, 'created_at' => now(), 'updated_at' => now()]],
                    ['video_id', 'date'],
                    ['views_count' => \Illuminate\Support\Facades\DB::raw('views_count + 1'), 'updated_at' => now()]
                );
            }

            $delta = (int) ($data['delta_seconds'] ?? 0);
            if ($delta > 0) {
                Video::where('id', $data['video_id'])->increment('watch_seconds', $delta);
                \Illuminate\Support\Facades\DB::table('video_daily_stats')->upsert(
                    [['video_id' => $data['video_id'], 'date' => now()->toDateString(), 'views_count' => 0, 'watch_seconds' => $delta, 'created_at' => now(), 'updated_at' => now()]],
                    ['video_id', 'date'],
                    ['watch_seconds' => \Illuminate\Support\Facades\DB::raw('watch_seconds + ' . (int) $delta), 'updated_at' => now()]
                );
            }
        }

        // Limpeza automática de visitantes antigos (mantém o SQLite sempre enxuto)
        if (random_int(1, 20) === 1) {
            DB::table('active_viewers')
                ->where('last_seen_at', '<', now()->subMinutes(10))
                ->delete();
        }

        return response()->json(['ok' => true]);
    }
}