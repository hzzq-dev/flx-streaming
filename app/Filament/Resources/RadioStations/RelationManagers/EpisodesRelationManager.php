<?php

namespace App\Filament\Resources\RadioStations\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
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

                FileUpload::make('audio_path')
                    ->label('Arquivo de áudio (MP3, AAC, M4A, OGG, WAV)')
                    ->disk('public')
                    ->directory('audio/episodes')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/aac', 'audio/ogg', 'audio/wav', 'audio/mp4', 'audio/x-m4a'])
                    ->required()
                    ->columnSpanFull(),

                FileUpload::make('cover_path')
                    ->label('Capa do episódio (opcional — usa a da emissora se vazio)')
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
                    ->circular(),

                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable(),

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