<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar — Fluxo Streaming</title>
  @if (file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css'])
  @else
    @php
      report(new \RuntimeException('Vite manifest not found at public/build/manifest.json'));
    @endphp
  @endif
</head>
<body class="min-h-screen bg-[#0a0a0c] text-white flex flex-col justify-center items-center px-4 py-10 antialiased">

  <div class="w-full max-w-md space-y-6">
    <div class="text-center space-y-2">
      <span class="text-4xl font-black tracking-wider text-red-600">FLUXO</span>
      <p class="text-sm text-gray-400">Acesse sua conta gratuita para assistir ao catálogo.</p>
    </div>

    <div class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 shadow-2xl space-y-5">
      <h1 class="text-xl font-bold">Entrar</h1>

      @if($errors->any())
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 text-sm rounded-xl p-3">
          {{ $errors->first() }}
        </div>
      @endif

      <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
          <label for="email" class="block text-xs font-semibold text-gray-300 mb-1.5">E-mail</label>
          <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required autofocus
                 class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
        </div>

        <div>
          <label for="password" class="block text-xs font-semibold text-gray-300 mb-1.5">Senha</label>
          <input id="password" name="password" type="password" autocomplete="current-password" required
                 class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
        </div>

        <label class="inline-flex items-center gap-2 text-xs text-gray-300 cursor-pointer">
          <input type="checkbox" name="remember" value="1" class="rounded bg-zinc-900 border-white/20 text-red-600">
          Manter conectado neste dispositivo
        </label>

        <button type="submit"
                class="w-full bg-red-600 hover:bg-red-500 text-white font-bold text-sm py-3 rounded-full transition cursor-pointer shadow-lg">
          Entrar
        </button>
      <div class="text-right mt-1"><a href="{{ route('password.request') }}" class="text-xs text-gray-400 hover:text-white transition">Esqueci minha senha</a></div>
    </form>

      <div class="pt-2 border-t border-white/10 text-center text-sm text-gray-400">
        Ainda não tem conta?
        <a href="{{ route('register') }}" class="text-white font-semibold hover:text-red-500 transition">
          Criar cadastro gratuito
        </a>
      </div>
    </div>
  </div>

</body>
</html>