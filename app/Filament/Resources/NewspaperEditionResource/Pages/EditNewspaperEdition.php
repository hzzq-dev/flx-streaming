<?php

namespace App\Filament\Resources\NewspaperEditionResource\Pages;

use App\Filament\Resources\NewspaperEditionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewspaperEdition extends EditRecord
{
    protected static string $resource = NewspaperEditionResource::class;

    protected ?string $previousPdfPath = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->previousPdfPath = $this->record->pdf_path;
    }

    protected function afterSave(): void
    {
        if (filled($this->record->pdf_path) && ($this->record->pdf_path !== $this->previousPdfPath || $this->record->pages_count === 0)) {
            $targetStatus = $this->record->status === 'draft' ? 'draft' : 'published';
            NewspaperEditionResource::processEditionPdf($this->record, $targetStatus);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
