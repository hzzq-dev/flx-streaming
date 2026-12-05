<?php

namespace App\Http\Controllers;

use App\Models\NewspaperEdition;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NewspaperController
{
    public function index(Request $request): View
    {
        $latestEdition = NewspaperEdition::published()
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->first();

        if (! $latestEdition) {
            return view('jornal', [
                'settings' => SiteSetting::current(),
                'edition' => null,
                'latestEdition' => null,
                'isTodayEdition' => true,
                'pages' => [],
                'archiveEditions' => collect(),
                'availableMonths' => collect(),
                'selectedMonth' => '',
                'search' => '',
                'initialPage' => max(1, $request->integer('pagina', 1)),
            ]);
        }

        return $this->renderEdition($request, $latestEdition, $latestEdition);
    }

    public function show(Request $request, NewspaperEdition $edition): View
    {
        $isAdmin = (bool) auth()->user()?->is_admin;

        abort_unless(
            ($edition->status === 'published' && $edition->pages_count > 0) || $isAdmin,
            404
        );

        $latestEdition = NewspaperEdition::published()
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->first();

        return $this->renderEdition($request, $edition, $latestEdition);
    }

    public function ping(Request $request, NewspaperEdition $edition): JsonResponse
    {
        $isAdmin = (bool) auth()->user()?->is_admin;

        abort_unless(
            ($edition->status === 'published' && $edition->pages_count > 0) || $isAdmin,
            404
        );

        $seconds = (int) $request->input('seconds', 0);
        if ($seconds < 1) {
            return response()->json(['ok' => true, 'added' => 0]);
        }

        // Trava por segurança contra payloads abusivos (máx. 60s por ping)
        $seconds = min($seconds, 60);

        $userId = auth()->id();
        if ($userId) {
            $readerKey = 'u:' . $userId;
        } else {
            $rawKey = trim((string) $request->input('reader_key', ''));
            if (preg_match('/^[a-zA-Z0-9_-]{8,48}$/', $rawKey)) {
                $readerKey = 'g:' . $rawKey;
            } else {
                $readerKey = 's:' . substr(hash('sha256', (string) $request->session()->getId()), 0, 32);
            }
        }

        $today = now()->toDateString();

        $edition->increment('read_seconds', $seconds);

        try {
            DB::statement(
                'INSERT INTO newspaper_daily_stats (newspaper_edition_id, date, views_count, read_seconds, created_at, updated_at)
                 VALUES (?, ?, 0, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE read_seconds = read_seconds + ?, updated_at = NOW()',
                [$edition->id, $today, $seconds, $seconds]
            );

            DB::statement(
                'INSERT INTO newspaper_reader_daily_stats (reader_key, date, read_seconds, created_at, updated_at)
                 VALUES (?, ?, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE read_seconds = read_seconds + ?, updated_at = NOW()',
                [$readerKey, $today, $seconds, $seconds]
            );
        } catch (\Throwable) {
            // Mantém resposta estável caso alguma tabela auxiliar não exista
        }

        return response()->json(['ok' => true, 'added' => $seconds]);
    }

    private function renderEdition(Request $request, NewspaperEdition $edition, ?NewspaperEdition $latestEdition): View
    {
        $sessionKey = 'jornal_viewed_' . $edition->id;
        if (! $request->session()->has($sessionKey)) {
            $edition->increment('views_count');
            try {
                DB::statement(
                    'INSERT INTO newspaper_daily_stats (newspaper_edition_id, date, views_count, created_at, updated_at)
                     VALUES (?, ?, 1, NOW(), NOW())
                     ON DUPLICATE KEY UPDATE views_count = views_count + 1, updated_at = NOW()',
                    [$edition->id, now()->toDateString()]
                );
            } catch (\Throwable) {
                // Mantém a exibição do jornal mesmo se a tabela diária ainda não existir
            }
            $request->session()->put($sessionKey, true);
        }

        $selectedMonth = trim((string) $request->query('mes', ''));
        $search = trim((string) $request->query('q', ''));

        $archiveQuery = NewspaperEdition::published()
            ->where('id', '!=', $edition->id)
            ->orderByDesc('edition_date')
            ->orderByDesc('id');

        if (preg_match('/^(\d{4})-(\d{2})$/', $selectedMonth, $m)) {
            $archiveQuery
                ->whereYear('edition_date', (int) $m[1])
                ->whereMonth('edition_date', (int) $m[2]);
        } else {
            $selectedMonth = '';
        }

        if ($search !== '') {
            $archiveQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhereRaw("DATE_FORMAT(edition_date, '%d/%m/%Y') LIKE ?", ['%' . $search . '%']);
            });
        }

        $archiveEditions = $archiveQuery->paginate(12)->withQueryString();

        $availableMonths = NewspaperEdition::published()
            ->select(DB::raw("DATE_FORMAT(edition_date, '%Y-%m') as ym"))
            ->distinct()
            ->orderByDesc('ym')
            ->pluck('ym');

        $isTodayEdition = $latestEdition !== null && $latestEdition->id === $edition->id;

        return view('jornal', [
            'settings' => SiteSetting::current(),
            'edition' => $edition,
            'latestEdition' => $latestEdition,
            'isTodayEdition' => $isTodayEdition,
            'pages' => $edition->pageUrls(),
            'archiveEditions' => $archiveEditions,
            'availableMonths' => $availableMonths,
            'selectedMonth' => $selectedMonth,
            'search' => $search,
            'initialPage' => max(1, $request->integer('pagina', 1)),
        ]);
    }
}
