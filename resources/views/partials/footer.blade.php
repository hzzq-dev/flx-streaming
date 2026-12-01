<footer class="mt-16 border-t border-white/10 bg-[#0d0d10] text-gray-400">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-24 sm:pb-20">
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
      <div class="space-y-2">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-white font-black tracking-wider text-lg">
          @if(View::exists('partials.brand-logo'))
            @include('partials.brand-logo')
          @else
            <span class="text-red-500">FLUXO</span>
          @endif
        </a>
        <p class="text-xs sm:text-sm text-gray-500 max-w-md">
          Vídeos, programação ao vivo, emissoras de rádio e podcasts em um só lugar.
        </p>
      </div>

      <nav aria-label="Links do rodapé" class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
        <a href="{{ url('/') }}" class="hover:text-white transition">Início</a>
        <a href="{{ url('/radios') }}" class="hover:text-white transition">Rádios</a>
        <a href="{{ url('/buscar') }}" class="hover:text-white transition">Buscar</a>
        @auth
          <a href="{{ url('/minha-lista') }}" class="hover:text-white transition">Minha Lista</a>
          <a href="{{ url('/minha-conta') }}" class="hover:text-white transition">Minha Conta</a>
        @endauth
      </nav>
    </div>

    <div class="mt-8 pt-6 border-t border-white/5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs text-gray-500">
      <p>&copy; {{ date('Y') }} Fluxo Streaming. Todos os direitos reservados.</p>
      <p>flx.xyz.br</p>
    </div>
  </div>
</footer>
