<?php

namespace App\Filament\Resources\Videos\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class VideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Vídeo')
                    ->tabs([
                        Tab::make('Essencial')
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

                                Select::make('category_id')
                                    ->label('Categoria')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                TextInput::make('duration')
                                    ->label('Duração')
                                    ->placeholder('Ex: 15 min'),

                                Select::make('age_rating')
                                    ->label('Classificação Indicativa')
                                    ->options([
                                        'L'  => 'L — Livre para todos os públicos',
                                        '10' => '10 anos',
                                        '12' => '12 anos',
                                        '14' => '14 anos',
                                        '16' => '16 anos',
                                        '18' => '18 anos',
                                    ])
                                    ->default('L')
                                    ->required(),

                                Toggle::make('is_kids')
                                    ->label('Conteúdo Infantil (Crianças)')
                                    ->helperText('Vídeos Livres (L) ou marcados como Infantil aparecem para menores de 18 anos.')
                                    ->default(false),

                                Toggle::make('requires_pin')
                                    ->label('Requer PIN')
                                    ->helperText('Exige PIN de 4 dígitos do controle parental para reproduzir este vídeo.')
                                    ->default(false),

                                Textarea::make('description')
                                    ->label('Sinopse')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('Mídia & Imagens')
                            ->schema([
                                TextInput::make('video_url')
                                    ->label('URL do Vídeo MP4 ou HLS (.m3u8) (Cloudflare R2)')
                                    ->trim()
                                    ->url()
                                    ->required()
                                    ->columnSpanFull(),

                                TextInput::make('trailer_url')
                                    ->label('URL do Trailer MP4 (Opcional)')
                                    ->helperText('Se ficar vazio, o destaque usará o próprio vídeo principal.')
                                    ->url()
                                    ->columnSpanFull(),

                                FileUpload::make('subtitle_path')
                                    ->label('Legenda (.vtt)')
                                    ->disk('public')
                                    ->directory('subtitles')
                                    ->acceptedFileTypes(['text/vtt', 'text/plain', '.vtt'])
                                    ->helperText('Opcional. Envie um arquivo de legenda no formato WebVTT (.vtt).')
                                    ->columnSpanFull(),

                                FileUpload::make('poster_url')
                                    ->label('Capa Vertical (Poster 2:3)')
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('posters')
                                    ->maxSize(2048),

                                FileUpload::make('backdrop_url')
                                    ->label('Banner Horizontal (Destaque 16:9)')
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('backdrops')
                                    ->maxSize(4096),

                                FileUpload::make('logo_url')
                                    ->label('Logo do Programa (PNG/WebP transparente)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('logos')
                                    ->maxSize(2048),
                            ])
                            ->columns(2),

                        Tab::make('Série / Playlist')
                            ->schema([
                                Select::make('series_id')
                                    ->label('Série / Playlist (Opcional)')
                                    ->relationship('series', 'title')
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->nullable()
                                    ->columnSpanFull(),

                                TextInput::make('season_number')
                                    ->label('Temporada')
                                    ->numeric()
                                    ->minValue(1)
                                    ->placeholder('Ex: 1')
                                    ->visible(fn (Get $get): bool => filled($get('series_id'))),

                                TextInput::make('episode_number')
                                    ->label('Episódio')
                                    ->numeric()
                                    ->minValue(1)
                                    ->placeholder('Ex: 1')
                                    ->visible(fn (Get $get): bool => filled($get('series_id'))),
                            ])
                            ->columns(2),

                        Tab::make('Publicação & Destaques')
                            ->schema([
                                Toggle::make('is_published')
                                    ->label('Publicado')
                                    ->default(true),

                                DateTimePicker::make('published_at')
                                    ->label('Agendar publicação (opcional)')
                                    ->helperText('Deixe vazio para publicar imediatamente. Se informar data/hora futura, o vídeo só entra no ar a partir desse momento.')
                                    ->seconds(false)
                                    ->nullable(),

                                TextInput::make('sort_order')
                                    ->label('Ordem de exibição')
                                    ->required()
                                    ->numeric()
                                    ->default(0),

                                Toggle::make('is_live')
                                    ->label('Transmissão ao vivo (AO VIVO)')
                                    ->helperText('Exibe no trilho "Ao Vivo Agora" na Home com selo AO VIVO e desativa "Continuar assistindo". Funciona com HLS (.m3u8) ou YouTube.')
                                    ->default(false),

                                Toggle::make('is_featured')
                                    ->label('Destaque Principal (Hero Banner)')
                                    ->default(false),

                                Toggle::make('is_spotlight')
                                    ->label('Exibir em "Originais e exclusivos"')
                                    ->helperText('Mostra este vídeo no trilho vertical com expansão lateral na Home.')
                                    ->default(false),

                                Toggle::make('hero_autoplay')
                                    ->label('Rodar prévia em vídeo no Destaque')
                                    ->live()
                                    ->default(false),

                                TextInput::make('hero_preview_seconds')
                                    ->label('Tempo da prévia no Destaque (segundos)')
                                    ->helperText('Use 0 para rodar o vídeo/trailer inteiro.')
                                    ->numeric()
                                    ->default(10)
                                    ->visible(fn (Get $get): bool => (bool) $get('hero_autoplay')),

                                \Filament\Forms\Components\Select::make('hero_shadow')
                                    ->label('Sombra no Destaque')
                                    ->placeholder('Padrão do site (Personalização)')
                                    ->options([
                                        'none' => 'Sem sombra',
                                        'soft' => 'Sombra suave',
                                        'medium' => 'Sombra média',
                                        'strong' => 'Sombra forte',
                                    ])
                                    ->native(false),
                            ])
                            ->columns(2),

                        Tab::make('Anúncios (GAM / VMAP)')
                            ->schema([
                                TextInput::make('ad_format')
                                    ->label('Formato GAM (cust_params)')
                                    ->default('VIDEO 1')
                                    ->required(),

                                TextInput::make('midroll_times')
                                    ->label('Intervalos Mid-roll (opcional)')
                                    ->placeholder('Ex: 00:05:00, 00:15:00')
                                    ->helperText('Separe os horários por vírgula (HH:MM:SS). Gera VMAP automático com pré-roll + mid-rolls.'),

                                TextInput::make('vmap_url')
                                    ->label('URL VMAP personalizada (opcional)')
                                    ->url()
                                    ->helperText('Se preenchido, substitui o VMAP automático e a tag VAST padrão.')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
