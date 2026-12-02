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
                ->get();

            $promoBanners = HeroBanner::where('is_active', true)
                ->orderBy('sort_order')
                ->latest()
                ->get()
                ->map(function (HeroBanner $banner) use ($user) {
                    $banner->setRelation('resolvedVideos', $banner->resolveVideos($user));
                    $banner->setRelation('resolvedRadios', $banner->resolveRadios());

                    return $banner;
                });

            $featuredVideos = Video::published()
                ->where('is_featured', true)
                ->visibleForUser($user)
                ->with('category')
                ->orderBy('sort_order')
                ->latest()
                ->take(3)
                ->get();

            if ($featuredVideos->isEmpty()) {
                $fallback = Video::published()
                    ->visibleForUser($user)
                    ->with('category')
                    ->latest()
                    ->first();

                if ($fallback) {
                    $featuredVideos = collect([$fallback]);
                }
            }

            $categories = Category::where('is_active', true)
                ->with(['videos' => fn ($query) => $query
                    ->where('is_published', true)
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
            ->whereIn('type', ['polls', 'category_rail', 'live_radios'])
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
                    ->where('is_published', true)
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

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $videos = Video::published()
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
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('search', compact('settings', 'videos', 'categories', 'query', 'selectedCategory'));
    }

    public function autocomplete(Request $request)
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('categoria', ''));

        if (mb_strlen($query) < 1) {
            return response()->json(['items' => []]);
        }

        $videos = Video::published()
            ->visibleForUser($user)
            ->with('category')
            ->where(function ($sub) use ($query) {
                $sub->where('title', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$query}%"));
            })
            ->when($selectedCategory !== '', function ($q) use ($selectedCategory) {
                $q->whereHas('category', fn ($cat) => $cat->where('slug', $selectedCategory));
            })
            ->orderBy('sort_order')
            ->latest()
            ->limit(8)
            ->get();

        $items = $videos->map(function (Video $video) {
            $poster = $video->poster_src
                ?: ($video->backdrop_src ?: asset('images/placeholder-video.jpg'));

            return [
                'id' => $video->id,
                'title' => $video->title,
                'category' => $video->category?->name ?? 'Sem categoria',
                'poster' => $poster,
                'url' => route('watch', $video),
            ];
        })->values();

        return response()->json(['items' => $items]);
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

        if ($user) {
            ActivityLog::record(
                'watched',
                "Assistiu: {$video->title}",
                $video,
                ['slug' => $video->slug]
            );
        }

        $settings = SiteSetting::current();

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

        $buildVastUrl = function (string $correlatorSuffix) use ($vastAdUnit, $watchUrl, $custParams): string {
            return 'https://pubads.g.doubleclick.net/gampad/ads'
                . '?iu=' . rawurlencode($vastAdUnit)
                . '&description_url=' . rawurlencode($watchUrl)
                . '&url=' . rawurlencode($watchUrl)
                . '&tfcd=0&npa=0&sz=640x480'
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