<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppearanceSettings extends Page
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static ?string $navigationLabel = 'Personalização';

    protected static ?string $title = 'Personalização Visual da Home';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.appearance-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SiteSetting::current()->theme());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Ativação')
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Ativar personalização visual no site')
                            ->helperText('Desative a qualquer momento para voltar ao tema padrão do Fluxo.'),
                    ])
                    ->columnSpanFull(),

                Section::make('Cores Gerais')
                    ->schema([
                        ColorPicker::make('bg_color')
                            ->label('Cor de fundo da página'),

                        ColorPicker::make('text_color')
                            ->label('Cor principal das letras'),

                        ColorPicker::make('accent_color')
                            ->label('Cor de destaque (botões / selos)'),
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
                                '12' => 'Arredondado (12px)',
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
