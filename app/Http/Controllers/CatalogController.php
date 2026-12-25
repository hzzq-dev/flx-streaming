<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\HeroBanner;
use App\Models\HomeSection;
use App\Models\Poll;
use App\Models\Series;
use App\Models\SiteSetting;
use App\Models\Video;
use App\Models\VideoProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\RadioStation;


class CatalogController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $settings = SiteSetting::current();

        $loadCatalog = function () use ($user) {
            $liveVideos = Video::published()
                ->where('is_live', true)
                ->visibleForUser($user)
                ->with('category')
                ->orderBy('sort_order')
                ->latest()
                ->take(12)
                ->get();

            $promoBanners = HeroBanner::visibleNow()
                ->orderBy('sort_order')
                ->latest()
                ->get();

            if ($promoBanners->isNotEmpty()) {
                $bannerVideoIds = $promoBanners
                    ->flatMap(fn (HeroBanner $b) => collect($b->video_ids ?? [])->map(fn ($id) => (int) $id)->filter()->take(3))
                    ->unique()
                    ->values();

                $bannerVideos = $bannerVideoIds->isNotEmpty()
                    ? Video::whereIn('id', $bannerVideoIds)
                        ->published()
                        ->visibleForUser($user)
                        ->with('category')
                        ->get()
                        ->keyBy('id')
                    : collect();

                $bannerRadioIds = $promoBanners
                    ->flatMap(fn (HeroBanner $b) => collect($b->radio_ids ?? [])->map(fn ($id) => (int) $id)->filter()->take(3))
                    ->unique()
                    ->values();

                $bannerRadios = $bannerRadioIds->isNotEmpty()
                    ? RadioStation::whereIn('id', $bannerRadioIds)
                        ->where('is_published', true)
                        ->get()
                        ->keyBy('id')
                    : collect();

                $maxJornalCount = (int) $promoBanners
                    ->map(fn (HeroBanner $b) => min(3, max(0, (int) ($b->jornal_count ?? 0))))
                    ->max();

                $bannerJornalEditions = $maxJornalCount > 0
                    ? \App\Models\NewspaperEdition::published()
                        ->orderByDesc('edition_date')
                        ->orderByDesc('id')
                        ->take($maxJornalCount)
                        ->get()
                    : collect();

                $promoBanners = $promoBanners->map(function (HeroBanner $banner) use ($bannerVideos, $bannerRadios, $bannerJornalEditions) {
                    $resolvedVideos = collect($banner->video_ids ?? [])
                        ->map(fn ($id) => (int) $id)
                        ->filter()
                        ->take(3)
                        ->map(fn ($id) => $bannerVideos->get($id))
                        ->filter()
                        ->values();

                    $resolvedRadios = collect($banner->radio_ids ?? [])
                        ->map(fn ($id) => (int) $id)
                        ->filter()
                        ->take(3)
                        ->map(fn ($id) => $bannerRadios->get($id))
                        ->filter()
                        ->values();

                    $jornalCount = min(3, max(0, (int) ($banner->jornal_count ?? 0)));
                    $resolvedJornal = $jornalCount > 0
                        ? $bannerJornalEditions->take($jornalCount)->values()
                        : collect();

                    $banner->setRelation('resolvedVideos', $resolvedVideos);
                    $banner->setRelation('resolvedRadios', $resolvedRadios);
                    $banner->setRelation('resolvedJornal', $resolvedJornal);

                    return $banner;
                });
            }

            $featuredVideos = Video::published()
                ->where('is_featured', true)
                ->visibleForUser($user)
                ->with('category')
                ->orderBy('sort_order')
                ->latest()
                ->take(3)
                ->get();


            $categories = Category::where('is_active', true)
                ->with(['videos' => fn ($query) => $query
                    ->published()
                    ->visibleForUser($user)
                    ->orderBy('sort_order')
                    ->latest()])
                ->orderBy('sort_order')
                ->get();

            $spotlightVideos = Video::published()
                ->where('is_spotlight', true)
                ->visibleForUser($user)
                ->with('category')
                ->orderBy('sort_order')
                ->latest()
                ->take(12)
                ->get();
return compact('liveVideos', 'promoBanners', 'featuredVideos', 'categories', 'spotlightVideos');
        };

        $catalog = $loadCatalog();

        $liveVideos = $catalog['liveVideos'];
        $promoBanners = $catalog['promoBanners'];
        $featuredVideos = $catalog['featuredVideos'];
        $categories = $catalog['categories'];
        $spotlightVideos = $catalog['spotlightVideos'];

        HomeSection::seedDefaultsIfEmpty();
        $homeSections = HomeSection::orderedActive()->get();

        $selectedSectionPollIds = $homeSections
            ->whereIn('type', ['polls', 'category_rail', 'live_radios', 'jornal_rail'])
            ->pluck('poll_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $activePolls = Poll::activeNow()
            ->where(function ($q) use ($selectedSectionPollIds) {
                $q->whereNull('video_id');
                if ($selectedSectionPollIds !== []) {
                    $q->orWhereIn('id', $selectedSectionPollIds);
                }
            })
            ->with('options')
            ->latest()
            ->get();

        $watchLaterIds = [];
        $continueWatching = collect();

        if ($user) {
            $watchLaterIds = DB::table('user_video_lists')
                ->where('user_id', $user->id)
                ->where('type', 'watch_later')
                ->pluck('video_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $continueWatching = VideoProgress::where('user_id', $user->id)
                ->where('completed', false)
                ->where('current_time', '>=', 5)
                ->whereHas('video', fn ($q) => $q
                    ->published()
                    ->where('is_live', false)
                    ->visibleForUser($user))
                ->with('video.category')
                ->orderByDesc('last_watched_at')
                ->take(12)
                ->get();
        }
        $liveStations = RadioStation::where('is_published', true)
            ->where('is_live_enabled', true)
            ->whereNotNull('stream_url')
            ->where('stream_url', '!=', '')
            ->with(['schedules' => fn ($q) => $q->where('is_active', true)])
            ->withCount(['episodes' => fn ($q) => $q->where('is_published', true)])
            ->orderBy('sort_order')
            ->latest()
            ->get();


        return view('home', compact(
            'settings',
            'liveVideos',
            'promoBanners',
            'featuredVideos',
            'spotlightVideos',
            'homeSections',
            'activePolls',
            'selectedSectionPollIds',
            'watchLaterIds',
            'categories',
            'continueWatching',
            'liveStations'
        ));
    }

    public function search(Request $request)
    {
        $user = $request->user();
        $settings = SiteSetting::current();
        $query = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('categoria', ''));

        $allowedTabs = ['todos', 'videos', 'radios', 'playlists', 'jornal'];
        $requestedTab = strtolower(trim((string) $request->query('tipo', '')));
        if (! in_array($requestedTab, $allowedTabs, true)) {
            $activeTab = $selectedCategory !== '' ? 'videos' : 'todos';
        } else {
            $activeTab = $requestedTab;
        }

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $videosQuery = $this->buildVideoSearchQuery($user, $query, $selectedCategory);
        $radiosQuery = $this->buildRadioSearchQuery($query);
        $playlistsQuery = $this->buildPlaylistSearchQuery($query);
        $editionsQuery = $this->buildNewspaperSearchQuery($query);

        $counts = [
            'videos' => (clone $videosQuery)->count(),
            'radios' => (clone $radiosQuery)->count(),
            'playlists' => (clone $playlistsQuery)->count(),
            'jornal' => (clone $editionsQuery)->count(),
        ];
        $counts['todos'] = $counts['videos'] + $counts['radios'] + $counts['playlists'] + $counts['jornal'];

        $videos = null;
        $radios = null;
        $playlists = null;
        $editions = null;

        if ($activeTab === 'videos') {
            $videos = $videosQuery->paginate(20)->withQueryString();
        } elseif ($activeTab === 'radios') {
            $radios = $radiosQuery->paginate(20)->withQueryString();
        } elseif ($activeTab === 'playlists') {
            $playlists = $playlistsQuery->paginate(20)->withQueryString();
        } elseif ($activeTab === 'jornal') {
            $editions = $editionsQuery->paginate(20)->withQueryString();
        } else {
            $videos = $videosQuery->limit(10)->get();
            $radios = $radiosQuery->limit(8)->get();
            $playlists = $playlistsQuery->limit(8)->get();
            $editions = $editionsQuery->limit(8)->get();
        }

        return view('search', compact(
            'settings',
            'categories',
            'query',
            'selectedCategory',
            'activeTab',
            'counts',
            'videos',
            'radios',
            'playlists',
            'editions'
        ));
    }

    public function autocomplete(Request $request)
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('categoria', ''));
        $activeTab = strtolower(trim((string) $request->query('tipo', 'todos')));

        if (mb_strlen($query) < 1) {
            return response()->json(['items' => []]);
        }

        $items = collect();

        if ($activeTab === 'todos' || $activeTab === 'videos') {
            $videoLimit = $activeTab === 'videos' ? 8 : 4;
            $videos = $this->buildVideoSearchQuery($user, $query, $selectedCategory)
                ->limit($videoLimit)
                ->get();

            foreach ($videos as $video) {
                $poster = $video->poster_src
                    ?: ($video->backdrop_src ?: asset('images/placeholder-video.jpg'));

                $items->push([
                    'id' => 'video-' . $video->id,
                    'kind' => 'video',
                    'type' => 'Vídeo',
                    'title' => $video->title,
                    'category' => $video->category?->name ?? 'Vídeo',
                    'poster' => $poster,
                    'url' => route('watch', $video),
                ]);
            }
        }

        if (($activeTab === 'todos' && $selectedCategory === '') || $activeTab === 'radios') {
            $radioLimit = $activeTab === 'radios' ? 8 : 3;
            $radios = $this->buildRadioSearchQuery($query)
                ->limit($radioLimit)
                ->get();

            foreach ($radios as $station) {
                $poster = $station->cover_src
                    ?: ($station->logo_src ?: ($station->banner_src ?: asset('images/placeholder-video.jpg')));

                $items->push([
                    'id' => 'radio-' . $station->id,
                    'kind' => 'radio',
                    'type' => 'Rádio',
                    'title' => $station->name,
                    'category' => $station->is_live_enabled ? 'Rádio ao vivo' : 'Rádio',
                    'poster' => $poster,
                    'url' => route('audio.show', $station->slug),
                ]);
            }
        }

        if (($activeTab === 'todos' && $selectedCategory === '') || $activeTab === 'playlists') {
            $playlistLimit = $activeTab === 'playlists' ? 8 : 3;
            $playlists = $this->buildPlaylistSearchQuery($query)
                ->limit($playlistLimit)
                ->get();

            foreach ($playlists as $playlist) {
                $poster = $playlist->cover_src ?: asset('images/placeholder-video.jpg');
                $trackCount = (int) ($playlist->published_tracks_count ?? 0);

                $items->push([
                    'id' => 'playlist-' . $playlist->id,
                    'kind' => 'playlist',
                    'type' => 'Playlist',
                    'title' => $playlist->title,
                    'category' => $trackCount > 0 ? "{$trackCount} " . ($trackCount === 1 ? 'faixa' : 'faixas') : 'Playlist musical',
                    'poster' => $poster,
                    'url' => route('playlists.show', $playlist->slug),
                ]);
            }
        }

        if (($activeTab === 'todos' && $selectedCategory === '') || $activeTab === 'jornal') {
            $editionLimit = $activeTab === 'jornal' ? 8 : 3;
            $editions = $this->buildNewspaperSearchQuery($query)
                ->limit($editionLimit)
                ->get();

            foreach ($editions as $edition) {
                $poster = $edition->coverUrl() ?: asset('images/placeholder-video.jpg');

                $items->push([
                    'id' => 'jornal-' . $edition->id,
                    'kind' => 'jornal',
                    'type' => 'Jornal',
                    'title' => $edition->displayTitle(),
                    'category' => trim($edition->formattedDate() . ' • ' . $edition->pages_count . ' págs', ' •'),
                    'poster' => $poster,
                    'url' => route('jornal.show', $edition->slug),
                ]);
            }
        }

        return response()->json(['items' => $items->take(10)->values()]);
    }

    private function buildVideoSearchQuery($user, string $query, string $selectedCategory)
    {
        return Video::published()
            ->visibleForUser($user)
            ->with('category')
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%")
                        ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$query}%"));
                });
            })
            ->when($selectedCategory !== '', function ($q) use ($selectedCategory) {
                $q->whereHas('category', fn ($cat) => $cat->where('slug', $selectedCategory));
            })
            ->orderBy('sort_order')
            ->latest();
    }

    private function buildRadioSearchQuery(string $query)
    {
        return \App\Models\RadioStation::query()
            ->where('is_published', true)
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('name', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%")
                        ->orWhere('slug', 'like', "%{$query}%")
                        ->orWhere('hosts', 'like', "%{$query}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    private function buildPlaylistSearchQuery(string $query)
    {
        return \App\Models\Playlist::query()
            ->where('is_published', true)
            ->withCount('publishedTracks')
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%")
                        ->orWhere('slug', 'like', "%{$query}%")
                        ->orWhereHas('publishedTracks', function ($trackQ) use ($query) {
                            $trackQ->where('title', 'like', "%{$query}%")
                                ->orWhere('artist', 'like', "%{$query}%");
                        });
                });
            })
            ->orderBy('sort_order')
            ->latest();
    }

    private function buildNewspaperSearchQuery(string $query)
    {
        return \App\Models\NewspaperEdition::published()
            ->when($query !== '', function ($q) use ($query) {
                $normalized = mb_strtolower($query, 'UTF-8');
                $ascii = str_replace(
                    ['á', 'à', 'ã', 'â', 'é', 'ê', 'í', 'ó', 'ô', 'õ', 'ú', 'ç'],
                    ['a', 'a', 'a', 'a', 'e', 'e', 'i', 'o', 'o', 'o', 'u', 'c'],
                    $normalized
                );

                // Se a pessoa digitar termos genéricos como "jornal", "o sul" ou "edicao", traz as edições publicadas
                if (mb_strlen($ascii) >= 3 && str_contains('jornal o sul edicao digital impresso', $ascii)) {
                    return;
                }

                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('slug', 'like', "%{$query}%")
                        ->orWhere('edition_date', 'like', "%{$query}%");

                    // dd/mm/aaaa ou dd-mm-aaaa
                    if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $query, $m)) {
                        $sub->orWhereDate('edition_date', "{$m[3]}-{$m[2]}-{$m[1]}")
                            ->orWhere('slug', 'like', "%{$m[1]}-{$m[2]}-{$m[3]}%");
                    } elseif (preg_match('/^(\d{2})[\/\-](\d{2})$/', $query, $m)) {
                        $sub->orWhere('edition_date', 'like', "%-{$m[2]}-{$m[1]}%")
                            ->orWhere('slug', 'like', "%{$m[1]}-{$m[2]}%");
                    } elseif (preg_match('/^(\d{2})[\/\-](\d{4})$/', $query, $m)) {
                        $sub->orWhere('edition_date', 'like', "{$m[2]}-{$m[1]}-%")
                            ->orWhere('slug', 'like', "%{$m[1]}-{$m[2]}%");
                    }
                });
            })
            ->orderByDesc('edition_date')
            ->orderByDesc('id');
    }

    private function hasValidParentalPinAccess(Request $request, Video $video): bool
    {
        $video->loadMissing('category');
        $requiresPin = (bool) ($video->requires_pin || ($video->category && $video->category->requires_pin));

        if (! $requiresPin) {
            return true;
        }

        $user = $request->user();
        if (! $user || empty($user->parental_pin)) {
            return false;
        }

        $verified = (bool) $request->session()->get('parental_pin_verified_user_' . $user->id, false);
        $verifiedAt = (int) $request->session()->get('parental_pin_verified_at', 0);

        // Validade da liberação por PIN: 4 horas na sessão atual
        return $verified && $verifiedAt > 0 && (now()->timestamp - $verifiedAt) <= 14400;
    }

    public function watch(Request $request, Video $video)
    {
        abort_unless($video->isAvailableNow(), 404);

        $user = $request->user();

        if ($user && $user->isMinor() && ! $video->isAllowedForMinors()) {
            return redirect()
                ->route('home')
                ->with('error', 'Este conteúdo não está disponível para perfis menores de 18 anos.');
        }

        $settings = SiteSetting::current();

        if (! $this->hasValidParentalPinAccess($request, $video)) {
            return response()->view('parental-gate', [
                'settings' => $settings,
                'videoTitle' => $video->title,
                'isAuthenticated' => $user !== null,
                'hasUserPin' => $user !== null && filled($user->parental_pin),
            ]);
        }

        if ($user) {
            ActivityLog::record(
                'watched',
                "Assistiu: {$video->title}",
                $video,
                ['slug' => $video->slug]
            );
        }

        $related = Video::published()
            ->visibleForUser($user)
            ->where('category_id', $video->category_id)
            ->where('id', '!=', $video->id)
            ->take(8)
            ->get();

        $activePolls = Poll::activeNow()
            ->forVideo($video->id)
            ->with('options')
            ->latest()
            ->get();

        if ($activePolls->isEmpty()) {
            $activePolls = Poll::activeNow()
                ->forHome()
                ->with('options')
                ->latest()
                ->get();
        }

        $videoLists = [
            'favorite' => false,
            'watch_later' => false,
            'hidden' => false,
        ];
        $resumeSeconds = 0;

        if ($user) {
            $activeTypes = DB::table('user_video_lists')
                ->where('user_id', $user->id)
                ->where('video_id', $video->id)
                ->pluck('type')
                ->all();

            $videoLists = [
                'favorite' => in_array('favorite', $activeTypes, true),
                'watch_later' => in_array('watch_later', $activeTypes, true),
                'hidden' => in_array('hidden', $activeTypes, true),
            ];

            if (! $video->is_live) {
                $savedProgress = VideoProgress::where('user_id', $user->id)
                    ->where('video_id', $video->id)
                    ->first();

                $resumeSeconds = ($savedProgress && ! $savedProgress->completed)
                    ? (int) $savedProgress->current_time
                    : 0;
            }
        }

        $seriesEpisodes = collect();
        $nextEpisode = null;

        if ($video->series_id) {
            $video->load('series');
            $seriesEpisodes = Video::published()
                ->visibleForUser($user)
                ->where('series_id', $video->series_id)
                ->orderBy('season_number')
                ->orderBy('episode_number')
                ->orderBy('sort_order')
                ->get();

            $currentIndex = $seriesEpisodes->search(fn ($ep) => $ep->id === $video->id);
            if ($currentIndex !== false && isset($seriesEpisodes[$currentIndex + 1])) {
                $nextEpisode = $seriesEpisodes[$currentIndex + 1];
            }
        }

        return view('watch', compact('settings', 'video', 'related', 'activePolls', 'videoLists', 'resumeSeconds', 'seriesEpisodes', 'nextEpisode'));
    }

    public function embed(Request $request, Video $video)
    {
        abort_unless($video->isAvailableNow(), 404);

        $user = $request->user();
        if ($user && $user->isMinor() && ! $video->isAllowedForMinors()) {
            abort(403, 'Conteúdo não disponível para menores de 18 anos.');
        }

        if (! $this->hasValidParentalPinAccess($request, $video)) {
            abort(403, 'Este conteúdo está protegido por PIN do controle parental.');
        }

        $settings = SiteSetting::current();

        return response()
            ->view('embed', compact('video', 'settings'))
            ->withoutHeader('X-Frame-Options')
            ->header('Content-Security-Policy', 'frame-ancestors *');
    }

    public function vmap(Request $request, Video $video)
    {
        abort_unless($video->isAvailableNow(), 404);

        $settings = SiteSetting::current();
        $vastAdUnit = trim($settings->gam_vast_ad_unit ?: '/269222276/fluxo');
        $watchUrl = route('watch', $video->slug);

        $custParams = array_filter([
            'FORMATOS' => $video->ad_format ?: 'VIDEO 1',
            'VIDEO' => $video->slug,
            'categorias' => $video->category?->slug,
        ]);

        $isMinor = (bool) $request->user()?->isMinor();
        $isKids = (bool) $video->is_kids;
        $rawConsent = $request->cookie('flx_consent') ?? ($_COOKIE['flx_consent'] ?? null);
        $consent = is_string($rawConsent) ? json_decode(urldecode($rawConsent), true) : null;
        $adsPersonalized = ! $isMinor && ! $isKids && is_array($consent) && (($consent['ads'] ?? false) === true);

        $tfcd = ($isMinor || $isKids) ? 1 : 0;
        $npa = $adsPersonalized ? 0 : 1;

        $buildVastUrl = function (string $correlatorSuffix) use ($vastAdUnit, $watchUrl, $custParams, $tfcd, $npa): string {
            return 'https://pubads.g.doubleclick.net/gampad/ads'
                . '?iu=' . rawurlencode($vastAdUnit)
                . '&description_url=' . rawurlencode($watchUrl)
                . '&url=' . rawurlencode($watchUrl)
                . '&tfcd=' . $tfcd . '&npa=' . $npa . '&sz=640x480'
                . '&cust_params=' . rawurlencode(http_build_query($custParams))
                . '&gdfp_req=1&unviewed_position_start=1&output=vast&env=vp&impl=s&nofb=1'
                . '&correlator=' . time() . $correlatorSuffix;
        };

        $breaks = [
            ['offset' => 'start', 'id' => 'preroll', 'url' => $buildVastUrl('0')],
        ];

        $times = array_filter(array_map('trim', explode(',', (string) $video->midroll_times)));
        foreach (array_values($times) as $i => $time) {
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
                $breaks[] = [
                    'offset' => $time,
                    'id' => 'midroll-' . ($i + 1),
                    'url' => $buildVastUrl((string) ($i + 1)),
                ];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<vmap:VMAP xmlns:vmap="http://www.iab.net/videosuite/vmap" version="1.0">' . "\n";

        foreach ($breaks as $b) {
            $xml .= '  <vmap:AdBreak timeOffset="' . e($b['offset']) . '" breakType="linear" breakId="' . e($b['id']) . '">' . "\n";
            $xml .= '    <vmap:AdSource id="' . e($b['id']) . '-source" allowMultipleAds="false" followRedirects="true">' . "\n";
            $xml .= '      <vmap:AdTagURI templateType="vast3"><![CDATA[' . $b['url'] . ']]></vmap:AdTagURI>' . "\n";
            $xml .= '    </vmap:AdSource>' . "\n";
            $xml .= '  </vmap:AdBreak>' . "\n";
        }

        $xml .= '</vmap:VMAP>';

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Vary', 'Cookie')
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS');
    }

    public function sitemap()
    {
        $videos = Video::published()
            ->latest('updated_at')
            ->get(['slug', 'updated_at']);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $staticUrls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('search'), 'priority' => '0.8', 'changefreq' => 'daily'],
        ];

        foreach ($staticUrls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e($u['loc']) . "</loc>\n";
            $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($videos as $video) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('watch', $video->slug)) . "</loc>\n";
            $xml .= '    <lastmod>' . $video->updated_at->toAtomString() . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.9</priority>\n";
            $xml .= "  </url>\n";
        }

        $seriesList = Series::where('is_published', true)
            ->latest('updated_at')
            ->get(['slug', 'updated_at']);

        foreach ($seriesList as $serie) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('series.show', $serie->slug)) . "</loc>\n";
            $xml .= '    <lastmod>' . $serie->updated_at->toAtomString() . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function series(Request $request, Series $series)
    {
        abort_unless($series->is_published, 404);

        $user = $request->user();
        $settings = SiteSetting::current();

        $episodes = Video::published()
            ->visibleForUser($user)
            ->where('series_id', $series->id)
            ->orderBy('season_number')
            ->orderBy('episode_number')
            ->orderBy('sort_order')
            ->get();

        $seasons = $episodes->groupBy(fn ($ep) => $ep->season_number ?: 1);
        $firstEpisode = $episodes->first();

        return view('series.show', compact('settings', 'series', 'episodes', 'seasons', 'firstEpisode'));
    }

    public function myList(Request $request)
    {
        $user = $request->user();
        $settings = SiteSetting::current();

        $favorites = Video::published()
            ->visibleForUser($user)
            ->whereExists(function ($q) use ($user) {
                $q->selectRaw(1)
                    ->from('user_video_lists')
                    ->whereColumn('user_video_lists.video_id', 'videos.id')
                    ->where('user_video_lists.user_id', $user->id)
                    ->where('user_video_lists.type', 'favorite');
            })
            ->latest()
            ->get();

        $watchLater = Video::published()
            ->visibleForUser($user)
            ->whereExists(function ($q) use ($user) {
                $q->selectRaw(1)
                    ->from('user_video_lists')
                    ->whereColumn('user_video_lists.video_id', 'videos.id')
                    ->where('user_video_lists.user_id', $user->id)
                    ->where('user_video_lists.type', 'watch_later');
            })
            ->latest()
            ->get();

        return view('my-list', compact('settings', 'favorites', 'watchLater'));
    }
}