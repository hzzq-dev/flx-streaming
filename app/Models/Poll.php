<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poll extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id',
        'title',
        'description',
        'is_active',
        'show_results_before_vote',
        'starts_at',
        'ends_at',
        'card_bg_color',
        'card_border_color',
        'option_bg_color',
        'option_hover_bg_color',
        'option_text_color',
        'progress_bar_color',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_results_before_vote' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function scopeActiveNow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function scopeForHome(Builder $query): Builder
    {
        return $query->whereNull('video_id');
    }

    public function scopeForVideo(Builder $query, int $videoId): Builder
    {
        return $query->where('video_id', $videoId);
    }

    public function userVotedOptionId(?int $userId, ?string $visitorId): ?int
    {
        if ($userId) {
            $vote = $this->votes()->where('user_id', $userId)->first();
            if ($vote) {
                return (int) $vote->poll_option_id;
            }
        }

        if ($visitorId) {
            $vote = $this->votes()->where('visitor_id', $visitorId)->first();
            if ($vote) {
                return (int) $vote->poll_option_id;
            }
        }

        return null;
    }

    public function resultsPayload(?int $selectedOptionId = null): array
    {
        $options = $this->relationLoaded('options')
            ? $this->options
            : $this->options()->get();

        $totalVotes = (int) $options->sum('votes_count');

        return [
            'poll_id' => $this->id,
            'total_votes' => $totalVotes,
            'selected_option_id' => $selectedOptionId,
            'options' => $options->map(function (PollOption $opt) use ($totalVotes) {
                $count = (int) $opt->votes_count;
                $percent = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0;

                return [
                    'id' => $opt->id,
                    'label' => $opt->label,
                    'votes_count' => $count,
                    'percent' => $percent,
                ];
            })->values()->all(),
        ];
    }
}