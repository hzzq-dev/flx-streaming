<?php

namespace App\Filament\Resources\RadioStations\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SchedulesRelationManager extends RelationManager
{
    protected static string $relationship = 'schedules';

    protected static ?string $title = 'Programação';

    protected static ?string $modelLabel = 'Programa';

    protected static ?string $pluralModelLabel = 'Programação';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        TextInput::make('program_name')
                            ->label('Nome do programa')
                            ->required()
                            ->placeholder('Ex.: Manhã da 104'),

                        TextInput::make('host_name')
                            ->label('Apresentador / Locutor (opcional)')
                            ->placeholder('Ex.: João Silva'),
                    ])
                    ->columnSpanFull(),

                CheckboxList::make('days_of_week')
                    ->label('Dias da semana')
                    ->options([
                        '1' => 'Segunda-feira',
                        '2' => 'Terça-feira',
                        '3' => 'Quarta-feira',
                        '4' => 'Quinta-feira',
                        '5' => 'Sexta-feira',
                        '6' => 'Sábado',
                        '0' => 'Domingo',
                    ])
                    ->columns([
                        'default' => 2,
                        'sm' => 4,
                    ])
                    ->bulkToggleable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->columnSpanFull(),

                Grid::make([
                    'default' => 1,
                    'sm' => 4,
                ])
                    ->schema([
                        Select::make('day_of_week')
                            ->label('Dia da semana')
                            ->options([
                                '' => 'Todos os dias',
                                1 => 'Segunda-feira',
                                2 => 'Terça-feira',
                                3 => 'Quarta-feira',
                                4 => 'Quinta-feira',
                                5 => 'Sexta-feira',
                                6 => 'Sábado',
                                0 => 'Domingo',
                            ])
                            ->default('')
                            ->visible(fn (string $operation): bool => $operation !== 'create'),

                        TextInput::make('start_time')
                            ->label('Início (HH:MM)')
                            ->required()
                            ->placeholder('08:00'),

                        TextInput::make('end_time')
                            ->label('Fim (HH:MM)')
                            ->required()
                            ->placeholder('12:00'),

                        Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->required(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('program_name')
            ->columns([
                TextColumn::make('program_name')
                    ->label('Programa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('host_name')
                    ->label('Apresentador')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('day_of_week')
                    ->label('Dia')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => match ((string) $state) {
                        '1' => 'Segunda',
                        '2' => 'Terça',
                        '3' => 'Quarta',
                        '4' => 'Quinta',
                        '5' => 'Sexta',
                        '6' => 'Sábado',
                        '0' => 'Domingo',
                        default => 'Todos os dias',
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $normalized = mb_strtolower(trim($search));
                        if ($normalized === '') {
                            return $query;
                        }

                        $map = [
                            0 => ['domingo', 'dom'],
                            1 => ['segunda', 'segunda-feira', 'seg'],
                            2 => ['terça', 'terca', 'terça-feira', 'terca-feira', 'ter'],
                            3 => ['quarta', 'quarta-feira', 'qua'],
                            4 => ['quinta', 'quinta-feira', 'qui'],
                            5 => ['sexta', 'sexta-feira', 'sex'],
                            6 => ['sábado', 'sabado', 'sáb', 'sab'],
                        ];

                        $matchedDays = [];
                        foreach ($map as $dayNum => $keywords) {
                            foreach ($keywords as $kw) {
                                if (str_contains($kw, $normalized) || str_contains($normalized, $kw)) {
                                    $matchedDays[] = $dayNum;
                                    break;
                                }
                            }
                        }

                        $matchAll = str_contains('todos os dias', $normalized);

                        return $query->where(function (Builder $q) use ($matchedDays, $matchAll): void {
                            if (! empty($matchedDays)) {
                                $q->whereIn('day_of_week', $matchedDays);
                            }

                            if ($matchAll) {
                                $method = ! empty($matchedDays) ? 'orWhere' : 'where';
                                $q->{$method}(fn (Builder $sub) => $sub->whereNull('day_of_week')->orWhere('day_of_week', ''));
                            }

                            if (empty($matchedDays) && ! $matchAll) {
                                $q->whereRaw('1 = 0');
                            }
                        });
                    }),

                TextColumn::make('start_time')
                    ->label('Início')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('end_time')
                    ->label('Fim')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('day_of_week')
                    ->label('Dia da semana')
                    ->multiple()
                    ->options([
                        '1' => 'Segunda-feira',
                        '2' => 'Terça-feira',
                        '3' => 'Quarta-feira',
                        '4' => 'Quinta-feira',
                        '5' => 'Sexta-feira',
                        '6' => 'Sábado',
                        '0' => 'Domingo',
                        'all' => 'Todos os dias',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $values = $data['values'] ?? [];
                        if (empty($values)) {
                            return $query;
                        }

                        $includeAll = in_array('all', $values, true);
                        $days = array_values(array_map(
                            'intval',
                            array_filter($values, fn ($v): bool => $v !== 'all' && $v !== '' && $v !== null)
                        ));

                        return $query->where(function (Builder $q) use ($days, $includeAll): void {
                            if (! empty($days)) {
                                $q->whereIn('day_of_week', $days);
                            }

                            if ($includeAll) {
                                $method = ! empty($days) ? 'orWhere' : 'where';
                                $q->{$method}(fn (Builder $sub) => $sub->whereNull('day_of_week')->orWhere('day_of_week', ''));
                            }
                        });
                    }),

                SelectFilter::make('program_name')
                    ->label('Programa')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => $this->getOwnerRecord()
                        ->schedules()
                        ->whereNotNull('program_name')
                        ->where('program_name', '!=', '')
                        ->distinct()
                        ->orderBy('program_name')
                        ->pluck('program_name', 'program_name')
                        ->all()),

                Filter::make('horario')
                    ->label('Horário')
                    ->schema([
                        Select::make('period')
                            ->label('Turno')
                            ->placeholder('Qualquer turno')
                            ->options([
                                'madrugada' => 'Madrugada (00:00 – 05:59)',
                                'manha' => 'Manhã (06:00 – 11:59)',
                                'tarde' => 'Tarde (12:00 – 17:59)',
                                'noite' => 'Noite (18:00 – 23:59)',
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('from')
                                    ->label('Início a partir de')
                                    ->type('time'),

                                TextInput::make('until')
                                    ->label('Fim até')
                                    ->type('time'),
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $periodRanges = [
                            'madrugada' => ['00:00', '05:59'],
                            'manha' => ['06:00', '11:59'],
                            'tarde' => ['12:00', '17:59'],
                            'noite' => ['18:00', '23:59'],
                        ];

                        $period = $data['period'] ?? null;
                        if (is_string($period) && isset($periodRanges[$period])) {
                            [$start, $end] = $periodRanges[$period];
                            $query->where('start_time', '>=', $start)
                                ->where('start_time', '<=', $end);
                        }

                        if (! empty($data['from'])) {
                            $query->where('start_time', '>=', $data['from']);
                        }

                        if (! empty($data['until'])) {
                            $query->where('end_time', '<=', $data['until']);
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $labels = [
                            'madrugada' => 'Madrugada',
                            'manha' => 'Manhã',
                            'tarde' => 'Tarde',
                            'noite' => 'Noite',
                        ];

                        if (! empty($data['period']) && isset($labels[$data['period']])) {
                            $indicators[] = 'Turno: ' . $labels[$data['period']];
                        }
                        if (! empty($data['from'])) {
                            $indicators[] = 'Início ≥ ' . $data['from'];
                        }
                        if (! empty($data['until'])) {
                            $indicators[] = 'Fim ≤ ' . $data['until'];
                        }

                        return $indicators;
                    }),

                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Todos')
                    ->trueLabel('Somente ativos')
                    ->falseLabel('Somente inativos'),
            ])
            ->defaultSort('start_time')
            ->headerActions([
                CreateAction::make()
                    ->label('Novo Programa')
                    ->using(function (array $data): Model {
                        $days = array_values(array_unique($data['days_of_week'] ?? []));
                        unset($data['days_of_week']);

                        $firstRecord = null;
                        foreach ($days as $day) {
                            $record = $this->getOwnerRecord()->schedules()->create([
                                ...$data,
                                'day_of_week' => (int) $day,
                            ]);
                            $firstRecord ??= $record;
                        }

                        return $firstRecord ?? $this->getOwnerRecord()->schedules()->create($data);
                    }),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Excluir selecionados'),
                ]),
            ]);
    }
}
