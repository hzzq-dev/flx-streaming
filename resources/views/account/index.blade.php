@extends('layouts.app')

@section('title', 'Minha Conta — Fluxo Streaming')
@section('body_class', 'min-h-screen bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white')

@section('content')
@php
    $activeTab = request('aba', 'ver-mais-tarde');
    if ($errors->hasAny(['current_password', 'password'])) {
        $activeTab = 'senha';
    } elseif ($errors->has('code')) {
        $activeTab = 'seguranca';
    } elseif ($errors->any()) {
        $activeTab = 'dados';
    }

    $countries = [
      'Brasil',
      'Afeganistão', 'África do Sul', 'Alemanha', 'Angola', 'Argentina', 'Austrália', 'Áustria',
      'Bélgica', 'Bolívia', 'Cabo Verde', 'Canadá', 'Chile', 'China', 'Colômbia', 'Coreia do Sul',
      'Costa Rica', 'Cuba', 'Dinamarca', 'Equador', 'Egito', 'Espanha', 'Estados Unidos', 'Finlândia',
      'França', 'Grécia', 'Guiné-Bissau', 'Holanda', 'Índia', 'Irlanda', 'Israel', 'Itália', 'Japão',
      'México', 'Moçambique', 'Noruega', 'Nova Zelândia', 'Panamá', 'Paraguai', 'Peru', 'Polônia',
      'Portugal', 'Reino Unido', 'República Dominicana', 'Rússia', 'São Tomé e Príncipe', 'Suécia',
      'Suíça', 'Timor-Leste', 'Turquia', 'Ucrânia', 'Uruguai', 'Venezuela', 'Outro país',
    ];

    $states = [
      'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia',
      'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás',
      'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais',
      'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco', 'PI' => 'Piauí',
      'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul',
      'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
      'SE' => 'Sergipe', 'TO' => 'Tocantins',
    ];

    $formattedCpf = $user->cpf
      ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', preg_replace('/\D/', '', $user->cpf))
      : 'Não informado';
  @endphp
