@php
    $brandTheme = ($settings ?? \App\Models\SiteSetting::current())->theme();
    $brandLogo = $brandTheme['brand_logo'] ?? null;
    $brandText = filled($brandTheme['brand_text'] ?? null) ? $brandTheme['brand_text'] : 'FLUXO';
    $brandHeight = max(20, min(80, (int) ($brandTheme['brand_logo_height'] ?? 32)));
    $sizeClass = ($size ?? 'lg') === 'sm' ? 'text-lg' : 'text-2xl';
@endphp
<a href="{{ route('home') }}" class="inline-flex items-center shrink-0 no-underline">
    @if(filled($brandLogo))
        <img src="{{ asset('storage/' . ltrim($brandLogo, '/')) }}"
             alt="{{ $brandText }}"
             style="height: {{ $brandHeight }}px;"
             class="w-auto object-contain">
    @else
        <span class="{{ $sizeClass }} font-black tracking-wider text-red-600">{{ $brandText }}</span>
    @endif
</a>
