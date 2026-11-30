<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RadioStation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'cover_path',
        'logo_path',
        'banner_path',
        'accent_color',
        'hosts',
        'stream_url',
        'live_format',
        'is_live_enabled',
        'is_published',
        'sort_order',
        'plays_count',
    ];

    protected $casts = [
        'is_live_enabled' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
        'plays_count' => 'integer',
        'hosts' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (RadioStation $station): void {
            if (blank($station->slug) && filled($station->name)) {
                $station->slug = Str::slug($station->name);
            }
        });
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(AudioEpisode::class)->orderBy('sort_order');
    }

    public function prerolls(): HasMany
    {
        return $this->hasMany(AudioPreroll::class)->orderByDesc('priority');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(RadioSchedule::class)->orderBy('start_time');
    }

    public function listeners(): HasMany
    {
        return $this->hasMany(RadioListener::class, 'radio_station_id');
    }

    public function currentProgram(): ?RadioSchedule
    {
        $now = now(config('app.timezone') ?: 'America/Sao_Paulo');
        $dayOfWeek = (int) $now->dayOfWeek;
        $currentHm = $now->format('H:i');

        $list = $this->relationLoaded('schedules')
            ? $this->schedules
            : $this->schedules()->where('is_active', true)->get();

        // Prioriza programação específica do dia da semana antes da diária (day_of_week null)
        $specificMatch = $list->first(
            fn (RadioSchedule $item): bool => $item->day_of_week !== null && $item->isOnAirAt($dayOfWeek, $currentHm)
        );

        if ($specificMatch) {
            return $specificMatch;
        }

        return $list->first(
            fn (RadioSchedule $item): bool => $item->day_of_week === null && $item->isOnAirAt($dayOfWeek, $currentHm)
        );
    }

    public function nextProgram(): ?RadioSchedule
    {
        $now = now(config('app.timezone') ?: 'America/Sao_Paulo');
        $todayDow = (int) $now->dayOfWeek;
        $nowMinutes = ($now->hour * 60) + $now->minute;

        $list = ($this->relationLoaded('schedules')
            ? $this->schedules
            : $this->schedules()->where('is_active', true)->get()
        )->filter(fn (RadioSchedule $item): bool => (bool) $item->is_active)->values();

        if ($list->isEmpty()) {
            return null;
        }

        $current = $this->currentProgram();
        $candidateTimes = [];

        foreach ([0, 1] as $dayOffset) {
            $dow = ($todayDow + $dayOffset) % 7;

            foreach ($list as $item) {
                if ($item->day_of_week !== null && (int) $item->day_of_week !== $dow) {
                    continue;
                }

                $startMin = self::scheduleTimeToMinutes((string) $item->start_time);
                if ($startMin === null || $startMin >= 1440) {
                    continue;
                }

                $absStart = ($dayOffset * 1440) + $startMin;
                if ($absStart > $nowMinutes && $absStart <= ($nowMinutes + 1440)) {
                    $candidateTimes[] = $absStart;
                }
            }
        }

        if ($current) {
            $curStart = self::scheduleTimeToMinutes((string) $current->start_time);
            $curEnd = self::scheduleTimeToMinutes((string) $current->end_time);

            if ($curStart !== null && $curEnd !== null) {
                $endAbs = $curEnd;
                if ($curStart > $curEnd && $nowMinutes >= $curStart) {
                    $endAbs = 1440 + $curEnd;
                }

                if ($endAbs > $nowMinutes && $endAbs <= ($nowMinutes + 1440)) {
                    $candidateTimes[] = $endAbs;
                }
            }
        }

        if ($candidateTimes === []) {
            return null;
        }

        $candidateTimes = array_values(array_unique($candidateTimes));
        sort($candidateTimes);

        foreach ($candidateTimes as $absMin) {
            $offset = intdiv($absMin, 1440);
            $minOfDay = $absMin % 1440;
            $checkDow = ($todayDow + $offset) % 7;
            $checkHm = sprintf('%02d:%02d', intdiv($minOfDay, 60), $minOfDay % 60);

            $winner = $list->first(
                fn (RadioSchedule $item): bool => $item->day_of_week !== null && $item->isOnAirAt($checkDow, $checkHm)
            ) ?? $list->first(
                fn (RadioSchedule $item): bool => $item->day_of_week === null && $item->isOnAirAt($checkDow, $checkHm)
            );

            if ($winner && (! $current || $winner->id !== $current->id)) {
                return $winner;
            }
        }

        return null;
    }

    private static function scheduleTimeToMinutes(string $time): ?int
    {
        $hm = substr(trim($time), 0, 5);
        if (! preg_match('/^(\d{1,2}):(\d{2})$/', $hm, $m)) {
            return null;
        }

        $h = (int) $m[1];
        $min = (int) $m[2];

        if ($h === 24 && $min === 0) {
            return 1440;
        }

        if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
            return null;
        }

        return ($h * 60) + $min;
    }

    public function getCoverSrcAttribute(): ?string
    {
        if (blank($this->cover_path)) {
            return null;
        }

        if (str_starts_with((string) $this->cover_path, 'http://') || str_starts_with((string) $this->cover_path, 'https://')) {
            return (string) $this->cover_path;
        }

        return asset('storage/' . ltrim((string) $this->cover_path, '/'));
    }

    public function getLogoSrcAttribute(): ?string
    {
        if (blank($this->logo_path)) {
            return null;
        }

        if (str_starts_with((string) $this->logo_path, 'http://') || str_starts_with((string) $this->logo_path, 'https://')) {
            return (string) $this->logo_path;
        }

        return asset('storage/' . ltrim((string) $this->logo_path, '/'));
    }

    public function getBannerSrcAttribute(): ?string
    {
        if (! $this->banner_path) {
            return null;
        }

        if (str_starts_with($this->banner_path, 'http') || str_starts_with($this->banner_path, '/')) {
            return $this->banner_path;
        }

        return '/storage/' . ltrim($this->banner_path, '/');
    }
}