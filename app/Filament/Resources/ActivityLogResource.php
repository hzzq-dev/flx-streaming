<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivityLogResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = 'Sistema & Ferramentas';

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Logs de Atividade';

    protected static ?string $pluralModelLabel = 'Logs de Atividade';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Data/Hora')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Usuário')
                    ->default('Visitante / Sistema')
                    ->searchable(),

                TextColumn::make('action')
                    ->label('Ação')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        'login', 'logout' => 'info',
                        'watched' => 'primary',
                        'admin_visit' => 'gray',
                        'system' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('description')
                    ->label('Descrição')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('properties')
                    ->label('Detalhes')
                    ->formatStateUsing(fn ($state) => $state ? json_encode($state, JSON_UNESCAPED_UNICODE) : '-')
                    ->limit(50)
                    ->tooltip(fn ($state) => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : null)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Tipo de Ação')
                    ->options([
                        'created' => 'Criação (Admin)',
                        'updated' => 'Edição (Admin)',
                        'deleted' => 'Exclusão (Admin)',
                        'login' => 'Login',
                        'logout' => 'Logout',
                        'watched' => 'Vídeo Assistido',
                        'admin_visit' => 'Navegação no Admin',
                        'system' => 'Ação do Sistema',
                    ]),
            ])
            ->recordActions([
                DeleteAction::make()->label('Excluir'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Excluir selecionados'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }
}
