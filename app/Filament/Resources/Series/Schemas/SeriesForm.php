<?php

namespace App\Filament\Resources\Series\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SeriesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informações da Série')
                    ->description('Defina o título, o endereço amigável e a visibilidade no catálogo.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Título')
                                    ->required(),

                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->helperText('Identificador na URL da série (ex.: 30-dias-para-o-natal).'),
                            ]),

                        Textarea::make('description')
                            ->label('Descrição')
                            ->rows(4)
                            ->default(null)
                            ->columnSpanFull(),

                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_published')
                                    ->label('Publicado')
                                    ->helperText('Quando ativado, a série fica visível no catálogo público e acessível pela URL.')
                                    ->required(),

                                TextInput::make('sort_order')
                                    ->label('Ordem de exibição')
                                    ->required()
                                    ->numeric()
                                    ->default(0),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Capas e Mídia')
                    ->description('Faça o upload das imagens usadas para divulgar a série.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                FileUpload::make('poster_url')
                                    ->label('Pôster')
                                    ->image()
                                    ->disk('public')
                                    ->directory('series/posters')
                                    ->imageEditor()
                                    ->nullable(),

                                FileUpload::make('backdrop_url')
                                    ->label('Imagem de fundo')
                                    ->image()
                                    ->disk('public')
                                    ->directory('series/backdrops')
                                    ->imageEditor()
                                    ->nullable(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}