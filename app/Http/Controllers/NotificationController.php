<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController
{
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->first();

        if ($notification) {
            if (is_null($notification->read_at)) {
                $notification->markAsRead();
            }

            $url = trim((string) ($notification->data['url'] ?? ''));
            if ($url !== '') {
                // Aceita caminho relativo interno (/...) sem protocol-relative (//)
                if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
                    return redirect()->to($url);
                }

                // Aceita apenas URLs absolutas com esquema http ou https
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                if (in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL)) {
                    return redirect()->away($url);
                }
            }
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function clearAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return back();
    }
}
