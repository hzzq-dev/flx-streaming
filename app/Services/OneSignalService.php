<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;

class OneSignalService
{
    public static function sendToAll(string $title, string $body, ?string $url = null): array
    {
        $settings = SiteSetting::current();

        if (! $settings->onesignal_enabled || blank($settings->onesignal_app_id) || blank($settings->onesignal_rest_api_key)) {
            return ['ok' => false, 'message' => 'OneSignal não configurado ou desativado.'];
        }

        $rawKey = trim((string) $settings->onesignal_rest_api_key);
        $cleanKey = preg_replace('/^(Key|Basic)\s+/i', '', $rawKey);
        $authScheme = str_starts_with($cleanKey, 'os_v2_') ? 'Key' : 'Basic';

        $payload = [
            'app_id' => trim((string) $settings->onesignal_app_id),
            'included_segments' => ['Total Subscriptions'],
            'headings' => ['pt' => $title, 'en' => $title],
            'contents' => ['pt' => $body, 'en' => $body],
        ];

        if (filled($url)) {
            $payload['url'] = $url;
        }

        $response = Http::timeout(15)
            ->withHeaders([
                'Authorization' => $authScheme . ' ' . $cleanKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->post('https://api.onesignal.com/notifications', $payload);

        if ($response->successful()) {
            $data = $response->json();
            return [
                'ok' => true,
                'message' => 'Enviado (ID: ' . ($data['id'] ?? 'ok') . ')',
            ];
        }

        return [
            'ok' => false,
            'message' => 'Erro HTTP ' . $response->status() . ': ' . mb_substr($response->body(), 0, 180),
        ];
    }
}
