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
        'source_type',
        'audio_path',
        'youtube_url',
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

        static::saving(function (AudioEpisode $episode): void {
            if ($episode->source_type === 'youtube') {
                $episode->audio_path = null;
                $ytId = self::extractYoutubeId($episode->youtube_url);
                if ($ytId !== null) {
                    $episode->youtube_url = 'https://www.youtube.com/watch?v=' . $ytId;
                }
            } else {
                $episode->source_type = 'file';
                $episode->youtube_url = null;
            }
        });
    }

    public static function extractYoutubeId(?string $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $raw) === 1) {
            return $raw;
        }

        if (! str_contains($raw, '://') && str_contains($raw, '.')) {
            $raw = 'https://' . ltrim($raw, '/');
        }

        $parts = parse_url($raw);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        $host = preg_replace('/^(www|m)\./', '', $host) ?? $host;
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0] ?? '';
            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
        }

        if (in_array($host, ['youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
            if (! empty($parts['query'])) {
                parse_str((string) $parts['query'], $query);
                $v = isset($query['v']) ? trim((string) $query['v']) : '';
                if (preg_match('/^[A-Za-z0-9_-]{11}$/', $v) === 1) {
                    return $v;
                }
            }

            $segments = $path === '' ? [] : explode('/', $path);
            if (count($segments) >= 2 && in_array($segments[0], ['embed', 'shorts', 'live', 'v'], true)) {
                $id = $segments[1];
                return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
            }
        }

        return null;
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
    }

    public function getYoutubeIdAttribute(): ?string
    {
        if ($this->source_type !== 'youtube') {
            return null;
        }

        return self::extractYoutubeId($this->youtube_url);
    }

    public function getIsYoutubeAttribute(): bool
    {
        return $this->source_type === 'youtube' && filled($this->youtube_id);
    }

    public function getCoverSrcAttribute(): ?string
    {
        if (blank($this->cover_path)) {
            if ($this->is_youtube) {
                return 'https://i.ytimg.com/vi/' . $this->youtube_id . '/hqdefault.jpg';
            }

            return $this->station?->cover_src;
        }

        if (str_starts_with($this->cover_path, 'http://') || str_starts_with($this->cover_path, 'https://')) {
            return $this->cover_path;
        }

        return asset('storage/' . ltrim($this->cover_path, '/'));
    }

    public function getAudioSrcAttribute(): ?string
    {
        if ($this->source_type === 'youtube' || blank($this->audio_path)) {
            return null;
        }

        if (str_starts_with($this->audio_path, 'http://') || str_starts_with($this->audio_path, 'https://')) {
            return $this->audio_path;
        }

        return asset('storage/' . ltrim($this->audio_path, '/'));
    }
}
