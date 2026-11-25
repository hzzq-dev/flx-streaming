<x-filament-panels::page>
    @php
        $info = $this->getPluginInfo();
    @endphp

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem; align-items: start;">
        {{-- Card 1: Enviar nova versão (.zip) --}}
        <x-filament::section
            heading="Enviar nova versão do plugin (.zip)"
            description="Substitui o pacote atual para que você baixe e instale ou atualize nos seus sites WordPress."
            icon="heroicon-o-arrow-up-tray"
        >
            <form wire:submit="uploadPlugin" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div>
                    <label for="pluginZip" class="fi-fo-field-wrp-label inline-flex items-center gap-x-3" style="display: block; margin-bottom: 0.5rem; font-size: 0.875rem; font-weight: 500;">
                        Arquivo do plugin (.zip) <span style="color: #ef4444;">*</span>
                    </label>

                    <x-filament::input.wrapper>
                        <input
                            id="pluginZip"
                            type="file"
                            accept=".zip,application/zip"
                            wire:model="pluginZip"
                            style="display: block; width: 100%; padding: 0.5rem 0.75rem; font-size: 0.875rem;"
                        />
                    </x-filament::input.wrapper>

                    <div wire:loading wire:target="pluginZip" style="margin-top: 0.375rem; font-size: 0.75rem; color: #d97706;">
                        Carregando arquivo selecionado...
                    </div>

                    @error('pluginZip')
                        <p style="margin-top: 0.375rem; font-size: 0.75rem; color: #dc2626;">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="versionNote" class="fi-fo-field-wrp-label inline-flex items-center gap-x-3" style="display: block; margin-bottom: 0.5rem; font-size: 0.875rem; font-weight: 500;">
                        Observação / Versão (opcional)
                    </label>

                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="versionNote"
                            type="text"
                            wire:model="versionNote"
                            placeholder="Ex.: v1.2.0 — ajuste no embed e suporte a novas redes"
                        />
                    </x-filament::input.wrapper>

                    @error('versionNote')
                        <p style="margin-top: 0.375rem; font-size: 0.75rem; color: #dc2626;">{{ $message }}</p>
                    @enderror
                </div>

                <div style="padding-top: 0.25rem;">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-check"
                        wire:loading.attr="disabled"
                        wire:target="uploadPlugin"
                    >
                        Salvar nova versão
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Card 2: Versão atual disponível para download --}}
        <x-filament::section
            heading="Pacote disponível para download"
            description="Baixe o arquivo .zip para enviar em Plugins → Adicionar novo → Enviar plugin no WordPress."
            icon="heroicon-o-archive-box-arrow-down"
        >
            @if ($info)
                <div style="display: flex; flex-direction: column; gap: 0.75rem; padding: 1rem; border-radius: 0.5rem; background: rgba(128, 128, 128, 0.08); font-size: 0.875rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                        <span style="opacity: 0.75;">Arquivo atual:</span>
                        <span style="font-weight: 600;">{{ $info['filename'] }}</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                        <span style="opacity: 0.75;">Tamanho:</span>
                        <x-filament::badge color="info">{{ $info['size_kb'] }} KB</x-filament::badge>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                        <span style="opacity: 0.75;">Atualizado em:</span>
                        <span style="font-weight: 500;">{{ $info['updated_at'] }}</span>
                    </div>

                    @if ($info['note'])
                        <div style="padding-top: 0.625rem; border-top: 1px solid rgba(128, 128, 128, 0.2);">
                            <span style="display: block; font-size: 0.75rem; opacity: 0.75;">Nota da versão:</span>
                            <span style="display: block; margin-top: 0.25rem;">{{ $info['note'] }}</span>
                        </div>
                    @endif
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-top: 1.25rem;">
                    <x-filament::button
                        tag="a"
                        href="{{ $info['download_url'] }}"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Baixar .zip atual
                    </x-filament::button>

                    <x-filament::button
                        color="danger"
                        outlined
                        size="sm"
                        icon="heroicon-o-trash"
                        wire:click="removePlugin"
                        wire:confirm="Tem certeza que deseja remover o arquivo .zip atual?"
                    >
                        Remover arquivo
                    </x-filament::button>
                </div>
            @else
                <div style="padding: 1.5rem; border-radius: 0.5rem; border: 1px dashed rgba(128, 128, 128, 0.35); text-align: center; font-size: 0.875rem; opacity: 0.8;">
                    Nenhum arquivo <strong>.zip</strong> do plugin foi enviado ainda.<br>
                    Use o formulário ao lado para subir a primeira versão.
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>