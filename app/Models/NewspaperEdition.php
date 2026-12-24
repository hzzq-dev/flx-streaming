<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NewspaperEdition extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'edition_date',
        'pdf_path',
        'cover_path',
        'pages_dir',
        'pages_count',
        'total_pages',
        'processed_pages',
        'progress_percent',
        'progress_stage',
        'status',
        'processing_error',
        'allow_download',
        'views_count',
        'read_seconds',
        'processed_at',
    ];

    protected $casts = [
        'edition_date' => 'date',
        'allow_download' => 'boolean',
        'pages_count' => 'integer',
        'total_pages' => 'integer',
        'processed_pages' => 'integer',
        'progress_percent' => 'integer',
        'views_count' => 'integer',
        'read_seconds' => 'integer',
        'processed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $edition): void {
            if (blank($edition->slug)) {
                $edition->slug = self::generateSlugForDate(
                    $edition->edition_date,
                    $edition->exists ? $edition->id : null,
                    $edition->title
                );
            }
        });

        static::deleted(function (self $edition): void {
            foreach (['local', 'public'] as $diskName) {
                $disk = Storage::disk($diskName);

                if ($edition->pages_dir && $disk->exists($edition->pages_dir)) {
                    $disk->deleteDirectory($edition->pages_dir);
                }

                if ($edition->pdf_path && $disk->exists($edition->pdf_path)) {
                    $disk->delete($edition->pdf_path);
                }
            }
        });
    }

    public static function baseSlugForDate(mixed $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        try {
            $carbon = $date instanceof \DateTimeInterface
                ? Carbon::instance($date)
                : Carbon::parse((string) $date);
        } catch (\Throwable) {
            return null;
        }

        return 'js-' . $carbon->format('d-m-Y');
    }

    public static function generateSlugForDate(mixed $date, ?int $ignoreId = null, ?string $fallbackTitle = null): string
    {
        $base = self::baseSlugForDate($date)
            ?? Str::slug((string) ($fallbackTitle ?: 'js-' . now()->format('d-m-Y')));

        if ($base === '') {
            $base = 'js-' . now()->format('d-m-Y');
        }

        $slug = $base;
        $counter = 2;

        while (
            self::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where('pages_count', '>', 0);
    }

    public function displayTitle(): string
    {
        if (filled($this->title)) {
            return (string) $this->title;
        }

        return 'Jornal O Sul — ' . $this->formattedDate();
    }

    public function formattedDate(): string
    {
        return $this->edition_date ? $this->edition_date->format('d/m/Y') : '';
    }

    public function coverUrl(): ?string
    {
        if (blank($this->cover_path) || blank($this->slug)) {
            return null;
        }

        $version = $this->processed_at ? '?v=' . $this->processed_at->timestamp : '';

        return route('jornal.page', [
            'edition' => $this->slug,
            'type' => 'thumbs',
            'page' => '001',
        ]) . $version;
    }

    public function pdfUrl(): ?string
    {
        if (! $this->allow_download || blank($this->pdf_path) || blank($this->slug)) {
            return null;
        }

        return route('jornal.pdf', ['edition' => $this->slug]);
    }

    /**
     * @return array<int, array{number: int, image: string, thumb: string}>
     */
    public function pageUrls(): array
    {
        if (blank($this->pages_dir) || $this->pages_count < 1 || blank($this->slug)) {
            return [];
        }

        $version = $this->processed_at ? '?v=' . $this->processed_at->timestamp : '';
        $pages = [];

        for ($i = 1; $i <= $this->pages_count; $i++) {
            $num = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $pages[] = [
                'number' => $i,
                'image' => route('jornal.page', [
                    'edition' => $this->slug,
                    'type' => 'pages',
                    'page' => $num,
                ]) . $version,
                'thumb' => route('jornal.page', [
                    'edition' => $this->slug,
                    'type' => 'thumbs',
                    'page' => $num,
                ]) . $version,
            ];
        }

        return $pages;
    }
}
