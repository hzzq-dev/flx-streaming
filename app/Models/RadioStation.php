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