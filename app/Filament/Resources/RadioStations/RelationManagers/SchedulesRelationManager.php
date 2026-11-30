<?php

namespace App\Filament\Resources\RadioStations\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\BulkActionGroup;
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
use Filament\Tables\Table;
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
                    ->placeholder('—'),

                TextColumn::make('day_of_week')
                    ->label('Dia')
                    ->formatStateUsing(fn ($state): string => match ((string) $state) {
                        '1' => 'Segunda',
                        '2' => 'Terça',
                        '3' => 'Quarta',
                        '4' => 'Quinta',
                        '5' => 'Sexta',
                        '6' => 'Sábado',
                        '0' => 'Domingo',
                        default => 'Todos os dias',
                    }),

                TextColumn::make('start_time')
                    ->label('Início'),

                TextColumn::make('end_time')
                    ->label('Fim'),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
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
