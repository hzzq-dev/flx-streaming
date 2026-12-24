<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LookerExportController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\TelemetryController;
use App\Http\Controllers\VideoProgressController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AudioController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\NewspaperController;

// Rotas públicas (visitantes e assinantes)
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/assistir/{video:slug}', [CatalogController::class, 'watch'])->name('watch');
Route::get('/embed/{video:slug}', [CatalogController::class, 'embed'])->name('embed');
Route::post('/telemetria/ping', [TelemetryController::class, 'ping'])->middleware('throttle:telemetry')->name('telemetry.ping');
Route::get('/buscar', [CatalogController::class, 'search'])->name('search');
Route::get('/buscar/autocomplete', [CatalogController::class, 'autocomplete'])->name('search.autocomplete');
Route::post('/controle-parental/verificar-pin', [AccountController::class, 'verifyParentalPin'])
    ->middleware(['auth', 'throttle:parental-pin'])
    ->name('parental.verify-pin');
Route::get('/vmap/{video:slug}.xml', [CatalogController::class, 'vmap'])->name('vmap');
Route::get('/sitemap.xml', [CatalogController::class, 'sitemap'])->name('sitemap');
Route::get('/serie/{series:slug}', [CatalogController::class, 'series'])->name('series.show');
Route::post('/enquetes/{poll}/votar', [PollController::class, 'vote'])->middleware('throttle:20,1')->name('polls.vote');
// Rádios ao vivo, podcasts e pre-roll de áudio
Route::get('/radios', [AudioController::class, 'index'])->name('audio.index');
Route::get('/radios/preroll', [AudioController::class, 'preroll'])->name('audio.preroll');
Route::post('/radios/preroll/{preroll}/impressao', [AudioController::class, 'trackImpression'])->middleware('throttle:60,1')->name('audio.preroll.impression');
Route::post('/radios/preroll/{preroll}/clique', [AudioController::class, 'trackClick'])->middleware('throttle:30,1')->name('audio.preroll.click');
Route::post('/radios/heartbeat', [AudioController::class, 'heartbeat'])->middleware('throttle:60,1')->name('audio.heartbeat');
Route::post('/radios/play', [AudioController::class, 'trackPlay'])->middleware('throttle:60,1')->name('audio.track.play');
Route::get('/radios/{station:slug}', [AudioController::class, 'show'])->name('audio.show');

// Playlists musicais (com pre-roll, mid-roll e controle de faixas IA/ECAD)
Route::get('/playlists', [PlaylistController::class, 'index'])->name('playlists.index');
Route::get('/playlists/anuncio', [PlaylistController::class, 'ad'])->name('playlists.ad');
Route::post('/playlists/play', [PlaylistController::class, 'trackPlay'])->middleware('throttle:60,1')->name('playlists.play');
Route::get('/playlists/{playlist:slug}', [PlaylistController::class, 'show'])->name('playlists.show');

// Integração Looker Studio (protegida por token no controller e rate limiting)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/integracao/looker/videos.csv', [LookerExportController::class, 'videos']);
    Route::get('/integracao/looker/assinantes.csv', [LookerExportController::class, 'subscribers']);
    Route::get('/integracao/looker/enquetes.csv', [LookerExportController::class, 'polls']);
});

// Rotas apenas para visitantes (login, 2FA e cadastro)
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/autenticacao-2fa', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/autenticacao-2fa', [AuthController::class, 'verifyTwoFactorChallenge'])
        ->middleware('throttle:two-factor')
        ->name('two-factor.verify');

    Route::get('/cadastro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/cadastro', [AuthController::class, 'register'])
        ->middleware('throttle:20,1')
        ->name('register.store');
});

