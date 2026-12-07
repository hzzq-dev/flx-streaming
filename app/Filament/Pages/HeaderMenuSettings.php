<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class HeaderMenuSettings extends Page
{
    protected static \UnitEnum|string|null $navigationGroup = 'Aparência & Menus';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-bars-3';

    protected static ?string $navigationLabel = 'Menu do Topo';

    protected static ?string $title = 'Menu Principal (Cabeçalho)';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.header-menu-settings';

    public bool $useCustomItems = false;

    public bool $collapseNavOnMobileScroll = true;

    public string $menuBgColor = '';

    public string $menuTextColor = '';

    public string $menuActiveBgColor = '';

    public string $menuActiveTextColor = '';

    public string $menuFontFamily = '';

    public string $menuFontSize = '';

    public string $menuFontWeight = '';

    public array $items = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        $settings = SiteSetting::current();
        $rawTheme = $settings->theme_settings ?? [];
        $theme = is_array($rawTheme)
            ? $rawTheme
            : (json_decode((string) $rawTheme, true) ?: []);

        $cfg = is_array($theme['header_menu'] ?? null) ? $theme['header_menu'] : [];

        $this->useCustomItems = (bool) ($cfg['use_custom_items'] ?? false);
        $this->collapseNavOnMobileScroll = (bool) ($cfg['collapse_nav_on_mobile_scroll'] ?? true);
        $this->menuBgColor = (string) ($cfg['bg_color'] ?? '');
        $this->menuTextColor = (string) ($cfg['text_color'] ?? '');
        $this->menuActiveBgColor = (string) ($cfg['active_bg_color'] ?? '');
        $this->menuActiveTextColor = (string) ($cfg['active_text_color'] ?? '');
        $this->menuFontFamily = (string) ($cfg['font_family'] ?? '');
        $this->menuFontSize = (string) ($cfg['font_size'] ?? '');
        $this->menuFontWeight = (string) ($cfg['font_weight'] ?? '');

        $rawItems = (isset($cfg['items']) && is_array($cfg['items']) && count($cfg['items']) > 0)
            ? array_values($cfg['items'])
            : [
                ['label' => 'Início', 'url' => '/', 'dot_color' => '', 'active_text_color' => 'auto', 'new_tab' => false, 'active_pill' => true],
                ['label' => 'Rádios', 'url' => '/radios', 'dot_color' => '#dc2626', 'active_text_color' => 'auto', 'new_tab' => false, 'active_pill' => false],
                ['label' => 'Buscar', 'url' => '/buscar', 'dot_color' => '', 'active_text_color' => 'auto', 'new_tab' => false, 'active_pill' => false],
            ];

        $this->items = array_map(fn ($item) => [
            'label' => (string) ($item['label'] ?? 'Item'),
            'url' => (string) ($item['url'] ?? '/'),
            'dot_color' => (string) ($item['dot_color'] ?? ''),
            'active_text_color' => (string) ($item['active_text_color'] ?? 'auto'),
            'new_tab' => (bool) ($item['new_tab'] ?? false),
            'active_pill' => (bool) ($item['active_pill'] ?? false),
        ], $rawItems);
    }

    public function addItem(): void
    {
        $this->items[] = [
            'label' => 'Novo Link',
            'url' => '/',
            'dot_color' => '',
            'active_text_color' => 'auto',
            'new_tab' => false,
            'active_pill' => false,
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function moveUp(int $index): void
    {
        if ($index <= 0 || ! isset($this->items[$index])) {
            return;
        }
        [$this->items[$index - 1], $this->items[$index]] = [$this->items[$index], $this->items[$index - 1]];
    }

    public function moveDown(int $index): void
    {
        if (! isset($this->items[$index + 1])) {
            return;
        }
        [$this->items[$index + 1], $this->items[$index]] = [$this->items[$index], $this->items[$index + 1]];
    }

    private function sanitizeHexColor(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return '';
        }

        return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v) ? $v : '';
    }

    public function save(): void
    {
        $allowedFonts = ['', 'system', 'Inter', 'Outfit', 'Plus Jakarta Sans', 'Poppins', 'Montserrat', 'Space Grotesk'];
        $allowedSizes = ['', '12', '13', '14', '15', '16'];
        $allowedWeights = ['', '400', '500', '600', '700', '800'];
        $allowedActiveText = ['auto', '#ffffff', '#000000'];

        $this->menuBgColor = $this->sanitizeHexColor($this->menuBgColor);
        $this->menuTextColor = $this->sanitizeHexColor($this->menuTextColor);
        $this->menuActiveBgColor = $this->sanitizeHexColor($this->menuActiveBgColor);
        $this->menuActiveTextColor = $this->sanitizeHexColor($this->menuActiveTextColor);
        $this->menuFontFamily = in_array($this->menuFontFamily, $allowedFonts, true) ? $this->menuFontFamily : '';
        $this->menuFontSize = in_array($this->menuFontSize, $allowedSizes, true) ? $this->menuFontSize : '';
        $this->menuFontWeight = in_array($this->menuFontWeight, $allowedWeights, true) ? $this->menuFontWeight : '';

        $clean = [];
        foreach ($this->items as $item) {
            $activeText = strtolower(trim((string) ($item['active_text_color'] ?? 'auto')));
            if (! in_array($activeText, $allowedActiveText, true)) {
                $activeText = 'auto';
            }

            $clean[] = [
                'label' => trim((string) ($item['label'] ?? 'Item')) ?: 'Item',
                'url' => trim((string) ($item['url'] ?? '/')) ?: '/',
                'dot_color' => trim((string) ($item['dot_color'] ?? '')),
                'active_text_color' => $activeText,
                'new_tab' => (bool) ($item['new_tab'] ?? false),
                'active_pill' => (bool) ($item['active_pill'] ?? false),
            ];
        }

        $this->items = $clean;

        $settings = SiteSetting::current();
        $rawTheme = $settings->theme_settings ?? [];
        $theme = is_array($rawTheme)
            ? $rawTheme
            : (json_decode((string) $rawTheme, true) ?: []);

        $theme['header_menu'] = [
            'use_custom_items' => $this->useCustomItems,
            'collapse_nav_on_mobile_scroll' => $this->collapseNavOnMobileScroll,
            'bg_color' => $this->menuBgColor,
            'text_color' => $this->menuTextColor,
            'active_bg_color' => $this->menuActiveBgColor,
            'active_text_color' => $this->menuActiveTextColor,
            'font_family' => $this->menuFontFamily,
            'font_size' => $this->menuFontSize,
            'font_weight' => $this->menuFontWeight,
            'items' => $this->items,
        ];

        $settings->theme_settings = $theme;
        $settings->save();

        Notification::make()
            ->title('Menu do Topo salvo com sucesso!')
            ->success()
            ->send();
    }
}
