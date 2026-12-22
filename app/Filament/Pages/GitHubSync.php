<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

class GitHubSync extends Page
{
    protected static \UnitEnum|string|null $navigationGroup = 'Sistema & Ferramentas';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?string $navigationLabel = 'Sincronizar GitHub';

    protected static ?string $title = 'Sincronização GitHub';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.github-sync';

    public string $branch = 'main';

    public string $lastCommit = '-';

    public string $remoteUrl = '-';

    public array $changedFiles = [];

    public array $aheadCommits = [];

    public array $behindCommits = [];

    public string $commitMessage = '';

    public string $commandOutput = '';

    public string $readmeContent = '';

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
            '* **Sincronização GitHub:** envio e recebimento de alterações diretamente pelo painel administrativo.',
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

    protected function githubConfig(): array
    {
        $repo = trim((string) config('services.github.repo', 'hzzq-dev/flx-streaming'));
        $token = trim((string) config('services.github.token', ''));
        $branch = trim((string) config('services.github.branch', 'main')) ?: 'main';
        $authorName = trim((string) config('services.github.author_name', 'Gustavo Visentini'));
        $authorEmail = trim((string) config('services.github.author_email', 'fluxo@hzzq.com.br'));

        return compact('repo', 'token', 'branch', 'authorName', 'authorEmail');
    }

    protected function githubRemoteUrl(): string
    {
        $repo = $this->githubConfig()['repo'];

        return $repo !== '' ? "https://github.com/{$repo}.git" : '';
    }

    protected function sanitize(string $text): string
    {
        $token = $this->githubConfig()['token'];
        if ($token !== '') {
            $authHeader = 'Authorization: Basic ' . base64_encode('x-access-token:' . $token);
            $text = str_replace([$token, $authHeader], ['***', 'Authorization: Basic ***'], $text);
        }

        return preg_replace('#(https://)[^@\s]+(@github\.com/)#i', '$1***$2', $text) ?? $text;
    }

    protected function runGit(array $args, bool $withAuth = false, int $timeout = 120): array
    {
        $base = base_path();
        $env = [
            'PATH' => '/usr/local/bin:/usr/bin:/bin',
        ];

        if ($withAuth) {
            $token = $this->githubConfig()['token'];
            if ($token !== '') {
                $authHeader = 'Authorization: Basic ' . base64_encode('x-access-token:' . $token);
                $env['GIT_CONFIG_COUNT'] = '1';
                $env['GIT_CONFIG_KEY_0'] = 'http.https://github.com/.extraheader';
                $env['GIT_CONFIG_VALUE_0'] = $authHeader;
            }
        }

        $cmd = array_merge(['git', '-c', 'safe.directory=' . $base], $args);
        $process = new Process($cmd, $base, $env, null, $timeout);
        $process->run();

        $out = $this->sanitize(trim($process->getOutput()));
        $err = $this->sanitize(trim($process->getErrorOutput()));
        $full = trim($out . "\n" . $err);

        return [
            'ok' => $process->isSuccessful(),
            'out' => $out,
            'err' => $err,
            'full' => $full,
        ];
    }

