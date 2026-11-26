<?php

namespace App\Filament\Resources\RadioStations\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RadioStationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informações da Emissora')
                    ->description('Cadastre a emissora, identificador na URL e status de exibição.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome da emissora')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set, ?string $old): void {
                                        if (filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),

                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->helperText('Usado na URL da emissora (ex.: radio-sul-fm).'),
                            ]),

                        Textarea::make('description')
                            ->label('Descrição')
                            ->rows(3)
                            ->default(null)
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([
                                Toggle::make('is_published')
                                    ->label('Publicado')
                                    ->default(true)
                                    ->required(),

                                Toggle::make('is_live_enabled')
                                    ->label('Stream ao vivo ativo')
                                    ->default(true)
                                    ->required(),

                                TextInput::make('sort_order')
                                    ->label('Ordem de exibição')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Transmissão ao Vivo, Capa e Logo')
                    ->description('Informe a URL do stream de áudio ao vivo e envie a capa e/ou logo da emissora.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('stream_url')
                                    ->label('URL do stream ao vivo')
                                    ->url()
                                    ->placeholder('https://exemplo.com/stream.mp3')
                                    ->helperText('Link direto do stream de áudio (MP3, AAC, HLS/M3U8, etc.).'),

                                Select::make('live_format')
                                    ->label('Formato do stream')
                                    ->options([
                                        'stream' => 'Stream contínuo (MP3/AAC)',
                                        'hls' => 'HLS (M3U8)',
                                        'mp3' => 'Áudio MP3',
                                    ])
                                    ->default('stream')
                                    ->required(),
                            ]),

                        Grid::make(2)
                            ->schema([
                                FileUpload::make('cover_path')
                                    ->label('Capa da emissora')
                                    ->image()
                                    ->disk('public')
                                    ->directory('audio/stations')
                                    ->imageEditor()
                                    ->nullable(),

                                FileUpload::make('logo_path')
                                    ->label('Logo da emissora (opcional)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('audio/stations/logos')
                                    ->imageEditor()
                                    ->nullable(),
                            ])
                            ->columnSpanFull(),

                        ColorPicker::make('accent_color')
                            ->label('Cor de destaque da emissora (opcional)')
                            ->helperText('Personaliza a borda, o fundo (sem capa) e o botão Ouvir Ao Vivo deste card na Home.')
                            ->nullable(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
