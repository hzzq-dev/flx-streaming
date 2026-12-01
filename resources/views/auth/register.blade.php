<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Criar Conta — Fluxo Streaming</title>
  @if (file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css'])
  @else
    @php
      report(new \RuntimeException('Vite manifest not found at public/build/manifest.json'));
    @endphp
  @endif
</head>
<body class="min-h-screen bg-[#0a0a0c] text-white flex flex-col justify-center items-center px-4 py-10 antialiased">

  <div class="w-full max-w-lg space-y-6">
    <div class="text-center space-y-2">
      <a href="{{ route('home') }}" class="text-4xl font-black tracking-wider text-red-600">FLUXO</a>
      <p class="text-sm text-gray-400">Crie sua conta gratuita para acessar todo o catálogo.</p>
    </div>

    <div class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 shadow-2xl space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">Criar Conta</h1>
        <span class="text-xs bg-green-500/15 text-green-400 border border-green-500/30 font-semibold px-3 py-1 rounded-full">
          Gratuito
        </span>
      </div>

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

      <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="first_name" class="block text-xs font-semibold text-gray-300 mb-1.5">Nome *</label>
            <input id="first_name" name="first_name" type="text" autocomplete="given-name"
                   value="{{ old('first_name') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div>
            <label for="last_name" class="block text-xs font-semibold text-gray-300 mb-1.5">Sobrenome *</label>
            <input id="last_name" name="last_name" type="text" autocomplete="family-name"
                   value="{{ old('last_name') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>
        </div>

        <div>
          <label for="email" class="block text-xs font-semibold text-gray-300 mb-1.5">E-mail *</label>
          <input id="email" name="email" type="email" autocomplete="email"
                 value="{{ old('email') }}" required
                 class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
        </div>

        <div>
          <label for="birth_date" class="block text-xs font-semibold text-gray-300 mb-1.5">Data de nascimento *</label>
          <input id="birth_date" name="birth_date" type="date" autocomplete="bday"
                 value="{{ old('birth_date') }}" max="{{ now()->format('Y-m-d') }}" required
                 class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          <p id="minor-notice" class="hidden text-[11px] text-amber-400 mt-1">
            Perfil para menores de 18 anos: acesso liberado apenas a conteúdos Livres e Infantis.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="password" class="block text-xs font-semibold text-gray-300 mb-1.5">Senha *</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   required minlength="10"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
            <p class="text-[11px] text-gray-500 mt-1">Mínimo 10 caracteres, com letras e números.</p>
          </div>

          <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-gray-300 mb-1.5">Confirmar senha *</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   required minlength="10"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>
        </div>

        <label class="flex items-start gap-2.5 text-xs text-gray-300 cursor-pointer pt-1">
          <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms')) required
                 class="mt-0.5 rounded bg-zinc-900 border-white/20 text-red-600">
          <span>
            Li e concordo com a
            <a href="{{ route('privacy') }}" target="_blank" rel="noopener noreferrer"
               class="text-red-400 hover:text-red-300 underline font-medium">Política de Privacidade</a>
            para criação da conta gratuita e adequação do catálogo conforme a faixa etária (LGPD).
          </span>
        </label>

        <button type="submit"
                class="w-full bg-red-600 hover:bg-red-500 text-white font-bold text-sm py-3 rounded-full transition cursor-pointer shadow-lg">
          Concluir cadastro gratuito
        </button>
      </form>

      <div class="pt-2 border-t border-white/10 text-center text-sm text-gray-400">
        Já possui conta?
        <a href="{{ route('login') }}" class="text-white font-semibold hover:text-red-500 transition">Entrar</a>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const birthEl = document.getElementById('birth_date');
      const minorNotice = document.getElementById('minor-notice');
      const checkAge = () => {
        if (!birthEl.value) { minorNotice.classList.add('hidden'); return; }
        const birth = new Date(birthEl.value + 'T00:00:00');
        const today = new Date();
        let age = today.getFullYear() - birth.getFullYear();
        const m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
        minorNotice.classList.toggle('hidden', age >= 18);
      };
      birthEl.addEventListener('change', checkAge);
      checkAge();
    })();
  </script>

</body>
</html>
