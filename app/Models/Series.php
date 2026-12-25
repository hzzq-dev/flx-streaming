<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use \App\Traits\LogsActivity;

class Series extends Model
{
    use LogsActivity;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'poster_url',
        'backdrop_url',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class)
            ->orderBy('season_number')
            ->orderBy('episode_number')
            ->orderBy('sort_order');
    }
    
    public function getPosterSrcAttribute(): ?string
    {
        if (blank($this->poster_url)) {
            return null;
        }

        return str_starts_with($this->poster_url, 'http')
            ? $this->poster_url
            : asset('storage/' . ltrim($this->poster_url, '/'));
    }

    public function getBackdropSrcAttribute(): ?string
    {
        if (blank($this->backdrop_url)) {
            return null;
        }

        return str_starts_with($this->backdrop_url, 'http')
            ? $this->backdrop_url
            : asset('storage/' . ltrim($this->backdrop_url, '/'));
    }
}