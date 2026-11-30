<?php

namespace App\Filament\Resources\HeroBanners\Schemas;

use App\Models\RadioStation;
use App\Models\Video;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HeroBannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Textos e Botão (Lado Esquerdo)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Título superior')
                            ->placeholder('Ex: Especial do Mês no Fluxo')
                            ->required()
                            ->maxLength(120)
                            ->live(debounce: 350),

                        TextInput::make('headline')
                            ->label('Chamada principal (Grande)')
                            ->placeholder('Ex: Maratona 100% Gratuita')
                            ->maxLength(120)
                            ->live(debounce: 350),

                        TextInput::make('subtitle')
                            ->label('Subtítulo')
                            ->placeholder('Ex: em títulos selecionados')
                            ->maxLength(150)
                            ->live(debounce: 350),

                        TextInput::make('highlight_label')
                            ->label('Texto de destaque colorido (Opcional)')
                            ->placeholder('Ex: Seleção especial da semana')
                            ->maxLength(100)
                            ->live(debounce: 350),

                        TextInput::make('cta_label')
                            ->label('Texto do botão')
                            ->default('Mais detalhes')
                            ->maxLength(40)
                            ->live(debounce: 350),

                        TextInput::make('cta_url')
                            ->label('Link do botão')
                            ->placeholder('Ex: #cat-filmes ou https://...')
                            ->maxLength(255)
                            ->live(debounce: 350),
                    ])
                    ->columnSpanFull(),

                Section::make('Cards de Vídeos ou Rádios (Lado Direito — até 3 itens)')
                    ->schema([
                        Select::make('video_ids')
                            ->label('Vídeos em destaque no banner')
                            ->multiple()
                            ->maxItems(3)
                            ->searchable()
                            ->preload()
                            ->live()
                            ->options(fn () => Video::where('is_published', true)
                                ->orderBy('title')
                                ->pluck('title', 'id'))
                            ->helperText('Escolha até 3 vídeos. O banner puxa automaticamente o pôster vertical e o logo de cada um.'),

                        Select::make('radio_ids')
                            ->label('Rádios em destaque no banner (Opcional)')
                            ->multiple()
                            ->maxItems(3)
                            ->searchable()
                            ->preload()
                            ->live()
                            ->options(fn () => RadioStation::where('is_published', true)
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->helperText('Escolha de 1 a 3 rádios. O banner exibe os cards delas com capa, logo e acesso direto para ouvir.'),
                    ])
                    ->columnSpanFull(),

                Section::make('Visual, Fundo e Rodapé')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('background_image')
                            ->label('Imagem de fundo (Opcional — 1920x600)')
                            ->image()
                            ->disk('public')
                            ->directory('banners')
                            ->visibility('public')
                            ->live()
                            ->columnSpanFull(),

                        ColorPicker::make('bg_color_from')
                            ->label('Cor principal do fundo (Esquerda)')
                            ->default('#c2410c')
                            ->live(debounce: 250),

                        ColorPicker::make('bg_color_to')
                            ->label('Cor secundária do fundo (Direita)')
                            ->default('#18181b')
                            ->live(debounce: 250),

                        TextInput::make('footnote_top')
                            ->label('Nota discreta superior (Canto inferior direito)')
                            ->placeholder('Ex: Disponível por tempo limitado')
                            ->live(debounce: 350),

                        TextInput::make('footnote_bottom')
                            ->label('Nota discreta inferior (Canto inferior direito)')
                            ->placeholder('Ex: Verifique a classificação etária')
                            ->live(debounce: 350),

                        TextInput::make('sort_order')
                            ->label('Ordem de exibição')
                            ->numeric()
                            ->default(0),

                        Select::make('hero_shadow')
                            ->label('Sombra do destaque')
                            ->placeholder('Padrão do site (Personalização)')
                            ->options([
                                'none' => 'Sem sombra',
                                'soft' => 'Sombra suave',
                                'medium' => 'Sombra média',
                                'strong' => 'Sombra forte',
                            ])
                            ->native(false)
                            ->live(),

                        Toggle::make('is_active')
                            ->label('Banner ativo no carrossel')
                            ->default(true),
                    ])
                    ->columnSpanFull(),

                Section::make('Pré-visualização do Banner')
                    ->description('Atualiza automaticamente conforme você preenche os campos acima (aproximação fiel da exibição na Home).')
                    ->schema([
                        View::make('filament.components.hero-banner-preview')->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
