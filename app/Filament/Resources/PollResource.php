<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PollResource\Pages;
use App\Models\Poll;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class PollResource extends Resource
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Conteúdo';
protected static ?string $model = Poll::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Enquetes';

    protected static ?string $modelLabel = 'Enquete';

    protected static ?string $pluralModelLabel = 'Enquetes';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Resultado Parcial / Final')
                    ->visible(fn (?Poll $record): bool => $record !== null)
                    ->schema([
                        Placeholder::make('results_overview')
                            ->label('')
                            ->content(function (?Poll $record): HtmlString {
                                if (! $record) {
                                    return new HtmlString('');
                                }

                                $options = $record->options()->get();
                                $total = (int) $options->sum('votes_count');

                                if ($options->isEmpty()) {
                                    return new HtmlString('<p class="text-sm text-gray-500">Nenhuma opção cadastrada.</p>');
                                }

                                $html = '<div style="display:flex;flex-direction:column;gap:12px;">';
                                $html .= '<div style="font-size:13px;font-weight:600;opacity:0.85;">Total computado: ' . $total . ' ' . ($total === 1 ? 'voto' : 'votos') . '</div>';

                                foreach ($options as $opt) {
                                    $votes = (int) $opt->votes_count;
                                    $percent = $total > 0 ? round(($votes / $total) * 100, 1) : 0;
                                    $label = e($opt->label);

                                    $html .= '<div style="border:1px solid rgba(156,163,175,0.25);border-radius:10px;padding:10px 12px;">';
                                    $html .= '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;font-size:14px;">';
                                    $html .= '<strong>' . $label . '</strong>';
                                    $html .= '<span><strong>' . $percent . '%</strong> (' . $votes . ' ' . ($votes === 1 ? 'voto' : 'votos') . ')</span>';
                                    $html .= '</div>';
                                    $html .= '<div style="width:100%;height:8px;background:rgba(156,163,175,0.2);border-radius:999px;overflow:hidden;">';
                                    $html .= '<div style="width:' . $percent . '%;height:100%;background:#dc2626;border-radius:999px;"></div>';
                                    $html .= '</div>';
                                    $html .= '</div>';
                                }

                                $html .= '</div>';

                                return new HtmlString($html);
                            })
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Configuração da Enquete')
                    ->schema([
                        TextInput::make('title')
                            ->label('Pergunta / Título')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Descrição / Contexto (opcional)')
                            ->rows(2)
                            ->columnSpanFull(),

                        Select::make('video_id')
                            ->label('Vincular a um Vídeo ou Transmissão ao Vivo')
                            ->relationship('video', 'title')
                            ->searchable()
                            ->preload()
                            ->helperText('Deixe em branco para exibir na Home. Selecione um vídeo/live para exibir na página de assistir.')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Enquete ativa')
                            ->default(true),

                        Toggle::make('show_results_before_vote')
                            ->label('Mostrar parcial antes de votar')
                            ->default(false),

                        DateTimePicker::make('starts_at')
                            ->label('Início (opcional)')
                            ->seconds(false),

                        DateTimePicker::make('ends_at')
                            ->label('Encerramento (opcional)')
                            ->seconds(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Opções de Resposta')
                    ->schema([
                        Repeater::make('options')
                            ->label('Opções')
                            ->relationship()
                            ->schema([
                                TextInput::make('label')
                                    ->label('Texto da opção')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('votes_count')
                                    ->label('Votos')
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('sort_order')
                                    ->label('Ordem')
                                    ->numeric()
                                    ->default(0),
                            ])
                            ->orderColumn('sort_order')
                            ->defaultItems(2)
                            ->minItems(2)
                            ->addActionLabel('Adicionar opção')
                            ->columns(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Pergunta')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('video.title')
                    ->label('Local / Vídeo')
                    ->placeholder('Home (Geral)')
                    ->badge()
                    ->color(fn ($state) => $state ? 'info' : 'gray'),

                TextColumn::make('leading_option')
                    ->label('Mais votada')
                    ->getStateUsing(function (Poll $record): string {
                        $options = $record->options;
                        $total = (int) $options->sum('votes_count');
                        if ($total === 0 || $options->isEmpty()) {
                            return 'Sem votos';
                        }

                        $top = $options->sortByDesc('votes_count')->first();
                        $pct = round(((int) $top->votes_count / $total) * 100, 1);

                        return "{$top->label} ({$pct}%)";
                    }),

                TextColumn::make('options_sum_votes_count')
                    ->label('Total de Votos')
                    ->sum('options', 'votes_count')
                    ->sortable()
                    ->alignCenter(),

                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('ends_at')
                    ->label('Encerra em')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sem prazo')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Ativas'),

                Filter::make('home_only')
                    ->label('Apenas Home')
                    ->query(fn (Builder $query) => $query->whereNull('video_id')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPolls::route('/'),
            'create' => Pages\CreatePoll::route('/create'),
            'edit' => Pages\EditPoll::route('/{record}/edit'),
        ];
    }
}