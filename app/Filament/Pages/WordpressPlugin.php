<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\UploadedFile;

class WordpressPlugin extends Page
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Sistema & Ferramentas';
protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $navigationLabel = 'Plugin WordPress';

    protected static ?string $title = 'Plugin WordPress — Upload e Download';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.wordpress-plugin';

    public mixed $pluginZip = null;

    public ?string $versionNote = null;

    private const STORAGE_DISK = 'local';

    private const PLUGIN_PATH = 'plugins/flx-wordpress-plugin.zip';

    private const META_PATH = 'plugins/flx-wordpress-plugin.json';

    public function getPluginInfo(): ?array
    {
        $disk = Storage::disk(self::STORAGE_DISK);

        if (! $disk->exists(self::PLUGIN_PATH)) {
            return null;
        }

        $sizeBytes = $disk->size(self::PLUGIN_PATH);
        $lastModified = $disk->lastModified(self::PLUGIN_PATH);
        $meta = $disk->exists(self::META_PATH)
            ? json_decode((string) $disk->get(self::META_PATH), true)
            : [];

        return [
            'filename' => $meta['original_name'] ?? 'flx-wordpress-plugin.zip',
            'note' => $meta['note'] ?? null,
            'size_kb' => round($sizeBytes / 1024, 1),
            'updated_at' => date('d/m/Y H:i', $lastModified),
            'download_url' => route('admin.wordpress-plugin.download'),
        ];
    }

    public function uploadPlugin(): void
    {
        $this->validate([
            'pluginZip' => ['required', 'file', 'mimes:zip', 'max:20480'], // até 20 MB
            'versionNote' => ['nullable', 'string', 'max:255'],
        ], [
            'pluginZip.required' => 'Selecione o arquivo .zip do plugin antes de enviar.',
            'pluginZip.mimes' => 'Envie um arquivo compactado válido no formato .zip.',
            'pluginZip.max' => 'O arquivo .zip deve ter no máximo 20 MB.',
        ]);

        /** @var UploadedFile $file */
        $file = is_array($this->pluginZip) ? ($this->pluginZip[0] ?? null) : $this->pluginZip;

        if (! $file) {
            Notification::make()
                ->title('Arquivo não encontrado no envio')
                ->danger()
                ->send();

            return;
        }

        $disk = Storage::disk(self::STORAGE_DISK);
        $disk->makeDirectory('plugins');

        $stream = fopen($file->getRealPath(), 'r');
        $disk->put(self::PLUGIN_PATH, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        $disk->put(self::META_PATH, json_encode([
            'original_name' => $file->getClientOriginalName() ?: 'flx-wordpress-plugin.zip',
            'note' => filled($this->versionNote) ? trim((string) $this->versionNote) : null,
            'uploaded_at' => now()->toDateTimeString(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->reset(['pluginZip', 'versionNote']);

        Notification::make()
            ->title('Plugin atualizado com sucesso!')
            ->body('A nova versão .zip já está disponível para download no painel.')
            ->success()
            ->send();
    }

    public function removePlugin(): void
    {
        $disk = Storage::disk(self::STORAGE_DISK);

        if ($disk->exists(self::PLUGIN_PATH)) {
            $disk->delete(self::PLUGIN_PATH);
        }

        if ($disk->exists(self::META_PATH)) {
            $disk->delete(self::META_PATH);
        }

        Notification::make()
            ->title('Arquivo do plugin removido')
            ->warning()
            ->send();
    }
}