<?php

namespace App\Filament\Resources\NewspaperEditionResource\Pages;

use App\Filament\Resources\NewspaperEditionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNewspaperEdition extends CreateRecord
{
    protected static string $resource = NewspaperEditionResource::class;

    protected function afterCreate(): void
    {
        if (filled($this->record->pdf_path)) {
            $targetStatus = $this->record->status === 'draft' ? 'draft' : 'published';
            NewspaperEditionResource::processEditionPdf($this->record, $targetStatus);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
