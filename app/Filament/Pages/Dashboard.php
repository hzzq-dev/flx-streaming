<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->compact()
                    ->schema([
                        Select::make('period')
                            ->label('Período das métricas')
                            ->inlineLabel()
                            ->options([
                                'all' => 'Todo o período (acumulado)',
                                'today' => 'Hoje',
                                '7d' => 'Últimos 7 dias',
                                '30d' => 'Últimos 30 dias',
                                'custom' => 'Período personalizado',
                            ])
                            ->default('all')
                            ->selectablePlaceholder(false)
                            ->live(),

                        DatePicker::make('start_date')
                            ->label('De')
                            ->inlineLabel()
                            ->default(now()->subDays(7)->toDateString())
                            ->visible(fn (Get $get): bool => $get('period') === 'custom')
                            ->live(),

                        DatePicker::make('end_date')
                            ->label('Até')
                            ->inlineLabel()
                            ->default(now()->toDateString())
                            ->visible(fn (Get $get): bool => $get('period') === 'custom')
                            ->live(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
