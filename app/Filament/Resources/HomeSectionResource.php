<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeSectionResource\Pages;
use App\Models\HomeSection;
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
                            ->visible(fn ($get): bool => $get('type') === 'category_rail')
                            ->required(fn ($get): bool => $get('type') === 'category_rail')
                            ->helperText('Escolha qual categoria será exibida neste trilho.')
                            ->columnSpanFull(),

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
