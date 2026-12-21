<?php

namespace App\Filament\Resources\RadioStations\RelationManagers;

use App\Models\AudioEpisode;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class EpisodesRelationManager extends RelationManager
{
    protected static string $relationship = 'episodes';

    protected static ?string $title = 'Áudios e Podcasts';

    protected static ?string $modelLabel = 'Episódio';

    protected static ?string $pluralModelLabel = 'Episódios';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Título do áudio / episódio')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, callable $set): void {
                                if (filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required(),
                    ])
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('Descrição')
                    ->rows(3)
                    ->default(null)
                    ->columnSpanFull(),

                Select::make('source_type')
                    ->label('Origem do episódio')
                    ->options([
                        'file' => 'Arquivo de áudio (MP3, AAC, M4A, OGG, WAV)',
                        'youtube' => 'YouTube (sem preroll)',
                    ])
                    ->default('file')
                    ->native(false)
                    ->live()
                    ->required()
                    ->columnSpanFull(),

                FileUpload::make('audio_path')
                    ->label('Arquivo de áudio (MP3, AAC, M4A, OGG, WAV)')
                    ->disk('public')
                    ->directory('audio/episodes')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/aac', 'audio/ogg', 'audio/wav', 'audio/mp4', 'audio/x-m4a'])
                    ->visible(fn (Get $get): bool => ($get('source_type') ?? 'file') !== 'youtube')
                    ->required(fn (Get $get): bool => ($get('source_type') ?? 'file') !== 'youtube')
                    ->dehydrated(fn (Get $get): bool => ($get('source_type') ?? 'file') !== 'youtube')
                    ->columnSpanFull(),

                TextInput::make('youtube_url')
                    ->label('Link ou ID do YouTube')
                    ->placeholder('https://www.youtube.com/watch?v=... ou ID de 11 caracteres')
                    ->helperText('Episódios do YouTube abrem no player oficial em mini-janela e pulam automaticamente qualquer preroll (local ou VAST).')
                    ->visible(fn (Get $get): bool => ($get('source_type') ?? 'file') === 'youtube')
                    ->required(fn (Get $get): bool => ($get('source_type') ?? 'file') === 'youtube')
                    ->dehydrated(fn (Get $get): bool => ($get('source_type') ?? 'file') === 'youtube')
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (blank($value)) {
                            return;
                        }
                        if (AudioEpisode::extractYoutubeId((string) $value) === null) {
                            $fail('Informe uma URL válida do YouTube (watch, youtu.be, shorts, live, embed) ou o ID de 11 caracteres.');
                        }
                    })
                    ->columnSpanFull(),

                FileUpload::make('cover_path')
                    ->label('Capa do episódio (opcional — usa a do YouTube ou da emissora se vazio)')
                    ->image()
                    ->disk('public')
                    ->directory('audio/episodes/covers')
                    ->imageEditor()
                    ->nullable()
                    ->columnSpanFull(),

                Grid::make(3)
                    ->schema([
                        TextInput::make('duration')
                            ->label('Duração')
                            ->placeholder('Ex.: 38:20'),

                        TextInput::make('sort_order')
                            ->label('Ordem')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        Toggle::make('is_published')
                            ->label('Publicado')
                            ->default(true)
                            ->required(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Capa')
                    ->disk('public')
                    ->defaultImageUrl(fn (AudioEpisode $record): ?string => $record->cover_src)
                    ->circular(),

                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('origem')
                    ->label('Origem')
                    ->state(fn (AudioEpisode $record): string => $record->is_youtube ? 'YouTube' : 'Áudio')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'YouTube' ? 'danger' : 'gray'),

                TextColumn::make('duration')
                    ->label('Duração')
                    ->placeholder('—'),

                IconColumn::make('is_published')
                    ->label('Publicado')
                    ->boolean(),

                TextColumn::make('plays_count')
                    ->label('Reproduções')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make()->label('Novo Áudio / Episódio'),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ]);
    }
}
