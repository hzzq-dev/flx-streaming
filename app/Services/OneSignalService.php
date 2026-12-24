<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;

class OneSignalService
{
    public static function sendToAll(string $title, string $body, ?string $url = null): array
    {
        return self::send($title, $body, $url, null);
    }

    /**
     * @param  array<int, int|string>  $externalIds
     */
    public static function sendToUsers(array $externalIds, string $title, string $body, ?string $url = null): array
    {
        return self::send($title, $body, $url, $externalIds);
    }

    /**
     * @param  array<int, int|string>|null  $externalIds
     */
    public static function send(string $title, string $body, ?string $url = null, ?array $externalIds = null): array
    {
        $settings = SiteSetting::current();

        if (! $settings->onesignal_enabled || blank($settings->onesignal_app_id) || blank($settings->onesignal_rest_api_key)) {
            return ['ok' => false, 'message' => 'OneSignal não configurado ou desativado.'];
        }

        $rawKey = trim((string) $settings->onesignal_rest_api_key);
        $cleanKey = preg_replace('/^(Key|Basic)\s+/i', '', $rawKey);
        $authScheme = str_starts_with($cleanKey, 'os_v2_') ? 'Key' : 'Basic';

        $basePayload = [
            'app_id' => trim((string) $settings->onesignal_app_id),
            'headings' => ['pt' => $title, 'en' => $title],
            'contents' => ['pt' => $body, 'en' => $body],
        ];

        if (filled($url)) {
            $basePayload['url'] = $url;
        }

        if ($externalIds === null) {
            $payload = array_merge($basePayload, [
                'included_segments' => ['Total Subscriptions'],
            ]);

            return self::postPayload($authScheme, $cleanKey, $payload);
        }

        $ids = array_values(array_unique(array_filter(
            array_map(static fn ($id): string => trim((string) $id), $externalIds),
            static fn (string $id): bool => $id !== ''
        )));

        if ($ids === []) {
            return ['ok' => false, 'message' => 'Nenhum usuário elegível para o público selecionado.'];
        }

        $sentIds = [];
        $errors = [];
        $noSubscribedRecipients = 0;

        foreach (array_chunk($ids, 2000) as $batch) {
            $payload = array_merge($basePayload, [
                'target_channel' => 'push',
                'include_aliases' => [
                    'external_id' => $batch,
                ],
            ]);

            $result = self::postPayload($authScheme, $cleanKey, $payload, true);

            if (! $result['ok']) {
                $errors[] = $result['message'];
                continue;
            }

            if (! empty($result['id'])) {
                $sentIds[] = $result['id'];
            } else {
                $noSubscribedRecipients++;
            }
        }

        if ($sentIds !== []) {
            $suffix = $errors !== [] ? ' (com avisos em parte dos lotes)' : '';
            return [
                'ok' => true,
                'message' => 'Enviado para ' . count($ids) . ' usuário(s) do público (ID: ' . implode(', ', $sentIds) . ')' . $suffix,
            ];
        }

        if ($errors !== []) {
            return ['ok' => false, 'message' => implode(' | ', array_slice($errors, 0, 2))];
        }

        if ($noSubscribedRecipients > 0) {
            return [
                'ok' => false,
                'message' => 'Nenhum dispositivo inscrito vinculado aos ' . count($ids) . ' usuário(s) deste público.',
            ];
        }

        return ['ok' => false, 'message' => 'Nenhum envio realizado pelo OneSignal.'];
    }

    private static function postPayload(string $authScheme, string $cleanKey, array $payload, bool $targeted = false): array
    {
        $response = Http::timeout(15)
            ->withHeaders([
                'Authorization' => $authScheme . ' ' . $cleanKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->post('https://api.onesignal.com/notifications', $payload);

        if ($response->successful()) {
            $data = $response->json() ?: [];
            $id = trim((string) ($data['id'] ?? ''));

            if ($targeted && $id === '') {
                return [
                    'ok' => true,
                    'id' => '',
                    'message' => 'Nenhum dispositivo inscrito vinculado a este público.',
                ];
            }

            return [
                'ok' => true,
                'id' => $id,
                'message' => 'Enviado (ID: ' . ($id !== '' ? $id : 'ok') . ')',
            ];
        }

        return [
            'ok' => false,
            'id' => '',
            'message' => 'Erro HTTP ' . $response->status() . ': ' . mb_substr($response->body(), 0, 180),
        ];
    }
}