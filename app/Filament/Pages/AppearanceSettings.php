<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppearanceSettings extends Page
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Aparência & Menus';
protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static ?string $navigationLabel = 'Personalização';

    protected static ?string $title = 'Personalização Visual do Site';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.appearance-settings';

    public ?array $data = [];

    public static function presets(): array
    {
        return [
            'cinema_dark' => [
                'bg_color' => '#09090b',
                'surface_color' => '#141419',
                'text_color' => '#f4f4f5',
                'muted_text_color' => '#a1a1aa',
                'accent_color' => '#e50914',
                'border_color' => '#ffffff',
                'border_opacity' => 10,
                'nav_bg_color' => '#09090b',
                'nav_opacity' => 92,
                'nav_text_color' => '#e4e4e7',
                'nav_style' => 'pill',
                'card_radius' => '12',
                'card_hover_scale' => 'subtle',
                'card_shadow' => 'strong',
                'font_family' => 'Outfit',
                'rail_bg_color' => '#141419',
                'rail_opacity' => 0,
                'glass_color' => '#18181b',
                'glass_opacity' => 85,
                'glass_blur' => 14,
                'radio_btn_bg_color' => '#e50914',
                'radio_btn_text_color' => '#ffffff',
            ],
            'glass_modern' => [
                'bg_color' => '#0b1120',
                'surface_color' => '#1e293b',
                'text_color' => '#f8fafc',
                'muted_text_color' => '#94a3b8',
                'accent_color' => '#38bdf8',
                'border_color' => '#94a3b8',
                'border_opacity' => 22,
                'nav_bg_color' => '#0f172a',
                'nav_opacity' => 75,
                'nav_text_color' => '#e2e8f0',
                'nav_style' => 'pill',
                'card_radius' => '16',
                'card_hover_scale' => 'subtle',
                'card_shadow' => 'soft',
                'font_family' => 'Plus Jakarta Sans',
                'rail_bg_color' => '#1e293b',
                'rail_opacity' => 35,
                'glass_color' => '#1e293b',
                'glass_opacity' => 65,
                'glass_blur' => 18,
                'radio_btn_bg_color' => '#0284c7',
                'radio_btn_text_color' => '#ffffff',
            ],
            'emerald_night' => [
                'bg_color' => '#07110d',
                'surface_color' => '#0f1f19',
                'text_color' => '#ecfdf5',
                'muted_text_color' => '#9ca3af',
                'accent_color' => '#10b981',
                'border_color' => '#34d399',
                'border_opacity' => 18,
                'nav_bg_color' => '#07110d',
                'nav_opacity' => 88,
                'nav_text_color' => '#d1fae5',
                'nav_style' => 'underline',
                'card_radius' => '12',
                'card_hover_scale' => 'subtle',
                'card_shadow' => 'soft',
                'font_family' => 'Space Grotesk',
                'rail_bg_color' => '#0f1f19',
                'rail_opacity' => 25,
                'glass_color' => '#0f1f19',
                'glass_opacity' => 75,
                'glass_blur' => 12,
                'radio_btn_bg_color' => '#059669',
                'radio_btn_text_color' => '#ffffff',
            ],
            'editorial_light' => [
                'bg_color' => '#f5f2eb',
                'surface_color' => '#ffffff',
                'text_color' => '#1c1917',
                'muted_text_color' => '#57534e',
                'accent_color' => '#dc2626',
                'border_color' => '#1c1917',
                'border_opacity' => 12,
                'nav_bg_color' => '#faf8f3',
                'nav_opacity' => 95,
                'nav_text_color' => '#292524',
                'nav_style' => 'minimal',
                'card_radius' => '8',
                'card_hover_scale' => 'subtle',
                'card_shadow' => 'soft',
                'font_family' => 'Inter',
                'rail_bg_color' => '#ffffff',
                'rail_opacity' => 55,
                'glass_color' => '#ffffff',
                'glass_opacity' => 85,
                'glass_blur' => 10,
                'radio_btn_bg_color' => '#dc2626',
                'radio_btn_text_color' => '#ffffff',
            ],
        ];
    }

    public function mount(): void
    {
        $this->form->fill(SiteSetting::current()->theme());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Ativação e Presets Prontos')
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Ativar personalização visual no site')
                            ->helperText('Desative a qualquer momento para voltar ao tema padrão do Fluxo.'),

                        Select::make('preset')
                            ->label('Aplicar tema pronto (Preset)')
                            ->options([
                                'custom' => 'Personalizado (manual)',
                                'cinema_dark' => 'Cinema Dark (Preto + Vermelho)',
                                'glass_modern' => 'Glass Moderno (Azul + Vidro)',
                                'emerald_night' => 'Noite Esmeralda (Verde + Escuro)',
                                'editorial_light' => 'Editorial Claro (Papel + Vermelho)',
                            ])
                            ->default('custom')
                            ->live()
                            ->afterStateUpdated(function (?string $state, callable $set): void {
                                $presets = self::presets();
                                if (! $state || ! isset($presets[$state])) {
                                    return;
                                }
                                $set('enabled', true);
                                foreach ($presets[$state] as $key => $value) {
                                    $set($key, $value);
                                }
                            })
                            ->native(false)
                            ->helperText('Ao escolher um preset, os campos abaixo são preenchidos automaticamente. Clique em Salvar para aplicar.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Cores Gerais e Bordas')
                    ->schema([
                        ColorPicker::make('bg_color')
                            ->label('Fundo da página'),

                        ColorPicker::make('surface_color')
                            ->label('Fundo dos cards / superfícies'),

                        ColorPicker::make('accent_color')
                            ->label('Cor de destaque (botões / selos)'),

                        ColorPicker::make('text_color')
                            ->label('Cor principal das letras'),

                        ColorPicker::make('muted_text_color')
                            ->label('Cor de textos secundários'),

                        ColorPicker::make('border_color')
                            ->label('Cor das bordas'),

                        TextInput::make('border_opacity')
                            ->label('Opacidade das bordas (0 a 100%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Tipografia e Efeitos nos Cards')
                    ->schema([
                        Select::make('font_family')
                            ->label('Fonte principal do site')
                            ->options([
                                'system' => 'Padrão do sistema (mais leve)',
                                'Inter' => 'Inter (Moderna / Clean)',
                                'Outfit' => 'Outfit (Streaming / Geométrica)',
                                'Plus Jakarta Sans' => 'Plus Jakarta Sans (Editorial / Tech)',
                                'Poppins' => 'Poppins (Arredondada)',
                                'Montserrat' => 'Montserrat (Forte / Destaque)',
                                'Space Grotesk' => 'Space Grotesk (Moderna / Bold)',
                            ])
                            ->native(false),

                        Select::make('card_hover_scale')
                            ->label('Efeito ao passar o mouse nos cards')
                            ->options([
                                'none' => 'Sem zoom',
                                'subtle' => 'Zoom sutil (1.03x)',
                                'strong' => 'Zoom destaque (1.06x)',
                            ])
                            ->native(false),

                        Select::make('card_shadow')
                            ->label('Sombra dos cards')
                            ->options([
                                'none' => 'Sem sombra',
                                'soft' => 'Sombra suave',
                                'strong' => 'Sombra profunda',
                            ])
                            ->native(false),

                        Select::make('hero_shadow')
                            ->label('Sombra dos destaques')
                            ->options([
                                'none' => 'Sem sombra',
                                'soft' => 'Sombra suave',
                                'medium' => 'Sombra média',
                                'strong' => 'Sombra forte (padrão)',
                            ])
                            ->native(false),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Menu Superior (Navbar)')
                    ->schema([
                        ColorPicker::make('nav_bg_color')
                            ->label('Cor de fundo do menu'),

                        TextInput::make('nav_opacity')
                            ->label('Opacidade do menu (0 a 100%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),

                        ColorPicker::make('nav_text_color')
                            ->label('Cor das letras do menu'),

                        Select::make('nav_style')
                            ->label('Formato dos itens do menu')
                            ->options([
                                'pill' => 'Pílula (Arredondado)',
                                'square' => 'Retangular (Canto reto)',
                                'underline' => 'Sublinhado minimalista',
                                'minimal' => 'Texto limpo (sem fundo)',
                            ])
                            ->native(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Trilhas, Cantos e Transparência (Vidro)')
                    ->schema([
                        Select::make('card_radius')
                            ->label('Arredondamento dos cantos (cards e blocos)')
                            ->options([
                                '0' => 'Reto (0px)',
                                '6' => 'Sutil (6px)',
                                '8' => 'Moderado (8px)',
                                '12' => 'Arredondado (12px)',
                                '16' => 'Suave (16px)',
                                '20' => 'Bem arredondado (20px)',
                            ])
                            ->native(false),

                        ColorPicker::make('rail_bg_color')
                            ->label('Cor de fundo das trilhas'),

                        TextInput::make('rail_opacity')
                            ->label('Opacidade do fundo das trilhas (0 = transparente)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),

                        ColorPicker::make('glass_color')
                            ->label('Cor da transparência (cards / player)'),

                        TextInput::make('glass_opacity')
                            ->label('Intensidade da transparência (0 a 100%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),

                        TextInput::make('glass_blur')
                            ->label('Desfoque / Blur do vidro (px)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(30)
                            ->suffix('px'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Identidade e Logo (Cabeçalho)')
                    ->description('Envie um logo em imagem (PNG/SVG/WebP) ou personalize o texto exibido no topo do site.')
                    ->schema([
                        FileUpload::make('brand_logo')
                            ->label('Logo em imagem (opcional)')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->helperText('Se preenchido, substitui o texto FLUXO no cabeçalho.')
                            ->nullable(),

                        TextInput::make('brand_text')
                            ->label('Texto da marca (quando sem imagem)')
                            ->default('FLUXO')
                            ->maxLength(40),

                        TextInput::make('brand_logo_height')
                            ->label('Altura do logo (px)')
                            ->numeric()
                            ->minValue(20)
                            ->maxValue(80)
                            ->default(32)
                            ->suffix('px'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Controles do Player de Vídeo')
                    ->description('Escolha quais recursos extras aparecem na página de reprodução de vídeo.')
                    ->schema([
                        Toggle::make('player_show_share')
                            ->label('Mostrar botão Compartilhar')
                            ->default(true),

                        Toggle::make('player_show_embed')
                            ->label('Mostrar botão Incorporar (Embed)')
                            ->default(true),

                        Toggle::make('player_show_ends_at')
                            ->label('Mostrar aviso "Termina às..."')
                            ->default(true),

                        Toggle::make('player_show_miniplayer')
                            ->label('Ativar mini-player flutuante')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Botão Player de Rádios')
                    ->schema([
                        ColorPicker::make('radio_btn_bg_color')
                            ->label('Cor de fundo do botão'),

                        ColorPicker::make('radio_btn_text_color')
                            ->label('Cor do texto / ícone'),

                        TextInput::make('radio_btn_icon')
                            ->label('Ícone do botão')
                            ->placeholder('Ex: ▶ 🎙️ 📻 🔊 🎧')
                            ->helperText('Substitui o ▶ no botão Ouvir Ao Vivo.')
                            ->maxLength(16),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Barra de Progresso das Rádios')
                    ->description('Personalize a linha que indica o andamento do programa no ar nos cards e na página da emissora.')
                    ->schema([
                        Toggle::make('radio_progress_enabled')
                            ->label('Exibir barra de progresso')
                            ->default(true),

                        Toggle::make('radio_progress_use_station_color')
                            ->label('Usar a cor de destaque de cada rádio')
                            ->helperText('Se a emissora não tiver cor definida, usa a cor padrão ao lado.')
                            ->default(false),

                        ColorPicker::make('radio_progress_color')
                            ->label('Cor padrão da barra')
                            ->default('#f59e0b'),

                        Select::make('radio_progress_height')
                            ->label('Espessura da barra')
                            ->options([
                                '2' => 'Ultra fina (2px)',
                                '3' => 'Fina (3px)',
                                '4' => 'Padrão (4px)',
                                '6' => 'Grossa (6px)',
                            ])
                            ->default('4')
                            ->native(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $settings = SiteSetting::current();
        $settings->update(['theme_settings' => $state]);

        Notification::make()
            ->title('Personalização salva com sucesso!')
            ->success()
            ->send();
    }

    public function resetDefaults(): void
    {
        $defaults = SiteSetting::defaultTheme();
        SiteSetting::current()->update(['theme_settings' => $defaults]);
        $this->form->fill($defaults);

        Notification::make()
            ->title('Visual restaurado para o padrão.')
            ->success()
            ->send();
    }
}