// Rotas protegidas (apenas usuários logados)
Route::middleware('auth')->group(function () {
    Route::post('/sair', [AuthController::class, 'logout'])->name('logout');

    // Progresso ("Continuar assistindo")
    Route::post('/videos/{video}/progresso', [VideoProgressController::class, 'store'])
        ->name('videos.progress.store');
    Route::delete('/videos/{video}/progresso', [VideoProgressController::class, 'destroy'])
        ->name('videos.progress.destroy');

    // Área do Usuário, Listas e 2FA
    Route::get('/minha-lista', [CatalogController::class, 'myList'])->name('my-list');
    Route::get('/minha-conta', [AccountController::class, 'index'])->name('account.index');
    Route::put('/minha-conta/dados', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::post('/minha-conta/avatar', [AccountController::class, 'updateAvatar'])->name('account.avatar.update');
    Route::put('/minha-conta/senha', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::put('/minha-conta/pin', [AccountController::class, 'updateParentalPin'])->name('account.pin.update');
    Route::post('/minha-lista/{video}/alternar', [AccountController::class, 'toggleList'])->name('lists.toggle');

    Route::post('/minha-conta/2fa/ativar', [AccountController::class, 'enableTwoFactor'])->name('two-factor.enable');
    Route::post('/minha-conta/2fa/confirmar', [AccountController::class, 'confirmTwoFactor'])->name('two-factor.confirm');
    Route::post('/minha-conta/2fa/codigos', [AccountController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery');
    Route::delete('/minha-conta/2fa', [AccountController::class, 'disableTwoFactor'])->name('two-factor.disable');
    Route::delete('/minha-conta/2fa/dispositivos/{device}', [AccountController::class, 'destroyTrustedDevice'])->name('two-factor.devices.destroy');
    Route::delete('/minha-conta/2fa/dispositivos', [AccountController::class, 'destroyAllTrustedDevices'])->name('two-factor.devices.destroy-all');

    // Download do Plugin WordPress (admin)
    Route::get('/admin/plugin-wordpress/download', function () {
        abort_unless(auth()->user()?->is_admin, 403);
        $disk = Storage::disk('local');
        $path = 'plugins/flx-wordpress-plugin.zip';

        abort_unless($disk->exists($path), 404, 'Arquivo do plugin não encontrado.');

        $meta = $disk->exists('plugins/flx-wordpress-plugin.json')
            ? json_decode((string) $disk->get('plugins/flx-wordpress-plugin.json'), true)
            : [];

        $downloadName = $meta['original_name'] ?? 'flx-wordpress-plugin.zip';

        return $disk->download($path, $downloadName, [
            'Content-Type' => 'application/zip',
        ]);
    })->name('admin.wordpress-plugin.download');
});

// Recuperação de senha e verificação de e-mail
Route::middleware('guest')->group(function () {
    Route::get('/esqueci-senha', [\App\Http\Controllers\PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/esqueci-senha', [\App\Http\Controllers\PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/redefinir-senha/{token}', [\App\Http\Controllers\PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/redefinir-senha', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/verificar-email', [\App\Http\Controllers\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verificar-email/{id}/{hash}', [\App\Http\Controllers\EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/verificar-email/reenviar', [\App\Http\Controllers\EmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');
});


// Direitos do titular (LGPD)
Route::middleware('auth')->group(function () {
    Route::get('/minha-conta/exportar-dados', [\App\Http\Controllers\AccountController::class, 'exportData'])->name('account.lgpd.export');
    Route::delete('/minha-conta/excluir', [\App\Http\Controllers\AccountController::class, 'destroyAccount'])->name('account.lgpd.destroy');
});

// Notificações locais (Sininho)
Route::middleware('auth')->group(function () {
    Route::post('/notificacoes/{id}/abrir', [\App\Http\Controllers\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notificacoes/marcar-todas', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::post('/notificacoes/limpar', [\App\Http\Controllers\NotificationController::class, 'clearAll'])->name('notifications.clearAll');
});

// Edição Digital — Jornal O Sul (Edição do Dia + Edições Anteriores)
Route::get('/jornal', [NewspaperController::class, 'index'])->name('jornal.index');
Route::get('/jornal/{edition:slug}', [NewspaperController::class, 'show'])->name('jornal.show');
Route::post('/jornal/{edition:slug}/ping', [NewspaperController::class, 'ping'])->middleware('throttle:60,1')->name('jornal.ping');
Route::get('/jornal/{edition:slug}/pdf', [NewspaperController::class, 'downloadPdf'])->middleware('throttle:30,1')->name('jornal.pdf');
Route::get('/jornal/{edition:slug}/{type}/{page}.webp', [NewspaperController::class, 'page'])->whereIn('type', ['pages', 'thumbs'])->where('page', '[0-9]{3,4}')->name('jornal.page');

Route::get('/privacidade', fn () => view('privacy', ['settings' => \App\Models\SiteSetting::current()]))->name('privacy');

Route::post('/csp-report', \App\Http\Controllers\CspReportController::class)->middleware('throttle:30,1')->name('csp.report');
