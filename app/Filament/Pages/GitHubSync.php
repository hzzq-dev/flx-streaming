<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Process;

class GitHubSync extends Page
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-cloud-arrow-up';

    protected static ?string $navigationLabel = 'Sincronizar GitHub';

    protected static ?string $title = 'Sincronizar Projeto com GitHub';

    protected static ?int $navigationSort = 99;

    protected string $view = 'filament.pages.github-sync';

    public string $commitMessage = '';

    public string $statusOutput = '';

    public string $lastCommit = '';

    public string $lastSyncLog = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        $this->refreshStatus();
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
        $repo = trim((string) env('GITHUB_REPO', ''));
        $token = trim((string) env('GITHUB_TOKEN', ''));
        $branch = trim((string) env('GITHUB_BRANCH', 'main')) ?: 'main';
        $authorName = trim((string) env('GITHUB_AUTHOR_NAME', 'Fluxo Admin'));
        $authorEmail = trim((string) env('GITHUB_AUTHOR_EMAIL', 'github@hzzq.com.br'));

        if ($repo === '' || $token === '') {
            Notification::make()
                ->title('Configure GITHUB_REPO e GITHUB_TOKEN no arquivo .env primeiro.')
                ->danger()
                ->send();

            return;
        }

        $base = base_path();
        $sanitize = static fn (string $text): string => str_replace($token, '***', $text);

        // 1. Garante nome/email locais e branch
        Process::path($base)->run(['/usr/bin/git', 'config', 'user.name', $authorName]);
        Process::path($base)->run(['/usr/bin/git', 'config', 'user.email', $authorEmail]);
        Process::path($base)->run(['/usr/bin/git', 'branch', '-M', $branch]);

        // 2. Stage das alterações (respeitando .gitignore)
        $add = Process::path($base)->run(['/usr/bin/git', 'add', '-A']);
        if ($add->failed()) {
            $this->lastSyncLog = $sanitize($add->errorOutput() ?: $add->output());
            Notification::make()->title('Erro ao preparar arquivos (git add).')->danger()->send();
            return;
        }

        // 3. Commit (se houver alterações)
        $hasChanges = trim(Process::path($base)->run('/usr/bin/git status --porcelain')->output()) !== '';
        if ($hasChanges) {
            $msg = trim($this->commitMessage) !== ''
                ? trim($this->commitMessage)
                : 'Sync painel admin — ' . now()->format('d/m/Y H:i');

            $commit = Process::path($base)->run(['/usr/bin/git', 'commit', '-m', $msg]);
            if ($commit->failed()) {
                $this->lastSyncLog = $sanitize($commit->errorOutput() ?: $commit->output());
                Notification::make()->title('Erro ao criar commit.')->danger()->send();
                return;
            }
        }

        // 4. Push direto com token em memória (não grava token no .git/config)
        $remoteUrl = "https://x-access-token:{$token}@github.com/{$repo}.git";
        $push = Process::path($base)->timeout(120)->run(['/usr/bin/git', 'push', $remoteUrl, "HEAD:{$branch}"]);

        if ($push->failed()) {
            $this->lastSyncLog = $sanitize($push->errorOutput() ?: $push->output());
            Notification::make()
                ->title('Falha ao enviar para o GitHub.')
                ->body('Veja os detalhes no log abaixo.')
                ->danger()
                ->send();
            return;
        }

        $this->commitMessage = '';
        $this->lastSyncLog = $sanitize(trim($push->output() . "\n" . $push->errorOutput())) ?: 'Push concluído com sucesso.';
        $this->refreshStatus();

        Notification::make()
            ->title('Projeto sincronizado com o GitHub!')
            ->success()
            ->send();
    }
}
