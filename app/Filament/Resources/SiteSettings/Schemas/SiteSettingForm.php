<?php

namespace App\Filament\Resources\SiteSettings\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SiteSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Google Analytics e Scripts do Head')
                    ->description('Configure a medição de audiência e códigos extras no <head> do site.')
                    ->schema([
                        TextInput::make('ga_measurement_id')
                            ->label('ID de medição do Google Analytics (GA4)')
                            ->placeholder('Ex: G-XXXXXXXXXX')
                            ->helperText('Informe apenas o ID. A tag oficial gtag.js será inserida automaticamente.'),

                        Textarea::make('custom_head_scripts')
                            ->label('Scripts extras no <head> (Opcional)')
                            ->placeholder('Ex: Google Tag Manager, Meta Pixel, verificação de domínio...')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Publicidade (Google Ad Manager / AdSense)')
                    ->description('Gerencie a chave geral de anúncios, o VAST do player e os blocos de display.')
                    ->schema([
                        Toggle::make('ads_enabled')
                            ->label('Ativar publicidade no site')
                            ->helperText('Desative para desligar temporariamente todos os anúncios (VAST e banners).')
                            ->default(true),

                        TextInput::make('gam_vast_ad_unit')
                            ->label('Ad Unit do VAST (Player de Vídeo)')
                            ->placeholder('/269222276/fluxo')
                            ->default('/269222276/fluxo')
                            ->helperText('Caminho usado no parâmetro iu= da tag VAST do Video.js.'),

                        Textarea::make('gam_audio_vast_url')
                            ->label('URL VAST de Áudio (GAM)')
                            ->rows(3)
                            ->helperText('Cole a tag VAST de áudio gerada no Google Ad Manager (com tamanhos complementares 320x50 / 468x60). Oculto para VIPs.'),

                        Textarea::make('ads_head_code')
                            ->label('Tag de Cabeçalho de Publicidade (<head>)')
                            ->placeholder('Cole aqui o script gpt.js com defineSlot/sizeMapping do GAM ou o script do AdSense.')
                            ->rows(6)
                            ->columnSpanFull(),

                        Textarea::make('ad_watch_sidebar_code')
                            ->label('Tag do Banner Lateral do Player (400x600 Desktop / 400x200 Mobile)')
                            ->placeholder('Cole aqui a <div> e o googletag.cmd.push(...) do slot da página de vídeo.')
                            ->rows(5)
                            ->columnSpanFull(),

                        Textarea::make('ad_home_banner_code')
                            ->label('Tag de Banner na Home (Opcional)')
                            ->placeholder('Se preenchido, exibe um espaço publicitário entre o destaque e os trilhos.')
                            ->rows(4)
                            ->columnSpanFull(),

                        Textarea::make('ad_audio_bar_code')
                            ->label('Banner do Player de Áudio (320x50 / 468x60)')
                            ->rows(4)
                            ->helperText('Tag GAM/GPT, AdSense ou HTML exibido no centro da barra do player de rádio no desktop. Oculto para VIPs.'),
                    ])
                    ->columnSpanFull(),

                Section::make('Integração Looker Studio (Data Studio)')
                    ->description('Gere feeds CSV anonimizados para conectar no Google Sheets e montar relatórios no Looker Studio.')
                    ->schema([
                        Toggle::make('looker_enabled')
                            ->label('Ativar feeds do Looker Studio')
                            ->live()
                            ->default(false),

                        TextInput::make('looker_api_token')
                            ->label('Token secreto de acesso')
                            ->placeholder('Clique no ícone ao lado para gerar um token seguro')
                            ->live()
                            ->visible(fn (Get $get): bool => (bool) $get('looker_enabled'))
                            ->suffixAction(
                                Action::make('generate_looker_token')
                                    ->label('Gerar token')
                                    ->icon('heroicon-m-arrow-path')
                                    ->action(fn (Set $set) => $set('looker_api_token', Str::random(40)))
                            )
                            ->helperText('Após gerar ou alterar o token, clique em "Salvar alterações" antes de testar os links.'),

                        TextEntry::make('looker_videos_formula')
                            ->label('Fórmula para aba "Videos" (clique para copiar)')
                            ->visible(fn (Get $get): bool => (bool) $get('looker_enabled') && filled($get('looker_api_token')))
                            ->state(function (Get $get): string {
                                $scheme = request()->isSecure() || request()->header('x-forwarded-proto') === 'https'
                                    ? 'https'
                                    : request()->getScheme();

                                return sprintf(
                                    '=IMPORTDATA("%s://%s/integracao/looker/videos.csv?token=%s")',
                                    $scheme,
                                    request()->getHttpHost(),
                                    trim((string) $get('looker_api_token'))
                                );
                            })
                            ->copyable()
                            ->copyMessage('Fórmula de Vídeos copiada!')
                            ->columnSpanFull(),

                        TextEntry::make('looker_subscribers_formula')
                            ->label('Fórmula para aba "Assinantes" (clique para copiar)')
                            ->visible(fn (Get $get): bool => (bool) $get('looker_enabled') && filled($get('looker_api_token')))
                            ->state(function (Get $get): string {
                                $scheme = request()->isSecure() || request()->header('x-forwarded-proto') === 'https'
                                    ? 'https'
                                    : request()->getScheme();

                                return sprintf(
                                    '=IMPORTDATA("%s://%s/integracao/looker/assinantes.csv?token=%s")',
                                    $scheme,
                                    request()->getHttpHost(),
                                    trim((string) $get('looker_api_token'))
                                );
                            })
                            ->copyable()
                            ->copyMessage('Fórmula de Assinantes copiada!')
                            ->columnSpanFull(),

                        TextEntry::make('looker_polls_formula')
                            ->label('Fórmula para aba "Enquetes" (clique para copiar)')
                            ->visible(fn (Get $get): bool => (bool) $get('looker_enabled') && filled($get('looker_api_token')))
                            ->state(function (Get $get): string {
                                $scheme = request()->isSecure() || request()->header('x-forwarded-proto') === 'https'
                                    ? 'https'
                                    : request()->getScheme();

                                return sprintf(
                                    '=IMPORTDATA("%s://%s/integracao/looker/enquetes.csv?token=%s")',
                                    $scheme,
                                    request()->getHttpHost(),
                                    trim((string) $get('looker_api_token'))
                                );
                            })
                            ->copyable()
                            ->copyMessage('Fórmula de Enquetes copiada!')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}