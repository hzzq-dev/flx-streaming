<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order', 'is_active', 'requires_pin', 'gam_vast_ad_unit', 'ad_watch_sidebar_code'];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_pin' => 'boolean',
    ];

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class)
            ->where('is_published', true)
            ->orderBy('sort_order');
    }
}