<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verificação em Duas Etapas — Fluxo Streaming</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  @if (file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css'])
  @else
    @php
      report(new \RuntimeException('Vite manifest not found at public/build/manifest.json'));
    @endphp
  @endif
</head>
<body class="bg-[#0a0a0c] text-white antialiased min-h-screen flex items-center justify-center p-4">

  <div class="w-full max-w-md bg-white/[0.03] border border-white/10 rounded-2xl p-6 md:p-8 space-y-6 shadow-2xl">
    <div class="text-center space-y-1.5">
      <a href="{{ route('home') }}" class="text-2xl font-black tracking-wider text-red-600">FLUXO</a>
      <h1 class="text-xl font-bold pt-2">Autenticação em Dois Fatores</h1>
      <p class="text-xs text-gray-400">
        Digite o código de 6 dígitos do seu aplicativo autenticador ou um código de recuperação.
      </p>
    </div>

    @if($errors->any())
      <div class="bg-red-500/15 border border-red-500/35 text-red-300 text-xs rounded-xl px-4 py-3">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
      @csrf
      <div>
        <label for="code" class="block text-xs font-semibold text-gray-300 mb-1.5">
          Código de verificação
        </label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
               placeholder="000000 ou XXXXX-XXXXX" required autofocus
               class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 rounded-xl px-4 py-3 text-center text-lg font-mono tracking-widest text-white focus:outline-none">
      </div>

      <button type="submit"
              class="w-full bg-red-600 hover:bg-red-500 text-white font-bold text-sm py-3 rounded-xl transition cursor-pointer">
        Confirmar e entrar
      </button>
    </form>

    <div class="text-center">
      <a href="{{ route('login') }}" class="text-xs text-gray-400 hover:text-white transition">
        &larr; Voltar para o login
      </a>
    </div>
  </div>

</body>
</html>