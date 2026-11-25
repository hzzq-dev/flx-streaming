<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;

class HubMenuSettings extends Page
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Aparência & Menus';
use WithFileUploads;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Menu Flutuante (Hub)';

    protected static ?string $title = 'Menu Flutuante (Estilo Cápsula)';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.hub-menu-settings';

    public const MAX_ITEMS = 5;

    public bool $enabled = true;

    public bool $showOnInternal = true;

    public string $position = 'top';

    public bool $showOnMobile = true;

    public array $items = [];

    public array $uploads = [];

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

        $hub = is_array($theme['hub_menu'] ?? null) ? $theme['hub_menu'] : [];

        $this->enabled = (bool) ($hub['enabled'] ?? false);
        $this->showOnInternal = (bool) ($hub['show_on_internal'] ?? true);

        $pos = (string) ($hub['position'] ?? 'top');
        $this->position = in_array($pos, ['top', 'bottom'], true) ? $pos : 'top';

        $this->showOnMobile = (bool) ($hub['show_on_mobile'] ?? true);

        $rawItems = (isset($hub['items']) && is_array($hub['items']) && count($hub['items']) > 0)
            ? array_slice(array_values($hub['items']), 0, self::MAX_ITEMS)
            : [
                ['label' => 'Para Você', 'url' => '/', 'logo' => '', 'new_tab' => false, 'invert_on_active' => true, 'show_on_mobile' => true],
                ['label' => 'Rádios', 'url' => '/radios', 'logo' => '', 'new_tab' => false, 'invert_on_active' => true, 'show_on_mobile' => true],
                ['label' => 'Buscar', 'url' => '/buscar', 'logo' => '', 'new_tab' => false, 'invert_on_active' => true, 'show_on_mobile' => true],
            ];

        $this->items = array_map(fn ($item) => [
            'label' => (string) ($item['label'] ?? 'Item'),
            'url' => (string) ($item['url'] ?? '/'),
            'logo' => (string) ($item['logo'] ?? ''),
            'new_tab' => (bool) ($item['new_tab'] ?? false),
            'invert_on_active' => (bool) ($item['invert_on_active'] ?? true),
            'show_on_mobile' => (bool) ($item['show_on_mobile'] ?? true),
        ], $rawItems);
    }

    public function addItem(): void
    {
        if (count($this->items) >= self::MAX_ITEMS) {
            Notification::make()
                ->title('Limite atingido')
                ->body('O menu flutuante suporta até ' . self::MAX_ITEMS . ' itens.')
                ->warning()
                ->send();
            return;
        }

        $this->items[] = [
            'label' => 'Novo Canal',
            'url' => '/',
            'logo' => '',
            'new_tab' => false,
            'invert_on_active' => true,
            'show_on_mobile' => true,
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index], $this->uploads[$index]);
        $this->items = array_values($this->items);
        $this->uploads = array_values($this->uploads);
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

    public function clearLogo(int $index): void
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['logo'] = '';
        }
    }

    public function save(): void
    {
        $items = array_slice(array_values($this->items), 0, self::MAX_ITEMS);

        foreach ($items as $i => $item) {
            if (! empty($this->uploads[$i])) {
                $path = $this->uploads[$i]->store('hub-logos', 'public');
                $items[$i]['logo'] = $path;
            }
            $items[$i]['label'] = trim((string) ($item['label'] ?? 'Item')) ?: 'Item';
            $items[$i]['url'] = trim((string) ($item['url'] ?? '/')) ?: '/';
            $items[$i]['new_tab'] = (bool) ($item['new_tab'] ?? false);
            $items[$i]['invert_on_active'] = (bool) ($item['invert_on_active'] ?? true);
            $items[$i]['show_on_mobile'] = (bool) ($item['show_on_mobile'] ?? true);
        }

        $this->items = $items;
        $this->uploads = [];

        $settings = SiteSetting::current();
        $rawTheme = $settings->theme_settings ?? [];
        $theme = is_array($rawTheme)
            ? $rawTheme
            : (json_decode((string) $rawTheme, true) ?: []);

        $theme['hub_menu'] = [
            'enabled' => $this->enabled,
            'show_on_internal' => $this->showOnInternal,
            'position' => in_array($this->position, ['top', 'bottom'], true) ? $this->position : 'top',
            'show_on_mobile' => $this->showOnMobile,
            'items' => $this->items,
        ];

        $settings->theme_settings = $theme;
        $settings->save();

        Notification::make()
            ->title('Menu Flutuante salvo com sucesso!')
            ->success()
            ->send();
    }
}
