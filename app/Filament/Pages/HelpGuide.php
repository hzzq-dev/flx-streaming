<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class HelpGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $navigationLabel = 'Ajuda / Guia';

    protected static ?string $title = 'Central de Ajuda — Fluxo';

    protected static ?int $navigationSort = 99;

    protected string $view = 'filament.pages.help-guide';
}