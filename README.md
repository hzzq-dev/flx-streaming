# FLX Streaming (`flx.xyz.br`)

Plataforma unificada de streaming de **vídeo sob demanda (VOD), transmissões ao vivo, rádios online, playlists musicais, edições digitais de jornal e enquetes interativas**, construída com **Laravel** e painel administrativo em **Filament**.

---

## Principais Funcionalidades

### 1. Vídeo, Séries & Transmissões ao Vivo
- **Catálogo VOD & Séries:** Organização por categorias, séries com episódios ordenados, vídeos em destaque (*Spotlight*) e banners principais (*Hero Banners*) com agendamento e duração configuráveis.
- **Transmissões ao Vivo:** Suporte a streams ao vivo com trilho dedicado na página inicial (`live-rail`) e player responsivo com controles móveis customizados (`mobile-player-controls`).
- **Continuidade & Lista Pessoal:** Recurso *Continuar Assistindo* com sincronização de progresso (`VideoProgressController`), *Minha Lista* (`my-list`), overlay de *Próximo Vídeo* (`up-next-overlay`) e incorporação externa (`embed`).
- **Legendas & Classificação Indicativa:** Suporte a arquivos de legenda, classificação etária e bloqueio por **PIN Parental** validado no servidor (`parental-gate`).

### 2. Rádios ao Vivo, Áudio & Playlists
- **Estações de Rádio:** Gestão completa de emissoras (`RadioStation`), grades de programação (`RadioSchedule`), apresentadores, identidade visual (logo, banner, cor de destaque) e episódios sob demanda (`AudioEpisode`).
- **Player Persistente (*App Shell*):** Barra de reprodução de áudio contínua (`audio-player-bar.js` + `app-shell.js`) que mantém a reprodução ativa durante a navegação entre páginas sem recarregar o áudio.
- **Playlists & Rewind:** Curadoria de playlists (`Playlist` / `PlaylistTrack`) com suporte a tags VAST próprias e gerador de cartões de retrospectiva (`rewind-card-generator.js`).
- **Audiência em Tempo Real:** Monitoramento de ouvintes conectados (`RadioListener`, `RadioAudienceRecorder` e widgets `LiveRadioListenersWidget` / `RadioAudienceHeatmapWidget` no dashboard).

### 3. Jornal Digital (Edições em PDF)
- **Leitor Web Dedicado:** Visualização de edições de jornal em `/jornal` (`NewspaperController` e `jornal.blade.php`).
- **Conversão Automatizada:** Serviço `NewspaperPdfConverter` e comando Artisan (`ConvertNewspaperEdition`) para processamento de páginas em WebP com acompanhamento de progresso e contagem confiável de páginas via `pdfinfo` / Ghostscript (`gs` 9.27+, com suporte automático a `-dSAFER` / `-dNOSAFER`) antes do fallback em `Imagick`.
- **Métricas de Leitura:** Estatísticas diárias de acesso e tempo de leitura (`newspaper_daily_stats` e `NewspaperStatsWidget`).

### 4. Interatividade, Notificações & PWA
- **Enquetes (*Polls*):** Enquetes configuráveis para exibição na home ou dentro dos trilhos (`poll-widget` e `poll-rail-card`) com votação assíncrona (`poll-voting.js`).
- **Push & Central de Notificações:** Integração com **OneSignal** (`OneSignalService` + `OneSignalSDKWorker.js`), sino de notificações no cabeçalho (`notification-bell`) e disparos em massa pelo painel (`NotificationCenter`).
- **Progressive Web App (PWA):** Manifesto (`manifest.webmanifest`), Service Worker (`sw.js`) e ícones adaptativos para instalação em Android, iOS e Desktop.

### 5. Monetização & Analytics
- **Google Ad Manager (GAM / GPT) & Áudio/Vídeo VAST/VMAP:**
  - Suporte a tags de cabeçalho (`ads_head_code`), blocos de display responsivos na Home, Rádio e Catálogo, e sobrescrita de anúncios por categoria.
  - Suporte a anúncios em vídeo (VMAP/VAST via Video.js + `videojs-ima`) e pré-roll/VAST em áudio e playlists (`AudioPreroll` e `gam_audio_vast_url`), com botão unificado de **Pular anúncio** customizado e encerramento garantido para Google IMA (`video-ima-skip.js`, `audio-player-bar.js` e `playlists/show.blade.php`).
  - Contêineres `.flx-ad-rounded` ajustados com `display: flex; width: 100%` para evitar colapso de largura/altura (`0x0`) no WebKit/iOS.
- **Telemetria & Looker Studio:** Coleta de métricas de reprodução (`TelemetryController`), estatísticas diárias de vídeo/rádio/jornal e endpoint de exportação para Looker Studio (`LookerExportController`).

