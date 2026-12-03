<?php

namespace App\Console\Commands;

use App\Models\NewspaperEdition;
use App\Services\NewspaperPdfConverter;
use Illuminate\Console\Command;
use Throwable;

class ConvertNewspaperEdition extends Command
{
    protected $signature = 'jornal:convert {edition : ID da edição} {--target-status=published : Status final após converter}';

    protected $description = 'Converte o PDF de uma edição do Jornal O Sul em páginas WebP e miniaturas';

    public function handle(NewspaperPdfConverter $converter): int
    {
        $id = (int) $this->argument('edition');
        $targetStatus = (string) $this->option('target-status');

        $edition = NewspaperEdition::find($id);
        if (! $edition) {
            $this->error("Edição #{$id} não encontrada.");
            return self::FAILURE;
        }

        $this->info('[' . now()->toDateTimeString() . "] Iniciando conversão da edição #{$edition->id} ({$edition->slug})...");

        try {
            $pages = $converter->convert($edition, $targetStatus);
            $this->info('[' . now()->toDateTimeString() . "] Concluído: {$pages} páginas geradas.");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('[' . now()->toDateTimeString() . '] Erro: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
