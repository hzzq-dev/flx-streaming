<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div>
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.7; text-transform: uppercase;">Último Commit</div>
                    <div style="font-family: monospace; font-size: 0.9rem; margin-top: 0.25rem;">{{ $lastCommit }}</div>
                </div>

                <div>
                    <label for="commit-msg" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem;">
                        Mensagem do commit (opcional)
                    </label>
                    <input
                        id="commit-msg"
                        type="text"
                        wire:model="commitMessage"
                        placeholder="Ex: Ajustes no player de rádios e tema da Home"
                        style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent;"
                    />
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-top: 0.5rem;">
                    <x-filament::button wire:click="syncNow" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="syncNow">Sincronizar com GitHub</span>
                        <span wire:loading wire:target="syncNow">Sincronizando...</span>
                    </x-filament::button>

                    <x-filament::button color="gray" wire:click="refreshStatus">
                        Atualizar Status
                    </x-filament::button>
                </div>
            </div>
        </div>

        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <label for="readme-editor" style="font-size: 0.9rem; font-weight: 600;">
                        Editor do README.md (Markdown)
                    </label>
                    <span style="font-size: 0.75rem; opacity: 0.7;">Salvo automaticamente ao sincronizar</span>
                </div>

                <textarea
                    id="readme-editor"
                    wire:model="readmeContent"
                    rows="16"
                    spellcheck="false"
                    style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(156,163,175,0.4); background: transparent; font-family: monospace; font-size: 0.85rem; line-height: 1.5; resize: vertical;"
                ></textarea>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <x-filament::button color="success" wire:click="saveReadme">
                        Salvar README.md
                    </x-filament::button>

                    <x-filament::button color="gray" wire:click="resetReadme">
                        Carregar Modelo Padrão
                    </x-filament::button>
                </div>
            </div>
        </div>

        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
            <div style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem;">Arquivos alterados / pendentes</div>
            <pre style="font-size: 0.8rem; max-height: 260px; overflow: auto; padding: 0.75rem; border-radius: 0.5rem; background: rgba(0,0,0,0.2); white-space: pre-wrap;">{{ $statusOutput }}</pre>
        </div>

        @if($lastSyncLog !== '')
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.25rem;">
                <div style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem;">Log da última sincronização</div>
                <pre style="font-size: 0.8rem; max-height: 220px; overflow: auto; padding: 0.75rem; border-radius: 0.5rem; background: rgba(0,0,0,0.2); white-space: pre-wrap;">{{ $lastSyncLog }}</pre>
            </div>
        @endif
    </div>
</x-filament-panels::page>
