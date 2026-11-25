<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Exibindo os últimos registros de <code>storage/logs/laravel.log</code>.
            </p>

            <x-filament::button
                color="danger"
                size="sm"
                wire:click="clearLog"
                wire:confirm="Tem certeza que deseja limpar o arquivo de log?"
            >
                Limpar log
            </x-filament::button>
        </div>

        <pre class="p-4 rounded-xl bg-gray-950 text-gray-100 text-xs font-mono overflow-x-auto max-h-[70vh] whitespace-pre-wrap">{{ $this->logContent }}</pre>
    </div>
</x-filament-panels::page>