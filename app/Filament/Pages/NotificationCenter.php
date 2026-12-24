<?php

namespace App\Filament\Pages;

use App\Models\NotificationCampaign;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\BroadcastNotification;
use App\Services\OneSignalService;
use BackedEnum;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Notification;

class NotificationCenter extends Page
{
    protected static \UnitEnum|string|null $navigationGroup = 'Audiência & Monetização';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Central de Notificações';

    protected static ?string $title = 'Central de Notificações';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.notification-center';

    public string $titleInput = '';
    public string $bodyInput = '';
    public string $urlInput = '';
    public string $audience = 'all';
    public bool $sendLocal = true;
    public bool $sendOneSignal = false;
    public bool $sendEmail = false;

    public function getCampaignsProperty()
    {
        return NotificationCampaign::with('author')
            ->latest()
            ->limit(20)
            ->get();
    }

    public function getOneSignalReadyProperty(): bool
    {
        $s = SiteSetting::current();
        return (bool) $s->onesignal_enabled && filled($s->onesignal_app_id) && filled($s->onesignal_rest_api_key);
    }

    public function dispatchNotification(): void
    {
        $this->validate([
            'titleInput' => ['required', 'string', 'max:120'],
            'bodyInput' => ['required', 'string', 'max:1000'],
            'urlInput' => ['nullable', 'url', 'max:500'],
            'audience' => ['required', 'in:all,verified,admins'],
        ], [
            'titleInput.required' => 'Informe um título para a notificação.',
            'bodyInput.required' => 'Escreva a mensagem da notificação.',
            'urlInput.url' => 'Informe uma URL válida (começando com https://).',
        ]);

        if (! $this->sendLocal && ! $this->sendOneSignal && ! $this->sendEmail) {
            FilamentNotification::make()
                ->title('Selecione ao menos um canal de envio.')
                ->warning()
                ->send();
            return;
        }

        $query = User::query();
        if ($this->audience === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif ($this->audience === 'admins') {
            $query->where('is_admin', true);
        }

        $localCount = 0;
        $emailCount = 0;
        $oneSignalStatus = null;

        // 1) Local (Sininho)
        if ($this->sendLocal) {
            $query->clone()->chunkById(100, function ($users) use (&$localCount) {
                Notification::send(
                    $users,
                    new BroadcastNotification($this->titleInput, $this->bodyInput, $this->urlInput ?: null, ['database'])
                );
                $localCount += $users->count();
            });
        }

        // 2) OneSignal (Web Push)
        if ($this->sendOneSignal) {
            if ($this->audience === 'all') {
                $res = OneSignalService::sendToAll($this->titleInput, $this->bodyInput, $this->urlInput ?: null);
            } else {
                $externalIds = $query->clone()
                    ->pluck('id')
                    ->map(fn ($id) => (string) $id)
                    ->all();

                $res = OneSignalService::sendToUsers(
                    $externalIds,
                    $this->titleInput,
                    $this->bodyInput,
                    $this->urlInput ?: null
                );
            }
            $oneSignalStatus = $res['message'];
        }

        // 3) E-mail (SMTP)
        if ($this->sendEmail) {
            SiteSetting::current()->applyMailConfig();
            $query->clone()->whereNotNull('email')->chunkById(50, function ($users) use (&$emailCount) {
                foreach ($users as $user) {
                    try {
                        $user->notify(
                            new BroadcastNotification($this->titleInput, $this->bodyInput, $this->urlInput ?: null, ['mail'])
                        );
                        $emailCount++;
                    } catch (\Throwable) {
                        // Continua os envios mesmo se um e-mail falhar
                    }
                }
            });
        }

        NotificationCampaign::create([
            'title' => $this->titleInput,
            'body' => $this->bodyInput,
            'url' => $this->urlInput ?: null,
            'send_local' => $this->sendLocal,
            'send_onesignal' => $this->sendOneSignal,
            'send_email' => $this->sendEmail,
            'audience' => $this->audience,
            'local_count' => $localCount,
            'email_count' => $emailCount,
            'onesignal_status' => $oneSignalStatus,
            'created_by' => auth()->id(),
        ]);

        $resumo = [];
        if ($this->sendLocal) $resumo[] = "Sininho: {$localCount}";
        if ($this->sendOneSignal) $resumo[] = "OneSignal: {$oneSignalStatus}";
        if ($this->sendEmail) $resumo[] = "E-mail: {$emailCount}";

        FilamentNotification::make()
            ->title('Notificação disparada!')
            ->body(implode(' | ', $resumo))
            ->success()
            ->send();

        $this->reset(['titleInput', 'bodyInput', 'urlInput']);
    }
}
