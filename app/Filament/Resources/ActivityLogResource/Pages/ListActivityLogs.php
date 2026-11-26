<?php

namespace App\Filament\Resources\ActivityLogResource\Pages;

use App\Filament\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clear_laravel_log')
                ->label('Zerar laravel.log')
                ->icon('heroicon-o-document-minus')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Zerar arquivo laravel.log?')
                ->modalDescription('Isso vai limpar todo o conteúdo do arquivo storage/logs/laravel.log no servidor.')
                ->modalSubmitActionLabel('Sim, zerar arquivo')
                ->action(function (): void {
                    $logPath = storage_path('logs/laravel.log');

                    if (file_exists($logPath)) {
                        file_put_contents($logPath, '');
                    }

                    Notification::make()
                        ->title('Arquivo laravel.log zerado com sucesso!')
                        ->success()
                        ->send();
                }),

            Action::make('clear_activity_logs')
                ->label('Limpar todos os logs')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Apagar todos os logs de atividade?')
                ->modalDescription('Esta ação remove permanentemente todos os registros da tabela de logs de atividade.')
                ->modalSubmitActionLabel('Sim, apagar tudo')
                ->action(function (): void {
                    ActivityLog::truncate();

                    Notification::make()
                        ->title('Todos os logs de atividade foram apagados!')
                        ->success()
                        ->send();
                }),
        ];
    }
}
