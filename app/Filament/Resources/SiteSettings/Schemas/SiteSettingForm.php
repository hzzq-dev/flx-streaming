<?php

namespace App\Filament\Resources\SiteSettings\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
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
                Tabs::make('Configurações do Site')
                    ->persistTabInQueryString()
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Analytics & Head')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                TextInput::make('ga_measurement_id')
                                    ->label('ID de medição do Google Analytics (GA4)')
                                    ->placeholder('Ex: G-XXXXXXXXXX')
                                    ->helperText('Informe apenas o ID. A tag oficial gtag.js será inserida automaticamente.'),

                                Textarea::make('custom_head_scripts')
                                    ->label('Scripts extras no <head> (Opcional)')
                                    ->placeholder('Ex: Google Tag Manager, Meta Pixel, verificação de domínio...')
                                    ->rows(5)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Publicidade (GAM)')
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                Toggle::make('ads_enabled')
                                    ->label('Ativar publicidade no site')
                                    ->helperText('Desative para desligar temporariamente todos os anúncios (VAST e banners).')
                                    ->default(true),

                                Section::make('Players (VAST Vídeo e Áudio)')
                                    ->schema([
                                        Textarea::make('gam_vast_ad_unit')
                                            ->label('Ad Unit ou URL VAST Completa (Player de Vídeo)')
                                            ->rows(3)
                                            ->placeholder('/269222276/fluxo ou https://pubads.g.doubleclick.net/gampad/ads?...')
                                            ->default('/269222276/fluxo')
                                            ->helperText('Aceita o caminho curto do Ad Unit (ex: /269222276/fluxo) ou uma URL VAST completa (https://...). Em URLs completas, [placeholder] e correlator são atualizados automaticamente.'),

                                        Textarea::make('gam_audio_vast_url')
                                            ->label('URL VAST de Áudio (GAM)')
                                            ->rows(3)
                                            ->helperText('Cole a tag VAST de áudio gerada no Google Ad Manager (com tamanhos complementares 320x50 / 468x60). Oculto para VIPs.'),
                                    ])
                                    ->collapsible(),

                                Section::make('Banners de Display (GPT / AdSense)')
                                    ->schema([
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

                                        Textarea::make('ad_radio_banner_code')
                                            ->label('Billboard das Páginas de Rádio (Código HTML / GAM)')
                                            ->rows(4)
                                            ->helperText('Tag exclusiva exibida abaixo do cabeçalho nas páginas individuais das emissoras (/radios/{slug}).')
                                            ->columnSpanFull(),

                                        Textarea::make('ad_radio_middle_banner_code')
                                            ->label('Banner Intermediário da Rádio (entre Programação e Podcasts)')
                                            ->helperText('Desktop: 728x90 até 728x250 | Mobile: 320x50 até 320x100. Cole o código HTML/JS do anúncio (ex: GAM/AdSense).')
                                            ->rows(4)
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
                                    ->collapsible(),
                            ]),

                        Tab::make('Looker Studio')
                            ->icon('heroicon-o-presentation-chart-line')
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
                                    
                                    ->belowContent(new \Illuminate\Support\HtmlString('<div x-data="{ copied: false }" style="margin-top: 8px; display: inline-flex; align-items: center; gap: 10px;">
    <button type="button" data-endpoint="videos.csv"
        x-on:click.prevent="
            const ep = $el.dataset.endpoint;
            const q = String.fromCharCode(34);
            const txt = document.body.innerText || \'\';
            const idx = txt.indexOf(\'/integracao/looker/\' + ep);
            if (idx === -1) return;
            const start = txt.lastIndexOf(\'=IMPORTDATA(\' + q, idx);
            const end = txt.indexOf(q + \')\', idx);
            if (start === -1 || end === -1) return;
            const val = txt.slice(start, end + 2);
            const done = () => { copied = true; setTimeout(() => { copied = false; }, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(val).then(done).catch(() => {
                    const ta = document.createElement(\'textarea\');
                    ta.value = val;
                    ta.style.position = \'fixed\';
                    ta.style.opacity = \'0\';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand(\'copy\');
                    document.body.removeChild(ta);
                    done();
                });
            } else {
                const ta = document.createElement(\'textarea\');
                ta.value = val;
                ta.style.position = \'fixed\';
                ta.style.opacity = \'0\';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand(\'copy\');
                document.body.removeChild(ta);
                done();
            }
        "
        style="display: inline-flex; align-items: center; gap: 6px; background-color: #d97706; color: #ffffff; font-size: 12px; font-weight: 600; line-height: 1; padding: 7px 12px; border-radius: 8px; border: 1px solid #b45309; box-shadow: 0 1px 2px rgba(0,0,0,0.08); cursor: pointer;">
        <span x-show="!copied">Copiar</span>
        <span x-show="copied" x-cloak>Copiado!</span>
    </button>
    <span x-show="copied" x-cloak style="font-size: 12px; font-weight: 500; color: #059669;">Fórmula de Vídeos copiada!</span>
</div>'))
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
                                    
                                    ->belowContent(new \Illuminate\Support\HtmlString('<div x-data="{ copied: false }" style="margin-top: 8px; display: inline-flex; align-items: center; gap: 10px;">
    <button type="button" data-endpoint="assinantes.csv"
        x-on:click.prevent="
            const ep = $el.dataset.endpoint;
            const q = String.fromCharCode(34);
            const txt = document.body.innerText || \'\';
            const idx = txt.indexOf(\'/integracao/looker/\' + ep);
            if (idx === -1) return;
            const start = txt.lastIndexOf(\'=IMPORTDATA(\' + q, idx);
            const end = txt.indexOf(q + \')\', idx);
            if (start === -1 || end === -1) return;
            const val = txt.slice(start, end + 2);
            const done = () => { copied = true; setTimeout(() => { copied = false; }, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(val).then(done).catch(() => {
                    const ta = document.createElement(\'textarea\');
                    ta.value = val;
                    ta.style.position = \'fixed\';
                    ta.style.opacity = \'0\';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand(\'copy\');
                    document.body.removeChild(ta);
                    done();
                });
            } else {
                const ta = document.createElement(\'textarea\');
                ta.value = val;
                ta.style.position = \'fixed\';
                ta.style.opacity = \'0\';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand(\'copy\');
                document.body.removeChild(ta);
                done();
            }
        "
        style="display: inline-flex; align-items: center; gap: 6px; background-color: #d97706; color: #ffffff; font-size: 12px; font-weight: 600; line-height: 1; padding: 7px 12px; border-radius: 8px; border: 1px solid #b45309; box-shadow: 0 1px 2px rgba(0,0,0,0.08); cursor: pointer;">
        <span x-show="!copied">Copiar</span>
        <span x-show="copied" x-cloak>Copiado!</span>
    </button>
    <span x-show="copied" x-cloak style="font-size: 12px; font-weight: 500; color: #059669;">Fórmula de Assinantes copiada!</span>
</div>'))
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
                                    
                                    ->belowContent(new \Illuminate\Support\HtmlString('<div x-data="{ copied: false }" style="margin-top: 8px; display: inline-flex; align-items: center; gap: 10px;">
    <button type="button" data-endpoint="enquetes.csv"
        x-on:click.prevent="
            const ep = $el.dataset.endpoint;
            const q = String.fromCharCode(34);
            const txt = document.body.innerText || \'\';
            const idx = txt.indexOf(\'/integracao/looker/\' + ep);
            if (idx === -1) return;
            const start = txt.lastIndexOf(\'=IMPORTDATA(\' + q, idx);
            const end = txt.indexOf(q + \')\', idx);
            if (start === -1 || end === -1) return;
            const val = txt.slice(start, end + 2);
            const done = () => { copied = true; setTimeout(() => { copied = false; }, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(val).then(done).catch(() => {
                    const ta = document.createElement(\'textarea\');
                    ta.value = val;
                    ta.style.position = \'fixed\';
                    ta.style.opacity = \'0\';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand(\'copy\');
                    document.body.removeChild(ta);
                    done();
                });
            } else {
                const ta = document.createElement(\'textarea\');
                ta.value = val;
                ta.style.position = \'fixed\';
                ta.style.opacity = \'0\';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand(\'copy\');
                document.body.removeChild(ta);
                done();
            }
        "
        style="display: inline-flex; align-items: center; gap: 6px; background-color: #d97706; color: #ffffff; font-size: 12px; font-weight: 600; line-height: 1; padding: 7px 12px; border-radius: 8px; border: 1px solid #b45309; box-shadow: 0 1px 2px rgba(0,0,0,0.08); cursor: pointer;">
        <span x-show="!copied">Copiar</span>
        <span x-show="copied" x-cloak>Copiado!</span>
    </button>
    <span x-show="copied" x-cloak style="font-size: 12px; font-weight: 500; color: #059669;">Fórmula de Enquetes copiada!</span>
</div>'))
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('E-mail (SMTP)')
                            ->icon('heroicon-o-envelope')
                            ->columns(2)
                            ->schema([
                                Toggle::make('mail_enabled')
                                    ->label('Usar configurações de SMTP do painel')
                                    ->helperText('Quando ativado, substitui as configurações do .env. A senha é salva criptografada no banco.')
                                    ->live()
                                    ->default(false)
                                    ->columnSpanFull(),

                                TextInput::make('mail_host')
                                    ->label('Servidor SMTP (Host)')
                                    ->placeholder('Ex: smtp.hostinger.com')
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),

                                TextInput::make('mail_port')
                                    ->label('Porta')
                                    ->numeric()
                                    ->default(587)
                                    ->placeholder('587 ou 465')
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),

                                Select::make('mail_encryption')
                                    ->label('Criptografia')
                                    ->options([
                                        'tls' => 'TLS (STARTTLS - porta 587)',
                                        'ssl' => 'SSL (porta 465)',
                                        '' => 'Nenhuma',
                                    ])
                                    ->default('tls')
                                    ->native(false)
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),

                                TextInput::make('mail_username')
                                    ->label('Usuário SMTP')
                                    ->placeholder('Ex: contato@flx.xyz.br')
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),

                                TextInput::make('mail_password')
                                    ->label('Senha SMTP')
                                    ->password()
                                    ->revealable()
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),

                                TextInput::make('mail_from_address')
                                    ->label('E-mail do remetente')
                                    ->email()
                                    ->placeholder('Ex: nao-responda@flx.xyz.br')
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),

                                TextInput::make('mail_from_name')
                                    ->label('Nome do remetente')
                                    ->placeholder('Ex: FLUXO')
                                    ->visible(fn (Get $get): bool => (bool) $get('mail_enabled')),
                            ]),

                        Tab::make('OneSignal (Push)')
                            ->icon('heroicon-o-bell-alert')
                            ->columns(2)
                            ->schema([
                                Toggle::make('onesignal_enabled')
                                    ->label('Ativar OneSignal Web Push')
                                    ->helperText('Integre o OneSignal (plano gratuito) para enviar notificações push no navegador e celular. A chave API é salva criptografada.')
                                    ->live()
                                    ->default(false)
                                    ->columnSpanFull(),

                                TextInput::make('onesignal_app_id')
                                    ->label('OneSignal App ID')
                                    ->placeholder('Ex: 12345678-abcd-ef01-2345-6789abcdef01')
                                    ->visible(fn (Get $get): bool => (bool) $get('onesignal_enabled')),

                                TextInput::make('onesignal_rest_api_key')
                                    ->label('OneSignal REST API Key')
                                    ->password()
                                    ->revealable()
                                    ->placeholder('Chave gerada em Settings > Keys & IDs no OneSignal')
                                    ->visible(fn (Get $get): bool => (bool) $get('onesignal_enabled')),
                            ]),

                        Tab::make('Rodapé')
                            ->icon('heroicon-o-bars-3-bottom-left')
                            ->columns(2)
                            ->schema([
                                Toggle::make('footer_settings.enabled')
                                    ->label('Exibir rodapé no site')
                                    ->default(true)
                                    ->live()
                                    ->columnSpanFull(),

                                Textarea::make('footer_settings.description')
                                    ->label('Descrição curta')
                                    ->placeholder('Vídeos, programação ao vivo, emissoras de rádio e podcasts em um só lugar.')
                                    ->rows(2)
                                    ->columnSpanFull()
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.copyright')
                                    ->label('Texto de Copyright')
                                    ->placeholder('Fluxo Streaming. Todos os direitos reservados.')
                                    ->helperText('O ano atual (© 2026) é adicionado automaticamente antes deste texto.')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.right_text')
                                    ->label('Texto lateral direito')
                                    ->placeholder('flx.xyz.br')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                Repeater::make('footer_settings.links')
                                    ->label('Links do Rodapé')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Texto do link')
                                            ->required(),
                                        TextInput::make('url')
                                            ->label('URL')
                                            ->placeholder('/radios ou https://...')
                                            ->required(),
                                        Toggle::make('new_tab')
                                            ->label('Abrir em nova aba')
                                            ->default(false),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->addActionLabel('Adicionar link')
                                    ->collapsible()
                                    ->columnSpanFull()
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.social_instagram')
                                    ->label('Instagram (URL)')
                                    ->url()
                                    ->placeholder('https://instagram.com/seu_perfil')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.social_youtube')
                                    ->label('YouTube (URL)')
                                    ->url()
                                    ->placeholder('https://youtube.com/@seu_canal')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.social_x')
                                    ->label('X / Twitter (URL)')
                                    ->url()
                                    ->placeholder('https://x.com/seu_perfil')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.social_facebook')
                                    ->label('Facebook (URL)')
                                    ->url()
                                    ->placeholder('https://facebook.com/sua_pagina')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.social_tiktok')
                                    ->label('TikTok (URL)')
                                    ->url()
                                    ->placeholder('https://tiktok.com/@seu_perfil')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),

                                TextInput::make('footer_settings.social_whatsapp')
                                    ->label('WhatsApp (URL)')
                                    ->url()
                                    ->placeholder('https://wa.me/5551999999999')
                                    ->visible(fn (Get $get): bool => (bool) ($get('footer_settings.enabled') ?? true)),
                            ]),
                        Tab::make('Privacidade (LGPD)')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                RichEditor::make('privacy_policy_html')
                                    ->label('Política de Privacidade')
                                    ->placeholder('Escreva e formate o texto aqui sem precisar digitar tags HTML...')
                                    ->helperText('Use a barra de ferramentas para títulos, negrito, listas, links e imagens. Se ficar vazio, exibe o texto padrão da plataforma.')
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('privacy')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
