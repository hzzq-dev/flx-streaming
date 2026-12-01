<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Process;

class GitHubSync extends Page
{
    
    protected static \UnitEnum|string|null $navigationGroup = 'Sistema & Ferramentas';
protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-cloud-arrow-up';

    protected static ?string $navigationLabel = 'Sincronizar GitHub';

    protected static ?string $title = 'Sincronizar Projeto com GitHub';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.github-sync';

    public string $commitMessage = '';

    public string $readmeContent = '';

    public string $statusOutput = '';

    public string $lastCommit = '';

    public string $lastSyncLog = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        $readmePath = base_path('README.md');
        $this->readmeContent = is_file($readmePath)
            ? (string) file_get_contents($readmePath)
            : $this->defaultReadmeContent();

        $this->refreshStatus();
    }

    protected function defaultReadmeContent(): string
    {
        $lines = [
            '# Fluxo Streaming (`flx.xyz.br`)',
            '',
            'Plataforma de streaming de vídeo, transmissões ao vivo e rádios web construída em **Laravel** com painel administrativo em **Filament**.',
            '',
            '## Principais Recursos',
            '',
            '* **Catálogo e Streaming:** vídeos sob demanda (MP4, HLS `.m3u8` e YouTube), player incorporável (`/embed`), prévia no hover, listas de favoritos / ver mais tarde e busca instantânea.',
            '* **Ao Vivo e Rádios:** trilhos de transmissões ao vivo, player de áudio persistente, grade de programação no ar e episódios.',
            '* **Layout Dinâmico da Home:** gerenciamento de blocos (`HomeSection`) com reordenação arrastando linhas (*drag-and-drop*), trilhos por categoria específica, ícones personalizados e slots de publicidade.',
            '* **Personalização Visual:** painel de aparência no Filament (`SiteSetting`) com variáveis CSS dinâmicas para cores, tema claro/escuro, arredondamento de cantos, transparência/desfoque e botões do player de rádios.',
            '* **Monetização e Dados:** suporte a Google Ad Manager (VAST/IMA e banners), Google AdSense, telemetria e integração com Looker Studio.',
            '* **PWA e Engajamento:** suporte a instalação como Progressive Web App, enquetes e controle de acesso VIP / Kids.',
            '* **Sincronização GitHub:** envio de alterações diretamente pelo painel administrativo.',
            '',
            '## Ambiente',
            '',
            '* **PHP:** ' . PHP_VERSION,
            '* **Laravel:** ' . app()->version(),
            '',
            '## Contato',
            '',
            '`fluxo@hzzq.com.br`',
            '',
        ];

        return implode("\n", $lines);
    }

    public function saveReadme(): void
    {
        file_put_contents(base_path('README.md'), rtrim($this->readmeContent) . "\n");
        $this->refreshStatus();

        Notification::make()
            ->title('README.md salvo com sucesso!')
            ->success()
            ->send();
    }

    public function resetReadme(): void
    {
        $this->readmeContent = $this->defaultReadmeContent();

        Notification::make()
            ->title('Modelo padrão carregado no editor.')
            ->body('Clique em "Salvar README.md" ou "Sincronizar com GitHub" para aplicar.')
            ->info()
            ->send();
    }

    public function refreshStatus(): void
    {
        $base = base_path();

        $status = Process::path($base)->run('/usr/bin/git status --short');
        $this->statusOutput = trim($status->output()) ?: 'Nenhuma alteração pendente.';

        $log = Process::path($base)->run('/usr/bin/git log -1 --pretty=format:"%h — %s (%cr)"');
        $this->lastCommit = $log->successful() && trim($log->output()) !== ''
            ? trim($log->output())
            : 'Nenhum commit realizado ainda.';
    }

    public function syncNow(): void
    {
        $repo = trim((string) config('services.github.repo', 'hzzq-dev/flx-streaming'));
        $token = trim((string) config('services.github.token', ''));
        $branch = trim((string) config('services.github.branch', 'main')) ?: 'main';
        $authorName = trim((string) config('services.github.author_name', 'Gustavo Visentini'));
        $authorEmail = trim((string) config('services.github.author_email', 'fluxo@hzzq.com.br'));

        if ($repo === '' || $token === '') {
            Notification::make()
                ->title('Configure GITHUB_REPO e GITHUB_TOKEN no arquivo .env primeiro.')
                ->danger()
                ->send();

            return;
        }

        $base = base_path();
        $authHeader = 'Authorization: Basic ' . base64_encode('x-access-token:' . $token);
        $sanitize = static function (string $text) use ($token, $authHeader): string {
            $redacted = str_replace([$token, $authHeader], ['***', 'Authorization: Basic ***'], $text);
            return preg_replace('#(https://)[^@\s]+(@github\.com/)#i', '$1***$2', $redacted) ?? $redacted;
        };

        if (trim($this->readmeContent) !== '') {
            file_put_contents(base_path('README.md'), rtrim($this->readmeContent) . "\n");
        }

        Process::path($base)->run(['git', 'config', 'user.name', $authorName]);
        Process::path($base)->run(['git', 'config', 'user.email', $authorEmail]);
        Process::path($base)->run(['git', 'branch', '-M', $branch]);

        $add = Process::path($base)->run(['git', 'add', '--', 'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'composer.json', 'composer.lock', 'README.md', '.gitignore']);
        if ($add->failed()) {
            $this->lastSyncLog = $sanitize($add->errorOutput() ?: $add->output());
            Notification::make()->title('Erro ao preparar arquivos (git add).')->danger()->send();
            return;
        }

        $hasChanges = trim(Process::path($base)->run('git status --porcelain')->output()) !== '';
        if ($hasChanges) {
            $msg = trim($this->commitMessage) !== ''
                ? trim($this->commitMessage)
                : 'Sync painel admin — ' . now()->format('d/m/Y H:i');

            $commit = Process::path($base)->run(['git', 'commit', '-m', $msg]);
            if ($commit->failed()) {
                $this->lastSyncLog = $sanitize($commit->errorOutput() ?: $commit->output());
                Notification::make()->title('Erro ao criar commit.')->danger()->send();
                return;
            }
        }

        $remoteUrl = "https://github.com/{$repo}.git";
        $push = Process::path($base)
            ->timeout(120)
            ->env([
                'GIT_CONFIG_COUNT' => '1',
                'GIT_CONFIG_KEY_0' => 'http.https://github.com/.extraheader',
                'GIT_CONFIG_VALUE_0' => $authHeader,
            ])
            ->run(['git', 'push', $remoteUrl, "HEAD:{$branch}"]);

        if ($push->failed()) {
            $rawError = $push->errorOutput() ?: $push->output();
            $this->lastSyncLog = $sanitize($rawError);
            $isDivergent = str_contains($rawError, 'non-fast-forward') || str_contains($rawError, 'rejected');
            Notification::make()
                ->title($isDivergent ? 'Histórico remoto divergente (push rejeitado).' : 'Falha ao enviar para o GitHub.')
                ->body($isDivergent
                    ? 'O push não foi forçado. Resolva a divergência antes de enviar e veja os detalhes no log abaixo.'
                    : 'Veja os detalhes no log abaixo.')
                ->danger()
                ->send();
            return;
        }

        $this->commitMessage = '';
        $this->lastSyncLog = $sanitize(trim($push->output() . "\n" . $push->errorOutput())) ?: 'Push concluído com sucesso.';
        $this->refreshStatus();

        Notification::make()
            ->title('Projeto e README sincronizados com o GitHub!')
            ->success()
            ->send();
    }
}
