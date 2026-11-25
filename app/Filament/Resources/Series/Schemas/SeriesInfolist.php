<?php

namespace App\Filament\Resources\Series\Schemas;

use App\Models\Series;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SeriesInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informações da Série')
                    ->description('Dados principais e status de publicação no catálogo.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('title')
                                    ->label('Título')
                                    ->weight('bold'),

                                TextEntry::make('slug')
                                    ->label('Slug')
                                    ->copyable()
                                    ->placeholder('—'),

                                IconEntry::make('is_published')
                                    ->label('Publicado')
                                    ->boolean(),

                                TextEntry::make('sort_order')
                                    ->label('Ordem de exibição')
                                    ->numeric(),
                            ]),

                        TextEntry::make('description')
                            ->label('Descrição')
                            ->placeholder('Sem descrição informada.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Capas e Mídia')
                    ->description('Prévia do pôster e do fundo exibidos na plataforma.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                ImageEntry::make('poster_src')
                                    ->label('Pôster')
                                    ->defaultImageUrl(null),

                                ImageEntry::make('backdrop_src')
                                    ->label('Backdrop')
                                    ->defaultImageUrl(null),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Estatísticas e Registro')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('videos_count')
                                    ->label('Episódios / Vídeos')
                                    ->state(fn (Series $record): int => $record->videos()->count()),

                                TextEntry::make('created_at')
                                    ->label('Criado em')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('—'),

                                TextEntry::make('updated_at')
                                    ->label('Atualizado em')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('—'),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}