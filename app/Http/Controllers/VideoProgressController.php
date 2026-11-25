<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\VideoProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoProgressController
{
    public function store(Request $request, Video $video): JsonResponse
    {
        $data = $request->validate([
            'current_time' => ['required', 'numeric', 'min:0'],
            'duration' => ['nullable', 'numeric', 'min:0'],
        ]);

        $currentTime = (int) floor((float) $data['current_time']);
        $duration = (int) floor((float) ($data['duration'] ?? 0));

        // Considera concluído se assistiu 92% ou mais (ou faltam menos de 15s)
        $completed = $duration > 0 && (
            ($currentTime / $duration) >= 0.92 ||
            ($duration - $currentTime) <= 15
        );

        // Ignora cliques acidentais com menos de 5 segundos
        if ($currentTime < 5 && ! $completed) {
            return response()->json(['ok' => true, 'skipped' => true]);
        }

        VideoProgress::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'video_id' => $video->id,
            ],
            [
                'current_time' => $completed ? 0 : $currentTime,
                'duration' => $duration,
                'completed' => $completed,
                'last_watched_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'completed' => $completed,
        ]);
    }

    public function destroy(Request $request, Video $video): JsonResponse
    {
        VideoProgress::where('user_id', $request->user()->id)
            ->where('video_id', $video->id)
            ->delete();

        return response()->json(['ok' => true]);
    }
}