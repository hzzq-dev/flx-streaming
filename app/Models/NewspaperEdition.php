<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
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
                $base = $edition->edition_date
                    ? $edition->edition_date->format('Y-m-d')
                    : Str::slug($edition->title ?: now()->format('Y-m-d'));

                $slug = $base;
                $counter = 2;

                while (
                    self::query()
                        ->where('slug', $slug)
                        ->when($edition->exists, fn (Builder $q) => $q->where('id', '!=', $edition->id))
                        ->exists()
                ) {
                    $slug = $base . '-' . $counter;
                    $counter++;
                }

                $edition->slug = $slug;
            }
        });

        static::deleted(function (self $edition): void {
            $disk = Storage::disk('public');

            if ($edition->pages_dir && $disk->exists($edition->pages_dir)) {
                $disk->deleteDirectory($edition->pages_dir);
            }

            if ($edition->pdf_path && $disk->exists($edition->pdf_path)) {
                $disk->delete($edition->pdf_path);
            }
        });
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
        if (blank($this->cover_path)) {
            return null;
        }

        return asset('storage/' . ltrim($this->cover_path, '/'));
    }

    public function pdfUrl(): ?string
    {
        if (! $this->allow_download || blank($this->pdf_path)) {
            return null;
        }

        return asset('storage/' . ltrim($this->pdf_path, '/'));
    }

    /**
     * @return array<int, array{number: int, image: string, thumb: string}>
     */
    public function pageUrls(): array
    {
        if (blank($this->pages_dir) || $this->pages_count < 1) {
            return [];
        }

        $base = rtrim($this->pages_dir, '/');
        $version = $this->processed_at ? '?v=' . $this->processed_at->timestamp : '';
        $pages = [];

        for ($i = 1; $i <= $this->pages_count; $i++) {
            $num = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $pages[] = [
                'number' => $i,
                'image' => asset("storage/{$base}/pages/{$num}.webp") . $version,
                'thumb' => asset("storage/{$base}/thumbs/{$num}.webp") . $version,
            ];
        }

        return $pages;
    }
}
