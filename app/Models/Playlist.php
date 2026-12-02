<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Playlist extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'cover_path',
        'accent_color',
        'hero_bg_type',
        'hero_bg_color_start',
        'hero_bg_color_end',
        'hero_bg_image',
        'is_published',
        'sort_order',
        'enable_preroll',
        'enable_midroll',
        'midroll_every_n_tracks',
        'vast_tag_url',
        'plays_count',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'enable_preroll' => 'boolean',
        'enable_midroll' => 'boolean',
        'midroll_every_n_tracks' => 'integer',
        'sort_order' => 'integer',
        'plays_count' => 'integer',
    ];

    public function tracks(): HasMany
    {
        return $this->hasMany(PlaylistTrack::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publishedTracks(): HasMany
    {
        return $this->hasMany(PlaylistTrack::class)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function getCoverSrcAttribute(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        return str_starts_with($this->cover_path, 'http')
            ? $this->cover_path
            : Storage::disk('public')->url($this->cover_path);
    }

    public function getHeroBgImageSrcAttribute(): ?string
    {
        if (! $this->hero_bg_image) {
            return null;
        }

        return str_starts_with($this->hero_bg_image, 'http')
            ? $this->hero_bg_image
            : Storage::disk('public')->url($this->hero_bg_image);
    }
}
