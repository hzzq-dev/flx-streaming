<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 1.5rem; display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <x-filament::button type="submit">
                Salvar Personalização
            </x-filament::button>

            <x-filament::button type="button" color="gray" wire:click="resetDefaults">
                Restaurar Padrão
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
