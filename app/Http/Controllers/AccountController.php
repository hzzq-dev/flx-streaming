<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SiteSetting;
use App\Models\Video;
use App\Support\TwoFactorAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController
{
    public const LIST_TYPES = ['favorite', 'watch_later', 'hidden'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $settings = SiteSetting::current();

        $watchLater = $user->watchLaterVideos()
            ->published()
            ->allowedForUser($user)
            ->with('category')
            ->get();

        $favorites = $user->favoriteVideos()
            ->published()
            ->allowedForUser($user)
            ->with('category')
            ->get();

        $hidden = $user->hiddenVideos()
            ->published()
            ->allowedForUser($user)
            ->with('category')
            ->get();

        $pendingSecret = $user->getDecryptedTwoFactorSecret();
        $otpAuthUrl = null;
        $qrCodeUrl = null;

        if ($pendingSecret) {
            $otpAuthUrl = TwoFactorAuth::getOtpAuthUrl('Fluxo Streaming', $user->email, $pendingSecret);
            $qrCodeUrl = (new \chillerlan\QRCode\QRCode())->render($otpAuthUrl);
        }

        $recoveryCodes = session('two_factor_recovery_codes') ?? [];

                $watchSeconds = (int) DB::table('video_progresses')
            ->where('user_id', $user->id)
            ->selectRaw('COALESCE(SUM(CASE WHEN completed = 1 AND duration > `current_time` THEN duration ELSE `current_time` END), 0) as total')
            ->value('total');

        $videosWatchedCount = (int) DB::table('video_progresses')
            ->where('user_id', $user->id)
            ->count();

        $videosCompletedCount = (int) DB::table('video_progresses')
            ->where('user_id', $user->id)
            ->where('completed', true)
            ->count();

        $topVideoRow = DB::table('video_progresses')
            ->where('user_id', $user->id)
            ->selectRaw('video_id, (CASE WHEN completed = 1 AND duration > `current_time` THEN duration ELSE `current_time` END) as watched_seconds')
            ->orderByDesc('watched_seconds')
            ->first();

        $topVideo = null;
        if ($topVideoRow) {
            $videoModel = Video::find($topVideoRow->video_id);
            if ($videoModel) {
                $topVideo = [
                    'model' => $videoModel,
                    'seconds' => (int) $topVideoRow->watched_seconds,
                ];
            }
        }

        $radioSeconds = 0;
        $radiosListenedCount = 0;
        $topRadio = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('user_radio_stats')) {
            $radioSeconds = (int) DB::table('user_radio_stats')
                ->where('user_id', $user->id)
                ->sum('listen_seconds');

            $radiosListenedCount = (int) DB::table('user_radio_stats')
                ->where('user_id', $user->id)
                ->count();

            $topRadioRow = DB::table('user_radio_stats')
                ->where('user_id', $user->id)
                ->orderByDesc('listen_seconds')
                ->first();

            if ($topRadioRow) {
                $radioModel = \App\Models\RadioStation::find($topRadioRow->radio_station_id);
                if ($radioModel) {
                    $topRadio = [
                        'model' => $radioModel,
                        'seconds' => (int) $topRadioRow->listen_seconds,
                    ];
                }
            }
        }

        $pollsAnswered = (int) DB::table('poll_votes')
            ->where('user_id', $user->id)
            ->count();

        $formatDuration = static function (int $seconds): string {
            if ($seconds < 60) {
                return $seconds > 0 ? "{$seconds}s" : '0 min';
            }
            $hours = intdiv($seconds, 3600);
            $minutes = intdiv($seconds % 3600, 60);
            return $hours > 0
                ? number_format($hours, 0, ',', '.') . "h {$minutes}min"
                : "{$minutes} min";
        };

        $rewind = [
            'watch_time' => $formatDuration($watchSeconds),
            'watch_seconds' => $watchSeconds,
            'videos_watched' => $videosWatchedCount,
            'videos_completed' => $videosCompletedCount,
            'top_video' => $topVideo,
            'top_video_time' => $topVideo ? $formatDuration($topVideo['seconds']) : null,
            'radio_time' => $formatDuration($radioSeconds),
            'radio_seconds' => $radioSeconds,
            'radios_listened' => $radiosListenedCount,
            'top_radio' => $topRadio,
            'top_radio_time' => $topRadio ? $formatDuration($topRadio['seconds']) : null,
            'polls_answered' => $pollsAnswered,
            'member_since' => $user->created_at?->format('d/m/Y'),
        ];

        return view('account.index', [
            'rewind' => $rewind,
            'user' => $user,
            'settings' => $settings,
            'watchLater' => $watchLater,
            'favorites' => $favorites,
            'hidden' => $hidden,
            'genders' => AuthController::GENDERS,
            'orientations' => AuthController::SEXUAL_ORIENTATIONS,
            'pendingSecret' => $pendingSecret,
            'otpAuthUrl' => $otpAuthUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    public function enableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (filled($user->two_factor_confirmed_at)) {
            return redirect()
                ->route('account.index', ['aba' => 'seguranca'])
                ->withErrors(['current_password' => 'O 2FA já está ativo. Para trocar a chave, desative o 2FA primeiro informando sua senha.']);
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Informe sua senha atual para ativar o 2FA.',
            'current_password.current_password' => 'Senha atual incorreta.',
        ]);

        $secret = TwoFactorAuth::generateSecret();
        $codes = TwoFactorAuth::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_map(static fn (string $c): string => \Illuminate\Support\Facades\Hash::make($c), $codes))),
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()
            ->route('account.index', ['aba' => 'seguranca'])
            ->with('two_factor_recovery_codes', $codes)
            ->with('success', 'Chave gerada! Escaneie o QR Code no seu autenticador e confirme com o código de 6 dígitos.');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ], [
            'code.required' => 'Digite o código de 6 dígitos do aplicativo autenticador.',
        ]);

        $user = $request->user();
        $secret = $user->getDecryptedTwoFactorSecret();

        if (! $secret || ! TwoFactorAuth::verifyCode($secret, (string) $request->input('code'))) {
            return redirect()
                ->route('account.index', ['aba' => 'seguranca'])
                ->withErrors(['code' => 'Código inválido. Confira a hora do seu celular e tente novamente.']);
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        ActivityLog::record('system', 'Ativou a autenticação em dois fatores (2FA)', $user);

        return redirect()
            ->route('account.index', ['aba' => 'seguranca'])
            ->with('success', 'Autenticação em dois fatores ativada com sucesso!');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Informe sua senha atual para gerar novos códigos.',
            'current_password.current_password' => 'Senha atual incorreta.',
        ]);

        $user = $request->user();
        $codes = TwoFactorAuth::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_map(static fn (string $c): string => \Illuminate\Support\Facades\Hash::make($c), $codes))),
        ])->save();

        ActivityLog::record('system', 'Gerou novos códigos de recuperação 2FA', $user);

        return redirect()
            ->route('account.index', ['aba' => 'seguranca'])
            ->with('two_factor_recovery_codes', $codes)
            ->with('success', 'Novos códigos de recuperação gerados. Guarde-os em local seguro.');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Informe sua senha atual para desativar o 2FA.',
            'current_password.current_password' => 'Senha atual incorreta.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        ActivityLog::record('system', 'Desativou a autenticação em dois fatores (2FA)', $user);

        return redirect()
            ->route('account.index', ['aba' => 'seguranca'])
            ->with('success', 'Autenticação em dois fatores desativada.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'cpf' => (preg_replace('/\D/', '', (string) $request->input('cpf')) ?: null),
            'phone' => (trim((string) $request->input('phone')) ?: null),
            'country' => (trim((string) $request->input('country')) ?: null),
            'state' => (trim((string) $request->input('state')) ?: null),
            'city' => (trim((string) $request->input('city')) ?: null),
            'address' => (trim((string) $request->input('address')) ?: null),
            'gender' => (trim((string) $request->input('gender')) ?: null),
        ]);

        $isBrazil = $request->input('country') === 'Brasil';

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'min:8', 'max:30'],
            'cpf' => [
                'nullable',
                'digits:11',
                Rule::unique('users', 'cpf')->ignore($user->id),
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value && ! AuthController::isValidCpf((string) $value)) {
                        $fail('O CPF informado não é válido.');
                    }
                },
            ],
            'country' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(AuthController::GENDERS)],
            'clear_sexual_orientation' => ['nullable', 'boolean'],
        ], [
            'first_name.required' => 'Informe seu nome.',
            'last_name.required' => 'Informe seu sobrenome.',
            'email.unique' => 'Este e-mail já está em uso por outra conta.',
            'cpf.digits' => 'O CPF deve conter 11 números.',
            'cpf.unique' => 'Este CPF já está cadastrado em outra conta.',
        ]);

        if (! $isBrazil) {
            $data['state'] = null;
            $data['city'] = null;
        }

        $oldEmail = $user->email;
        $emailChanged = strcasecmp($data['email'], $oldEmail) !== 0;

        if ($emailChanged) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ], [
                'current_password.required' => 'Informe sua senha atual para alterar o e-mail.',
                'current_password.current_password' => 'Senha atual incorreta.',
            ]);
        }

        $payload = [
            'name' => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'cpf' => filled($user->cpf) ? $user->cpf : ($data['cpf'] ?? null),
            'country' => $data['country'] ?? null,
            'state' => $data['state'] ?? null,
            'city' => $data['city'] ?? null,
            'address' => $data['address'] ?? null,
            'gender' => $data['gender'] ?? null,
            'sexual_orientation' => $request->boolean('clear_sexual_orientation') ? null : $request->user()->sexual_orientation,
        ];

        $user->update($payload);

        if ($emailChanged) {
            $user->email_verified_at = null;
            $user->save();

            try {
                \Illuminate\Support\Facades\Mail::raw(
                    "Olá {$user->first_name},\n\nO endereço de e-mail da sua conta no Fluxo foi alterado para {$data['email']}.\n\nSe não foi você quem realizou esta alteração, entre em contato com o suporte imediatamente.",
                    static function ($message) use ($oldEmail) {
                        $message->to($oldEmail)->subject('Aviso de segurança: e-mail da sua conta foi alterado');
                    }
                );
            } catch (\Throwable) {
            }

            try {
                if (method_exists($user, 'sendEmailVerificationNotification')) {
                    $user->sendEmailVerificationNotification();
                }
            } catch (\Throwable) {
            }
        }

        return redirect()
            ->route('account.index', ['aba' => 'dados'])
            ->with('success', $emailChanged
                ? 'Dados atualizados! Enviamos um novo link de confirmação para o seu e-mail.'
                : 'Seus dados foram atualizados com sucesso!');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->uncompromised()],
        ], [
            'current_password.required' => 'Informe sua senha atual.',
            'current_password.current_password' => 'A senha atual está incorreta.',
            'password.confirmed' => 'A confirmação da nova senha não confere.',
            'password.min' => 'A nova senha deve ter no mínimo 10 caracteres, com letras e números.',
        ]);

        $request->user()->update([
            'password' => $request->input('password'),
        ]);

        \Illuminate\Support\Facades\Auth::logoutOtherDevices((string) $request->input('password'));

        return redirect()
            ->route('account.index', ['aba' => 'senha'])
            ->with('success', 'Senha alterada com sucesso!');
    }

    public function toggleList(Request $request, Video $video): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(self::LIST_TYPES)],
        ]);

        $user = $request->user();
        $type = $data['type'];
        $now = now();

        $exists = DB::table('user_video_lists')
            ->where('user_id', $user->id)
            ->where('video_id', $video->id)
            ->where('type', $type)
            ->exists();

        if ($exists) {
            DB::table('user_video_lists')
                ->where('user_id', $user->id)
                ->where('video_id', $video->id)
                ->where('type', $type)
                ->delete();
        } else {
            if ($type === 'hidden') {
                DB::table('user_video_lists')
                    ->where('user_id', $user->id)
                    ->where('video_id', $video->id)
                    ->whereIn('type', ['favorite', 'watch_later'])
                    ->delete();
            } else {
                DB::table('user_video_lists')
                    ->where('user_id', $user->id)
                    ->where('video_id', $video->id)
                    ->where('type', 'hidden')
                    ->delete();
            }

            DB::table('user_video_lists')->insert([
                'user_id' => $user->id,
                'video_id' => $video->id,
                'type' => $type,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $activeTypes = DB::table('user_video_lists')
            ->where('user_id', $user->id)
            ->where('video_id', $video->id)
            ->pluck('type')
            ->all();

        $states = [
            'favorite' => in_array('favorite', $activeTypes, true),
            'watch_later' => in_array('watch_later', $activeTypes, true),
            'hidden' => in_array('hidden', $activeTypes, true),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'states' => $states,
            ]);
        }

        return back()->with('success', 'Lista atualizada com sucesso!');
    }

    public function exportData(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        $lists = \Illuminate\Support\Facades\DB::table('user_video_lists')
            ->where('user_id', $user->id)
            ->get(['video_id', 'type', 'created_at'])
            ->all();

        $watchHistory = \Illuminate\Support\Facades\DB::table('video_progresses')
            ->where('user_id', $user->id)
            ->orderByDesc('last_watched_at')
            ->get(['video_id', 'current_time', 'duration', 'completed', 'last_watched_at', 'created_at', 'updated_at'])
            ->all();

        $pollVotes = \Illuminate\Support\Facades\DB::table('poll_votes')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get(['poll_id', 'poll_option_id', 'created_at'])
            ->all();

        $notifications = \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_type', \App\Models\User::class)
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
            ->get(['type', 'data', 'read_at', 'created_at'])
            ->map(function ($row) {
                $row->data = is_string($row->data) ? (json_decode($row->data, true) ?? $row->data) : $row->data;
                return $row;
            })
            ->all();

        $activityLogs = \Illuminate\Support\Facades\DB::table('activity_logs')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get(['action', 'subject_type', 'subject_id', 'description', 'ip_address', 'created_at'])
            ->all();

        $trustedDevices = \Illuminate\Support\Facades\DB::table('two_factor_trusted_devices')
            ->where('user_id', $user->id)
            ->orderByDesc('last_used_at')
            ->get(['device_name', 'ip_address', 'last_used_at', 'expires_at', 'created_at'])
            ->all();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'platform' => config('app.name', 'Fluxo'),
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'first_name' => $user->first_name ?? null,
                'last_name' => $user->last_name ?? null,
                'email' => $user->email,
                'email_verified_at' => optional($user->email_verified_at)->toIso8601String(),
                'birth_date' => $user->birth_date ? $user->birth_date->format('Y-m-d') : null,
                'phone' => $user->phone ?? null,
                'cpf' => $user->cpf ?? null,
                'country' => $user->country ?? null,
                'state' => $user->state ?? null,
                'city' => $user->city ?? null,
                'address' => $user->address ?? null,
                'gender' => $user->gender ?? null,
                'sexual_orientation' => $user->sexual_orientation ?? null,
                'avatar' => $user->avatar ?? null,
                'created_at' => optional($user->created_at)->toIso8601String(),
            ],
            'video_lists' => $lists,
            'watch_history' => $watchHistory,
            'poll_votes' => $pollVotes,
            'notifications' => $notifications,
            'activity_logs' => $activityLogs,
            'trusted_devices' => $trustedDevices,
        ];

        $filename = 'meus-dados-fluxo-' . now()->format('Y-m-d') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function destroyAccount(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'delete_password' => ['required', 'current_password'],
            'confirm_delete' => ['accepted'],
        ], [
            'delete_password.required' => 'Informe sua senha atual para confirmar a exclusão.',
            'delete_password.current_password' => 'Senha atual incorreta.',
            'confirm_delete.accepted' => 'Marque a caixa de confirmação para excluir sua conta.',
        ]);

        $user = $request->user();

        if ($user->is_admin && \App\Models\User::where('is_admin', true)->count() <= 1) {
            return back()->withErrors([
                'delete_password' => 'Não é possível excluir o único administrador ativo da plataforma.',
            ]);
        }

        $userId = $user->id;
        $avatarPath = $user->avatar;

        if (filled($avatarPath) && str_starts_with((string) $avatarPath, 'avatars/')) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete((string) $avatarPath);
        }

        \Illuminate\Support\Facades\DB::table('user_video_lists')->where('user_id', $userId)->delete();
        \Illuminate\Support\Facades\DB::table('video_progresses')->where('user_id', $userId)->delete();
        \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_type', \App\Models\User::class)
            ->where('notifiable_id', $userId)
            ->delete();
        \Illuminate\Support\Facades\DB::table('two_factor_trusted_devices')->where('user_id', $userId)->delete();

        try {
            \Illuminate\Support\Facades\DB::table('poll_votes')
                ->where('user_id', $userId)
                ->update(['user_id' => null, 'visitor_id' => null]);
        } catch (\Throwable) {
            \Illuminate\Support\Facades\DB::table('poll_votes')->where('user_id', $userId)->delete();
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $userId)->delete();
        }

        \Illuminate\Support\Facades\Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Anonimiza logs (incluindo o evento de logout recem-registrado) para nao reter IP/User-Agent vinculados
        try {
            \Illuminate\Support\Facades\DB::table('activity_logs')
                ->where('user_id', $userId)
                ->update([
                    'user_id' => null,
                    'ip_address' => null,
                    'user_agent' => null,
                    'properties' => null,
                ]);
        } catch (\Throwable) {
            \Illuminate\Support\Facades\DB::table('activity_logs')->where('user_id', $userId)->delete();
        }

        $user->delete();

        return redirect()->route('home')->with('status', 'Sua conta e seus dados pessoais foram excluídos com sucesso.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        $deleteOldUpload = function () use ($user): void {
            if (filled($user->avatar) && str_starts_with($user->avatar, 'avatars/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }
        };

        // 1. Remover avatar (voltar para inicial)
        if ($request->boolean('remove_avatar')) {
            $deleteOldUpload();
            $user->forceFill(['avatar' => null])->save();

            return redirect()
                ->route('account.index', ['aba' => 'dados'])
                ->with('success', 'Foto removida. Voltamos para a inicial do seu nome.');
        }

        // 2. Escolher avatar padrão
        if ($request->filled('preset_avatar')) {
            $preset = (string) $request->input('preset_avatar');
            if (! array_key_exists($preset, \App\Models\User::PRESET_AVATARS)) {
                return back()->withErrors(['avatar_file' => 'Avatar selecionado inválido.']);
            }

            $deleteOldUpload();
            $user->forceFill(['avatar' => 'preset:' . $preset])->save();

            return redirect()
                ->route('account.index', ['aba' => 'dados'])
                ->with('success', 'Avatar do perfil atualizado!');
        }

        // 3. Upload de foto própria (recorte quadrado 256x256 via GD)
        $request->validate([
            'avatar_file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'avatar_file.required' => 'Escolha uma imagem para enviar.',
            'avatar_file.image' => 'O arquivo precisa ser uma imagem válida.',
            'avatar_file.mimes' => 'Use imagens JPG, PNG ou WebP.',
            'avatar_file.max' => 'A foto deve ter no máximo 3 MB.',
        ]);

        $file = $request->file('avatar_file');
        $raw = @file_get_contents($file->getRealPath());
        $src = $raw ? @imagecreatefromstring($raw) : false;

        if (! $src) {
            return back()->withErrors(['avatar_file' => 'Não foi possível processar esta imagem. Tente outro arquivo.']);
        }

        // Corrigir orientação de fotos tiradas no celular (EXIF)
        if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
            $exif = @exif_read_data($file->getRealPath());
            $orientation = (int) ($exif['Orientation'] ?? 1);
            if ($orientation === 3) { $src = imagerotate($src, 180, 0); }
            elseif ($orientation === 6) { $src = imagerotate($src, -90, 0); }
            elseif ($orientation === 8) { $src = imagerotate($src, 90, 0); }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $srcX = intdiv($w - $side, 2);
        $srcY = intdiv($h - $side, 2);

        $dst = imagecreatetruecolor(256, 256);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, 256, 256, $side, $side);

        $dir = storage_path('app/public/avatars');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : 'jpg';
        $relativePath = 'avatars/u' . $user->id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $fullPath = storage_path('app/public/' . $relativePath);

        if ($useWebp) {
            imagewebp($dst, $fullPath, 85);
        } else {
            imagejpeg($dst, $fullPath, 88);
        }

        imagedestroy($src);
        imagedestroy($dst);

        $deleteOldUpload();
        $user->forceFill(['avatar' => $relativePath])->save();

        return redirect()
            ->route('account.index', ['aba' => 'dados'])
            ->with('success', 'Foto de perfil atualizada com sucesso!');
    }

    public function updateParentalPin(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Informe sua senha atual para alterar ou remover o PIN.',
            'current_password.current_password' => 'A senha atual informada está incorreta.',
        ]);

        if ($request->boolean('remove_pin')) {
            $user->forceFill(['parental_pin' => null])->save();
            $request->session()->forget('parental_pin_verified_user_' . $user->id);
            $request->session()->forget('parental_pin_verified_at');

            return back()->with('status', 'PIN do controle parental removido.');
        }

        $validated = $request->validate([
            'parental_pin' => ['required', 'digits:4'],
        ], [
            'parental_pin.required' => 'Informe um PIN de 4 dígitos.',
            'parental_pin.digits' => 'O PIN deve conter exatamente 4 dígitos numéricos.',
        ]);

        $user->forceFill([
            'parental_pin' => $validated['parental_pin'],
        ])->save();

        $request->session()->forget('parental_pin_verified_user_' . $user->id);
        $request->session()->forget('parental_pin_verified_at');

        return back()->with('status', 'PIN do controle parental salvo com sucesso.');
    }

    public function verifyParentalPin(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || empty($user->parental_pin)) {
            return response()->json([
                'ok' => false,
                'message' => 'Nenhum PIN de 4 dígitos configurado na conta.',
            ], 422);
        }

        $pinKey = 'parental_pin_fail:' . $user->id . '|' . $request->ip();
        $pinUserKey = 'parental_pin_fail_user:' . $user->id;
        if (
            \Illuminate\Support\Facades\RateLimiter::tooManyAttempts($pinKey, 5)
            || \Illuminate\Support\Facades\RateLimiter::tooManyAttempts($pinUserKey, 10)
        ) {
            $minutes = max(1, (int) ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($pinKey) / 60));

            return response()->json([
                'ok' => false,
                'message' => "Muitas tentativas inválidas. Aguarde {$minutes} minuto(s) e tente novamente.",
            ], 429);
        }

        $validated = $request->validate([
            'pin' => ['required', 'digits:4'],
        ]);

        if (! Hash::check((string) $validated['pin'], (string) $user->parental_pin)) {
            \Illuminate\Support\Facades\RateLimiter::hit($pinKey, 900);
            \Illuminate\Support\Facades\RateLimiter::hit($pinUserKey, 900);

            return response()->json([
                'ok' => false,
                'message' => 'PIN incorreto. Tente novamente.',
            ], 422);
        }

        \Illuminate\Support\Facades\RateLimiter::clear($pinKey);
        \Illuminate\Support\Facades\RateLimiter::clear($pinUserKey);

        $request->session()->put('parental_pin_verified_user_' . $user->id, true);
        $request->session()->put('parental_pin_verified_at', now()->timestamp);

        return response()->json(['ok' => true]);
    }
}
