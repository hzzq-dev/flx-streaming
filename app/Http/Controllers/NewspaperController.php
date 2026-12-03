<?php

namespace App\Http\Controllers;

use App\Models\NewspaperEdition;
use App\Models\SiteSetting;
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

    private function renderEdition(Request $request, NewspaperEdition $edition, ?NewspaperEdition $latestEdition): View
    {
        $sessionKey = 'jornal_viewed_' . $edition->id;
        if (! $request->session()->has($sessionKey)) {
            $edition->increment('views_count');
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