<main class="max-w-6xl mx-auto px-4 lg:px-8 py-8 space-y-6">

    <!-- Cabeçalho do Perfil -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-[#141418] border border-white/10 rounded-2xl p-6">
      <div class="flex items-center gap-4">
        <a href="{{ route('account.index', ['aba' => 'dados']) }}#perfil-avatar" title="Alterar foto ou avatar" class="w-14 h-14 rounded-full bg-red-600/20 border border-red-500/40 flex items-center justify-center text-xl font-black text-red-500 uppercase shrink-0 overflow-hidden">
          @if($user->avatarUrl())
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="width:100%;height:100%;object-fit:cover;">
          @else
            {{ mb_substr($user->first_name ?: $user->name, 0, 1) }}
          @endif
        </a>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold">{{ $user->name }}</h1>
            @if($user->isMinor())
              <span class="text-[11px] font-bold bg-green-500/20 text-green-300 border border-green-500/30 px-2.5 py-0.5 rounded-full">
                Perfil Livre / Kids
              </span>
            @elseif($user->isVipActive())
              <span class="text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2.5 py-0.5 rounded-full">
                Assinante VIP
              </span>
            @else
              <span class="text-[11px] font-semibold bg-white/10 text-gray-300 px-2.5 py-0.5 rounded-full">
                Assinante Gratuito
              </span>
            @endif
            @if($user->hasTwoFactorEnabled())
              <span class="text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-2.5 py-0.5 rounded-full">
                2FA Ativo
              </span>
            @endif
          </div>
          <p class="text-sm text-gray-400">{{ $user->email }}</p>
        </div>
      </div>

      <div class="flex items-center gap-4 text-center text-xs">
        <div class="bg-zinc-900/90 border border-white/10 rounded-xl px-4 py-2">
          <div class="text-lg font-bold text-white">{{ $watchLater->count() }}</div>
          <div class="text-gray-400">Ver depois</div>
        </div>
        <div class="bg-zinc-900/90 border border-white/10 rounded-xl px-4 py-2">
          <div class="text-lg font-bold text-white">{{ $favorites->count() }}</div>
          <div class="text-gray-400">Favoritos</div>
        </div>
        <div class="bg-zinc-900/90 border border-white/10 rounded-xl px-4 py-2">
          <div class="text-lg font-bold text-white">{{ $hidden->count() }}</div>
          <div class="text-gray-400">Ocultos</div>
        </div>
      </div>
    </section>

    @if(session('success'))
      <div class="bg-green-500/10 border border-green-500/30 text-green-300 text-sm rounded-xl px-4 py-3">
        {{ session('success') }}
      </div>
    @endif

    @if($errors->any())
      <div class="bg-red-500/10 border border-red-500/30 text-red-300 text-sm rounded-xl p-4 space-y-1">
        <p class="font-semibold">Confira os campos abaixo:</p>
        <ul class="list-disc list-inside text-xs space-y-0.5">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <!-- Abas de Navegação -->
    <nav class="flex flex-wrap gap-2 border-b border-white/10 pb-3">
      @php
        $tabs = [
          'rewind' => 'Meu Rewind',
          'ver-mais-tarde' => 'Ver mais tarde (' . $watchLater->count() . ')',
          'favoritos' => 'Favoritos (' . $favorites->count() . ')',
          'ocultos' => 'Não ver de novo (' . $hidden->count() . ')',
          'dados' => 'Meus Dados',
          'senha' => 'Alterar Senha',
          'seguranca' => '2FA / Segurança',
        ];
      @endphp

      @foreach($tabs as $tabKey => $tabLabel)
        <button type="button" data-tab-btn="{{ $tabKey }}"
                class="tab-btn px-4 py-2 rounded-full text-sm font-semibold transition cursor-pointer {{ $activeTab === $tabKey ? 'bg-red-600 text-white' : 'bg-white/5 text-gray-300 hover:bg-white/10 hover:text-white' }}">
          {{ $tabLabel }}
        </button>
      @endforeach
    </nav>

    <!-- ABA: VER MAIS TARDE -->
        <!-- ABA: MEU REWIND -->
    <section data-tab-panel="rewind" class="tab-panel {{ $activeTab === 'rewind' ? '' : 'hidden' }} space-y-6">
      <div class="bg-gradient-to-br from-red-600/20 via-[#141418] to-amber-500/10 border border-white/10 rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        @php
          $rewindTheme = $settings->theme();
          $rewindCardEnabled = (bool) ($rewindTheme['rewind_card_enabled'] ?? true);
          $resolveCardAsset = static function (mixed $val): ?string {
              if (is_array($val)) {
                  $val = reset($val) ?: null;
              }
              if (! is_string($val) || trim($val) === '') {
                  return null;
              }
              $val = trim($val);
              if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://') || str_starts_with($val, '/')) {
                  return $val;
              }
              return asset('storage/' . ltrim($val, '/'));
          };

          $topVideoModel = $rewind['top_video']['model'] ?? null;
          $topVideoImg = $topVideoModel
              ? ($topVideoModel->backdrop_src ?? $topVideoModel->poster_src ?? ($topVideoModel->thumbnail_path ? asset('storage/' . ltrim((string) $topVideoModel->thumbnail_path, '/')) : null))
              : null;

          $topRadioModel = $rewind['top_radio']['model'] ?? null;
          $topRadioImg = $topRadioModel ? ($topRadioModel->logo_src ?: $topRadioModel->cover_src) : null;

          $rewindCardPayload = [
              'config' => [
                  'badge' => (string) ($rewindTheme['rewind_card_badge'] ?? 'RETROSPECTIVA FLUXO'),
                  'title' => (string) ($rewindTheme['rewind_card_title'] ?? 'Meu Rewind'),
                  'subtitle' => (string) ($rewindTheme['rewind_card_subtitle'] ?? 'O que eu assisti e ouvi na plataforma'),
                  'cta' => (string) ($rewindTheme['rewind_card_cta'] ?? 'Descubra o seu em flx.xyz.br'),
                  'footer' => (string) ($rewindTheme['rewind_card_footer'] ?? 'flx.xyz.br'),
                  'brand_text' => (string) ($rewindTheme['brand_text'] ?? 'FLUXO'),
                  'logo' => $resolveCardAsset($rewindTheme['rewind_card_logo'] ?? null) ?: $resolveCardAsset($rewindTheme['brand_logo'] ?? null),
                  'bg_type' => (string) ($rewindTheme['rewind_card_bg_type'] ?? 'gradient'),
                  'bg_start' => (string) ($rewindTheme['rewind_card_bg_start'] ?? '#0f1018'),
                  'bg_end' => (string) ($rewindTheme['rewind_card_bg_end'] ?? '#2b091c'),
                  'bg_image' => $resolveCardAsset($rewindTheme['rewind_card_bg_image'] ?? null),
                  'overlay_opacity' => (int) ($rewindTheme['rewind_card_overlay_opacity'] ?? 55),
                  'accent_color' => (string) ($rewindTheme['rewind_card_accent_color'] ?? '#ec007b'),
                  'secondary_color' => (string) ($rewindTheme['rewind_card_secondary_color'] ?? '#f59e0b'),
                  'surface_color' => (string) ($rewindTheme['rewind_card_surface_color'] ?? '#141821'),
                  'text_color' => (string) ($rewindTheme['rewind_card_text_color'] ?? '#ffffff'),
                  'show_user' => (bool) ($rewindTheme['rewind_card_show_user'] ?? true),
                  'show_member_since' => (bool) ($rewindTheme['rewind_card_show_member_since'] ?? true),
                  'show_watch_time' => (bool) ($rewindTheme['rewind_card_show_watch_time'] ?? true),
                  'show_radio_time' => (bool) ($rewindTheme['rewind_card_show_radio_time'] ?? true),
                  'show_polls' => (bool) ($rewindTheme['rewind_card_show_polls'] ?? true),
                  'show_curadoria' => (bool) ($rewindTheme['rewind_card_show_curadoria'] ?? true),
                  'show_top_video' => (bool) ($rewindTheme['rewind_card_show_top_video'] ?? true),
                  'show_top_radio' => (bool) ($rewindTheme['rewind_card_show_top_radio'] ?? true),
              ],
              'user' => [
                  'name' => $user->name,
                  'initial' => mb_substr($user->first_name ?: $user->name, 0, 1),
                  'avatar' => $user->avatarUrl(),
              ],
              'stats' => [
                  'watch_time' => $rewind['watch_time'] ?? '0 min',
                  'videos_watched' => (int) ($rewind['videos_watched'] ?? 0),
                  'videos_completed' => (int) ($rewind['videos_completed'] ?? 0),
                  'radio_time' => $rewind['radio_time'] ?? '0 min',
                  'radios_listened' => (int) ($rewind['radios_listened'] ?? 0),
                  'polls_answered' => (int) ($rewind['polls_answered'] ?? 0),
                  'favorites_count' => $favorites->count(),
                  'watch_later_count' => $watchLater->count(),
                  'member_since' => $rewind['member_since'] ?? null,
                  'top_video' => $topVideoModel ? [
                      'title' => $topVideoModel->title,
                      'time' => $rewind['top_video_time'] ?? '',
                      'image' => $topVideoImg,
                  ] : null,
                  'top_radio' => $topRadioModel ? [
                      'title' => $topRadioModel->name,
                      'time' => $rewind['top_radio_time'] ?? '',
                      'image' => $topRadioImg,
                  ] : null,
              ],
          ];
        @endphp

        <div>
          <span class="inline-block text-xs font-bold uppercase tracking-wider text-red-400 mb-1">Retrospectiva FLUXO</span>
          <h2 class="text-2xl font-bold text-white">Seu Rewind na plataforma</h2>
          <p class="text-sm text-gray-400 mt-1">
            Resumo do que você assistiu, ouviu e interagiu{{ !empty($rewind['member_since']) ? ' desde ' . $rewind['member_since'] : '' }}.
          </p>
        </div>

        @if($rewindCardEnabled)
          <div class="shrink-0">
            <button type="button" id="flx-open-rewind-card"
                    class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-500 text-white font-bold text-xs sm:text-sm px-5 py-2.5 rounded-full transition cursor-pointer shadow-lg">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
              </svg>
              <span>Gerar Card para Compartilhar</span>
            </button>
          </div>
        @endif
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#141418] border border-white/10 rounded-2xl p-5">
          <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Tempo assistido</p>
          <p class="text-3xl font-extrabold text-white mt-2">{{ $rewind['watch_time'] }}</p>
          <p class="text-xs text-gray-400 mt-1">
            {{ $rewind['videos_watched'] }} {{ $rewind['videos_watched'] === 1 ? 'vídeo iniciado' : 'vídeos iniciados' }}
            • {{ $rewind['videos_completed'] }} {{ $rewind['videos_completed'] === 1 ? 'concluído' : 'concluídos' }}
          </p>
        </div>

        <div class="bg-[#141418] border border-white/10 rounded-2xl p-5">
          <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Tempo ouvindo rádio</p>
          <p class="text-3xl font-extrabold text-white mt-2">{{ $rewind['radio_time'] }}</p>
          <p class="text-xs text-gray-400 mt-1">
            {{ $rewind['radios_listened'] }} {{ $rewind['radios_listened'] === 1 ? 'emissora sintonizada' : 'emissoras sintonizadas' }}
          </p>
        </div>

        <div class="bg-[#141418] border border-white/10 rounded-2xl p-5">
          <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Enquetes respondidas</p>
          <p class="text-3xl font-extrabold text-white mt-2">{{ $rewind['polls_answered'] }}</p>
          <p class="text-xs text-gray-400 mt-1">Participações em votações</p>
        </div>

        <div class="bg-[#141418] border border-white/10 rounded-2xl p-5">
          <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Sua curadoria</p>
          <p class="text-3xl font-extrabold text-white mt-2">{{ $favorites->count() }}</p>
          <p class="text-xs text-gray-400 mt-1">
            {{ $favorites->count() === 1 ? 'favorito' : 'favoritos' }} • {{ $watchLater->count() }} para ver depois
          </p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-[#141418] border border-white/10 rounded-2xl p-5 flex flex-col justify-between gap-4">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-red-400">Vídeo mais assistido</p>
            @if(!empty($rewind['top_video']))
              @php $tv = $rewind['top_video']['model']; @endphp
              <div class="mt-3 flex items-center gap-4">
                @if(!empty($tv->backdrop_src ?? $tv->poster_src ?? $tv->thumbnail_path))
                  <img src="{{ $tv->backdrop_src ?? $tv->poster_src ?? asset('storage/' . ltrim((string) $tv->thumbnail_path, '/')) }}"
                       alt="{{ $tv->title }}"
                       class="w-28 aspect-video object-cover rounded-xl border border-white/10 shrink-0">
                @endif
                <div class="min-w-0">
                  <h3 class="text-base font-bold text-white truncate">{{ $tv->title }}</h3>
                  <p class="text-xs text-gray-400 mt-1">Tempo assistido: <span class="text-white font-semibold">{{ $rewind['top_video_time'] }}</span></p>
                  <a href="{{ route('watch', $tv->slug) }}" class="inline-block mt-2 text-xs font-semibold text-red-400 hover:text-red-300">
                    Assistir novamente →
                  </a>
                </div>
              </div>
            @else
              <p class="text-sm text-gray-400 mt-3">Você ainda não assistiu a nenhum vídeo logado na sua conta.</p>
            @endif
          </div>
        </div>

        <div class="bg-[#141418] border border-white/10 rounded-2xl p-5 relative overflow-hidden">
          @if(!empty($rewind['top_radio']))
            @php $tr = $rewind['top_radio']['model']; @endphp
            @if($tr->cover_src)
              <div class="absolute inset-0 bg-cover bg-center opacity-25" style="background-image: url('{{ $tr->cover_src }}');"></div>
            @endif
            <div class="relative z-10">
              <p class="text-xs font-semibold uppercase tracking-wider text-amber-400">Rádio mais ouvida</p>
              <div class="mt-3 flex items-center gap-4">
                @if($tr->logo_src)
                  <img src="{{ $tr->logo_src }}" alt="{{ $tr->name }}"
                       class="w-16 h-16 rounded-xl object-contain bg-white/95 p-1.5 shrink-0">
                @endif
                <div class="min-w-0">
                  <h3 class="text-lg font-bold text-white truncate">{{ $tr->name }}</h3>
                  <p class="text-xs text-gray-300 mt-1">Tempo sintonizado: <span class="text-white font-semibold">{{ $rewind['top_radio_time'] }}</span></p>
                </div>
              </div>
            </div>
          @else
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-400">Rádio mais ouvida</p>
            <p class="text-sm text-gray-400 mt-3">Sintonize uma emissora logado na sua conta para começar a registrar seu tempo de rádio.</p>
          @endif
        </div>
      </div>

      @if($rewindCardEnabled)
        <script type="application/json" id="flx-rewind-card-payload">@json($rewindCardPayload)</script>

        <div id="flx-rewind-card-modal"
             style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(5,5,9,0.86);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:16px;">
          <div style="width:100%;max-width:680px;max-height:94vh;overflow-y:auto;background:#12131a;border:1px solid rgba(255,255,255,0.12);border-radius:20px;padding:20px;box-shadow:0 24px 64px rgba(0,0,0,0.65);display:flex;flex-direction:column;gap:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
              <div>
                <h3 style="font-size:17px;font-weight:800;color:#fff;margin:0;">Compartilhar Meu Rewind</h3>
                <p style="font-size:12px;color:#9ca3af;margin:3px 0 0;">Escolha o formato, visualize em tempo real e baixe ou compartilhe.</p>
              </div>
              <button type="button" id="flx-close-rewind-card" aria-label="Fechar"
                      style="width:34px;height:34px;border-radius:9999px;border:1px solid rgba(255,255,255,0.15);background:rgba(255,255,255,0.06);color:#fff;font-size:18px;line-height:1;cursor:pointer;">
                &times;
              </button>
            </div>

            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" data-rewind-format="square"
                        style="padding:8px 16px;border-radius:9999px;border:1px solid #ef4444;background:#e50914;color:#fff;font-size:12px;font-weight:700;cursor:pointer;">
                  Quadrado (1080×1080)
                </button>
                <button type="button" data-rewind-format="stories"
                        style="padding:8px 16px;border-radius:9999px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.06);color:#d4d4d8;font-size:12px;font-weight:700;cursor:pointer;">
                  Stories (1080×1920)
                </button>
              </div>

              @if(!empty($rewindCardPayload['config']['show_user']))
                <label style="display:inline-flex;align-items:center;gap:7px;font-size:12px;color:#d4d4d8;cursor:pointer;user-select:none;">
                  <input type="checkbox" id="flx-rewind-toggle-name" checked style="accent-color:#ec007b;width:15px;height:15px;cursor:pointer;">
                  <span>Mostrar meu nome</span>
                </label>
              @endif
            </div>

            <div style="display:flex;align-items:center;justify-content:center;background:#09090d;border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:14px;min-height:280px;">
              <canvas id="flx-rewind-canvas" style="border-radius:12px;box-shadow:0 12px 36px rgba(0,0,0,0.55);max-width:100%;"></canvas>
            </div>

            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
              <span id="flx-rewind-status" style="font-size:12px;color:#9ca3af;min-height:18px;"></span>
              <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="button" id="flx-rewind-download"
                        style="padding:10px 18px;border-radius:9999px;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.08);color:#fff;font-size:13px;font-weight:700;cursor:pointer;">
                  Baixar PNG
                </button>
                <button type="button" id="flx-rewind-share"
                        style="padding:10px 20px;border-radius:9999px;border:none;background:#ec007b;color:#fff;font-size:13px;font-weight:700;cursor:pointer;">
                  Compartilhar
                </button>
              </div>
            </div>
          </div>
        </div>

        <script src="{{ asset('js/rewind-card-generator.js') }}?v={{ @filemtime(public_path('js/rewind-card-generator.js')) ?: 1 }}" defer></script>
      @endif
    </section>

    <section data-tab-panel="ver-mais-tarde" class="tab-panel {{ $activeTab === 'ver-mais-tarde' ? '' : 'hidden' }} space-y-4">
      @if($watchLater->isEmpty())
        <div class="bg-[#141418] border border-white/10 rounded-2xl p-10 text-center space-y-2">
          <p class="text-gray-300 font-medium">Sua lista "Ver mais tarde" está vazia.</p>
          <p class="text-xs text-gray-500">Clique no botão "Ver mais tarde" na página de qualquer vídeo para salvá-lo aqui.</p>
        </div>
      @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
          @foreach($watchLater as $item)
            <div class="bg-[#141418] border border-white/10 rounded-xl overflow-hidden flex flex-col">
              <a href="{{ route('watch', $item->slug) }}" class="group block">
                <div class="aspect-video bg-zinc-900 overflow-hidden">
                  @if($item->backdrop_src || $item->poster_src)
                    <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                  @endif
                </div>
                <div class="p-3.5 pb-2">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-red-500">{{ $item->category?->name }}</span>
                  <h3 class="text-sm font-bold group-hover:text-red-500 transition truncate mt-0.5">{{ $item->title }}</h3>
                </div>
              </a>
              <div class="px-3.5 pb-3.5 pt-1 mt-auto flex items-center justify-between gap-2">
                <a href="{{ route('watch', $item->slug) }}" class="text-xs font-semibold text-white bg-red-600 hover:bg-red-500 px-3 py-1.5 rounded-full transition">
                  Assistir
                </a>
                <form method="POST" action="{{ route('lists.toggle', $item) }}">
                  @csrf
                  <input type="hidden" name="type" value="watch_later">
                  <button type="submit" class="text-xs text-gray-400 hover:text-red-400 transition cursor-pointer">
                    Remover
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <!-- ABA: FAVORITOS -->
    <section data-tab-panel="favoritos" class="tab-panel {{ $activeTab === 'favoritos' ? '' : 'hidden' }} space-y-4">
      @if($favorites->isEmpty())
        <div class="bg-[#141418] border border-white/10 rounded-2xl p-10 text-center space-y-2">
          <p class="text-gray-300 font-medium">Você ainda não marcou nenhum favorito.</p>
          <p class="text-xs text-gray-500">Toque em "Favoritar" enquanto assiste a um vídeo para mantê-lo sempre por perto.</p>
        </div>
      @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
          @foreach($favorites as $item)
            <div class="bg-[#141418] border border-white/10 rounded-xl overflow-hidden flex flex-col">
              <a href="{{ route('watch', $item->slug) }}" class="group block">
                <div class="aspect-video bg-zinc-900 overflow-hidden">
                  @if($item->backdrop_src || $item->poster_src)
                    <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                  @endif
                </div>
                <div class="p-3.5 pb-2">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-red-500">{{ $item->category?->name }}</span>
                  <h3 class="text-sm font-bold group-hover:text-red-500 transition truncate mt-0.5">{{ $item->title }}</h3>
                </div>
              </a>
              <div class="px-3.5 pb-3.5 pt-1 mt-auto flex items-center justify-between gap-2">
                <a href="{{ route('watch', $item->slug) }}" class="text-xs font-semibold text-white bg-red-600 hover:bg-red-500 px-3 py-1.5 rounded-full transition">
                  Assistir
                </a>
                <form method="POST" action="{{ route('lists.toggle', $item) }}">
                  @csrf
                  <input type="hidden" name="type" value="favorite">
                  <button type="submit" class="text-xs text-gray-400 hover:text-red-400 transition cursor-pointer">
                    Remover
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <!-- ABA: NÃO VER DE NOVO (OCULTOS) -->
    <section data-tab-panel="ocultos" class="tab-panel {{ $activeTab === 'ocultos' ? '' : 'hidden' }} space-y-4">
      <p class="text-xs text-gray-400">
        Os títulos abaixo não aparecem mais na sua página inicial nem nas recomendações. Você pode restaurá-los quando quiser.
      </p>

      @if($hidden->isEmpty())
        <div class="bg-[#141418] border border-white/10 rounded-2xl p-10 text-center space-y-2">
          <p class="text-gray-300 font-medium">Nenhum título ocultado.</p>
          <p class="text-xs text-gray-500">Quando você clicar em "Não ver de novo" em algum vídeo, ele aparecerá aqui.</p>
        </div>
      @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
          @foreach($hidden as $item)
            <div class="bg-[#141418] border border-white/10 rounded-xl overflow-hidden flex flex-col opacity-85 hover:opacity-100 transition">
              <div class="aspect-video bg-zinc-900 overflow-hidden grayscale">
                @if($item->backdrop_src || $item->poster_src)
                  <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                @endif
              </div>
              <div class="p-3.5 flex flex-col gap-3 flex-1">
                <div>
                  <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $item->category?->name }}</span>
                  <h3 class="text-sm font-bold truncate mt-0.5">{{ $item->title }}</h3>
                </div>
                <form method="POST" action="{{ route('lists.toggle', $item) }}" class="mt-auto">
                  @csrf
                  <input type="hidden" name="type" value="hidden">
                  <button type="submit" class="w-full text-xs font-semibold bg-white/10 hover:bg-white/20 text-white py-2 rounded-full transition cursor-pointer">
                    Voltar a exibir no catálogo
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <!-- ABA: MEUS DADOS -->
    <section data-tab-panel="dados" class="tab-panel {{ $activeTab === 'dados' ? '' : 'hidden' }}">
      <div id="perfil-avatar" class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 max-w-3xl mb-6">
        <h2 class="text-lg font-bold mb-1">Foto ou Avatar do Perfil</h2>
        <p class="text-xs text-gray-400 mb-5">Envie uma foto sua (JPG, PNG ou WebP até 3 MB) ou escolha um dos avatares abaixo.</p>

        <div class="flex flex-wrap items-center gap-4 mb-6">
          <div class="w-16 h-16 rounded-full bg-red-600/20 border border-red-500/40 flex items-center justify-center text-2xl font-black text-red-500 uppercase shrink-0 overflow-hidden" style="width:64px;height:64px;">
            @if($user->avatarUrl())
              <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="width:100%;height:100%;object-fit:cover;">
            @else
              {{ mb_substr($user->first_name ?: $user->name, 0, 1) }}
            @endif
          </div>

          <form method="POST" action="{{ route('account.avatar.update') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
            @csrf
            <label style="display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border-radius:9999px;background:#e50914;color:#fff;font-size:13px;font-weight:700;cursor:pointer;">
              <span>Enviar foto</span>
              <input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" style="display:none;">
            </label>
          </form>

          @if($user->avatarUrl())
            <form method="POST" action="{{ route('account.avatar.update') }}">
              @csrf
              <input type="hidden" name="remove_avatar" value="1">
              <button type="submit" style="padding:8px 14px;border-radius:9999px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:#d1d5db;font-size:12px;font-weight:600;cursor:pointer;">
                Usar inicial
              </button>
            </form>
          @endif
        </div>

        @error('avatar_file')
          <p class="text-xs text-red-400 mb-4">{{ $message }}</p>
        @enderror

        <div>
          <p class="text-xs font-semibold text-gray-300 mb-3">Ou escolha um avatar padrão:</p>
          <div style="display:flex;flex-wrap:wrap;gap:12px;">
            @foreach(\App\Models\User::PRESET_AVATARS as $presetKey => $presetMeta)
              @php $isSelected = $user->avatar === 'preset:' . $presetKey; @endphp
              <form method="POST" action="{{ route('account.avatar.update') }}" style="margin:0;">
                @csrf
                <input type="hidden" name="preset_avatar" value="{{ $presetKey }}">
                <button type="submit" title="{{ $presetMeta['label'] }}" style="width:52px;height:52px;padding:2px;border-radius:9999px;cursor:pointer;background:transparent;border:2px solid {{ $isSelected ? '#e50914' : 'rgba(255,255,255,0.15)' }};transform:{{ $isSelected ? 'scale(1.06)' : 'none' }};">
                  <img src="{{ asset('images/avatars/' . $presetMeta['file']) }}" alt="{{ $presetMeta['label'] }}" style="width:100%;height:100%;border-radius:9999px;display:block;">
                </button>
              </form>
            @endforeach
          </div>
        </div>
      </div>
      <div class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 max-w-3xl">
        <h2 class="text-lg font-bold mb-5">Editar Dados Cadastrais</h2>

        <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-5">
          @csrf
          @method('PUT')

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="first_name" class="block text-xs font-semibold text-gray-300 mb-1.5">Nome *</label>
              <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name) }}" required
                     class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
            </div>

            <div>
              <label for="last_name" class="block text-xs font-semibold text-gray-300 mb-1.5">Sobrenome *</label>
              <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name) }}" required
                     class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-gray-400 mb-1.5">Data de nascimento (não editável)</label>
              <input type="text" value="{{ $user->birth_date?->format('d/m/Y') ?? 'Não informada' }}" disabled
                     class="w-full bg-zinc-900/50 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed">
            </div>

            <div>
              @if(filled($user->cpf))
                <label class="block text-xs font-semibold text-gray-400 mb-1.5">CPF (não editável)</label>
                <input type="text" value="{{ $formattedCpf }}" disabled
                       class="w-full bg-zinc-900/50 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed">
              @else
                <label for="cpf" class="block text-xs font-semibold text-gray-300 mb-1.5">
                  CPF <span class="text-gray-500 font-normal">(opcional — travado após salvar)</span>
                </label>
                <input id="cpf" name="cpf" type="text" inputmode="numeric" maxlength="14"
                       placeholder="000.000.000-00" value="{{ old('cpf') }}"
                       class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
              @endif
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="email" class="block text-xs font-semibold text-gray-300 mb-1.5">E-mail *</label>
              <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                     class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
            </div>

            <div>
              <label for="phone" class="block text-xs font-semibold text-gray-300 mb-1.5">Telefone <span class="text-gray-500 font-normal">(opcional)</span></label>
              <input id="phone" name="phone" type="tel" maxlength="20" value="{{ old('phone', $user->phone) }}"
                     class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label for="country" class="block text-xs font-semibold text-gray-300 mb-1.5">País <span class="text-gray-500 font-normal">(opcional)</span></label>
              <select id="country" name="country"
                      class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
                <option value="">Prefiro não informar</option>
                @foreach($countries as $country)
                  <option value="{{ $country }}" @selected(old('country', $user->country) === $country)>{{ $country }}</option>
                @endforeach
              </select>
            </div>

            <div id="state-wrapper">
              <label for="state" class="block text-xs font-semibold text-gray-300 mb-1.5">Estado <span class="text-gray-500 font-normal">(opcional)</span></label>
              <select id="state" name="state"
                      class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
                <option value="">Selecione o estado...</option>
                @foreach($states as $uf => $stateName)
                  <option value="{{ $uf }}" @selected(old('state', $user->state) === $uf)>{{ $stateName }}</option>
                @endforeach
              </select>
            </div>

            <div id="city-wrapper" class="hidden">
              <label for="city" class="block text-xs font-semibold text-gray-300 mb-1.5">Cidade <span class="text-gray-500 font-normal">(opcional)</span></label>
              <select id="city" name="city"
                      class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
                <option value="">Selecione a cidade...</option>
              </select>
            </div>
          </div>

          <div>
            <label for="address" class="block text-xs font-semibold text-gray-300 mb-1.5">
              Endereço <span class="text-gray-500 font-normal">(opcional)</span>
            </label>
            <input id="address" name="address" type="text" value="{{ old('address', $user->address) }}"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="gender" class="block text-xs font-semibold text-gray-300 mb-1.5">Gênero <span class="text-gray-500 font-normal">(opcional)</span></label>
              <select id="gender" name="gender"
                      class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
                <option value="">Selecione...</option>
                @foreach($genders as $gender)
                  <option value="{{ $gender }}" @selected(old('gender', $user->gender) === $gender)>{{ $gender }}</option>
                @endforeach
              </select>
            </div>

            @if(filled($user->sexual_orientation))
            <div class="sm:col-span-2 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-200">
              <div class="font-semibold mb-1">Dado sensível registrado anteriormente (LGPD)</div>
              <p class="text-amber-100/80 mb-2">
                A plataforma não solicita mais orientação sexual. Registro atual na sua conta: <strong>{{ $user->sexual_orientation }}</strong>.
              </p>
              <label class="inline-flex items-center gap-2 cursor-pointer text-amber-100">
                <input type="checkbox" name="clear_sexual_orientation" value="1" class="rounded border-white/20 bg-zinc-900 text-red-600">
                <span>Remover este dado da minha conta ao salvar</span>
              </label>
            </div>
            @endif
          </div>

          <button type="submit"
                  class="bg-red-600 hover:bg-red-500 text-white font-bold text-sm px-6 py-3 rounded-full transition cursor-pointer shadow-lg">
            Salvar alterações
          </button>
        </form>
      </div>
    </section>

    <!-- ABA: ALTERAR SENHA -->
    <section data-tab-panel="senha" class="tab-panel {{ $activeTab === 'senha' ? '' : 'hidden' }}">
      <div class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 max-w-lg">
        <h2 class="text-lg font-bold mb-5">Alterar Senha</h2>

        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
          @csrf
          @method('PUT')

          <div>
            <label for="current_password" class="block text-xs font-semibold text-gray-300 mb-1.5">Senha atual *</label>
            <input id="current_password" name="current_password" type="password" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div>
            <label for="password" class="block text-xs font-semibold text-gray-300 mb-1.5">Nova senha *</label>
            <input id="password" name="password" type="password" required minlength="10"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-gray-300 mb-1.5">Confirmar nova senha *</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <button type="submit"
                  class="bg-red-600 hover:bg-red-500 text-white font-bold text-sm px-6 py-3 rounded-full transition cursor-pointer shadow-lg">
            Atualizar senha
          </button>
        </form>
      </div>
    </section>

    <!-- ABA: 2FA / SEGURANÇA -->
    <section data-tab-panel="seguranca" class="tab-panel {{ $activeTab === 'seguranca' ? '' : 'hidden' }} space-y-6">
      <div class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 max-w-2xl space-y-6">
        <div class="flex items-start justify-between gap-4">
          <div>
            <h2 class="text-lg font-bold">Autenticação em Dois Fatores (2FA)</h2>
            <p class="text-xs text-gray-400 mt-1">
              Opcional. Adicione uma camada extra de proteção exigindo um código de 6 dígitos do seu aplicativo autenticador (Google Authenticator, Authy, 1Password etc.) ao entrar.
            </p>
          </div>
          @if($user->hasTwoFactorEnabled())
            <span class="shrink-0 text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-3 py-1 rounded-full">
              Ativo
            </span>
          @else
            <span class="shrink-0 text-xs font-semibold bg-white/10 text-gray-400 px-3 py-1 rounded-full">
              Desativado
            </span>
          @endif
        </div>

        @if(! $user->hasTwoFactorEnabled())
          @if(! $pendingSecret)
            <form method="POST" action="{{ route('two-factor.enable') }}">
              @csrf
              