    public function refreshStatus(): void
    {
        $cfg = $this->githubConfig();

        $b = $this->runGit(['rev-parse', '--abbrev-ref', 'HEAD']);
        $this->branch = ($b['ok'] && $b['out'] !== '' && $b['out'] !== 'HEAD') ? $b['out'] : $cfg['branch'];

        $r = $this->runGit(['remote', 'get-url', 'origin']);
        $this->remoteUrl = ($r['ok'] && $r['out'] !== '')
            ? $r['out']
            : ($this->githubRemoteUrl() ?: '-');

        $l = $this->runGit(['log', '-1', '--pretty=format:%h — %s (%cr)']);
        $this->lastCommit = ($l['ok'] && $l['out'] !== '') ? $l['out'] : 'Nenhum commit realizado ainda.';

        $st = $this->runGit(['status', '--porcelain']);
        $this->changedFiles = ($st['ok'] && $st['out'] !== '')
            ? array_values(array_filter(explode("\n", $st['out'])))
            : [];

        $upstream = 'origin/' . $this->branch;
        $upCheck = $this->runGit(['rev-parse', '--abbrev-ref', '--symbolic-full-name', '@{u}']);
        if ($upCheck['ok'] && $upCheck['out'] !== '') {
            $upstream = $upCheck['out'];
        }

        $ahead = $this->runGit(['log', "{$upstream}..HEAD", '--oneline']);
        $this->aheadCommits = ($ahead['ok'] && $ahead['out'] !== '')
            ? array_values(array_filter(explode("\n", $ahead['out'])))
            : [];

        $behind = $this->runGit(['log', "HEAD..{$upstream}", '--oneline']);
        $this->behindCommits = ($behind['ok'] && $behind['out'] !== '')
            ? array_values(array_filter(explode("\n", $behind['out'])))
            : [];
    }

