<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PlaylistTrack extends Model
{
    protected $fillable = [
        'playlist_id',
        'title',
        'artist',
        'cover_path',
        'audio_file',
        'audio_url',
        'duration',
        'is_ai_generated',
        'ai_tool',
        'ecad_notes',
        'is_published',
        'sort_order',
        'plays_count',
    ];

    protected $casts = [
        'is_ai_generated' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
        'plays_count' => 'integer',
    ];

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function getAudioSrcAttribute(): ?string
    {
        if ($this->audio_file) {
            return str_starts_with($this->audio_file, 'http')
                ? $this->audio_file
                : Storage::disk('public')->url($this->audio_file);
        }

        return $this->audio_url ?: null;
    }

    public function getCoverSrcAttribute(): ?string
    {
        if ($this->cover_path) {
            return str_starts_with($this->cover_path, 'http')
                ? $this->cover_path
                : Storage::disk('public')->url($this->cover_path);
        }

        return $this->playlist?->cover_src;
    }
}