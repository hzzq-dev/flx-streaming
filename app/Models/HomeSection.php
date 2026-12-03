<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeSection extends Model
{
    use HasFactory;

    public const TYPES = [
        'promo_carousel' => 'Carrossel Principal (Promo + Destaques)',
        'live_rail' => 'Trilho: Ao Vivo Agora',
        'live_radios' => 'Trilho: Rádios ao Vivo',
        'jornal_rail' => 'Trilho: Jornal O Sul (Edições)',
        'continue_watching' => 'Trilho: Continuar Assistindo',
        'spotlight_rail' => 'Trilho: Originais e Exclusivos',
        'polls' => 'Bloco: Enquetes da Comunidade',
        'category_rail' => 'Trilho: Categoria Específica',
        'categories' => 'Trilhos: Todas as Categorias',
        'ad_slot' => 'Publicidade: Slot Customizado (GAM / AdSense / Banner)',
    ];

    protected $fillable = [
        'name',
        'icon',
        'type',
        'category_id',
        'poll_id',
        'poll_position',
        'ad_code',
        'is_active',
        'sort_order',
    ];

        protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'poll_id' => 'integer',
            'poll_position' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function scopeOrderedActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public static function seedDefaultsIfEmpty(): void
    {
        if (static::query()->exists()) {
            return;
        }

        $defaults = [
            ['name' => 'Carrossel Principal', 'type' => 'promo_carousel', 'ad_code' => null, 'is_active' => true, 'sort_order' => 1],
            ['name' => 'Banner Home 970x250', 'type' => 'ad_slot', 'ad_code' => null, 'is_active' => true, 'sort_order' => 2],
            ['name' => 'Ao Vivo Agora', 'type' => 'live_rail', 'ad_code' => null, 'is_active' => true, 'sort_order' => 3],
            ['name' => 'Rádios ao Vivo', 'type' => 'live_radios', 'ad_code' => null, 'is_active' => true, 'sort_order' => 4],
            ['name' => 'Continuar Assistindo', 'type' => 'continue_watching', 'ad_code' => null, 'is_active' => true, 'sort_order' => 5],
            ['name' => 'Originais e Exclusivos', 'type' => 'spotlight_rail', 'ad_code' => null, 'is_active' => true, 'sort_order' => 6],
            ['name' => 'Enquetes', 'type' => 'polls', 'ad_code' => null, 'is_active' => true, 'sort_order' => 7],
            ['name' => 'Categorias', 'type' => 'categories', 'ad_code' => null, 'is_active' => true, 'sort_order' => 8],
        ];

        foreach ($defaults as $row) {
            static::create($row);
        }
    }
}
