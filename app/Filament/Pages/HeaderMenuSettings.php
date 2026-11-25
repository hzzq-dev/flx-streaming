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

        $rawItems = (isset($cfg['items']) && is_array($cfg['items']) && count($cfg['items']) > 0)
            ? array_values($cfg['items'])
            : [
                ['label' => 'Início', 'url' => '/', 'dot_color' => '', 'new_tab' => false, 'active_pill' => true],
                ['label' => 'Rádios', 'url' => '/radios', 'dot_color' => '#dc2626', 'new_tab' => false, 'active_pill' => false],
                ['label' => 'Buscar', 'url' => '/buscar', 'dot_color' => '', 'new_tab' => false, 'active_pill' => false],
            ];

        $this->items = array_map(fn ($item) => [
            'label' => (string) ($item['label'] ?? 'Item'),
            'url' => (string) ($item['url'] ?? '/'),
            'dot_color' => (string) ($item['dot_color'] ?? ''),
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

    public function save(): void
    {
        $clean = [];
        foreach ($this->items as $item) {
            $clean[] = [
                'label' => trim((string) ($item['label'] ?? 'Item')) ?: 'Item',
                'url' => trim((string) ($item['url'] ?? '/')) ?: '/',
                'dot_color' => trim((string) ($item['dot_color'] ?? '')),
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