<div style="margin-bottom:10px;">
    <input type="password" name="current_password" required placeholder="Confirme sua senha atual"
           style="width:100%; max-width:320px; padding:9px 12px; border-radius:8px; border:1px solid rgba(255,255,255,0.15); background:#0f131b; color:#fff; font-size:13px;">
</div>
<button type="submit"
                      class="bg-red-600 hover:bg-red-500 text-white font-bold text-sm px-6 py-3 rounded-full transition cursor-pointer">
                Ativar autenticação em dois fatores
              </button>
            </form>
          @else
            <div class="space-y-5 border-t border-white/10 pt-5">
              <div class="flex flex-col sm:flex-row items-center gap-6">
                @if($qrCodeUrl)
                  <img src="{{ $qrCodeUrl }}" alt="QR Code 2FA" class="w-44 h-44 rounded-xl bg-white p-2 shrink-0">
                @endif
                <div class="space-y-2 text-xs text-gray-300">
                  <p class="font-semibold text-white text-sm">1. Escaneie o QR Code ou digite a chave manual</p>
                  <p class="text-gray-400">Chave secreta:</p>
                  <code class="block bg-zinc-900 border border-white/15 rounded-lg px-3 py-2 font-mono text-sm text-amber-300 select-all">
                    {{ $pendingSecret }}
                  </code>
                </div>
              </div>

              @if(!empty($recoveryCodes))
                <div class="bg-zinc-900/90 border border-white/10 rounded-xl p-4 space-y-2">
                  <p class="text-xs font-bold text-amber-300">Códigos de recuperação (salve em local seguro):</p>
                  <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 font-mono text-xs text-gray-200">
                    @foreach($recoveryCodes as $rc)
                      <span class="bg-black/40 border border-white/10 rounded px-2.5 py-1.5 text-center">{{ $rc }}</span>
                    @endforeach
                  </div>
                </div>
              @endif

              <form method="POST" action="{{ route('two-factor.confirm') }}" class="space-y-3 max-w-sm">
                @csrf
                <label for="code" class="block text-xs font-semibold text-gray-300">
                  2. Digite o código de 6 dígitos para confirmar *
                </label>
                <input id="code" name="code" type="text" inputmode="numeric" maxlength="6"
                       placeholder="000000" required
                       class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 rounded-xl px-4 py-2.5 font-mono text-base tracking-widest text-white focus:outline-none">
                <button type="submit"
                        class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm px-5 py-2.5 rounded-full transition cursor-pointer">
                  Confirmar e ativar 2FA
                </button>
              </form>
            </div>
          @endif
        @else
          <div class="space-y-6 border-t border-white/10 pt-5">
            <p class="text-xs text-emerald-300">
              2FA confirmado em {{ $user->two_factor_confirmed_at?->format('d/m/Y H:i') }}.
            </p>

            @if(!empty($recoveryCodes))
              <div class="bg-zinc-900/90 border border-white/10 rounded-xl p-4 space-y-2">
                <p class="text-xs font-bold text-amber-300">Seus códigos de recuperação disponíveis:</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 font-mono text-xs text-gray-200">
                  @foreach($recoveryCodes as $rc)
                    <span class="bg-black/40 border border-white/10 rounded px-2.5 py-1.5 text-center">{{ $rc }}</span>
                  @endforeach
                </div>
              </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
              <form method="POST" action="{{ route('two-factor.recovery') }}" class="bg-zinc-900/60 border border-white/10 rounded-xl p-4 space-y-3">
                @csrf
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-300">Gerar novos códigos de recuperação</h3>
                <input type="password" name="current_password" placeholder="Sua senha atual" required
                       class="w-full bg-zinc-950 border border-white/15 rounded-lg px-3 py-2 text-xs text-white focus:outline-none">
                <button type="submit"
                        class="bg-white/10 hover:bg-white/20 text-white font-semibold text-xs px-4 py-2 rounded-full transition cursor-pointer">
                  Gerar novos códigos
                </button>
              </form>

              <form method="POST" action="{{ route('two-factor.disable') }}" class="bg-zinc-900/60 border border-red-500/20 rounded-xl p-4 space-y-3">
                @csrf
                @method('DELETE')
                <h3 class="text-xs font-bold uppercase tracking-wider text-red-400">Desativar 2FA</h3>
                <input type="password" name="current_password" placeholder="Sua senha atual" required
                       class="w-full bg-zinc-950 border border-white/15 rounded-lg px-3 py-2 text-xs text-white focus:outline-none">
                <button type="submit"
                        class="bg-red-600/20 hover:bg-red-600 text-red-300 hover:text-white border border-red-500/40 font-semibold text-xs px-4 py-2 rounded-full transition cursor-pointer">
                  Desativar 2FA
                </button>
              </form>
            </div>
          </div>
        @endif
      </div>
    </section>

  
    {{-- Privacidade e Dados Pessoais (LGPD) --}}
    <section class="mt-8 bg-[#141821] border border-white/10 rounded-2xl p-6 space-y-6">
      <div>
        <h2 class="text-lg font-bold text-white">Privacidade e Dados Pessoais (LGPD)</h2>
        <p class="text-xs text-gray-400 mt-1">
          Gerencie seus direitos de acesso, portabilidade e eliminação de dados conforme a Lei Geral de Proteção de Dados.
        </p>
      </div>

      @if(! auth()->user()->hasVerifiedEmail())
        <div class="flex flex-wrap items-center justify-between gap-3 bg-amber-500/10 border border-amber-500/30 text-amber-200 rounded-xl p-4 text-xs">
          <span>Seu e-mail ainda não foi verificado.</span>
          <a href="{{ route('verification.notice') }}" class="bg-amber-500 hover:bg-amber-400 text-black font-bold px-3.5 py-1.5 rounded-lg transition">
            Verificar e-mail
          </a>
        </div>
      @endif

      <div class="flex flex-wrap items-center justify-between gap-4 border-t border-white/10 pt-5">
        <div>
          <h3 class="text-sm font-semibold text-white">Exportar meus dados</h3>
          <p class="text-xs text-gray-400 mt-0.5">Baixe uma cópia em JSON com seus dados cadastrais e listas de vídeos.</p>
        </div>
        <a href="{{ route('account.lgpd.export') }}"
           class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-4 py-2.5 rounded-lg transition">
          Baixar meus dados (JSON)
        </a>
      </div>

      <div class="border-t border-white/10 pt-5">
        <h3 class="text-sm font-semibold text-red-400">Excluir minha conta</h3>
        <p class="text-xs text-gray-400 mt-0.5 mb-4">
          Esta ação é permanente e remove seus dados pessoais e listas da plataforma.
        </p>

        @if($errors->has('delete_password') || $errors->has('confirm_delete'))
          <div class="mb-4 text-xs bg-red-500/15 border border-red-500/30 text-red-300 rounded-lg p-3">
            {{ $errors->first('delete_password') ?: $errors->first('confirm_delete') }}
          </div>
        @endif

        <form method="POST" action="{{ route('account.lgpd.destroy') }}" class="space-y-3 max-w-md">
          @csrf
          @method('DELETE')

          <div>
            <label class="block text-xs font-semibold text-gray-300 mb-1">Confirme sua senha atual</label>
            <input type="password" name="delete_password" required
                   class="w-full bg-[#0a0a0c] border border-white/15 rounded-lg px-3.5 py-2 text-sm text-white focus:outline-none focus:border-red-500">
          </div>

          <label class="flex items-start gap-2 text-xs text-gray-300 cursor-pointer">
            <input type="checkbox" name="confirm_delete" value="1" required class="mt-0.5 accent-red-600">
            <span>Entendo que a exclusão da minha conta é permanente e não pode ser desfeita.</span>
          </label>

          <button type="submit"
                  class="bg-red-600/90 hover:bg-red-600 text-white text-xs font-bold px-4 py-2.5 rounded-lg transition cursor-pointer">
            Excluir minha conta permanentemente
          </button>
        </form>
      </div>
    </section>
      {{-- Controle Parental (PIN de 4 dígitos) --}}
      <section class="rounded-2xl bg-zinc-900/80 border border-white/10 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-base font-bold text-white">Controle Parental (PIN de 4 dígitos)</h2>
            <p class="text-xs text-zinc-400">Exigido para acessar categorias ou vídeos marcados como "Requer PIN".</p>
          </div>
          <span class="text-xs px-2.5 py-1 rounded-full {{ auth()->user()->parental_pin ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-zinc-800 text-zinc-400 border border-white/10' }}">
            {{ auth()->user()->parental_pin ? 'PIN configurado' : 'PIN não definido' }}
          </span>
        </div>

        <form method="POST" action="{{ route('account.pin.update') }}" class="flex flex-wrap items-end gap-3">
          @csrf
          @method('PUT')
          <div class="w-40">
            <label for="parental_pin" class="block text-xs font-medium text-zinc-300 mb-1">Novo PIN (4 dígitos)</label>
            <input id="parental_pin"
                   name="parental_pin"
                   type="password"
                   inputmode="numeric"
                   pattern="\d{4}"
                   maxlength="4"
                   placeholder="0000"
                   class="w-full rounded-xl bg-zinc-950 border border-white/15 px-3.5 py-2 text-sm text-white tracking-[0.35em] focus:border-red-500 focus:outline-none">
          </div>
          <div class="w-56">
            <label for="pin_save_pass" class="block text-xs font-medium text-zinc-300 mb-1">Senha atual</label>
            <input id="pin_save_pass" type="password" name="current_password" required autocomplete="current-password" placeholder="Sua senha atual" class="w-full rounded-xl bg-zinc-950 border border-white/15 px-3.5 py-2 text-sm text-white focus:border-red-500 focus:outline-none">
          </div>
          <button type="submit"
                  class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold transition cursor-pointer">
            Salvar PIN
          </button>
        </form>

        @if(auth()->user()->parental_pin)
          <form method="POST" action="{{ route('account.pin.update') }}" class="flex flex-wrap items-end gap-3 pt-2 border-t border-white/10">
            @csrf
            @method('PUT')
            <input type="hidden" name="remove_pin" value="1">
            <div class="w-56">
              <label for="pin_rem_pass" class="block text-xs font-medium text-zinc-400 mb-1">Senha atual para remover PIN</label>
              <input id="pin_rem_pass" type="password" name="current_password" required autocomplete="current-password" placeholder="Sua senha atual" class="w-full rounded-xl bg-zinc-950 border border-white/15 px-3.5 py-2 text-sm text-white focus:border-red-500 focus:outline-none">
            </div>
            <button type="submit" class="text-xs text-zinc-400 hover:text-red-400 underline cursor-pointer py-2">
              Remover PIN atual
            </button>
          </form>
        @endif

        @error('parental_pin')
          <p class="text-xs text-red-400">{{ $message }}</p>
        @enderror
        @error('current_password')
          <p class="text-xs text-red-400">{{ $message }}</p>
        @enderror
      </section>
  </main>

  <script>
    (function () {
      const buttons = document.querySelectorAll('[data-tab-btn]');
      const panels = document.querySelectorAll('[data-tab-panel]');

      buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
          const target = btn.dataset.tabBtn;
          buttons.forEach((b) => {
            const active = b.dataset.tabBtn === target;
            b.classList.toggle('bg-red-600', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('bg-white/5', !active);
            b.classList.toggle('text-gray-300', !active);
          });
          panels.forEach((p) => {
            p.classList.toggle('hidden', p.dataset.tabPanel !== target);
          });
          history.replaceState(null, '', '?aba=' + encodeURIComponent(target));
        });
      });
    })();

    (function () {
      const countryEl = document.getElementById('country');
      const stateWrapper = document.getElementById('state-wrapper');
      const stateEl = document.getElementById('state');
      const cityWrapper = document.getElementById('city-wrapper');
      const cityEl = document.getElementById('city');
      const cpfEl = document.getElementById('cpf');
      if (cpfEl) {
        const formatCpf = (val) => {
          const d = val.replace(/\D/g, '').slice(0, 11);
          return d
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        };
        cpfEl.value = formatCpf(cpfEl.value);
        cpfEl.addEventListener('input', () => { cpfEl.value = formatCpf(cpfEl.value); });
      }
      const phoneEl = document.getElementById('phone');
      const savedCity = @json(old('city', $user->city ?? ''));

      phoneEl.addEventListener('input', () => {
        if (countryEl.value !== 'Brasil') return;
        const d = phoneEl.value.replace(/\D/g, '').slice(0, 11);
        if (d.length > 10) {
          phoneEl.value = d.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
        } else if (d.length > 6) {
          phoneEl.value = d.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
        } else if (d.length > 2) {
          phoneEl.value = d.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
        }
      });

      const loadCities = async (uf, preselect = '') => {
        if (!uf) {
          cityWrapper.classList.add('hidden');
          cityEl.required = false;
          cityEl.innerHTML = '<option value="">Selecione a cidade...</option>';
          return;
        }
        cityWrapper.classList.remove('hidden');
        cityEl.required = false;
        cityEl.innerHTML = '<option value="">Carregando cidades...</option>';

        try {
          const res = await fetch(`https://servicodados.ibge.gov.br/api/v1/localidades/estados/${uf}/municipios?orderBy=nome`);
          const cities = await res.json();
          cityEl.innerHTML = '<option value="">Selecione a cidade...</option>';
          cities.forEach((c) => {
            const opt = document.createElement('option');
            opt.value = c.nome;
            opt.textContent = c.nome;
            if (preselect && c.nome === preselect) opt.selected = true;
            cityEl.appendChild(opt);
          });
        } catch (e) {
          const input = document.createElement('input');
          input.type = 'text';
          input.id = 'city';
          input.name = 'city';
          input.required = false;
          input.value = preselect;
          input.className = cityEl.className;
          cityEl.replaceWith(input);
        }
      };

      const toggleBrazil = (initial = false) => {
        const isBrazil = countryEl.value === 'Brasil';
        stateWrapper.classList.toggle('hidden', !isBrazil);
        stateEl.required = false;

        if (!isBrazil) {
          stateEl.value = '';
          cityWrapper.classList.add('hidden');
          cityEl.required = false;
          cityEl.value = '';
        } else if (stateEl.value) {
          loadCities(stateEl.value, initial ? savedCity : '');
        }
      };

      countryEl.addEventListener('change', () => toggleBrazil(false));
      stateEl.addEventListener('change', () => loadCities(stateEl.value));
      toggleBrazil(true);
    })();
  </script>
@endsection
