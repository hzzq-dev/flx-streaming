<?php

namespace App\Filament\Resources\Users\Tables;

use App\Http\Controllers\AuthController;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        $genders = array_combine(AuthController::GENDERS, AuthController::GENDERS);
        $orientations = array_combine(AuthController::SEXUAL_ORIENTATIONS, AuthController::SEXUAL_ORIENTATIONS);

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Assinante')
                    ->searchable(['name', 'first_name', 'last_name', 'email'])
                    ->description(fn (User $record): string => $record->email)
                    ->sortable(),

                TextColumn::make('cpf')
                    ->label('CPF')
                    ->searchable()
                    ->formatStateUsing(function (?string $state): string {
                        if (! $state) {
                            return '—';
                        }
                        $digits = preg_replace('/\D/', '', $state);

                        return strlen($digits) === 11
                            ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits)
                            : $state;
                    }),

                TextColumn::make('phone')
                    ->label('Telefone')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('birth_date')
                    ->label('Idade')
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(function ($state): string {
                        if (! $state) {
                            return '—';
                        }
                        $age = $state->age;

                        return $age < 18 ? "{$age} anos (Menor)" : "{$age} anos";
                    })
                    ->color(fn (User $record): string => $record->isMinor() ? 'warning' : 'gray'),

                TextColumn::make('city')
                    ->label('Localização')
                    ->searchable(['city', 'state', 'country'])
                    ->formatStateUsing(function (?string $state, User $record): string {
                        if ($record->country === 'Brasil') {
                            $parts = array_filter([$record->city, $record->state]);

                            return $parts ? implode(' / ', $parts) : 'Brasil';
                        }

                        return $record->country ?: '—';
                    }),

                TextColumn::make('gender')
                    ->label('Gênero')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('sexual_orientation')
                    ->label('Orientação')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('is_admin')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Admin' : 'Assinante')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('is_admin')
                    ->label('Tipo de conta')
                    ->options([
                        '0' => 'Apenas Assinantes',
                        '1' => 'Apenas Administradores',
                    ]),

                SelectFilter::make('age_group')
                    ->label('Faixa etária')
                    ->options([
                        'minor' => 'Menores de 18 anos (Livre/Kids)',
                        'adult' => 'Maiores de 18 anos',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $cutoff = now()->subYears(18)->toDateString();

                        return match ($data['value'] ?? null) {
                            'minor' => $query->whereNotNull('birth_date')->whereDate('birth_date', '>', $cutoff),
                            'adult' => $query->whereNotNull('birth_date')->whereDate('birth_date', '<=', $cutoff),
                            default => $query,
                        };
                    }),

                SelectFilter::make('state')
                    ->label('Estado (UF)')
                    ->searchable()
                    ->options(fn (): array => User::query()
                        ->whereNotNull('state')
                        ->where('state', '!=', '')
                        ->distinct()
                        ->orderBy('state')
                        ->pluck('state', 'state')
                        ->all()),

                SelectFilter::make('country')
                    ->label('País')
                    ->searchable()
                    ->options(fn (): array => User::query()
                        ->whereNotNull('country')
                        ->where('country', '!=', '')
                        ->distinct()
                        ->orderBy('country')
                        ->pluck('country', 'country')
                        ->all()),

                SelectFilter::make('gender')
                    ->label('Gênero')
                    ->options($genders),

                SelectFilter::make('sexual_orientation')
                    ->label('Orientação sexual')
                    ->options($orientations),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (User $record): bool => $record->id === auth()->id()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}