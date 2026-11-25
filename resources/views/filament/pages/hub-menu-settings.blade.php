<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">

        {{-- Prévia ao vivo --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.65;">
                    Prévia da Cápsula ({{ $position === 'bottom' ? 'Base' : 'Topo' }})
                </span>
                <span style="font-size: 0.75rem; opacity: 0.7;">
                    {{ count($items) }} / 5 itens
                </span>
            </div>
            <div style="display: flex; justify-content: center; padding: 1.25rem; border-radius: 0.75rem; background: linear-gradient(135deg, #111827, #1f2937);">
                <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px; border-radius: 9999px; background: rgba(24,24,28,0.78); border: 1px solid rgba(255,255,255,0.14); max-width: 100%; overflow-x: auto;">
                    @foreach($items as $idx => $item)
                        <div style="display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 18px; border-radius: 9999px; font-size: 0.88rem; font-weight: {{ $idx === 0 ? '700' : '600' }}; background: {{ $idx === 0 ? '#ffffff' : 'transparent' }}; color: {{ $idx === 0 ? '#0f1115' : '#ffffff' }}; white-space: nowrap;">
                            @if(!empty($item['logo']))
                                <img src="{{ asset('storage/' . ltrim($item['logo'], '/')) }}" alt="{{ $item['label'] ?? '' }}" style="max-height: 20px; {{ $idx === 0 && !empty($item['invert_on_active']) ? 'filter: brightness(0);' : '' }}">
                            @else
                                {{ $item['label'] ?? 'Item' }}
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Configurações gerais --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; align-items: center;">
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; margin-bottom: 0.3rem;">Posição na tela</label>
                    <select wire:model.live="position" style="width: 100%; padding: 0.45rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                        <option value="top">Topo (abaixo do cabeçalho)</option>
                        <option value="bottom">Base (rodapé flutuante)</option>
                    </select>
                </div>

                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; font-size: 0.9rem;">
                    <input type="checkbox" wire:model.live="enabled" style="width: 18px; height: 18px;">
                    Ativar Menu Flutuante no site
                </label>

                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; font-size: 0.9rem;">
                    <input type="checkbox" wire:model.live="showOnMobile" style="width: 18px; height: 18px;">
                    Exibir menu no mobile
                </label>

                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; font-size: 0.9rem;">
                    <input type="checkbox" wire:model.live="showOnInternal" style="width: 18px; height: 18px;">
                    Exibir também em /radios e /buscar
                </label>
            </div>
        </div>

        {{-- Lista de itens --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <div style="font-size: 0.95rem; font-weight: 700;">Itens do Menu (máx. 5)</div>
                @if(count($items) < 5)
                    <x-filament::button color="gray" size="sm" wire:click="addItem">
                        + Adicionar Item
                    </x-filament::button>
                @else
                    <span style="font-size: 0.78rem; opacity: 0.65;">Máximo de 5 itens atingido</span>
                @endif
            </div>

            <div style="display: flex; flex-direction: column; gap: 1rem;">
                @foreach($items as $index => $item)
                    <div wire:key="hub-item-{{ $index }}" style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(156,163,175,0.25); display: flex; flex-direction: column; gap: 0.75rem;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; align-items: start;">
                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Texto / Nome</label>
                                <input type="text" wire:model.live="items.{{ $index }}.label" placeholder="Ex: Para Você" style="width: 100%; padding: 0.45rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Link / Destino</label>
                                <input type="text" wire:model="items.{{ $index }}.url" placeholder="Ex: / ou /buscar?categoria=esportes" style="width: 100%; padding: 0.45rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Logo PNG/SVG (opcional — substitui o texto)</label>
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                    <label style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.85rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.45); background: rgba(156,163,175,0.12); font-size: 0.82rem; font-weight: 600; cursor: pointer; white-space: nowrap;">
                                        <span>{{ !empty($item['logo']) ? 'Trocar logo' : 'Escolher arquivo' }}</span>
                                        <input type="file" wire:model="uploads.{{ $index }}" accept="image/png,image/svg+xml,image/webp" style="display: none;">
                                    </label>

                                    <span wire:loading wire:target="uploads.{{ $index }}" style="font-size: 0.78rem; opacity: 0.75;">
                                        Carregando...
                                    </span>

                                    <span wire:loading.remove wire:target="uploads.{{ $index }}" style="font-size: 0.78rem; opacity: 0.75; overflow: hidden; text-overflow: ellipsis; max-width: 180px; white-space: nowrap;">
                                        @if(!empty($uploads[$index]))
                                            {{ $uploads[$index]->getClientOriginalName() }}
                                        @elseif(!empty($item['logo']))
                                            Logo salva
                                        @else
                                            Nenhum arquivo
                                        @endif
                                    </span>
                                </div>

                                @if(!empty($item['logo']))
                                    <div style="margin-top: 0.45rem; display: flex; align-items: center; gap: 0.6rem;">
                                        <span style="display: inline-flex; align-items: center; padding: 4px 8px; border-radius: 6px; background: #18181c;">
                                            <img src="{{ asset('storage/' . ltrim($item['logo'], '/')) }}" alt="Logo" style="max-height: 18px; max-width: 72px; object-fit: contain;">
                                        </span>
                                        <button type="button" wire:click="clearLogo({{ $index }})" style="font-size: 0.75rem; color: #ef4444; text-decoration: underline; cursor: pointer;">Remover logo</button>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                            <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer;">
                                    <input type="checkbox" wire:model="items.{{ $index }}.show_on_mobile">
                                    Mostrar no mobile
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer;">
                                    <input type="checkbox" wire:model="items.{{ $index }}.new_tab">
                                    Abrir em nova aba
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer;">
                                    <input type="checkbox" wire:model.live="items.{{ $index }}.invert_on_active">
                                    Escurecer logo quando ativo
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

            <div style="margin-top: 1.25rem;">
                <x-filament::button wire:click="save">
                    Salvar Menu Flutuante
                </x-filament::button>
            </div>
        </div>
    </div>
</x-filament-panels::page>
