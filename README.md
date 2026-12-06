# Fluxo Streaming (`flx.xyz.br`)

Plataforma de streaming de vídeo, transmissões ao vivo, rádios web, playlists musicais e edição digital do **Jornal O Sul** construída em **Laravel** com painel administrativo em **Filament** e interface em modo escuro.

## Principais Recursos

- **Catálogo, Streaming e Busca Unificada:** vídeos sob demanda (MP4, HLS `.m3u8` e YouTube), player incorporável (`/embed`), prévia no hover, listas de favoritos / ver mais tarde, grade de programação / duração estimada de término, aviso *"Ainda está assistindo?"* após 2 horas de reprodução contínua sem interação e **busca unificada** em `/buscar` com abas e contadores em tempo real (**Todos · Vídeos · Rádios · Playlists · Jornal**), busca por faixas/artistas nas playlists e por data no jornal (`dd/mm/aaaa`), filtro por categorias nos vídeos e *autocomplete* unificado (`/buscar/autocomplete`) com miniaturas e etiquetas por tipo de conteúdo.
- **Ao Vivo e Rádios:** trilhos de transmissões ao vivo, catálogo de emissoras (`/radios`) com programação atual, próxima atração e progresso em tempo real, player de áudio persistente e episódios.
- **Layout Dinâmico da Home:** gerenciamento de blocos (`HomeSection`) com reordenação arrastando linhas (*drag-and-drop*), trilhos por categoria específica, trilho do **Jornal O Sul** (`jornal_rail`), enquetes intercaladas por posição configurável, ícones personalizados e slots de publicidade.
- **Banners Promocionais e Carrossel Hero (`HeroBanner`):** carrossel principal com pré-visualização em tempo real no Filament, cards dinâmicos à direita (até 3 vídeos, rádios ou capas automáticas do Jornal O Sul), tempo de permanência individual por slide (`display_seconds`), agendamento automático de entrada e saída (`starts_at` e `ends_at` no fuso `America/Sao_Paulo`) e badges de status na tabela (**No ar**, **Agendado**, **Expirado** e **Inativo**).
- **Personalização Visual e Build:** painel de aparência em abas no Filament (`SiteSetting` / `AppearanceSettings`) com presets prontos e salvos, variáveis CSS dinâmicas para cores (incluindo cor do box e das tags de data do Jornal O Sul), arredondamento de cantos, transparência/desfoque e botões do player de rádios, com compilação de assets via Vite (`public/build`).
- **Conta, Privacidade (LGPD) e Controle Parental:** cadastro inicial simplificado (e-mail, data de nascimento para classificação etária e senha) com complementação de perfil na conta, controle parental por PIN de 4 dígitos (armazenado como hash, configurável em **Minha Conta**, com marcação *"Requer PIN"* por categoria ou vídeo no Filament e liberação por sessão via `localStorage`), exportação de dados pessoais, exclusão de conta e páginas legais de privacidade e termos.
- **Monetização e Dados:** suporte a Google Ad Manager (VAST/VMAP/IMA e banners), Google AdSense, telemetria com validação de tempo real no servidor, Dashboard no Filament organizado em seções (`StatsOverviewWidget`) — incluindo bloco dedicado às métricas do Jornal O Sul — e integração com Looker Studio via `Authorization: Bearer` (com exportação de assinantes anonimizada para LGPD e proteção contra CSV Injection).
- **Segurança e Acesso:** autenticação em dois fatores (2FA) nativa (`App\Support\TwoFactorAuth`) com geração local de QR Code (obrigatória para administradores), **dispositivos confiáveis por 30 dias** (`TwoFactorTrustedDevice`) via cookie `HttpOnly` e token armazenado em hash SHA-256 (com opção de confiar no navegador durante o login, gerenciamento/revogação individual ou em massa em **Minha Conta > 2FA / Segurança** e revogação automática ao trocar/redefinir senha, desativar ou resetar o 2FA pelo painel), códigos de recuperação salvos como hash e exibidos uma única vez, política de senhas fortes (10+ caracteres, letras, números e verificação contra vazamentos), encerramento de outras sessões ao trocar a senha, proteção de troca de e-mail e *rate limiting* dedicado para login, 2FA e telemetria.
- **PWA e Engajamento:** suporte a instalação como Progressive Web App, enquetes com controle de integridade no servidor (e-mail verificado para logados e cookie `HttpOnly` para visitantes), central de notificações e controle de acesso VIP / Kids.
- **Painel e Manutenção:** Central de Ajuda organizada em abas no Filament, auditoria de atividades (`ActivityLog`) e sincronização com o GitHub diretamente pelo painel administrativo (com lista explícita de diretórios e credenciais via `config/services.php`).

