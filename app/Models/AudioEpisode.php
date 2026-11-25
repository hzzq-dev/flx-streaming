<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AudioEpisode extends Model
{
    use HasFactory;

    protected $fillable = [
        'radio_station_id',
        'title',
        'slug',
        'description',
        'cover_path',
        'audio_path',
        'duration',
        'is_published',
        'sort_order',
        'plays_count',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'sort_order' => 'integer',
        'plays_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (AudioEpisode $episode): void {
            if (blank($episode->slug) && filled($episode->title)) {
                $episode->slug = Str::slug($episode->title);
            }
        });
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
    }

    public function getCoverSrcAttribute(): ?string
    {
        if (blank($this->cover_path)) {
            return $this->station?->cover_src;
        }

        if (str_starts_with($this->cover_path, 'http://') || str_starts_with($this->cover_path, 'https://')) {
            return $this->cover_path;
        }

        return asset('storage/' . ltrim($this->cover_path, '/'));
    }

    public function getAudioSrcAttribute(): ?string
    {
        if (blank($this->audio_path)) {
            return null;
        }

        if (str_starts_with($this->audio_path, 'http://') || str_starts_with($this->audio_path, 'https://')) {
            return $this->audio_path;
        }

        return asset('storage/' . ltrim($this->audio_path, '/'));
    }
}