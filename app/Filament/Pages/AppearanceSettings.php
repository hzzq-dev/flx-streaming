<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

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
                Tabs::make('PersonalizacaoTabs')
                    ->tabs([
                        Tab::make('Geral e Cores')
                            ->schema([
                                Section::make('Ativação e Presets Prontos')
                                    ->schema([
                                        Toggle::make('enabled')
                                            ->label('Ativar personalização visual no site')
                                            ->helperText('Desative a qualquer momento para voltar ao tema padrão do Fluxo.'),

                                        Select::make('preset')
                                            ->label('Aplicar tema pronto (Preset)')
                                            ->options(fn (): array => self::presetOptions())
                                            ->default('custom')
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, callable $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $presets = self::presets();
                                                if (isset($presets[$state])) {
                                                    $set('enabled', true);
                                                    foreach ($presets[$state] as $key => $value) {
                                                        $set($key, $value);
                                                    }

                                                    return;
                                                }

                                                $saved = self::savedPresets();
                                                if (isset($saved[$state]['values']) && is_array($saved[$state]['values'])) {
                                                    $restored = array_merge(
                                                        SiteSetting::defaultTheme(),
                                                        $saved[$state]['values'],
                                                        ['preset' => $state],
                                                    );
                                                    $this->form->fill($restored);
                                                }
                                            })
                                            ->native(false)
                                            ->helperText('Escolha um preset pronto ou um dos seus presets salvos para preencher os campos abaixo. Clique em Salvar Personalização para aplicar no site.'),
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
                            ]),

                        Tab::make('Visual e Cards')
                            ->schema([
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

                                Section::make('Ícone do App (PWA) e Favicon')
                                    ->description('Envie uma imagem quadrada (recomendado 512x512 PNG ou maior). Ao salvar, o ícone do app, o ícone adaptável do Android (com margem de segurança), o ícone do iPhone (sem transparência) e o favicon são gerados automaticamente. Dica: prefira um símbolo/monograma; logotipos largos (palavra inteira) perdem as bordas nos ícones circulares do Android.')
                                    ->schema([
                                        FileUpload::make('pwa_icon')
                                            ->label('Ícone do App / Favicon (512x512)')
                                            ->image()
                                            ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                                            ->rules(['dimensions:min_width=512,min_height=512'])
                                            ->validationMessages([
                                                'dimensions' => 'O ícone precisa ter no mínimo 512×512 pixels.',
                                            ])
                                            ->disk('public')
                                            ->directory('branding')
                                            ->helperText('Atualiza automaticamente icon-512/192, icon-maskable-512/192, apple-touch-icon, favicon.png, favicon.ico, manifest e cache do Service Worker.')
                                            ->nullable(),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Players e Rádios')
                            ->schema([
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
                                        ColorPicker::make('jornal_title_color')
                                            ->label('Cor do Box do Jornal (Acervo)')
                                            ->default('#0074e8'),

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
                            ]),

                        Tab::make('Card Rewind')
                            ->schema([
                                Section::make('Ativação, Textos e Marca')
                                    ->description('Personalize o card compartilhável do Meu Rewind (gerado nos formatos Quadrado 1080×1080 e Stories 1080×1920).')
                                    ->schema([
                                        Toggle::make('rewind_card_enabled')
                                            ->label('Ativar gerador de card compartilhável no Meu Rewind')
                                            ->default(true)
                                            ->columnSpanFull(),

                                        TextInput::make('rewind_card_badge')
                                            ->label('Selo superior')
                                            ->default('RETROSPECTIVA FLUXO')
                                            ->maxLength(40),

                                        TextInput::make('rewind_card_title')
                                            ->label('Título principal do card')
                                            ->default('Meu Rewind')
                                            ->maxLength(50),

                                        TextInput::make('rewind_card_subtitle')
                                            ->label('Subtítulo')
                                            ->default('O que eu assisti e ouvi na plataforma')
                                            ->maxLength(90),

                                        TextInput::make('rewind_card_cta')
                                            ->label('Frase de chamada (rodapé esquerdo)')
                                            ->default('Descubra o seu em flx.xyz.br')
                                            ->maxLength(70),

                                        TextInput::make('rewind_card_footer')
                                            ->label('Domínio / etiqueta (rodapé direito)')
                                            ->default('flx.xyz.br')
                                            ->maxLength(40),

                                        FileUpload::make('rewind_card_logo')
                                            ->label('Logo exclusiva do card (opcional)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('branding/rewind')
                                            ->helperText('Se vazio, usa automaticamente o logo ou texto da marca configurado na aba Visual e Cards.')
                                            ->nullable(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),

                                Section::make('Fundo e Paleta de Cores')
                                    ->schema([
                                        Select::make('rewind_card_bg_type')
                                            ->label('Tipo de fundo')
                                            ->options([
                                                'gradient' => 'Degradê (2 cores)',
                                                'solid' => 'Cor sólida',
                                                'image' => 'Imagem personalizada',
                                            ])
                                            ->default('gradient')
                                            ->native(false),

                                        TextInput::make('rewind_card_overlay_opacity')
                                            ->label('Escurecimento sobre a imagem de fundo')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(90)
                                            ->default(55)
                                            ->suffix('%')
                                            ->helperText('Usado quando o fundo for imagem personalizada.'),

                                        ColorPicker::make('rewind_card_bg_start')
                                            ->label('Cor de fundo inicial (ou cor sólida)')
                                            ->default('#0f1018'),

                                        ColorPicker::make('rewind_card_bg_end')
                                            ->label('Cor de fundo final (para degradê)')
                                            ->default('#2b091c'),

                                        ColorPicker::make('rewind_card_accent_color')
                                            ->label('Cor de destaque principal')
                                            ->default('#ec007b'),

                                        ColorPicker::make('rewind_card_secondary_color')
                                            ->label('Cor de destaque secundária')
                                            ->default('#f59e0b'),

                                        ColorPicker::make('rewind_card_surface_color')
                                            ->label('Cor dos boxes internos')
                                            ->default('#141821'),

                                        ColorPicker::make('rewind_card_text_color')
                                            ->label('Cor principal dos textos')
                                            ->default('#ffffff'),

                                        FileUpload::make('rewind_card_bg_image')
                                            ->label('Imagem de fundo do card (opcional)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('branding/rewind')
                                            ->helperText('Recomendado: imagem vertical ou quadrada de alta resolução (mín. 1080px).')
                                            ->nullable()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),

                                Section::make('Elementos Exibidos no Card')
                                    ->description('Escolha quais informações e destaques entram automaticamente na arte gerada pelo usuário.')
                                    ->schema([
                                        Toggle::make('rewind_card_show_user')
                                            ->label('Mostrar nome e avatar do usuário')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_member_since')
                                            ->label('Mostrar "No Fluxo desde..."')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_watch_time')
                                            ->label('Bloco: Tempo assistido (vídeos)')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_radio_time')
                                            ->label('Bloco: Tempo ouvindo rádio')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_polls')
                                            ->label('Bloco: Enquetes respondidas')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_curadoria')
                                            ->label('Bloco: Curadoria (favoritos / ver depois)')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_top_video')
                                            ->label('Destaque: Vídeo mais assistido')
                                            ->default(true),

                                        Toggle::make('rewind_card_show_top_radio')
                                            ->label('Destaque: Rádio mais ouvida')
                                            ->default(true),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);

        $saved = self::savedPresets();
        $savedGroup = [];

        foreach ($saved as $key => $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? $key));
            if ($label !== '') {
                $savedGroup[(string) $key] = $label;
            }
        }

        if ($savedGroup === []) {
            return $builtIn;
        }

        return [
            'Meus Presets Salvos' => $savedGroup,
            'Presets Prontos' => $builtIn,
        ];
    }

    public static function savedPresets(): array
    {
        $raw = SiteSetting::current()->theme_settings;
        if (! is_array($raw) || ! is_array($raw['saved_presets'] ?? null)) {
            return [];
        }

        return $raw['saved_presets'];
    }

    public static function presetOptions(): array
    {
        $builtIn = [
            'custom' => 'Personalizado (manual)',
            'cinema_dark' => 'Cinema Dark (Preto + Vermelho)',
            'glass_modern' => 'Glass Moderno (Azul + Vidro)',
            'emerald_night' => 'Noite Esmeralda (Verde + Escuro)',
            'editorial_light' => 'Editorial Claro (Papel + Vermelho)',
        ];

        $saved = self::savedPresets();
        $savedGroup = [];

        foreach ($saved as $key => $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? $key));
            if ($label !== '') {
                $savedGroup[(string) $key] = $label;
            }
        }

        if ($savedGroup === []) {
            return $builtIn;
        }

        return [
            'Meus Presets Salvos' => $savedGroup,
            'Presets Prontos' => $builtIn,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save_preset')
                ->label('Salvar como Preset')
                ->icon('heroicon-o-bookmark')
                ->color('primary')
                ->modalHeading('Salvar configuração atual como Preset')
                ->modalDescription('Guarde um nome para esta configuração e volte para ela quando quiser após fazer testes.')
                ->modalSubmitActionLabel('Salvar Preset')
                ->schema([
                    TextInput::make('preset_name')
                        ->label('Nome do preset')
                        ->placeholder('Ex.: Visual Oficial, Natal 2026, Teste Escuro')
                        ->helperText('Se usar um nome que já existe, o preset anterior será atualizado.')
                        ->required()
                        ->maxLength(60),

                    Toggle::make('apply_now')
                        ->label('Também aplicar no site agora')
                        ->helperText('Se desmarcado, apenas guarda a cópia na lista de presets sem alterar o que está no ar.')
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    $name = trim((string) ($data['preset_name'] ?? ''));
                    if ($name === '') {
                        return;
                    }

                    $slug = Str::slug($name);
                    $key = 'saved_' . ($slug !== '' ? $slug : substr(md5($name), 0, 8));

                    $state = $this->form->getState();
                    $values = $state;
                    unset($values['preset'], $values['saved_presets'], $values['header_menu']);

                    $settings = SiteSetting::current();
                    $existing = is_array($settings->theme_settings) ? $settings->theme_settings : [];
                    $savedPresets = is_array($existing['saved_presets'] ?? null) ? $existing['saved_presets'] : [];

                    $savedPresets[$key] = [
                        'label' => $name,
                        'updated_at' => now()->format('d/m/Y H:i'),
                        'values' => $values,
                    ];

                    if (! empty($data['apply_now'])) {
                        $cleanState = $state;
                        unset($cleanState['saved_presets'], $cleanState['header_menu']);
                        $existing = array_merge($existing, $cleanState, ['preset' => $key]);
                    }

                    $existing['saved_presets'] = $savedPresets;
                    $settings->update(['theme_settings' => $existing]);

                    $this->data['preset'] = $key;

                    Notification::make()
                        ->title("Preset \"{$name}\" salvo!")
                        ->body('Você já pode selecioná-lo em "Aplicar tema pronto (Preset)".')
                        ->success()
                        ->send();
                }),

            Action::make('delete_preset')
                ->label('Excluir Preset')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->outlined()
                ->visible(fn (): bool => self::savedPresets() !== [])
                ->modalHeading('Excluir preset salvo')
                ->modalSubmitActionLabel('Excluir')
                ->schema([
                    Select::make('preset_key')
                        ->label('Escolha o preset para remover')
                        ->options(function (): array {
                            $opts = [];
                            foreach (self::savedPresets() as $k => $item) {
                                if (is_array($item)) {
                                    $opts[(string) $k] = trim((string) ($item['label'] ?? $k));
                                }
                            }

                            return $opts;
                        })
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    $key = (string) ($data['preset_key'] ?? '');
                    if ($key === '') {
                        return;
                    }

                    $settings = SiteSetting::current();
                    $existing = is_array($settings->theme_settings) ? $settings->theme_settings : [];
                    $savedPresets = is_array($existing['saved_presets'] ?? null) ? $existing['saved_presets'] : [];

                    if (! isset($savedPresets[$key])) {
                        return;
                    }

                    $removedLabel = (string) ($savedPresets[$key]['label'] ?? $key);
                    unset($savedPresets[$key]);

                    $existing['saved_presets'] = $savedPresets;
                    if (($existing['preset'] ?? null) === $key) {
                        $existing['preset'] = 'custom';
                    }

                    $settings->update(['theme_settings' => $existing]);

                    if (($this->data['preset'] ?? null) === $key) {
                        $this->data['preset'] = 'custom';
                    }

                    Notification::make()
                        ->title("Preset \"{$removedLabel}\" excluído.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        unset($state['saved_presets'], $state['header_menu']);

        $settings = SiteSetting::current();
        $existing = is_array($settings->theme_settings) ? $settings->theme_settings : [];
        $previousPwaIcon = is_string($existing['pwa_icon'] ?? null) ? $existing['pwa_icon'] : null;

        $merged = array_merge($existing, $state);
        $settings->update(['theme_settings' => $merged]);

        $newPwaIcon = is_string($merged['pwa_icon'] ?? null) ? $merged['pwa_icon'] : null;
        $iconsUpdated = false;

        if (filled($newPwaIcon) && $newPwaIcon !== $previousPwaIcon) {
            $iconsUpdated = $this->syncPwaIcons($newPwaIcon);
        }

        $this->syncPwaTheme($settings->theme());

        Notification::make()
            ->title($iconsUpdated ? 'Personalização salva e ícones do PWA atualizados!' : 'Personalização salva com sucesso!')
            ->success()
            ->send();
    }

    protected function syncPwaIcons(string $relativePath): bool
    {
        $sourcePath = \Illuminate\Support\Facades\Storage::disk('public')->path($relativePath);
        if (! is_file($sourcePath)) {
            return false;
        }

        $iconsDir = public_path('icons');
        if (! is_dir($iconsDir)) {
            @mkdir($iconsDir, 0755, true);
        }

        $generate = static function (string $src, string $dest, int $size, string $format = 'png'): bool {
            if (class_exists(\Imagick::class)) {
                try {
                    $img = new \Imagick($src);
                    $img->setImageBackgroundColor(new \ImagickPixel('transparent'));
                    $w = $img->getImageWidth();
                    $h = $img->getImageHeight();
                    if ($w > 0 && $h > 0 && $w !== $h) {
                        $side = min($w, $h);
                        $img->cropImage($side, $side, (int) floor(($w - $side) / 2), (int) floor(($h - $side) / 2));
                        $img->setImagePage(0, 0, 0, 0);
                    }
                    $img->resizeImage($size, $size, \Imagick::FILTER_LANCZOS, 1);
                    $img->stripImage();
                    $img->setImageFormat($format === 'ico' ? 'ico' : 'png');
                    $ok = $img->writeImage($dest);
                    $img->clear();
                    $img->destroy();

                    return (bool) $ok;
                } catch (\Throwable $e) {
                    // Fallback para GD abaixo
                }
            }

            $raw = @file_get_contents($src);
            if ($raw === false) {
                return false;
            }
            $srcImg = @imagecreatefromstring($raw);
            if (! $srcImg) {
                return false;
            }

            $w = imagesx($srcImg);
            $h = imagesy($srcImg);
            $side = min($w, $h);
            $srcX = (int) floor(($w - $side) / 2);
            $srcY = (int) floor(($h - $side) / 2);

            $dstImg = imagecreatetruecolor($size, $size);
            imagealphablending($dstImg, false);
            imagesavealpha($dstImg, true);
            $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
            imagefill($dstImg, 0, 0, $transparent);
            imagecopyresampled($dstImg, $srcImg, 0, 0, $srcX, $srcY, $size, $size, $side, $side);

            if ($format === 'ico') {
                ob_start();
                imagepng($dstImg);
                $pngData = (string) ob_get_clean();
                $dimByte = $size >= 256 ? 0 : $size;
                $icoHeader = pack('vvvCCCCvvVV', 0, 1, 1, $dimByte, $dimByte, 0, 0, 1, 32, strlen($pngData), 22);
                $ok = file_put_contents($dest, $icoHeader . $pngData) !== false;
            } else {
                $ok = imagepng($dstImg, $dest, 6);
            }

            imagedestroy($srcImg);
            imagedestroy($dstImg);

            return (bool) $ok;
        };

        $ok512 = $generate($sourcePath, public_path('icons/icon-512.png'), 512, 'png');
        $ok192 = $generate($sourcePath, public_path('icons/icon-192.png'), 192, 'png');
        $generate($sourcePath, public_path('favicon.png'), 64, 'png');
        $generate($sourcePath, public_path('favicon.ico'), 32, 'ico');

        if (! $ok512 || ! $ok192) {
            return false;
        }

        // Derivados do icon-512 já gerado (GD): opacos e com a arte dentro da zona segura.
        // - apple-touch-icon: o iOS pinta transparência de preto e aplica a própria máscara.
        // - maskable: máscaras circulares do Android cortam o que está fora de ~80% centrais.
        $icon512 = public_path('icons/icon-512.png');
        if (! $this->makeSafeIcon($icon512, public_path('icons/apple-touch-icon.png'), 180, 1.0)) {
            $generate($sourcePath, public_path('icons/apple-touch-icon.png'), 180, 'png'); // sem GD: comportamento antigo
        }
        $this->makeSafeIcon($icon512, public_path('icons/icon-maskable-512.png'), 512, 0.80);
        $this->makeSafeIcon($icon512, public_path('icons/icon-maskable-192.png'), 192, 0.80);

        $ver = time();

        // Atualiza query string de versão nos ícones do manifest.webmanifest
        $manifestPath = public_path('manifest.webmanifest');
        if (is_file($manifestPath)) {
            $manifestRaw = file_get_contents($manifestPath);
            if ($manifestRaw !== false) {
                $manifestUpdated = preg_replace(
                    '/(\/icons\/icon-(?:maskable-)?(?:192|512)\.png)(\?v=\d+)?/',
                    '$1?v=' . $ver,
                    $manifestRaw
                );
                if (is_string($manifestUpdated)) {
                    $this->writeFileAtomic($manifestPath, $manifestUpdated);
                }
            }
        }

        // Incrementa CACHE_NAME no Service Worker para invalidar cache antigo do PWA
        $swPath = public_path('sw.js');
        if (is_file($swPath)) {
            $swRaw = file_get_contents($swPath);
            if ($swRaw !== false) {
                $swUpdated = preg_replace(
                    "/const CACHE_NAME = '[^']+';/",
                    "const CACHE_NAME = 'fluxo-pwa-v{$ver}';",
                    $swRaw,
                    1
                );
                if (is_string($swUpdated)) {
                    $this->writeFileAtomic($swPath, $swUpdated);
                }
            }
        }

        return true;
    }

    /**
     * Grava em arquivo temporário e renomeia: uma requisição simultânea nunca lê
     * manifest.webmanifest / sw.js pela metade (um sw.js truncado quebra o PWA inteiro).
     */
    protected function writeFileAtomic(string $path, string $contents): bool
    {
        $tmp = $path . '.tmp' . getmypid();
        if (@file_put_contents($tmp, $contents, LOCK_EX) === false) {
            return @file_put_contents($path, $contents) !== false;
        }
        @chmod($tmp, 0644);
        if (! @rename($tmp, $path)) {
            @unlink($tmp);

            return @file_put_contents($path, $contents) !== false;
        }

        return true;
    }

    /**
     * Gera um ícone OPACO a partir de um PNG (o icon-512.png já gerado):
     *  - apara as margens transparentes e recorta o centro quadrado;
     *  - monta um fundo em gradiente vertical com as cores das bordas de cima/baixo da arte
     *    (cai para $fallbackBg se a arte não tiver pixels opacos nas bordas);
     *  - centraliza a arte ocupando $contentRatio do lado (1.0 = até a borda; 0.80 = zona segura do maskable).
     */
    protected function makeSafeIcon(string $srcPng, string $dest, int $size, float $contentRatio, string $fallbackBg = '#0a0a0c'): bool
    {
        if (! function_exists('imagecreatefrompng') || ! is_file($srcPng)) {
            return false;
        }

        $src = @imagecreatefrompng($srcPng);
        if (! $src) {
            return false;
        }
        if (function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($src);
        }

        if (function_exists('imagecropauto')) {
            $trimmed = @imagecropauto($src, IMG_CROP_TRANSPARENT);
            if ($trimmed !== false) {
                imagedestroy($src);
                $src = $trimmed;
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        if ($side < 16) {
            imagedestroy($src);

            return false;
        }
        $srcX = (int) floor(($w - $side) / 2);
        $srcY = (int) floor(($h - $side) / 2);

        // média das cores OPACAS numa faixa (x0..x1, y0..y1) da área recortada
        $sample = static function ($img, int $x0, int $x1, int $y0, int $y1): ?array {
            $r = $g = $b = $n = 0;
            for ($y = $y0; $y < $y1; $y++) {
                for ($x = $x0; $x < $x1; $x++) {
                    $c = imagecolorat($img, $x, $y);
                    if ((($c >> 24) & 0x7F) > 8) {
                        continue; // transparente ou borda suavizada
                    }
                    $r += ($c >> 16) & 0xFF;
                    $g += ($c >> 8) & 0xFF;
                    $b += $c & 0xFF;
                    $n++;
                }
            }

            return $n > 0 ? [intdiv($r, $n), intdiv($g, $n), intdiv($b, $n)] : null;
        };

        $band = max(2, (int) round($side * 0.05));
        $inset = (int) round($side * 0.02);
        $x0 = $srcX + (int) round($side * 0.25);
        $x1 = $srcX + (int) round($side * 0.75);
        $top = $sample($src, $x0, $x1, $srcY + $inset, $srcY + $inset + $band);
        $bottom = $sample($src, $x0, $x1, $srcY + $side - $inset - $band, $srcY + $side - $inset);

        $fallback = sscanf(ltrim($fallbackBg, '#'), '%2x%2x%2x') ?: [10, 10, 12];
        $top = $top ?? $bottom ?? $fallback;
        $bottom = $bottom ?? $top;

        $target = max(1, (int) round($size * max(0.1, min(1.0, $contentRatio))));
        $offset = intdiv($size - $target, 2);

        // O degradê acompanha a arte: começa na borda de cima dela, termina na de baixo e fica
        // constante fora (sem "retângulo" visível quando a arte é reduzida para a zona segura).
        $canvas = imagecreatetruecolor($size, $size);
        for ($y = 0; $y < $size; $y++) {
            $t = $target > 1 ? max(0.0, min(1.0, ($y - $offset) / ($target - 1))) : 0.0;
            $color = imagecolorallocate(
                $canvas,
                (int) round($top[0] + ($bottom[0] - $top[0]) * $t),
                (int) round($top[1] + ($bottom[1] - $top[1]) * $t),
                (int) round($top[2] + ($bottom[2] - $top[2]) * $t)
            );
            imagefilledrectangle($canvas, 0, $y, $size - 1, $y, $color);
        }

        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $src, $offset, $offset, $srcX, $srcY, $target, $target, $side, $side);

        $ok = imagepng($canvas, $dest, 6);
        imagedestroy($src);
        imagedestroy($canvas);

        return (bool) $ok;
    }

    public function syncPwaTheme(array $theme): array
    {
        $hex = static function ($value, string $fallback): string {
            if (! is_string($value)) {
                return $fallback;
            }
            $v = strtolower(trim($value));

            return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $v) ? $v : $fallback;
        };

        $enabled = ! empty($theme['enabled']);
        $bgColor = $enabled ? $hex($theme['bg_color'] ?? null, '#0a0a0c') : '#0a0a0c';
        $themeColor = $enabled ? $hex($theme['nav_bg_color'] ?? ($theme['bg_color'] ?? null), $bgColor) : '#0a0a0c';
        $textColor = $enabled ? $hex($theme['text_color'] ?? null, '#ffffff') : '#ffffff';
        $mutedColor = $enabled ? $hex($theme['muted_text_color'] ?? null, '#a1a1aa') : '#a1a1aa';
        $accentColor = $enabled ? $hex($theme['accent_color'] ?? null, '#ec007b') : '#ec007b';

        // 1. Atualiza background_color e theme_color no manifest.webmanifest
        $manifestPath = public_path('manifest.webmanifest');
        if (is_file($manifestPath)) {
            $manifestRaw = file_get_contents($manifestPath);
            $manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
            if (is_array($manifest)) {
                $changed = ($manifest['background_color'] ?? null) !== $bgColor
                    || ($manifest['theme_color'] ?? null) !== $themeColor;
                if ($changed) {
                    $manifest['background_color'] = $bgColor;
                    $manifest['theme_color'] = $themeColor;
                    $encoded = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    if (is_string($encoded)) {
                        $this->writeFileAtomic($manifestPath, $encoded . "\n");
                    }
                }
            }
        }

        // 2. Atualiza cores da tela offline em public/sw.js (e só muda CACHE_NAME se houver alteração)
        $swPath = public_path('sw.js');
        if (is_file($swPath)) {
            $swRaw = file_get_contents($swPath);
            if (is_string($swRaw)) {
                $swUpdated = $swRaw;
                $swUpdated = (string) preg_replace(
                    '/(body\s*\{[^}]*background:\s*)#[0-9a-fA-F]{3,8}(;\s*color:\s*)#[0-9a-fA-F]{3,8}(;)/',
                    '${1}' . $bgColor . '${2}' . $textColor . '${3}',
                    $swUpdated,
                    1
                );
                $swUpdated = (string) preg_replace(
                    '/(h1\s*\{\s*color:\s*)#[0-9a-fA-F]{3,8}(;)/',
                    '${1}' . $accentColor . '${2}',
                    $swUpdated,
                    1
                );
                $swUpdated = (string) preg_replace(
                    '/(p\s*\{\s*color:\s*)#[0-9a-fA-F]{3,8}(;)/',
                    '${1}' . $mutedColor . '${2}',
                    $swUpdated,
                    1
                );
                $swUpdated = (string) preg_replace(
                    '/(button\s*\{\s*background:\s*)#[0-9a-fA-F]{3,8}(;\s*color:\s*)#[0-9a-fA-F]{3,8}(;)/',
                    '${1}' . $textColor . '${2}' . $bgColor . '${3}',
                    $swUpdated,
                    1
                );

                if ($swUpdated !== $swRaw) {
                    $ver = time();
                    $swUpdated = (string) preg_replace(
                        "/const CACHE_NAME = '[^']+';/",
                        "const CACHE_NAME = 'fluxo-pwa-v{$ver}';",
                        $swUpdated,
                        1
                    );
                    $this->writeFileAtomic($swPath, $swUpdated);
                }
            }
        }

        return compact('enabled', 'bgColor', 'themeColor', 'textColor', 'mutedColor', 'accentColor');
    }
    public function resetDefaults(): void
    {
        $settings = SiteSetting::current();
        $existing = is_array($settings->theme_settings) ? $settings->theme_settings : [];
        $defaults = SiteSetting::defaultTheme();

        if (isset($existing['saved_presets'])) {
            $defaults['saved_presets'] = $existing['saved_presets'];
        }
        if (isset($existing['header_menu'])) {
            $defaults['header_menu'] = $existing['header_menu'];
        }

        $settings->update(['theme_settings' => $defaults]);
        $this->form->fill($defaults);
        $this->syncPwaTheme($settings->theme());

        Notification::make()
            ->title('Visual restaurado para o padrão.')
            ->success()
            ->send();
    }
}