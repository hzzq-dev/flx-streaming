<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetTwoFactor')
                ->label('Resetar 2FA')
                ->icon('heroicon-o-shield-exclamation')
                ->color('warning')
                ->visible(fn () => filled($this->record->two_factor_secret) || $this->record->two_factor_confirmed_at !== null)
                ->requiresConfirmation()
                ->modalHeading('Resetar autenticação em dois fatores?')
                ->modalDescription('Isso removerá o 2FA e os códigos de recuperação deste usuário. Ele poderá entrar apenas com e-mail e senha e reconfigurar depois.')
                ->action(function () {
                    $this->record->forceFill([
                        'two_factor_secret' => null,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                    ])->save();

                    ActivityLog::record(
                        'system',
                        "Resetou o 2FA do usuário #{$this->record->id} ({$this->record->email})",
                        $this->record
                    );

                    Notification::make()
                        ->title('2FA resetado com sucesso.')
                        ->success()
                        ->send();
                }),

            DeleteAction::make()
                ->hidden(fn (): bool => $this->record->id === auth()->id()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $privileged = [];
        foreach (['is_admin', 'is_vip', 'vip_until'] as $field) {
            if (array_key_exists($field, $data)) {
                $privileged[$field] = $data[$field];
                unset($data[$field]);
            }
        }

        $record->fill($data);
        if ($privileged !== []) {
            $record->forceFill($privileged);
        }
        $record->save();

        return $record;
    }
}