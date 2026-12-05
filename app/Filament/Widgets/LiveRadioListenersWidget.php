<?php

namespace App\Filament\Widgets;

use App\Models\RadioListener;
use App\Models\RadioStation;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class LiveRadioListenersWidget extends Widget
{
    protected string $view = 'filament.widgets.live-radio-listeners-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 20;

    protected function getViewData(): array
    {
        $cutoff = now()->subSeconds(60);

        $totalActive = RadioListener::where('last_seen_at', '>=', $cutoff)
            ->distinct('listener_key')
            ->count('listener_key');

        $stations = RadioStation::query()
            ->where('is_published', true)
            ->withCount([
                'listeners as live_listeners_count' => fn (Builder $query) => $query->where('last_seen_at', '>=', $cutoff),
            ])
            ->orderByDesc('live_listeners_count')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return [
            'totalActive' => $totalActive,
            'stations' => $stations,
        ];
    }
}