    public function checkRemote(): void
    {
        $cfg = $this->githubConfig();
        if ($cfg['repo'] === '' || $cfg['token'] === '') {
            Notification::make()
                ->title('Configure GITHUB_REPO e GITHUB_TOKEN no arquivo .env primeiro.')
                ->danger()
                ->send();
            return;
        }

        $res = $this->runGit(['fetch', 'origin', '--prune'], true);
        $this->commandOutput = '$ git fetch origin --prune' . "\n" . ($res['full'] ?: 'OK (sem alterações remotas).');
        $this->refreshStatus();

        Notification::make()
            ->title($res['ok'] ? 'GitHub verificado' : 'Erro ao consultar GitHub')
            ->body($res['ok']
                ? sprintf('%d commit(s) local(is) pendente(s) | %d novo(s) no GitHub.', count($this->aheadCommits), count($this->behindCommits))
                : ($res['err'] ?: 'Falha na conexão HTTPS.'))
            ->{$res['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function pushOnly(): void
    {
        $cfg = $this->githubConfig();
        if ($cfg['repo'] === '' || $cfg['token'] === '') {
            Notification::make()->title('Configure GITHUB_REPO e GITHUB_TOKEN no .env primeiro.')->danger()->send();
            return;
        }

        $this->refreshStatus();
        if (count($this->aheadCommits) === 0) {
            Notification::make()->title('Nenhum commit pendente de envio')->warning()->send();
            return;
        }

        $remoteUrl = $this->githubRemoteUrl();
        $res = $this->runGit(['push', $remoteUrl, "HEAD:{$cfg['branch']}"], true);
        $this->commandOutput = "\$ git push origin {$cfg['branch']}\n" . ($res['full'] ?: 'Push concluído.');
        $this->refreshStatus();

        Notification::make()
            ->title($res['ok'] ? 'Commits enviados para o GitHub' : 'Erro ao enviar commits')
            ->body($res['ok'] ? 'Sincronização concluída.' : ($res['err'] ?: 'Verifique o log abaixo.'))
            ->{$res['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function commitAndPush(): void
    {
        $cfg = $this->githubConfig();
        if ($cfg['repo'] === '' || $cfg['token'] === '') {
            Notification::make()->title('Configure GITHUB_REPO e GITHUB_TOKEN no .env primeiro.')->danger()->send();
            return;
        }

        $this->refreshStatus();
        if (count($this->changedFiles) === 0) {
            Notification::make()->title('Nenhum arquivo modificado para commitar')->warning()->send();
            return;
        }

        $msg = trim($this->commitMessage);
        if ($msg === '') {
            $msg = 'Sync painel admin — ' . now()->format('d/m/Y H:i');
        }

        $this->runGit(['config', 'user.name', $cfg['authorName']]);
        $this->runGit(['config', 'user.email', $cfg['authorEmail']]);

        $logs = [];
        $add = $this->runGit([
            'add', '--',
            'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes',
            'composer.json', 'composer.lock', 'README.md', '.gitignore',
        ]);
        $logs[] = '$ git add (pastas do projeto)' . ($add['full'] ? "\n" . $add['full'] : '');

        if (! $add['ok']) {
            $this->commandOutput = implode("\n\n", $logs);
            Notification::make()->title('Erro ao preparar arquivos (git add).')->danger()->send();
            return;
        }

        $staged = $this->runGit(['diff', '--cached', '--name-only']);
        if (! $staged['ok'] || trim($staged['out']) === '') {
            $this->commandOutput = implode("\n\n", $logs) . "\n\nNenhuma alteração nas pastas versionadas.";
            $this->refreshStatus();
            Notification::make()->title('Nenhuma alteração nas pastas versionadas')->warning()->send();
            return;
        }

        $commit = $this->runGit(['commit', '-m', $msg]);
        $logs[] = '$ git commit -m ' . escapeshellarg($msg) . "\n" . $commit['full'];

        if (! $commit['ok']) {
            $this->commandOutput = implode("\n\n", $logs);
            $this->refreshStatus();
            Notification::make()->title('Falha ao criar commit')->body($commit['err'] ?: 'Veja o log.')->danger()->send();
            return;
        }

        $remoteUrl = $this->githubRemoteUrl();
        $push = $this->runGit(['push', $remoteUrl, "HEAD:{$cfg['branch']}"], true);
        $logs[] = "\$ git push origin {$cfg['branch']}\n" . ($push['full'] ?: 'Push concluído.');

        $this->commandOutput = implode("\n\n", $logs);
        $this->commitMessage = '';
        $this->refreshStatus();

        $isDivergent = str_contains($push['full'], 'non-fast-forward') || str_contains($push['full'], 'rejected');

        Notification::make()
            ->title($push['ok']
                ? 'Alterações commitadas e enviadas'
                : ($isDivergent ? 'Histórico divergente (push rejeitado)' : 'Commit local salvo, mas o push falhou'))
            ->{$push['ok'] ? 'success' : 'warning'}()
            ->send();
    }

    public function pullUpdates(): void
    {
        $cfg = $this->githubConfig();
        if ($cfg['repo'] === '' || $cfg['token'] === '') {
            Notification::make()->title('Configure GITHUB_REPO e GITHUB_TOKEN no .env primeiro.')->danger()->send();
            return;
        }

        $this->refreshStatus();
        if (count($this->changedFiles) > 0) {
            Notification::make()
                ->title('Existem arquivos locais não commitados')
                ->body('Salve/envie suas alterações locais antes de puxar atualizações do GitHub.')
                ->warning()
                ->send();
            return;
        }

        $logs = [];
        $pull = $this->runGit(['pull', '--ff-only', 'origin', $cfg['branch']], true);
        $logs[] = "\$ git pull --ff-only origin {$cfg['branch']}\n" . ($pull['full'] ?: 'Atualizado.');

        if ($pull['ok']) {
            Artisan::call('migrate', ['--force' => true]);
            $logs[] = '$ php artisan migrate --force' . "\n" . trim(Artisan::output());

            Artisan::call('optimize:clear');
            $logs[] = '$ php artisan optimize:clear' . "\n" . trim(Artisan::output());
        }

        $this->commandOutput = implode("\n\n", $logs);
        $this->refreshStatus();

        Notification::make()
            ->title($pull['ok'] ? 'Painel atualizado com sucesso' : 'Erro ao puxar atualizações')
            ->body($pull['ok'] ? 'Código, migrations e caches atualizados.' : ($pull['err'] ?: 'Verifique divergências de histórico.'))
            ->{$pull['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function clearCaches(): void
    {
        Artisan::call('optimize:clear');
        $this->commandOutput = '$ php artisan optimize:clear' . "\n" . trim(Artisan::output());
        Notification::make()->title('Caches limpos com sucesso')->success()->send();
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
            ->body('Clique em "Salvar README.md" para gravar.')
            ->info()
            ->send();
    }
}
