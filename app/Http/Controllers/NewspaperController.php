<?php

namespace App\Http\Controllers;

use App\Models\NewspaperEdition;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;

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
        $now = now();

        $edition->increment('read_seconds', $seconds);

        try {
            DB::table('newspaper_daily_stats')->upsert(
                [[
                    'newspaper_edition_id' => $edition->id,
                    'date' => $today,
                    'views_count' => 0,
                    'read_seconds' => $seconds,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['newspaper_edition_id', 'date'],
                [
                    'read_seconds' => DB::raw('read_seconds + ' . (int) $seconds),
                    'updated_at' => $now,
                ]
            );

            DB::table('newspaper_reader_daily_stats')->upsert(
                [[
                    'reader_key' => $readerKey,
                    'date' => $today,
                    'read_seconds' => $seconds,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['reader_key', 'date'],
                [
                    'read_seconds' => DB::raw('read_seconds + ' . (int) $seconds),
                    'updated_at' => $now,
                ]
            );
        } catch (\Throwable) {
            // Mantém resposta estável caso alguma tabela auxiliar não exista
        }

        return response()->json(['ok' => true, 'added' => $seconds]);
    }

    public function page(Request $request, NewspaperEdition $edition, string $type, string $page): BinaryFileResponse
    {
        abort_unless(in_array($type, ['pages', 'thumbs'], true), 404);
        abort_unless(preg_match('/^\d{3,4}$/', $page) === 1, 404);

        $isAdmin = (bool) auth()->user()?->is_admin;
        $isPublished = $edition->status === 'published' && $edition->pages_count > 0;

        abort_unless($isPublished || $isAdmin, 404);

        $baseDir = trim((string) $edition->pages_dir, '/');
        abort_if($baseDir === '' || str_contains($baseDir, '..'), 404);

        $relPath = "{$baseDir}/{$type}/{$page}.webp";
        $disk = Storage::disk('local');
        abort_unless($disk->exists($relPath), 404);

        $absPath = $disk->path($relPath);
        $response = response()->file($absPath, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        if ($isPublished) {
            $mtime = @filemtime($absPath) ?: 0;
            $size = @filesize($absPath) ?: 0;
            $response->setEtag(md5($relPath . '|' . $mtime . '|' . $size));
            $response->setPublic()->setMaxAge(86400);
            $response->isNotModified($request);
        } else {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');
        }

        return $response;
    }

    public function downloadPdf(Request $request, NewspaperEdition $edition): BinaryFileResponse
    {
        $isAdmin = (bool) auth()->user()?->is_admin;

        abort_unless(
            ($edition->status === 'published' && $edition->pages_count > 0) || $isAdmin,
            404
        );

        abort_unless($edition->allow_download && filled($edition->pdf_path), 403);

        $sourcePath = Storage::disk('local')->path((string) $edition->pdf_path);
        abort_unless(is_file($sourcePath), 404);

        $rawPages = trim((string) $request->query('pages', 'all'));
        $baseName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) ($edition->slug ?: 'jornal-o-sul')) ?: 'jornal-o-sul';

        if ($rawPages === '' || strtolower($rawPages) === 'all') {
            return response()->download($sourcePath, "{$baseName}.pdf", [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $maxPages = max(1, (int) $edition->pages_count);
        $pageList = $this->parsePageSelection($rawPages, $maxPages);
        abort_if($pageList === [], 422, 'Seleção de páginas inválida.');

        // Se o usuário selecionou exatamente todas as páginas em ordem, entrega o original direto
        if (count($pageList) === $maxPages && $pageList === range(1, $maxPages)) {
            return response()->download($sourcePath, "{$baseName}.pdf", [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $gsBin = is_executable('/usr/bin/gs') ? '/usr/bin/gs' : 'gs';
        $tmpDir = storage_path('app/tmp-pdf');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }

        $tmpOut = $tmpDir . '/jornal-' . $edition->id . '-' . bin2hex(random_bytes(8)) . '.pdf';
        $gsPageList = implode(',', $pageList);

        $process = new Process([
            $gsBin,
            '-sDEVICE=pdfwrite',
            '-dNOPAUSE',
            '-dBATCH',
            '-dSAFER',
            '-dQUIET',
            '-sPageList=' . $gsPageList,
            '-sOutputFile=' . $tmpOut,
            $sourcePath,
        ]);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($tmpOut) || filesize($tmpOut) < 100) {
            @unlink($tmpOut);
            abort(500, 'Não foi possível gerar o PDF das páginas selecionadas.');
        }

        $suffix = count($pageList) === 1
            ? 'pag-' . $pageList[0]
            : 'pags-' . $pageList[0] . '-a-' . end($pageList);

        return response()
            ->download($tmpOut, "{$baseName}-{$suffix}.pdf", [
                'Content-Type' => 'application/pdf',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Converte strings como "1,2", "3-6" ou "1,4-6,10" em lista ordenada e validada de páginas.
     *
     * @return array<int, int>
     */
    private function parsePageSelection(string $input, int $maxPages): array
    {
        $clean = preg_replace('/\s+/', '', $input) ?? '';
        if ($clean === '' || ! preg_match('/^[0-9,\-]+$/', $clean)) {
            return [];
        }

        $pages = [];
        foreach (explode(',', $clean) as $part) {
            if ($part === '') {
                continue;
            }
            if (str_contains($part, '-')) {
                $bounds = explode('-', $part);
                if (count($bounds) !== 2 || $bounds[0] === '' || $bounds[1] === '') {
                    return [];
                }
                $start = (int) $bounds[0];
                $end = (int) $bounds[1];
                if ($start < 1 || $end < 1 || $start > $maxPages || $end > $maxPages) {
                    return [];
                }
                if ($start > $end) {
                    [$start, $end] = [$end, $start];
                }
                for ($i = $start; $i <= $end; $i++) {
                    $pages[$i] = $i;
                    if (count($pages) > 150) {
                        break 2;
                    }
                }
            } else {
                $num = (int) $part;
                if ($num < 1 || $num > $maxPages) {
                    return [];
                }
                $pages[$num] = $num;
            }
        }

        return array_values($pages);
    }

    private function renderEdition(Request $request, NewspaperEdition $edition, ?NewspaperEdition $latestEdition): View
    {
        $sessionKey = 'jornal_viewed_' . $edition->id;
        if (! $request->session()->has($sessionKey)) {
            $edition->increment('views_count');
            try {
                $now = now();
                DB::table('newspaper_daily_stats')->upsert(
                    [[
                        'newspaper_edition_id' => $edition->id,
                        'date' => $now->toDateString(),
                        'views_count' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]],
                    ['newspaper_edition_id', 'date'],
                    [
                        'views_count' => DB::raw('views_count + 1'),
                        'updated_at' => $now,
                    ]
                );
            } catch (\Throwable) {
                // Mantém a exibição do jornal mesmo se a tabela diária ainda não existir
            }
            $request->session()->put($sessionKey, true);
        }

        $selectedMonth = trim((string) $request->query('mes', ''));
        $search = trim((string) $request->query('q', ''));
        $isSqlite = DB::getDriverName() === 'sqlite';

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
            $dateExpr = $isSqlite
                ? "strftime('%d/%m/%Y', edition_date) LIKE ?"
                : "DATE_FORMAT(edition_date, '%d/%m/%Y') LIKE ?";

            $archiveQuery->where(function ($q) use ($search, $dateExpr): void {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhereRaw($dateExpr, ['%' . $search . '%']);
            });
        }

        $archiveEditions = $archiveQuery->paginate(12)->withQueryString();

        $ymExpr = $isSqlite
            ? "strftime('%Y-%m', edition_date) as ym"
            : "DATE_FORMAT(edition_date, '%Y-%m') as ym";

        $availableMonths = NewspaperEdition::published()
            ->select(DB::raw($ymExpr))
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
