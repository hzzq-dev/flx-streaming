<?php

namespace App\Http\Controllers;

use App\Models\AudioPreroll;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PlaylistController
{
    public function index(): View
    {
        $settings = SiteSetting::current();

        $playlists = Playlist::where('is_published', true)
            ->withCount(['publishedTracks as tracks_count'])
            ->withCount(['publishedTracks as ai_tracks_count' => fn ($q) => $q->where('is_ai_generated', true)])
            ->orderBy('sort_order')
            ->latest()
            ->get();

        return view('playlists.index', compact('settings', 'playlists'));
    }

    public function show(Request $request, Playlist $playlist): View
    {
        abort_unless($playlist->is_published, 404);

        $settings = SiteSetting::current();
        $user = $request->user();
        $isVip = $user && method_exists($user, 'isVipActive') && $user->isVipActive();
        $showAds = (bool) ($settings->ads_enabled ?? false) && ! $isVip;
        $effectiveVastUrl = $showAds
            ? trim((string) ($playlist->vast_tag_url ?: ($settings->gam_audio_vast_url ?? '')))
            : '';
        $tracks = $playlist->publishedTracks()->get();
        $aiTracksCount = $tracks->where('is_ai_generated', true)->count();

        $tracksPayload = $tracks->map(function (PlaylistTrack $track) use ($playlist) {
            return [
                'id' => $track->id,
                'title' => $track->title,
                'artist' => $track->artist ?: $playlist->title,
                'audio_url' => $track->audio_src,
                'cover_url' => $track->cover_src ?: $playlist->cover_src,
                'duration' => $track->duration ?: '',
                'is_ai_generated' => (bool) $track->is_ai_generated,
                'ai_tool' => $track->ai_tool,
                'ecad_notes' => $track->ecad_notes,
            ];
        })->filter(fn (array $t) => filled($t['audio_url']))->values();

        return view('playlists.show', compact('settings', 'playlist', 'tracks', 'aiTracksCount', 'tracksPayload', 'showAds', 'effectiveVastUrl'));
    }

    public function ad(Request $request): JsonResponse
    {
        $settings = SiteSetting::current();
        $user = $request->user();

        if (! ($settings->ads_enabled ?? false) || ($user && method_exists($user, 'isVipActive') && $user->isVipActive())) {
            return response()->json(['ad' => null]);
        }

        $slot = $request->string('slot')->toString();
        $isMidroll = $slot === 'midroll';

        $candidates = AudioPreroll::where('is_active', true)
            ->whereNull('radio_station_id')
            ->whereIn('target_type', ['all', 'episodes', 'playlists'])
            ->orderByDesc('priority')
            ->inRandomOrder()
            ->get();

        if ($candidates->isEmpty()) {
            $candidates = AudioPreroll::where('is_active', true)
                ->orderByDesc('priority')
                ->inRandomOrder()
                ->get();
        }

        $sessionHistory = (array) $request->session()->get('playlist_ad_last_played', []);
        $now = now()->timestamp;

        /** @var AudioPreroll|null $selected */
        $selected = $candidates->first(function (AudioPreroll $ad) use ($sessionHistory, $now, $isMidroll): bool {
            if ($isMidroll || $ad->cooldown_minutes <= 0) {
                return true;
            }
            $last = (int) ($sessionHistory[$ad->id] ?? 0);

            return $last === 0 || ($now - $last) >= ($ad->cooldown_minutes * 60);
        });

        if (! $selected) {
            return response()->json(['ad' => null]);
        }

        $sessionHistory[$selected->id] = $now;
        $request->session()->put('playlist_ad_last_played', $sessionHistory);

        $audioUrl = str_starts_with((string) $selected->audio_path, 'http')
            ? $selected->audio_path
            : Storage::disk('public')->url($selected->audio_path);

        return response()->json([
            'ad' => [
                'id' => $selected->id,
                'title' => $selected->title,
                'audio_url' => $audioUrl,
                'click_url' => $selected->click_url,
                'is_skippable' => (bool) $selected->is_skippable,
                'skip_after_seconds' => (int) ($selected->skip_after_seconds ?? 5),
                'impression_url' => route('audio.preroll.impression', $selected->id),
                'click_track_url' => route('audio.preroll.click', $selected->id),
            ],
        ]);
    }

    public function trackPlay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'track_id' => ['required', 'integer', 'exists:playlist_tracks,id'],
        ]);

        $track = PlaylistTrack::find($validated['track_id']);
        if ($track) {
            $track->increment('plays_count');
            $track->playlist?->increment('plays_count');
        }

        return response()->json(['ok' => true]);
    }
}