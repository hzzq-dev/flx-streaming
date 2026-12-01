<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nova Senha — Fluxo</title>
  @if (file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css'])
  @else
    @php
      report(new \RuntimeException('Vite manifest not found at public/build/manifest.json'));
    @endphp
  @endif
</head>
<body class="bg-[#0a0a0c] text-white min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-[#141821] border border-white/10 rounded-2xl p-6 sm:p-8 shadow-2xl">
    <div class="text-center mb-6">
      <a href="{{ route('home') }}" class="text-3xl font-black tracking-wider text-red-600">FLUXO</a>
      <h1 class="text-lg font-bold mt-3">Definir nova senha</h1>
    </div>

    @if($errors->any())
      <div class="mb-4 text-xs bg-red-500/15 border border-red-500/30 text-red-300 rounded-lg p-3">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">

      <div>
        <label class="block text-xs font-semibold text-gray-300 mb-1">E-mail</label>
        <input type="email" name="email" autocomplete="email" value="{{ old('email', $email) }}" required
               class="w-full bg-[#0a0a0c] border border-white/15 rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-red-500">
      </div>

      <div>
        <label class="block text-xs font-semibold text-gray-300 mb-1">Nova senha (mínimo 8 caracteres)</label>
        <input type="password" name="password" autocomplete="new-password" required minlength="10"
               class="w-full bg-[#0a0a0c] border border-white/15 rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-red-500">
      </div>

      <div>
        <label class="block text-xs font-semibold text-gray-300 mb-1">Confirmar nova senha</label>
        <input type="password" name="password_confirmation" autocomplete="new-password" required minlength="10"
               class="w-full bg-[#0a0a0c] border border-white/15 rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-red-500">
      </div>

      <button type="submit"
              class="w-full bg-red-600 hover:bg-red-500 text-white font-bold text-sm py-2.5 rounded-lg transition cursor-pointer">
        Salvar nova senha
      </button>
    </form>
  </div>
</body>
</html>
