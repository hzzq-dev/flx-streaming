<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewspaperEditionResource\Pages;
use App\Models\NewspaperEdition;
use App\Services\NewspaperPdfConverter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class NewspaperEditionResource extends Resource
{
    protected static ?string $model = NewspaperEdition::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Conteúdo';

    protected static ?string $navigationLabel = 'Jornal O Sul';

    protected static ?string $modelLabel = 'Edição do Jornal';

    protected static ?string $pluralModelLabel = 'Edições do Jornal';

    protected static ?int $navigationSort = 18;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Dados da Edição')
                ->columns(2)
                ->schema([
                    DatePicker::make('edition_date')
                        ->label('Data da edição')
                        ->required()
                        ->default(now())
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->live()
                        ->afterStateUpdated(function ($state, $old, Set $set, Get $get, string $operation): void {
                            if ($operation !== 'create' || blank($state)) {
                                return;
                            }

                            $currentSlug = trim((string) $get('slug'));
                            $oldBase = NewspaperEdition::baseSlugForDate($old);

                            $matchesOldAuto = $oldBase !== null
                                && preg_match('/^' . preg_quote($oldBase, '/') . '(-\d+)?$/', $currentSlug) === 1;
                            $matchesGenericAuto = preg_match('/^js-\d{2}-\d{2}-\d{4}(-\d+)?$/', $currentSlug) === 1;

                            if ($currentSlug === '' || $matchesOldAuto || $matchesGenericAuto) {
                                $set('slug', NewspaperEdition::generateSlugForDate($state));
                            }
                        }),

                    Select::make('status')
                        ->label('Status')
                        ->options([
                            'published' => 'Publicada',
                            'draft' => 'Rascunho',
                            'processing' => 'Convertendo...',
                            'failed' => 'Erro na conversão',
                        ])
                        ->default('published')
                        ->required(),

                    TextInput::make('title')
                        ->label('Título / Chamada (opcional)')
                        ->placeholder('Ex.: Edição Especial de Domingo')
                        ->maxLength(180),

                    TextInput::make('slug')
                        ->label('Slug na URL (automático pela data)')
                        ->placeholder('Ex.: js-05-12-2026')
                        ->default(fn (): string => NewspaperEdition::generateSlugForDate(now()))
                        ->extraInputAttributes(['autocomplete' => 'off'])
                        ->maxLength(120)
                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::slug($state) : null)
                        ->unique(ignoreRecord: true),

                    Toggle::make('allow_download')
                        ->label('Permitir download do PDF pelo leitor')
                        ->default(false)
                        ->columnSpanFull(),
                ]),

            Section::make('Arquivo PDF da Edição')
                ->description('Ao salvar, você acompanha a barra de progresso da conversão em tempo real na listagem de edições.')
                ->schema([
                    FileUpload::make('pdf_path')
                        ->label('PDF completo do jornal')
                        ->disk('local')
                        ->visibility('private')
                        ->directory('jornal/pdfs')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(102400)
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText('Envie o PDF diagramado completo (até 100 MB). O salvamento é imediato e o progresso aparece em tempo real na lista.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll(fn (): ?string => NewspaperEdition::where('status', 'processing')->exists() ? '2s' : null)
            ->defaultSort('edition_date', 'desc')
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Capa')
                    ->state(fn (\App\Models\NewspaperEdition $record): ?string => $record->coverUrl())
                    ->height(64)
                    ->width(46),

                TextColumn::make('edition_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('title')
                    ->label('Título')
                    ->placeholder('Edição do dia')
                    ->searchable()
                    ->limit(36),

                TextColumn::make('pages_count')
                    ->label('Páginas')
                    ->state(function (NewspaperEdition $record): string {
                        if ($record->status === 'processing' && $record->total_pages > 0) {
                            return "{$record->processed_pages}/{$record->total_pages}";
                        }

                        return (string) $record->pages_count;
                    })
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label('Status / Progresso')
                    ->html()
                    ->state(function (NewspaperEdition $record): string {
                        if ($record->status === 'processing') {
                            $pct = max(2, min(99, (int) $record->progress_percent));
                            $stage = htmlspecialchars((string) ($record->progress_stage ?: 'Convertendo PDF...'), ENT_QUOTES, 'UTF-8');

                            return '<div style="min-width:190px;max-width:250px;">'
                                . '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:5px;font-size:12px;font-weight:600;color:#d97706;">'
                                . '<span>Convertendo...</span>'
                                . '<span>' . $pct . '%</span>'
                                . '</div>'
                                . '<div style="width:100%;height:7px;background:rgba(148,163,184,0.28);border-radius:9999px;overflow:hidden;">'
                                . '<div style="width:' . $pct . '%;height:100%;background:linear-gradient(90deg,#f59e0b,#ea580c);border-radius:9999px;transition:width 0.35s ease;"></div>'
                                . '</div>'
                                . '<div style="margin-top:4px;font-size:11px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'
                                . $stage
                                . '</div>'
                                . '</div>';
                        }

                        if ($record->status === 'published') {
                            return '<span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;font-size:12px;font-weight:600;background:rgba(16,185,129,0.14);color:#059669;">Publicada</span>';
                        }

                        if ($record->status === 'draft') {
                            return '<span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;font-size:12px;font-weight:600;background:rgba(245,158,11,0.14);color:#d97706;">Rascunho</span>';
                        }

                        $err = htmlspecialchars((string) ($record->processing_error ?: 'Erro na conversão'), ENT_QUOTES, 'UTF-8');

                        return '<div style="max-width:240px;">'
                            . '<span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;font-size:12px;font-weight:600;background:rgba(239,68,68,0.14);color:#dc2626;">Erro</span>'
                            . '<div style="margin-top:3px;font-size:11px;color:#dc2626;white-space:normal;line-height:1.25;">' . $err . '</div>'
                            . '</div>';
                    }),

                IconColumn::make('allow_download')
                    ->label('PDF')
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('views_count')
                    ->label('Leituras')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('open_site')
                    ->label('Ler')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (NewspaperEdition $record): string => route('jornal.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (NewspaperEdition $record): bool => $record->pages_count > 0 && $record->status !== 'processing'),

                Action::make('reprocess')
                    ->label('Reprocessar')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (NewspaperEdition $record): bool => $record->status !== 'processing')
                    ->requiresConfirmation()
                    ->modalHeading('Reprocessar páginas do PDF')
                    ->modalDescription('Todas as páginas em WebP e miniaturas serão geradas novamente com barra de progresso em tempo real.')
                    ->action(function (NewspaperEdition $record): void {
                        static::processEditionPdf($record, $record->status === 'draft' ? 'draft' : 'published');
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function processEditionPdf(NewspaperEdition $edition, ?string $targetStatus = null): void
    {
        try {
            app(NewspaperPdfConverter::class)->dispatchBackground($edition, $targetStatus);

            Notification::make()
                ->title('Edição enviada! Conversão em andamento')
                ->body('Acompanhe a barra de progresso na coluna "Status / Progresso" — ela atualiza sozinha a cada 2 segundos.')
                ->info()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Erro ao iniciar a conversão do PDF')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNewspaperEditions::route('/'),
            'create' => Pages\CreateNewspaperEdition::route('/create'),
            'edit' => Pages\EditNewspaperEdition::route('/{record}/edit'),
        ];
    }
}
