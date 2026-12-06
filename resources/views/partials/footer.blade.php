@php
  $footer = \App\Models\SiteSetting::current()->footer();
  $links = is_array($footer['links'] ?? null) ? $footer['links'] : [];
  $socials = array_filter([
      'instagram' => $footer['social_instagram'] ?? null,
      'youtube'   => $footer['social_youtube'] ?? null,
      'x'         => $footer['social_x'] ?? null,
      'facebook'  => $footer['social_facebook'] ?? null,
      'tiktok'    => $footer['social_tiktok'] ?? null,
      'whatsapp'  => $footer['social_whatsapp'] ?? null,
  ]);
@endphp

@if(!empty($footer['enabled']))
<footer class="border-t border-white/10 bg-[#0d0d10] text-gray-400" style="margin-top: 1.5rem;">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-10 sm:pb-8">
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
      <div class="space-y-3">
        <div class="inline-flex items-center gap-2">
          @if(View::exists('partials.brand-logo'))
            @include('partials.brand-logo')
          @else
            <a href="{{ url('/') }}" class="text-red-500 font-black tracking-wider text-lg no-underline">FLUXO</a>
          @endif
        </div>

        @if(filled($footer['description'] ?? null))
          <p class="text-xs sm:text-sm text-gray-500 max-w-md">
            {{ $footer['description'] }}
          </p>
        @endif

        @if(!empty($socials))
          <div class="flex items-center gap-3 pt-1">
            @if(!empty($socials['instagram']))
              <a href="{{ $socials['instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"
                 class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/15 text-gray-300 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2Zm0 1.8A3.95 3.95 0 0 0 3.8 7.75v8.5a3.95 3.95 0 0 0 3.95 3.95h8.5a3.95 3.95 0 0 0 3.95-3.95v-8.5a3.95 3.95 0 0 0-3.95-3.95h-8.5Zm9.65 1.55a1.15 1.15 0 1 1 0 2.3 1.15 1.15 0 0 1 0-2.3ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 1.8A3.2 3.2 0 1 0 12 15.2 3.2 3.2 0 0 0 12 8.8Z"/></svg>
              </a>
            @endif
            @if(!empty($socials['youtube']))
              <a href="{{ $socials['youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube"
                 class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/15 text-gray-300 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>
              </a>
            @endif
            @if(!empty($socials['x']))
              <a href="{{ $socials['x'] }}" target="_blank" rel="noopener noreferrer" aria-label="X"
                 class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/15 text-gray-300 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231 5.45-6.231Zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77Z"/></svg>
              </a>
            @endif
            @if(!empty($socials['facebook']))
              <a href="{{ $socials['facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
                 class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/15 text-gray-300 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.9.3-1.5 1.6-1.5h1.6V4.9c-.3 0-1.2-.1-2.4-.1-2.4 0-4 1.4-4 4.1V11H7.7v3h2.6v8h3.2Z"/></svg>
              </a>
            @endif
            @if(!empty($socials['tiktok']))
              <a href="{{ $socials['tiktok'] }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok"
                 class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/15 text-gray-300 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .59.04.88.13V9.4a6.33 6.33 0 0 0-.88-.07A6.34 6.34 0 1 0 15.82 15.7V8.73a8.16 8.16 0 0 0 4.77 1.52v-3.4c-.34 0-.67-.06-1-.16Z"/></svg>
              </a>
            @endif
            @if(!empty($socials['whatsapp']))
              <a href="{{ $socials['whatsapp'] }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"
                 class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/15 text-gray-300 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12.04 2a9.9 9.9 0 0 0-8.58 14.85L2 22l5.3-1.39A9.9 9.9 0 1 0 12.04 2Zm5.76 14.02c-.24.68-1.4 1.3-1.94 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.37-.14-.2-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.83 2.02.9 2.17.07.14.12.31.02.5-.1.2-.15.31-.29.48-.15.17-.31.38-.44.51-.15.14-.3.3-.13.6.17.29.76 1.26 1.64 2.04 1.13 1 2.08 1.31 2.38 1.46.29.15.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.14.27.1 1.7.8 1.99.95.29.14.49.22.56.34.07.12.07.7-.17 1.38Z"/></svg>
              </a>
            @endif
          </div>
        @endif
      </div>

      @if(!empty($links))
        <nav aria-label="Links do rodapé" class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
          @foreach($links as $item)
            @if(filled($item['label'] ?? null) && filled($item['url'] ?? null))
              <a href="{{ $item['url'] }}"
                 @if(!empty($item['new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                 class="text-gray-300 hover:text-white no-underline transition">
                {{ $item['label'] }}
              </a>
            @endif
          @endforeach
        </nav>
      @endif
    </div>

    <div class="mt-8 pt-6 border-t border-white/5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs text-gray-500">
      <p>&copy; {{ date('Y') }} {{ $footer['copyright'] ?? 'Fluxo Streaming. Todos os direitos reservados.' }}</p>
      @if(filled($footer['right_text'] ?? null))
        <p>{{ $footer['right_text'] }}</p>
      @endif
    </div>
  </div>
</footer>
@endif
