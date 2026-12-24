<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use \App\Traits\LogsActivity;

class Video extends Model
{
    use LogsActivity;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'description',
        'video_url',
        'trailer_url',
        'poster_url',
        'backdrop_url',
        'logo_url',
        'duration',
        'ad_format',
        'is_featured',
        'hero_autoplay',
        'hero_preview_seconds',
        'hero_shadow',
        'is_published',
        'published_at',
        'sort_order',
        'age_rating',
        'is_kids',
        'is_spotlight',
        'is_live',
        'requires_pin',
        'subtitle_path',
        'series_id',
        'season_number',
        'episode_number',
        'midroll_times',
        'vmap_url',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'hero_autoplay' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'is_kids' => 'boolean',
        'is_spotlight' => 'boolean',
        'is_live' => 'boolean',
        'requires_pin' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getPosterSrcAttribute(): ?string
    {
        if ($this->poster_url) {
            return str_starts_with($this->poster_url, 'http')
                ? $this->poster_url
                : Storage::url($this->poster_url);
        }

        if ($this->youtube_id) {
            return "https://i.ytimg.com/vi/{$this->youtube_id}/hqdefault.jpg";
        }

        return null;
    }

    public function getBackdropSrcAttribute(): ?string
    {
        if ($this->backdrop_url) {
            return str_starts_with($this->backdrop_url, 'http')
                ? $this->backdrop_url
                : Storage::url($this->backdrop_url);
        }

        if ($this->youtube_id) {
            return "https://i.ytimg.com/vi/{$this->youtube_id}/hqdefault.jpg";
        }

        return null;
    }

    public function getLogoSrcAttribute(): ?string
    {
        if (! $this->logo_url) {
            return null;
        }

        return str_starts_with($this->logo_url, 'http')
            ? $this->logo_url
            : Storage::url($this->logo_url);
    }

    protected function extractYoutubeId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function getYoutubeIdAttribute(): ?string
    {
        return $this->extractYoutubeId($this->video_url);
    }

    public function getIsYoutubeAttribute(): bool
    {
        return $this->youtube_id !== null;
    }

    public function getPreviewVideoUrlAttribute(): ?string
    {
        if (filled($this->trailer_url) && ! $this->extractYoutubeId($this->trailer_url)) {
            return $this->trailer_url;
        }

        if (filled($this->video_url) && ! $this->is_youtube && ! $this->is_live) {
            return $this->video_url;
        }

        return null;
    }

    public function scopeAllowedForUser($query, ?User $user)
    {
        if ($user && $user->isMinor()) {
            $query->where(function ($q) {
                $q->where('age_rating', 'L')
                    ->orWhere('is_kids', true);
            });
        }

        return $query;
    }

    public function isAllowedForMinors(): bool
    {
        return $this->age_rating === 'L' || (bool) $this->is_kids;
    }

    public function scopeVisibleForUser($query, ?User $user)
    {
        $query->allowedForUser($user);

        if ($user) {
            $query->whereNotExists(function ($sub) use ($user) {
                $sub->select(DB::raw(1))
                    ->from('user_video_lists')
                    ->whereColumn('user_video_lists.video_id', 'videos.id')
                    ->where('user_video_lists.user_id', $user->id)
                    ->where('user_video_lists.type', 'hidden');
            });
        }

        return $query;
    }

    public function getSubtitleSrcAttribute(): ?string
    {
        if (blank($this->subtitle_path)) {
            return null;
        }

        if (str_starts_with($this->subtitle_path, 'http://') || str_starts_with($this->subtitle_path, 'https://')) {
            return $this->subtitle_path;
        }

        return asset('storage/' . ltrim($this->subtitle_path, '/'));
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function scopePublished($query)
    {
        $isPublishedCol = $query->qualifyColumn('is_published');
        $publishedAtCol = $query->qualifyColumn('published_at');

        return $query->where($isPublishedCol, true)
            ->where(function ($q) use ($publishedAtCol) {
                $q->whereNull($publishedAtCol)
                  ->orWhere($publishedAtCol, '<=', now());
            });
    }

    public function isAvailableNow(): bool
    {
        return (bool) $this->is_published
            && (is_null($this->published_at) || $this->published_at->lessThanOrEqualTo(now()));
    }
}
