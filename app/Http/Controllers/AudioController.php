<?php

namespace App\Http\Controllers;

use App\Models\AudioEpisode;
use App\Models\AudioPreroll;
use App\Models\RadioListener;
use App\Models\RadioStation;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AudioController
{
    public function index()
    {
        $settings = SiteSetting::current();

        $stations = RadioStation::where('is_published', true)
            ->with(['schedules' => fn ($q) => $q->where('is_active', true)])
            ->withCount(['episodes' => fn ($q) => $q->where('is_published', true)])
            ->orderBy('sort_order')
            ->latest()
            ->get();

        $latestEpisodes = AudioEpisode::where('is_published', true)
            ->whereHas('station', fn ($q) => $q->where('is_published', true))
            ->with('station')
            ->orderBy('sort_order')
            ->latest()
            ->take(12)
            ->get();

        return view('audio.index', compact('settings', 'stations', 'latestEpisodes'));
    }

    public function show(RadioStation $station)
    {
        abort_unless($station->is_published, 404);

        $settings = SiteSetting::current();
        $user = request()->user();
        $showAds = (bool) ($settings->ads_enabled ?? false)
            && ! ($user && method_exists($user, 'isVipActive') && $user->isVipActive());

        $episodes = $station->episodes()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->latest()
            ->get();

        $schedules = $station->schedules()
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $currentProgram = method_exists($station, 'currentProgram')
            ? $station->currentProgram()
            : null;

        $manualHosts = collect($station->hosts ?? [])
            ->filter(fn ($item) => is_array($item) && filled($item['name'] ?? null))
            ->map(function (array $item) {
                $photo = $item['photo'] ?? null;
                if ($photo && ! str_starts_with($photo, 'http') && ! str_starts_with($photo, '/')) {
                    $photo = '/storage/' . ltrim($photo, '/');
                }

                $ig = trim((string) ($item['instagram'] ?? ''));
                $igUrl = null;
                if ($ig !== '') {
                    $igUrl = str_starts_with($ig, 'http')
                        ? $ig
                        : 'https://instagram.com/' . ltrim($ig, '@');
                }

                return (object) [
                    'name' => trim((string) $item['name']),
                    'photo' => $photo,
                    'role' => trim((string) ($item['role'] ?? '')),
                    'instagram_url' => $igUrl,
                    'programs' => [],
                ];
            })
            ->values();

        $hosts = $manualHosts->isNotEmpty()
            ? $manualHosts
            : $schedules
                ->filter(fn ($item) => filled($item->host_name))
                ->groupBy(fn ($item) => trim($item->host_name))
                ->map(function ($items, $hostName) {
                    return (object) [
                        'name' => $hostName,
                        'photo' => null,
                        'role' => '',
                        'instagram_url' => null,
                        'programs' => $items->pluck('program_name')->filter()->unique()->values()->all(),
                    ];
                })
                ->values();

        $otherStations = RadioStation::where('is_published', true)
            ->where('id', '!=', $station->id)
            ->orderBy('sort_order')
            ->get();

        return view('audio.show', compact(
            'settings',
            'station',
            'episodes',
            'schedules',
            'currentProgram',
            'hosts',
            'otherStations',
            'showAds'
        ));
    }

    /**
     * Retorna o próximo pre-roll elegível para a emissora e tipo de mídia (live_stream | episodes).
     */
    public function preroll(Request $request): JsonResponse
    {
        $settings = SiteSetting::current();
        $user = $request->user();

        if (! ($settings->ads_enabled ?? false) || ($user && method_exists($user, 'isVipActive') && $user->isVipActive())) {
            return response()->json(['preroll' => null]);
        }

        $stationId = $request->integer('station_id');
        $type = $request->string('type')->toString();
        $type = in_array($type, ['live_stream', 'episodes'], true) ? $type : 'all';

        $candidates = AudioPreroll::where('is_active', true)
            ->where(function ($q) use ($stationId) {
                $q->whereNull('radio_station_id');
                if ($stationId > 0) {
                    $q->orWhere('radio_station_id', $stationId);
                }
            })
            ->where(function ($q) use ($type) {
                $q->where('target_type', 'all');
                if ($type !== 'all') {
                    $q->orWhere('target_type', $type);
                }
            })
            // Prioriza pre-roll específico da emissora antes dos globais, depois maior prioridade
            ->orderByRaw('CASE WHEN radio_station_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByDesc('priority')
            ->inRandomOrder()
            ->get();

        $sessionHistory = (array) $request->session()->get('audio_preroll_last_played', []);
        $now = now()->timestamp;

        /** @var AudioPreroll|null $selected */
        $selected = $candidates->first(function (AudioPreroll $preroll) use ($sessionHistory, $now): bool {
            if ($preroll->cooldown_minutes <= 0) {
                return true;
            }

            $lastPlayed = (int) ($sessionHistory[$preroll->id] ?? 0);
            if ($lastPlayed === 0) {
                return true;
            }

            return ($now - $lastPlayed) >= ($preroll->cooldown_minutes * 60);
        });

        if (! $selected || blank($selected->audio_src)) {
            return response()->json(['preroll' => null]);
        }

        $sessionHistory[$selected->id] = $now;
        $request->session()->put('audio_preroll_last_played', $sessionHistory);

        return response()->json([
            'preroll' => [
                'id' => $selected->id,
                'title' => $selected->title,
                'audio_url' => $selected->audio_src,
                'click_url' => $selected->click_url,
                'is_skippable' => (bool) $selected->is_skippable,
                'skip_after_seconds' => (int) $selected->skip_after_seconds,
            ],
        ]);
    }

    public function trackImpression(AudioPreroll $preroll): JsonResponse
    {
        $preroll->increment('impressions_count');

        return response()->json(['ok' => true]);
    }

    public function trackClick(AudioPreroll $preroll): JsonResponse
    {
        $preroll->increment('clicks_count');

        return response()->json(['ok' => true]);
    }

    public function trackPlay(Request $request): JsonResponse
    {
        $kind = $request->string('kind')->toString();
        $id = $request->integer('id');

        if ($kind === 'station' && $id > 0) {
            RadioStation::whereKey($id)->increment('plays_count');
            \App\Services\RadioAudienceRecorder::recordPlay($id);
        } elseif ($kind === 'episode' && $id > 0) {
            AudioEpisode::whereKey($id)->increment('plays_count');
        }

        return response()->json(['ok' => true]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $stationId = $request->integer('station_id');
        $listenerKey = trim($request->string('listener_key')->toString());

        if ($stationId <= 0 || $listenerKey === '') {
            return response()->json(['ok' => false], 422);
        }

        $stationExists = RadioStation::whereKey($stationId)->exists();
        if (! $stationExists) {
            return response()->json(['ok' => false], 404);
        }

        $now = now();

        RadioListener::updateOrCreate(
            [
                'listener_key' => substr($listenerKey, 0, 100),
                'radio_station_id' => $stationId,
            ],
            [
                'user_id' => $request->user()?->id,
                'ip_address' => $request->ip(),
                'last_seen_at' => $now,
            ]
        );

        if (random_int(1, 20) === 1) {
            RadioListener::where('last_seen_at', '<', $now->copy()->subMinutes(5))->delete();
        }

        $activeCount = RadioListener::where('radio_station_id', $stationId)
            ->where('last_seen_at', '>=', $now->copy()->subSeconds(60))
            ->count();

        \App\Services\RadioAudienceRecorder::recordHeartbeat($stationId, $listenerKey, $activeCount, $now);

        return response()->json([
            'ok' => true,
            'active_listeners' => $activeCount,
        ]);
    }
}
