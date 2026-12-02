<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeSectionResource\Pages;
use App\Models\HomeSection;
use App\Models\Poll;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HomeSectionResource extends Resource
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Aparência & Menus';
protected static ?string $model = HomeSection::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Layout da Home';

    protected static ?string $modelLabel = 'Bloco da Home';

    protected static ?string $pluralModelLabel = 'Blocos da Home';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Configuração do Bloco')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome interno / Rótulo')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('icon')
                            ->label('Ícone da trilha (opcional)')
                            ->placeholder('Ex: 🔥 🎙️ 🎬 📺 ⭐')
                            ->helperText('Aparece ao lado do título da trilha na Home.')
                            ->maxLength(32),

                        Select::make('type')
                            ->label('Tipo de bloco')
                            ->options(HomeSection::TYPES)
                            ->required()
                            ->live()
                            ->native(false),

                        Select::make('category_id')
                            ->label('Categoria / Programa')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->visible(fn ($get): bool => in_array($get('type'), ['category_rail', 'live_radios'], true))
                            ->required(fn ($get): bool => $get('type') === 'category_rail')
                            ->helperText('Escolha qual categoria será exibida neste trilho.')
                            ->columnSpanFull(),

                                                Select::make('poll_id')
                            ->label('Enquete no trilho / bloco (opcional)')
                            ->options(function (): array {
                                return Poll::query()
                                    ->orderByDesc('is_active')
                                    ->orderByDesc('id')
                                    ->get()
                                    ->mapWithKeys(function (Poll $poll): array {
                                        $status = $poll->is_active ? 'Ativa' : 'Inativa';
                                        $scope = $poll->video_id ? "Vídeo #{$poll->video_id}" : 'Home';

                                        return [$poll->id => "#{$poll->id} — {$poll->title} ({$status} · {$scope})"];
                                    })
                                    ->all();
                            })
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Nenhuma / Automático')
                            ->visible(fn ($get): bool => in_array($get('type'), ['category_rail', 'live_radios', 'polls'], true))
                            ->helperText('No Trilho de Categoria, insere esta enquete como um card dentro do trilho na posição indicada.'),

                        TextInput::make('poll_position')
                            ->label('Posição da enquete na trilha (1º, 2º, 3º...)')
                            ->numeric()
                            ->minValue(1)
                            ->default(2)
                            ->placeholder('Ex: 1, 2, 3...')
                            ->visible(fn ($get): bool => in_array($get('type'), ['category_rail', 'live_radios'], true))
                            ->helperText('Ex: 1 = 1º card da trilha, 2 = 2º card, 3 = 3º card.'),
                        Textarea::make('ad_code')
                            ->label('Código HTML / JS de Publicidade (apenas para blocos do tipo Publicidade)')
                            ->rows(6)
                            ->helperText('Aceita tags GAM/GPT, AdSense ou HTML/JS de banner. Não é exibido para assinantes VIP.')
                            ->visible(fn ($get): bool => $get('type') === 'ad_slot')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Exibir bloco na Home')
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label('Ordem')
                            ->numeric()
                            ->default(fn (): int => ((int) HomeSection::max('sort_order')) + 1),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('name')
                    ->label('Bloco')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state): string => HomeSection::TYPES[$state] ?? $state)
                    ->badge(),

                TextColumn::make('category.name')
                    ->label('Categoria')
                    ->placeholder('—')
                    ->toggleable(),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Ativos'),
            ])
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHomeSections::route('/'),
            'create' => Pages\CreateHomeSection::route('/create'),
            'edit' => Pages\EditHomeSection::route('/{record}/edit'),
        ];
    }
}
