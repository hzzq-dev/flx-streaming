<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PollController
{
    public function vote(Request $request, Poll $poll): JsonResponse
    {
        $validated = $request->validate([
            'option_id' => ['required', 'integer'],
        ]);

        $now = now();
        $isOpen = $poll->is_active
            && (! $poll->starts_at || $poll->starts_at->lte($now))
            && (! $poll->ends_at || $poll->ends_at->gte($now));

        if (! $isOpen) {
            return response()->json([
                'message' => 'Esta enquete não está aberta para votação.',
            ], 422);
        }

        /** @var PollOption|null $option */
        $option = PollOption::where('poll_id', $poll->id)
            ->where('id', (int) $validated['option_id'])
            ->first();

        if (! $option) {
            return response()->json([
                'message' => 'Opção inválida para esta enquete.',
            ], 422);
        }

        $userId = $request->user()?->id;
        $cookieVisitorId = null;

        if ($userId) {
            $visitorId = null;
        } else {
            $existingCookie = trim((string) $request->cookie('flx_poll_vid', ''));
            if ($existingCookie !== '' && preg_match('/^[a-f0-9\-]{36}$/i', $existingCookie)) {
                $cookieVisitorId = $existingCookie;
            } else {
                $cookieVisitorId = (string) Str::uuid();
            }

            $visitorId = 'ck_' . substr(sha1($cookieVisitorId), 0, 32);

            // Trava adicional por IP + enquete para impedir votos em massa limpando cookies
            $ipKey = 'poll_ip_vote:' . $poll->id . ':' . sha1((string) $request->ip());
            if (Cache::has($ipKey)) {
                $poll->load('options');

                return response()->json([
                    'message' => 'Já recebemos um voto recente desta rede para esta enquete.',
                    'already_voted' => true,
                    'results' => $poll->resultsPayload((int) Cache::get($ipKey)),
                ], 200);
            }
        }

        $existingOptionId = $poll->userVotedOptionId($userId, $visitorId);
        if ($existingOptionId !== null) {
            $poll->load('options');

            return response()->json([
                'message' => 'Você já registrou seu voto nesta enquete.',
                'already_voted' => true,
                'results' => $poll->resultsPayload($existingOptionId),
            ], 200);
        }

        try {
            DB::transaction(function () use ($poll, $option, $userId, $visitorId) {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $option->id,
                    'user_id' => $userId,
                    'visitor_id' => $visitorId,
                ]);

                PollOption::where('id', $option->id)->increment('votes_count');
            });
        } catch (QueryException $e) {
            $poll->load('options');
            $votedId = $poll->userVotedOptionId($userId, $visitorId);

            if ($votedId !== null) {
                return response()->json([
                    'message' => 'Você já registrou seu voto nesta enquete.',
                    'already_voted' => true,
                    'results' => $poll->resultsPayload($votedId),
                ], 200);
            }

            report($e);

            return response()->json([
                'message' => 'Não foi possível gravar o voto no banco de dados.',
            ], 500);
        }

        if (! $userId) {
            Cache::put(
                'poll_ip_vote:' . $poll->id . ':' . sha1((string) $request->ip()),
                (int) $option->id,
                now()->addHours(12)
            );
        }

        $poll->load('options');

        $response = response()->json([
            'message' => 'Voto computado com sucesso!',
            'already_voted' => false,
            'results' => $poll->resultsPayload((int) $option->id),
        ], 200);

        if ($cookieVisitorId !== null) {
            $response->cookie('flx_poll_vid', $cookieVisitorId, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax');
        }

        return $response;
    }
}