### 6. Segurança, Autenticação & Painel Admin (Filament)
- **Conta & Segurança:** Login, cadastro, verificação de e-mail, recuperação de senha, avatares personalizados, autenticação em dois fatores (**2FA**) com dispositivos confiáveis (`TwoFactorTrustedDevice`), PIN parental server-side com rate limiting, cabeçalhos de segurança (`SecurityHeaders`) e relatório CSP (`CspReportController`).
- **Painel Administrativo Completo:**
  - Gestão de Vídeos, Séries, Categorias, Rádios, Áudio Pre-rolls, Playlists, Edições do Jornal, Enquetes, Banners Hero, Seções da Home e Usuários.
  - Configurações visuais e de navegação: `AppearanceSettings`, `HeaderMenuSettings`, `HubMenuSettings` e `SiteSettings` (SMTP, OneSignal, Looker, Política de Privacidade e Tags de Anúncios).
  - Utilitários administrativos: `GitHubSync`, `WordpressPlugin`, `ActivityLogResource` (auditoria de ações) e `HelpGuide`.

---

## Estrutura do Projeto

```text
app/
├── Console/Commands/       # Comandos Artisan (ex.: ConvertNewspaperEdition)
├── Filament/
│   ├── Pages/              # Configurações de aparência, menus, GitHub Sync, notificações e guia
│   ├── Resources/          # CRUDs de vídeos, séries, rádios, playlists, jornal, enquetes e usuários
│   └── Widgets/            # Indicadores de vídeos, rádios, ouvintes ao vivo e jornal
├── Http/
│   ├── Controllers/        # Catálogo, áudio, jornal, conta, auth, enquetes, telemetria e Looker
│   └── Middleware/         # SecurityHeaders e LogAdminActivity
├── Models/                 # Modelos Eloquent (Video, RadioStation, NewspaperEdition, Poll, etc.)
├── Services/               # NewspaperPdfConverter, OneSignalService e RadioAudienceRecorder
└── Support/                # Helpers (TwoFactorAuth)
public/
├── css/                    # Estilos da home e barra de áudio
├── js/                     # app-shell.js, audio-player-bar.js, video-ima-skip.js, watch-dock.js, poll-voting.js, etc.
├── OneSignalSDKWorker.js   # Worker de push notifications
├── manifest.webmanifest    # Configuração PWA
└── sw.js                   # Service Worker offline/cache
resources/views/
├── account/                # Área do assinante/usuário
├── audio/                  # Listagem e página da rádio/áudio
├── auth/                   # Login, registro, 2FA e recuperação de senha
├── filament/               # Views customizadas e previews do painel admin
├── layouts/                # Layout base (app.blade.php)
├── partials/               # Navbar, hub-menu, hero, trilhos, player móvel, enquetes e tracking
├── playlists/              # Listagem e reprodução de playlists
├── series/                 # Página de série e episódios
├── embed.blade.php         # Player incorporável externo
├── home.blade.php          # Página inicial dinâmica por seções
├── jornal.blade.php        # Leitor de edições do jornal
├── parental-gate.blade.php # Gate server-side para conteúdos protegidos por PIN
└── watch.blade.php         # Player principal de vídeo/live
routes/
└── web.php                 # Rotas públicas, autenticadas, APIs internas e endpoints de telemetria
```

---

## Requisitos do Ambiente

- **PHP:** 8.3 ou superior (compatível com PHP 8.5) com extensões `pdo_mysql` / `pdo_sqlite`, `mbstring`, `openssl`, `gd` / `imagick` (para conversão de PDFs do jornal), `zip` e `curl`.
- **Utilitários opcionais:** `ghostscript` (`gs` 9.27+) e `poppler-utils` (`pdfinfo`) para conversão e contagem confiável de páginas de PDFs do jornal.
- **Banco de Dados:** MySQL / MariaDB ou SQLite.
- **Composer** e **Node.js / NPM** (para compilação de assets quando necessário).

---

## Instalação e Configuração

1. **Clonar o repositório e instalar dependências:**
   ```bash
   git clone [https://github.com/hzzq-dev/flx-streaming.git](https://github.com/hzzq-dev/flx-streaming.git)
   cd flx-streaming
   composer install --no-dev --optimize-autoloader
   npm install && npm run build
   ```

2. **Configurar o ambiente:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Ajuste as credenciais de banco de dados (`DB_*`), URL (`APP_URL`), e-mail (`MAIL_*`) e integrações no `.env`.

3. **Executar migrations e criar o link simbólico do storage:**
   ```bash
   php artisan migrate --force
   php artisan storage:link
   ```

4. **Otimizar caches em produção:**
   ```bash
   php artisan optimize
   ```
