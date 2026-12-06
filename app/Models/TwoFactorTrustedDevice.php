<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class TwoFactorTrustedDevice extends Model
{
    public const COOKIE_NAME = 'flx_2fa_trusted';

    public const TRUST_DAYS = 30;

    protected $fillable = [
        'user_id',
        'token_hash',
        'device_name',
        'ip_address',
        'user_agent',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function findValidForRequest(Request $request, User $user): ?self
    {
        $plainToken = (string) $request->cookie(self::COOKIE_NAME, '');
        if ($plainToken === '' || strlen($plainToken) < 32) {
            return null;
        }

        try {
            return self::query()
                ->where('user_id', $user->id)
                ->where('token_hash', self::hashToken($plainToken))
                ->where('expires_at', '>', now())
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function hasValidTrust(Request $request, User $user): bool
    {
        $device = self::findValidForRequest($request, $user);
        if (! $device) {
            return false;
        }

        try {
            $device->forceFill([
                'last_used_at' => now(),
                'ip_address' => $request->ip(),
            ])->save();
        } catch (\Throwable) {
            // Não impede o login caso a atualização de metadados falhe
        }

        return true;
    }

    public static function rememberDevice(Request $request, User $user): self
    {
        // Limpa registros expirados do usuário
        self::query()
            ->where('user_id', $user->id)
            ->where('expires_at', '<=', now())
            ->delete();

        // Se este navegador já tinha um registro antigo para este usuário, substitui
        $existing = self::findValidForRequest($request, $user);
        if ($existing) {
            $existing->delete();
        }

        $plainToken = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays(self::TRUST_DAYS);

        $device = self::create([
            'user_id' => $user->id,
            'token_hash' => self::hashToken($plainToken),
            'device_name' => self::describeUserAgent((string) $request->userAgent()),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'last_used_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        Cookie::queue(Cookie::make(
            self::COOKIE_NAME,
            $plainToken,
            self::TRUST_DAYS * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        ));

        return $device;
    }

    public static function revokeAllForUser(User $user, bool $forgetCookie = false): void
    {
        try {
            self::query()->where('user_id', $user->id)->delete();
        } catch (\Throwable) {
        }

        if ($forgetCookie) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));
        }
    }

    public static function describeUserAgent(string $ua): string
    {
        $browser = match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navegador',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Dispositivo desconhecido',
        };

        return "{$browser} em {$os}";
    }
}
