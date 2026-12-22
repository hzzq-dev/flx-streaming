<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Controle Parental — {{ $settings->site_name ?? 'Fluxo' }}</title>
  @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#0a0a0a] text-white flex items-center justify-center p-4">
  <div class="w-full max-w-md rounded-2xl bg-zinc-900/95 border border-white/10 p-6 sm:p-8 shadow-2xl space-y-5">
    <div class="space-y-1.5 text-center">
      <div class="mx-auto w-12 h-12 rounded-full bg-red-600/15 border border-red-500/30 flex items-center justify-center text-red-500 font-black text-lg">
        PIN
      </div>
      <h1 class="text-lg sm:text-xl font-bold text-white">Conteúdo protegido</h1>
      <p class="text-xs sm:text-sm text-zinc-400">
        @if(! ($isAuthenticated ?? auth()->check()))
          Faça login e configure seu PIN de 4 dígitos para assistir <strong class="text-zinc-200">{{ $videoTitle }}</strong>.
        @elseif(! ($hasUserPin ?? (auth()->check() && filled(auth()->user()->parental_pin))))
          Configure um PIN de 4 dígitos em Minha Conta para desbloquear <strong class="text-zinc-200">{{ $videoTitle }}</strong>.
        @else
          Digite o PIN de 4 dígitos do seu controle parental para assistir <strong class="text-zinc-200">{{ $videoTitle }}</strong>.
        @endif
      </p>
    </div>

    @if(! ($isAuthenticated ?? auth()->check()))
      <div class="flex items-center gap-2.5 pt-1">
        <a href="{{ route('home') }}"
           class="flex-1 text-center px-4 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-xs sm:text-sm font-semibold transition">
          Voltar
        </a>
        <a href="{{ route('login') }}"
           class="flex-1 text-center px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs sm:text-sm font-bold transition">
          Entrar
        </a>
      </div>
    @elseif(! ($hasUserPin ?? (auth()->check() && filled(auth()->user()->parental_pin))))
      <div class="flex items-center gap-2.5 pt-1">
        <a href="{{ route('home') }}"
           class="flex-1 text-center px-4 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-xs sm:text-sm font-semibold transition">
          Voltar
        </a>
        <a href="{{ route('account.index', ['aba' => 'seguranca']) }}"
           class="flex-1 text-center px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs sm:text-sm font-bold transition">
          Configurar PIN
        </a>
      </div>
    @else
      <form id="flx-gate-form" class="space-y-4">
        <div>
          <label for="flx-gate-pin" class="sr-only">PIN de 4 dígitos</label>
          <input id="flx-gate-pin"
                 type="password"
                 inputmode="numeric"
                 pattern="\d{4}"
                 maxlength="4"
                 autocomplete="one-time-code"
                 required
                 autofocus
                 placeholder="••••"
                 class="w-full text-center text-2xl tracking-[0.6em] rounded-xl bg-zinc-950 border border-white/15 px-4 py-3 text-white focus:border-red-500 focus:outline-none">
        </div>

        <p id="flx-gate-error" class="hidden text-xs text-center text-red-400"></p>

        <div class="flex items-center gap-2.5">
          <a href="{{ route('home') }}"
             class="flex-1 text-center px-4 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-xs sm:text-sm font-semibold transition">
            Voltar
          </a>
          <button id="flx-gate-submit" type="submit"
                  class="flex-1 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs sm:text-sm font-bold transition cursor-pointer">
            Desbloquear
          </button>
        </div>
      </form>
    @endif
  </div>

  <script>
    (function () {
      const form = document.getElementById('flx-gate-form');
      const input = document.getElementById('flx-gate-pin');
      const err = document.getElementById('flx-gate-error');
      const btn = document.getElementById('flx-gate-submit');
      if (!form || !input || !err || !btn) return;

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        err.classList.add('hidden');
        err.textContent = '';

        const pin = (input.value || '').trim();
        if (!/^\d{4}$/.test(pin)) {
          err.textContent = 'Informe exatamente 4 dígitos numéricos.';
          err.classList.remove('hidden');
          return;
        }

        btn.disabled = true;
        btn.textContent = 'Verificando...';

        try {
          const res = await fetch(@json(route('parental.verify-pin', [], false)), {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': @json(csrf_token()),
            },
            body: JSON.stringify({ pin }),
          });

          if (res.status === 429) {
            err.textContent = 'Muitas tentativas seguidas. Aguarde 1 minuto para tentar novamente.';
            err.classList.remove('hidden');
            return;
          }

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.ok) {
            window.location.reload();
            return;
          }

          err.textContent = data.message || 'PIN incorreto. Tente novamente.';
          err.classList.remove('hidden');
          input.value = '';
          input.focus();
        } catch (_) {
          err.textContent = 'Erro de conexão. Tente novamente.';
          err.classList.remove('hidden');
        } finally {
          btn.disabled = false;
          btn.textContent = 'Desbloquear';
        }
      });
    })();
  </script>
</body>
</html>
