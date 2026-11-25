<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoProgress extends Model
{
    protected $table = 'video_progresses';

    protected $fillable = [
        'user_id',
        'video_id',
        'current_time',
        'duration',
        'completed',
        'last_watched_at',
    ];

    protected $casts = [
        'current_time' => 'integer',
        'duration' => 'integer',
        'completed' => 'boolean',
        'last_watched_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function getPercentAttribute(): int
    {
        if ($this->duration <= 0) {
            return 0;
        }

        return (int) min(100, max(2, round(($this->current_time / $this->duration) * 100)));
    }

    public function getRemainingLabelAttribute(): string
    {
        $remaining = max(0, $this->duration - $this->current_time);

        if ($remaining < 60) {
            return 'Falta menos de 1 min';
        }

        $minutes = (int) ceil($remaining / 60);

        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $mins = $minutes % 60;

            return $mins > 0 ? "Faltam {$hours}h {$mins}min" : "Faltam {$hours}h";
        }

        return "Faltam {$minutes} min";
    }
}