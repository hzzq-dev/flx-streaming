<?php

namespace App\Filament\Resources\SiteSettings\Pages;

use App\Filament\Resources\SiteSettings\SiteSettingResource;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Mail;

class EditSiteSetting extends EditRecord
{
    protected static string $resource = SiteSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_mail')
                ->label('Enviar e-mail de teste')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->form([
                    TextInput::make('to')
                        ->label('Enviar para')
                        ->email()
                        ->required()
                        ->default(fn () => auth()->user()?->email),
                ])
                ->action(function (array $data): void {
                    try {
                        $this->record->refresh()->applyMailConfig();
                        Mail::purge('smtp');

                        Mail::raw(
                            'Este é um e-mail de teste enviado pelo painel administrativo do FLUXO.',
                            function ($message) use ($data) {
                                $message->to($data['to'])
                                    ->subject('Teste de SMTP — FLUXO');
                            }
                        );

                        Notification::make()
                            ->title('E-mail de teste enviado com sucesso!')
                            ->body('Verifique a caixa de entrada (ou spam) de ' . $data['to'] . '.')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Falha ao enviar e-mail de teste')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
