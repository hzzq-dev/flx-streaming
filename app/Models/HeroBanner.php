<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class HeroBanner extends Model
{
    protected $fillable = [
        'title',
        'headline',
        'subtitle',
        'text_scale',
        'highlight_label',
        'cta_label',
        'cta_url',
        'footnote_top',
        'footnote_bottom',
        'background_image',
        'bg_color_from',
        'bg_color_to',
        'video_ids',
        'radio_ids',
        'jornal_count',
        'is_active',
        'sort_order',
        'display_seconds',
        'starts_at',
        'ends_at',
        'hero_shadow',
    ];

    protected $casts = [
        'video_ids' => 'array',
        'radio_ids' => 'array',
        'jornal_count' => 'integer',
        'text_scale' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'display_seconds' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function getBackgroundSrcAttribute(): ?string
    {
        if (! $this->background_image) {
            return null;
        }

        if (str_starts_with($this->background_image, 'http') || str_starts_with($this->background_image, '/')) {
            return $this->background_image;
        }

        return '/storage/' . ltrim($this->background_image, '/');
    }

    public function resolveVideos(?User $user): Collection
    {
        $ids = collect($this->video_ids ?? [])->map(fn ($id) => (int) $id)->filter()->take(3);

        if ($ids->isEmpty()) {
            return collect();
        }

        $videos = Video::whereIn('id', $ids)
            ->where('is_published', true)
            ->visibleForUser($user)
            ->with('category')
            ->get()
            ->keyBy('id');

        return $ids->map(fn ($id) => $videos->get($id))->filter()->values();
    }

    public function resolveRadios(): Collection
    {
        $ids = collect($this->radio_ids ?? [])->map(fn ($id) => (int) $id)->filter()->take(3);

        if ($ids->isEmpty()) {
            return collect();
        }

        $radios = RadioStation::whereIn('id', $ids)
            ->where('is_published', true)
            ->get()
            ->keyBy('id');

        return $ids->map(fn ($id) => $radios->get($id))->filter()->values();
    }

    public function resolveJornalEditions(): Collection
    {
        $count = min(3, max(0, (int) ($this->jornal_count ?? 0)));

        if ($count < 1) {
            return collect();
        }

        return NewspaperEdition::published()
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->take($count)
            ->get();
    }

    public function scopeVisibleNow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function scheduleStatus(): string
    {
        if (! $this->is_active) {
            return 'Inativo';
        }

        $now = now();

        if ($this->starts_at && $this->starts_at->isAfter($now)) {
            return 'Agendado';
        }

        if ($this->ends_at && $this->ends_at->isBefore($now)) {
            return 'Expirado';
        }

        return 'No ar';
    }
}
