<?php

namespace App\Filament\Resources\Playlists;

use App\Filament\Resources\Playlists\Pages\CreatePlaylist;
use App\Filament\Resources\Playlists\Pages\EditPlaylist;
use App\Filament\Resources\Playlists\Pages\ListPlaylists;
use App\Models\Playlist;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PlaylistResource extends Resource
{
    protected static ?string $model = Playlist::class;

    protected static \UnitEnum|string|null $navigationGroup = 'Conteúdo';

    protected static ?int $navigationSort = 6;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-musical-note';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'Playlist';

    protected static ?string $pluralModelLabel = 'Playlists';

    protected static ?string $navigationLabel = 'Playlists';
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                \Filament\Schemas\Components\Tabs::make('PlaylistTabs')
                    ->tabs([
                        \Filament\Schemas\Components\Tabs\Tab::make('Informações')
                            ->icon('heroicon-o-musical-note')
                            ->schema([
                                Section::make('Informações da Playlist')
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Título')
                                            ->required()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),

                                        TextInput::make('slug')
                                            ->label('Slug (URL)')
                                            ->required()
                                            ->unique(ignoreRecord: true),

                                        Textarea::make('description')
                                            ->label('Descrição')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        FileUpload::make('cover_path')
                                            ->label('Capa da Playlist')
                                            ->image()
                                            ->disk('public')
                                            ->directory('playlists/covers')
                                            ->imageEditor(),

                                        ColorPicker::make('accent_color')
                                            ->label('Cor de Destaque (Botões e Player)')
                                            ->default('#e50914'),

                                        TextInput::make('sort_order')
                                            ->label('Ordem')
                                            ->numeric()
                                            ->default(0),

                                        Toggle::make('is_published')
                                            ->label('Publicada')
                                            ->default(true),
                                    ])
                                    ->columns(2),
                            ]),

                        \Filament\Schemas\Components\Tabs\Tab::make('Fundo do Cabeçalho')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Fundo do Cabeçalho da Playlist')
                                    ->description('Escolha entre degradê com duas cores, cor sólida ou imagem de fundo para o bloco principal.')
                                    ->schema([
                                        Select::make('hero_bg_type')
                                            ->label('Tipo de Fundo')
                                            ->options([
                                                'gradient' => 'Degradê (2 cores)',
                                                'solid' => 'Cor sólida',
                                                'image' => 'Imagem de fundo',
                                            ])
                                            ->default('gradient')
                                            ->live()
                                            ->required(),

                                        ColorPicker::make('hero_bg_color_start')
                                            ->label(fn (Get $get): string => $get('hero_bg_type') === 'solid' ? 'Cor Sólida de Fundo' : 'Cor Inicial do Degradê')
                                            ->helperText('Opcional no degradê: se ficar vazio, usa a Cor de Destaque automaticamente.')
                                            ->visible(fn (Get $get): bool => in_array($get('hero_bg_type') ?: 'gradient', ['gradient', 'solid'], true)),

                                        ColorPicker::make('hero_bg_color_end')
                                            ->label('Cor Final do Degradê')
                                            ->default('#121318')
                                            ->visible(fn (Get $get): bool => ($get('hero_bg_type') ?: 'gradient') === 'gradient'),

                                        FileUpload::make('hero_bg_image')
                                            ->label('Imagem de Fundo do Cabeçalho')
                                            ->image()
                                            ->disk('public')
                                            ->directory('playlists/hero-backgrounds')
                                            ->imageEditor()
                                            ->helperText('Recebe uma camada escura suave automática para manter o texto legível.')
                                            ->visible(fn (Get $get): bool => $get('hero_bg_type') === 'image')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),

                        \Filament\Schemas\Components\Tabs\Tab::make('Monetização')
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                Section::make('Monetização de Áudio (Pre-roll & Mid-roll)')
                                    ->description('Prioridade: Tag VAST da Playlist → Tag VAST de Áudio global (Configurações do Site) → fallback para Pre-rolls de Áudio locais.')
                                    ->schema([
                                        Toggle::make('enable_preroll')
                                            ->label('Ativar Pre-roll')
                                            ->helperText('Toca um anúncio de áudio antes da primeira faixa.')
                                            ->default(true),

                                        Toggle::make('enable_midroll')
                                            ->label('Ativar Mid-roll')
                                            ->helperText('Insere anúncio automaticamente entre as músicas.')
                                            ->live()
                                            ->default(true),

                                        TextInput::make('midroll_every_n_tracks')
                                            ->label('Mid-roll a cada quantas músicas?')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(20)
                                            ->default(2)
                                            ->visible(fn (Get $get): bool => (bool) $get('enable_midroll')),

                                        Textarea::make('vast_tag_url')
                                            ->label('Tag VAST específica (GAM — opcional)')
                                            ->helperText('Se ficar em branco, usa automaticamente a Tag VAST de Áudio global de Configurações do Site (com fallback para Pre-rolls de Áudio locais).')
                                            ->rows(2)
                                            ->placeholder('https://pubads.g.doubleclick.net/gampad/ads?...')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(3),
                            ]),

                        \Filament\Schemas\Components\Tabs\Tab::make('Faixas')
                            ->icon('heroicon-o-queue-list')
                            ->badge(fn (?Playlist $record): ?int => $record?->tracks()->count() ?: null)
                            ->schema([
                                Section::make('Faixas da Playlist')
                                    ->schema([
                                        Repeater::make('tracks')
                                            ->label('Músicas')
                                            ->relationship()
                                            ->orderColumn('sort_order')
                                            ->reorderable()
                                            ->collapsible()
                                            ->collapsed()
                                            ->itemLabel(fn (array $state): ?string => trim(($state['title'] ?? 'Nova faixa') . (! empty($state['is_ai_generated']) ? ' [IA]' : '')))
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label('Título da Faixa')
                                                    ->required(),

                                                TextInput::make('artist')
                                                    ->label('Artista / Projeto')
                                                    ->placeholder('Ex: Fluxo Originals'),

                                                TextInput::make('duration')
                                                    ->label('Duração')
                                                    ->placeholder('03:20'),

                                                Toggle::make('is_published')
                                                    ->label('Ativa')
                                                    ->default(true),

                                                FileUpload::make('audio_file')
                                                    ->label('Upload do Áudio (MP3/OGG/AAC)')
                                                    ->disk('public')
                                                    ->directory('playlists/tracks')
                                                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/aac', 'audio/mp4', 'audio/wav']),

                                                TextInput::make('audio_url')
                                                    ->label('ou URL Externa do Áudio (R2 / CDN)')
                                                    ->url()
                                                    ->placeholder('https://...'),

                                                FileUpload::make('cover_path')
                                                    ->label('Capa da Faixa (opcional)')
                                                    ->image()
                                                    ->disk('public')
                                                    ->directory('playlists/track-covers'),

                                                Toggle::make('is_ai_generated')
                                                    ->label('Gerada por IA')
                                                    ->helperText('Identifica a faixa como produzida por Inteligência Artificial.')
                                                    ->live()
                                                    ->default(false),

                                                TextInput::make('ai_tool')
                                                    ->label('Ferramenta de IA (opcional)')
                                                    ->placeholder('Ex: Suno, Udio, Google Gemini')
                                                    ->visible(fn (Get $get): bool => (bool) $get('is_ai_generated')),

                                                TextInput::make('ecad_notes')
                                                    ->label('Observação de Licença (uso interno)')
                                                    ->placeholder('Ex: Fonograma gerado por IA sob plano comercial')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2),
                                    ]),
                            ]),
                    ])
                    ->persistTabInQueryString(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Capa')
                    ->disk('public')
                    ->square(),

                TextColumn::make('title')
                    ->label('Playlist')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tracks_count')
                    ->label('Faixas')
                    ->counts('tracks')
                    ->sortable(),

                IconColumn::make('enable_preroll')
                    ->label('Pre-roll')
                    ->boolean(),

                IconColumn::make('enable_midroll')
                    ->label('Mid-roll')
                    ->boolean(),

                TextColumn::make('plays_count')
                    ->label('Plays')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_published')
                    ->label('Publicada')
                    ->boolean()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlaylists::route('/'),
            'create' => CreatePlaylist::route('/create'),
            'edit' => EditPlaylist::route('/{record}/edit'),
        ];
    }
}