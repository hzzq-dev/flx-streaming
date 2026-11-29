<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Exportar Planilha (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(fn (): StreamedResponse => $this->exportCsv()),

            CreateAction::make(),
        ];
    }

    private function sanitizeCsvRow(array $row): array
    {
        return array_map(static function ($value) {
            if ($value === null || is_int($value) || is_float($value)) {
                return $value;
            }

            $str = (string) $value;
            if ($str !== '' && ! preg_match('/^\+[0-9\s().-]+$/', $str) && preg_match('/^[\t\r]|^\s*[=+\-@]/', $str)) {
                return "'" . $str;
            }

            return $str;
        }, $row);
    }

    protected function exportCsv(): StreamedResponse
    {
        $query = $this->getFilteredTableQuery() ?? User::query();
        $filename = 'assinantes-fluxo-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 para o Excel reconhecer acentuação corretamente
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $this->sanitizeCsvRow([
                'ID',
                'Nome',
                'Sobrenome',
                'E-mail',
                'Telefone',
                'CPF',
                'Data de Nascimento',
                'Idade',
                'Menor de 18',
                'País',
                'Estado',
                'Cidade',
                'Endereço',
                'Gênero',
                'Orientação Sexual',
                'Tipo',
                'Data de Cadastro',
            ]), ';');

            $query->orderByDesc('created_at')->chunk(500, function ($users) use ($handle) {
                foreach ($users as $user) {
                    $cpf = $user->cpf
                        ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', preg_replace('/\D/', '', $user->cpf))
                        : '';

                    fputcsv($handle, $this->sanitizeCsvRow([
                        $user->id,
                        $user->first_name ?: $user->name,
                        $user->last_name ?: '',
                        $user->email,
                        $user->phone ?: '',
                        $cpf,
                        $user->birth_date?->format('d/m/Y') ?? '',
                        $user->birth_date?->age ?? '',
                        $user->isMinor() ? 'Sim' : 'Não',
                        $user->country ?: '',
                        $user->state ?: '',
                        $user->city ?: '',
                        $user->address ?: '',
                        $user->gender ?: '',
                        $user->sexual_orientation ?: '',
                        $user->is_admin ? 'Administrador' : 'Assinante',
                        $user->created_at?->format('d/m/Y H:i') ?? '',
                    ]), ';');
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