## Playlists Musicais e Player de Áudio Unificado

- **Rotas e Catálogo:** páginas dedicadas em `/playlists` (grade escura no padrão da plataforma) e `/playlists/{slug}` (reprodutor contínuo com cabeçalho personalizável e lista compacta de faixas).
- **Painel Filament (`PlaylistResource`):** organizado em abas (**Informações**, **Fundo do Cabeçalho**, **Monetização** e **Faixas**), com *repeater* arrastável de músicas, upload de áudio (MP3/OGG/AAC) ou URL externa, detecção automática de duração e marcação de faixas geradas por IA (ferramenta e notas internas mantidas fora da exibição pública).
- **Personalização do Cabeçalho:** suporte a fundo em degradê de duas cores, cor sólida ou imagem de fundo com camada escura para contraste, além de botão **Voltar para Playlists** acima do bloco principal.
- **Monetização com VAST / IMA e Fallback:** cascata composta por tag VAST específica da playlist, tag VAST de áudio global do site (`gam_audio_vast_url`) e fallback para `AudioPreroll` local, com suporte a **Pre-roll**, **Mid-roll** configurável a cada *N* faixas, contagem regressiva do botão **Pular anúncio**, selo amarelo **PUBLICIDADE** e exibição de banners complementares (*Companion Ads*, `320x50` no mobile e `468x60` / `465x60` no desktop).
- **CSS e Controles Unificados:** estilo compartilhado em `public/css/audio-player-bar.css` entre os players de Rádios/Episódios (`#flx-audio-bar`) e Playlists (`#pl-player-bar`), com ícones SVG, sem controle de volume na barra e respeitando a isenção de usuários VIP.

<!-- END: PLAYLISTS_MODULE -->

## Jornal O Sul (Edição Digital e Acervo)

- **Rotas e Leitor:** acervo público em `/jornal` e leitura individual por edição em `/jornal/{slug}` em formato *flipbook* (com páginas e miniaturas em WebP, tela cheia/pseudo-fullscreen e opção de download do PDF controlada por edição via `allow_download`).
- **Gestão de Edições (`NewspaperEdition`):** processamento de PDF em segundo plano com barra de progresso em tempo real no Filament, contagem de páginas, geração automática de capa, **slug automático no padrão `js-dd-mm-aaaa`** (atualizado dinamicamente ao alterar a data, editável manualmente e com sufixo numérico automático em caso de colisão) e controle de status (`published`, `draft`, `processing`, `failed`).
- **Métricas no Dashboard:** rastreamento de visualizações (`views_count`) e tempo de leitura (`read_seconds`), consolidados em seção própria no Dashboard do Filament (**Total de Leituras**, **Tempo de Leitura**, **Média por Leitor** e **Edições Publicadas**).
- **Trilho Dinâmico na Home (`jornal_rail`):** bloco gerenciável via **Layout da Home** (`HomeSection`), exibindo até 12 edições recentes em carrossel horizontal com tag destacada de data, contador de páginas, cor configurável pelo painel de **Personalização** (`jornal_title_color`) e suporte a enquete intercalada.
- **Destaque Automático no Carrossel Hero:** opção no `HeroBanner` (`jornal_count`) para exibir automaticamente de 1 a 3 capas mais recentes do jornal no topo da Home, com proporção vertical ajustada para preservar o cabeçalho da capa e atualização instantânea a cada nova edição publicada.

## Ambiente

- **PHP:** 8.5.13
- **Laravel:** 13.43.0
- **Última sincronização:** 05/12/2026 21:19

## Contato

`fluxo@hzzq.com.br`
