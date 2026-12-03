<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LookerExportController
{
    private function authorizeRequest(Request $request): void
    {
        $settings = SiteSetting::current();
        $expected = (string) ($settings->looker_api_token ?? '');
        $provided = trim((string) ($request->query('token') ?? $request->bearerToken() ?? ''));

        abort_if(
            ! $settings->looker_enabled || $expected === '' || $provided === '' || ! hash_equals($expected, $provided),
            403,
            'Integração desativada ou token inválido.'
        );
    }

    private function sanitizeCsvRow(array $row): array
    {
        return array_map(static function ($value) {
            if ($value === null || is_int($value) || is_float($value)) {
                return $value;
            }

            $str = (string) $value;
            if ($str !== '' && preg_match('/^[\t\r]|^\s*[=+\-@]/', $str)) {
                return "'" . $str;
            }

            return $str;
        }, $row);
    }

    public function videos(Request $request): StreamedResponse
    {
        $this->authorizeRequest($request);

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, $this->sanitizeCsvRow([
                'video_id',
                'titulo',
                'categoria',
                'classificacao',
                'infantil',
                'publicado',
                'visualizacoes',
                'segundos_assistidos',
                'horas_assistidas',
                'data_criacao',
            ]));

            Video::with('category')
                ->orderBy('id')
                ->chunk(500, function ($videos) use ($out) {
                    foreach ($videos as $video) {
                        $seconds = (int) ($video->watch_seconds ?? 0);

                        fputcsv($out, $this->sanitizeCsvRow([
                            $video->id,
                            $video->title,
                            $video->category?->name ?? 'Sem categoria',
                            $video->age_rating ?: 'L',
                            $video->is_kids ? 'Sim' : 'Não',
                            $video->is_published ? 'Sim' : 'Não',
                            (int) ($video->views_count ?? 0),
                            $seconds,
                            round($seconds / 3600, 4),
                            $video->created_at?->format('Y-m-d') ?? '',
                        ]));
                    }
                });

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function subscribers(Request $request): StreamedResponse
    {
        $this->authorizeRequest($request);

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            // Dados estritamente anonimizados para BI (LGPD)
            fputcsv($out, $this->sanitizeCsvRow([
                'faixa_etaria',
                'menor_de_18',
                'pais',
                'estado',
                'data_cadastro',
            ]));

            User::where('is_admin', false)
                ->orderBy('id')
                ->chunk(500, function ($users) use ($out) {
                    foreach ($users as $user) {
                        $age = $user->birth_date?->age;

                        $ageBracket = match (true) {
                            $age === null => 'Não informada',
                            $age < 18 => 'Menor de 18',
                            $age <= 24 => '18 a 24',
                            $age <= 34 => '25 a 34',
                            $age <= 44 => '35 a 44',
                            $age <= 54 => '45 a 54',
                            default => '55+',
                        };

                        fputcsv($out, $this->sanitizeCsvRow([
                            $ageBracket,
                            $user->isMinor() ? 'Sim' : 'Não',
                            $user->country ?: 'Não informado',
                            $user->state ?: 'Exterior / N/A',
                            $user->created_at?->format('Y-m-d') ?? '',
                        ]));
                    }
                });

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function polls(Request $request): StreamedResponse
    {
        $this->authorizeRequest($request);

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, $this->sanitizeCsvRow([
                'enquete_id',
                'pergunta',
                'contexto',
                'ativa',
                'inicio',
                'encerramento',
                'opcao_id',
                'opcao',
                'ordem',
                'votos',
                'total_votos_enquete',
                'percentual',
            ]));

            Poll::with(['video:id,title', 'options'])
                ->orderBy('id')
                ->chunk(200, function ($polls) use ($out) {
                    foreach ($polls as $poll) {
                        $options = $poll->options ?? collect();
                        $totalVotes = (int) $options->sum('votes_count');
                        $contextLabel = $poll->video ? ('Vídeo: ' . $poll->video->title) : 'Home (Geral)';
                        $isActive = $poll->is_active ? 'Sim' : 'Não';
                        $startsAt = $poll->starts_at?->format('Y-m-d H:i:s') ?? '';
                        $endsAt = $poll->ends_at?->format('Y-m-d H:i:s') ?? '';

                        foreach ($options as $opt) {
                            $votes = (int) ($opt->votes_count ?? 0);
                            $percent = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 2) : 0;

                            fputcsv($out, $this->sanitizeCsvRow([
                                $poll->id,
                                $poll->title,
                                $contextLabel,
                                $isActive,
                                $startsAt,
                                $endsAt,
                                $opt->id,
                                $opt->label,
                                (int) ($opt->sort_order ?? 0),
                                $votes,
                                $totalVotes,
                                $percent,
                            ]));
                        }
                    }
                });

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
