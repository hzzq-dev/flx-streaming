<?php

namespace App\Filament\Resources\HeroBanners\Schemas;

use App\Models\RadioStation;
use App\Models\Video;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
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

                        Select::make('text_scale')
                            ->label('Tamanho da fonte (proporcional)')
                            ->options([
                                80 => '80% — Bem compacto',
                                90 => '90% — Compacto',
                                100 => '100% — Padrão (automático)',
                                110 => '110% — Um pouco maior',
                                120 => '120% — Grande',
                                130 => '130% — Extra grande',
                                145 => '145% — Bem grande',
                                160 => '160% — Máximo',
                            ])
                            ->default(100)
                            ->native(false)
                            ->live()
                            ->helperText('Multiplica título, chamada, subtítulo e destaque juntos. O ajuste automático continua evitando cortes em telas menores.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Cards de Vídeos, Rádios ou Jornal O Sul (Lado Direito — até 3 itens)')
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

                        Select::make('jornal_count')
                            ->label('Edições do Jornal O Sul no banner (Automático)')
                            ->options([
                                0 => 'Não exibir edições do Jornal',
                                1 => '1 capa — Edição do Dia (mais recente)',
                                2 => '2 capas — Últimas 2 edições',
                                3 => '3 capas — Últimas 3 edições',
                            ])
                            ->default(0)
                            ->native(false)
                            ->live()
                            ->helperText('Atualiza automaticamente com as capas publicadas mais recentes do Jornal O Sul.'),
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

                Section::make('Tempo de Exibição e Agendamento')
                    ->columns(3)
                    ->schema([
                        TextInput::make('display_seconds')
                            ->label('Tempo de exibição (segundos)')
                            ->numeric()
                            ->minValue(2)
                            ->maxValue(120)
                            ->placeholder('Padrão (8s)')
                            ->suffix('s')
                            ->helperText('Tempo que este banner fica na tela antes de passar para o próximo. Vazio = 8s.'),

                        DateTimePicker::make('starts_at')
                            ->label('Entra no ar em (opcional)')
                            ->seconds(false)
                            ->displayFormat('d/m/Y H:i')
                            ->native(false)
                            ->helperText('Deixe vazio para começar imediatamente.'),

                        DateTimePicker::make('ends_at')
                            ->label('Sai do ar em (opcional)')
                            ->seconds(false)
                            ->displayFormat('d/m/Y H:i')
                            ->native(false)
                            ->rule(static function ($get): \Closure {
                                return static function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $startsAt = $get('starts_at');
                                    if (blank($value) || blank($startsAt)) {
                                        return;
                                    }
                                    if (\Illuminate\Support\Carbon::parse($value)->lte(\Illuminate\Support\Carbon::parse($startsAt))) {
                                        $fail('A data de saída deve ser posterior à data de entrada.');
                                    }
                                };
                            })
                            ->helperText('Deixe vazio para não expirar.'),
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
