<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AudioPreroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'audio_path',
        'click_url',
        'radio_station_id',
        'target_type',
        'cooldown_minutes',
        'is_skippable',
        'skip_after_seconds',
        'priority',
        'is_active',
        'impressions_count',
        'clicks_count',
    ];

    protected $casts = [
        'cooldown_minutes' => 'integer',
        'is_skippable' => 'boolean',
        'skip_after_seconds' => 'integer',
        'priority' => 'integer',
        'is_active' => 'boolean',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
    ];

    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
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