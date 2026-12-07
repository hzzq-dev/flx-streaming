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

        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
            <div>
                <div style="font-size: 0.95rem; font-weight: 700;">Cores e Fonte do Menu</div>
                <div style="font-size: 0.78rem; opacity: 0.72; margin-top: 0.15rem;">Deixe os campos vazios para manter o padrão do tema. Itens com cor de ponto usam automaticamente a cor da bolinha quando selecionados.</div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem;">
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Cor de fundo do cabeçalho</label>
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <input type="color"
                               value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $menuBgColor) ? $menuBgColor : '#0a0a0c' }}"
                               x-on:input="$wire.set('menuBgColor', $event.target.value)"
                               style="width: 38px; height: 34px; padding: 2px; border-radius: 0.45rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; cursor: pointer;">
                        <input type="text" wire:model.live="menuBgColor" placeholder="Padrão do tema" style="flex: 1; min-width: 0; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Cor da fonte dos links</label>
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <input type="color"
                               value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $menuTextColor) ? $menuTextColor : '#e5e7eb' }}"
                               x-on:input="$wire.set('menuTextColor', $event.target.value)"
                               style="width: 38px; height: 34px; padding: 2px; border-radius: 0.45rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; cursor: pointer;">
                        <input type="text" wire:model.live="menuTextColor" placeholder="Padrão do tema" style="flex: 1; min-width: 0; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Fundo ativo padrão (sem bolinha)</label>
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <input type="color"
                               value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $menuActiveBgColor) ? $menuActiveBgColor : '#e50914' }}"
                               x-on:input="$wire.set('menuActiveBgColor', $event.target.value)"
                               style="width: 38px; height: 34px; padding: 2px; border-radius: 0.45rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; cursor: pointer;">
                        <input type="text" wire:model.live="menuActiveBgColor" placeholder="Padrão do tema" style="flex: 1; min-width: 0; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Texto ativo padrão (sem bolinha)</label>
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <input type="color"
                               value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $menuActiveTextColor) ? $menuActiveTextColor : '#ffffff' }}"
                               x-on:input="$wire.set('menuActiveTextColor', $event.target.value)"
                               style="width: 38px; height: 34px; padding: 2px; border-radius: 0.45rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; cursor: pointer;">
                        <input type="text" wire:model.live="menuActiveTextColor" placeholder="Automático" style="flex: 1; min-width: 0; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Fonte do menu</label>
                    <select wire:model="menuFontFamily" style="width: 100%; padding: 0.44rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; color: inherit;">
                        <option value="" style="color: #111827; background: #ffffff;">Padrão do site / tema</option>
                        <option value="system" style="color: #111827; background: #ffffff;">Sistema (Sans-serif)</option>
                        <option value="Inter" style="color: #111827; background: #ffffff;">Inter</option>
                        <option value="Outfit" style="color: #111827; background: #ffffff;">Outfit</option>
                        <option value="Plus Jakarta Sans" style="color: #111827; background: #ffffff;">Plus Jakarta Sans</option>
                        <option value="Poppins" style="color: #111827; background: #ffffff;">Poppins</option>
                        <option value="Montserrat" style="color: #111827; background: #ffffff;">Montserrat</option>
                        <option value="Space Grotesk" style="color: #111827; background: #ffffff;">Space Grotesk</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Tamanho da fonte</label>
                    <select wire:model="menuFontSize" style="width: 100%; padding: 0.44rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; color: inherit;">
                        <option value="" style="color: #111827; background: #ffffff;">Padrão</option>
                        <option value="12" style="color: #111827; background: #ffffff;">12px (Compacto)</option>
                        <option value="13" style="color: #111827; background: #ffffff;">13px</option>
                        <option value="14" style="color: #111827; background: #ffffff;">14px (Padrão desktop)</option>
                        <option value="15" style="color: #111827; background: #ffffff;">15px</option>
                        <option value="16" style="color: #111827; background: #ffffff;">16px (Grande)</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Peso da fonte</label>
                    <select wire:model="menuFontWeight" style="width: 100%; padding: 0.44rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; color: inherit;">
                        <option value="" style="color: #111827; background: #ffffff;">Padrão</option>
                        <option value="400" style="color: #111827; background: #ffffff;">Normal (400)</option>
                        <option value="500" style="color: #111827; background: #ffffff;">Médio (500)</option>
                        <option value="600" style="color: #111827; background: #ffffff;">Semi-negrito (600)</option>
                        <option value="700" style="color: #111827; background: #ffffff;">Negrito (700)</option>
                        <option value="800" style="color: #111827; background: #ffffff;">Extra-negrito (800)</option>
                    </select>
                </div>
            </div>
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
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Rótulo</label>
                                <input type="text" wire:model="items.{{ $index }}.label" style="width: 100%; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">URL / Âncora</label>
                                <input type="text" wire:model="items.{{ $index }}.url" placeholder="/radios ou #cat-series" style="width: 100%; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Cor do ponto (e fundo ativo)</label>
                                <div style="display: flex; align-items: center; gap: 0.4rem;">
                                    <input type="color"
                                           value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($item['dot_color'] ?? '')) ? $item['dot_color'] : '#2563eb' }}"
                                           x-on:input="$wire.set('items.{{ $index }}.dot_color', $event.target.value)"
                                           style="width: 36px; height: 34px; padding: 2px; border-radius: 0.45rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; cursor: pointer;">
                                    <input type="text" wire:model.live="items.{{ $index }}.dot_color" placeholder="#2563eb ou #dc2626" style="flex: 1; min-width: 0; padding: 0.42rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;">
                                </div>
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 0.25rem;">Texto quando ativo</label>
                                <select wire:model="items.{{ $index }}.active_text_color" style="width: 100%; padding: 0.44rem 0.65rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; color: inherit;">
                                    <option value="auto" style="color: #111827; background: #ffffff;">Automático (Branco/Preto)</option>
                                    <option value="#ffffff" style="color: #111827; background: #ffffff;">Branco</option>
                                    <option value="#000000" style="color: #111827; background: #ffffff;">Preto</option>
                                </select>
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
