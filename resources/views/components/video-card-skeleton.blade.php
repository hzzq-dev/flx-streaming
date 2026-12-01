@props([
    'count' => 6,
])

<div {{ $attributes->class('grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5') }} aria-hidden="true">
    @for ($i = 0; $i < (int) $count; $i++)
        <div class="rounded-2xl bg-[#141821] border border-white/10 overflow-hidden animate-pulse">
            <div class="relative aspect-video w-full bg-white/10"></div>

            <div class="p-4 space-y-3">
                <div class="h-4 w-11/12 rounded bg-white/10"></div>
                <div class="h-4 w-7/12 rounded bg-white/10"></div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <div class="h-3 w-24 rounded bg-white/5"></div>
                    <div class="h-3 w-14 rounded bg-white/5"></div>
                </div>
            </div>
        </div>
    @endfor
</div>
