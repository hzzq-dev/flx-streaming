<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">

        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.9rem;">
            <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; font-size: 0.9rem;">
                <input type="checkbox" wire:model.live="useCustomItems" style="width: 18px; height: 18px;">
                Usar itens personalizados no menu principal (se desmarcado, usa Início, Rádios e Categorias)
            </label>

            <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; font-size: 0.9rem;">
                <input type="checkbox" wire:model.live="collapseNavOnMobileScroll" style="width: 18px; height: 18px;">
                No mobile, esconder links de navegação ao rolar a tela (mantendo fixos apenas Logo, Busca, Tema e Conta)
            </label>
        </div>

        @if($useCustomItems)
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <div style="font-size: 0.95rem; font-weight: 700;">Links do Cabeçalho</div>
                <x-filament::button color="gray" size="sm" wire:click="addItem">
                    + Adicionar Link
                </x-filament::button>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                @foreach($items as $index => $item)
                    <div wire:key="hdr-item-{{ $index }}" style="padding: 0.9rem; border-radius: 0.75rem; border: 1px solid rgba(156,163,175,0.25); display: flex; flex-direction: column; gap: 0.65rem;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 0.75rem;">
                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Rótulo</label>
                                <input type="text" wire:model="items.{{ $index }}.label" style="width: 100%; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">URL / Âncora</label>
                                <input type="text" wire:model="items.{{ $index }}.url" placeholder="/radios ou #cat-series" style="width: 100%; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Cor do ponto (opcional)</label>
                                <input type="text" wire:model="items.{{ $index }}.dot_color" placeholder="#dc2626 ou #ea580c" style="width: 100%; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.6rem;">
                            <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer;">
                                    <input type="checkbox" wire:model="items.{{ $index }}.active_pill">
                                    Estilo pílula destaque
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer;">
                                    <input type="checkbox" wire:model="items.{{ $index }}.new_tab">
                                    Abrir em nova aba
                                </label>
                            </div>

                            <div style="display: flex; gap: 0.4rem;">
                                <x-filament::button color="gray" size="xs" wire:click="moveUp({{ $index }})">↑</x-filament::button>
                                <x-filament::button color="gray" size="xs" wire:click="moveDown({{ $index }})">↓</x-filament::button>
                                <x-filament::button color="danger" size="xs" wire:click="removeItem({{ $index }})">Excluir</x-filament::button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <div>
            <x-filament::button wire:click="save">
                Salvar Menu do Topo
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
