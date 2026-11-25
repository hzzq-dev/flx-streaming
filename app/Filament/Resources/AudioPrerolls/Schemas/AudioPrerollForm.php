<?php

namespace App\Filament\Resources\AudioPrerolls\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AudioPrerollForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Anúncio em Áudio (Pre-roll)')
                    ->description('Envie o spot/áudio que toca antes da emissora ou episódio de áudio.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Título / Anunciante')
                                    ->required()
                                    ->placeholder('Ex.: Patrocínio Jornal O Sul'),

                                TextInput::make('click_url')
                                    ->label('URL de destino (opcional)')
                                    ->url()
                                    ->placeholder('https://exemplo.com/promocao'),
                            ]),

                        FileUpload::make('audio_path')
                            ->label('Arquivo de áudio do pre-roll (MP3, AAC, WAV, OGG)')
                            ->disk('public')
                            ->directory('audio/prerolls')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/aac', 'audio/ogg', 'audio/wav', 'audio/mp4'])
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Segmentação e Regras de Exibição')
                    ->description('Defina onde, com qual frequência e por qual prioridade este pre-roll será tocado.')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('radio_station_id')
                                    ->label('Emissora específica')
                                    ->relationship('station', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Todas as emissoras (Global)'),

                                Select::make('target_type')
                                    ->label('Aplicar em')
                                    ->options([
                                        'all' => 'Ao vivo e Episódios/Podcasts',
                                        'live_stream' => 'Apenas Rádio ao Vivo',
                                        'episodes' => 'Apenas Episódios / Podcasts',
                                    ])
                                    ->default('all')
                                    ->required(),

                                TextInput::make('cooldown_minutes')
                                    ->label('Intervalo mínimo (minutos)')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->required()
                                    ->helperText('0 = toca sempre ao iniciar; >0 = aguarda X minutos entre anúncios.'),
                            ]),

                        Grid::make(4)
                            ->schema([
                                Toggle::make('is_active')
                                    ->label('Ativo')
                                    ->default(true)
                                    ->required(),

                                Toggle::make('is_skippable')
                                    ->label('Permitir pular')
                                    ->default(false),

                                TextInput::make('skip_after_seconds')
                                    ->label('Pular após (seg)')
                                    ->numeric()
                                    ->default(5)
                                    ->minValue(1),

                                TextInput::make('priority')
                                    ->label('Prioridade')
                                    ->numeric()
                                    ->default(0)
                                    ->helperText('Maior número tem prioridade.'),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}