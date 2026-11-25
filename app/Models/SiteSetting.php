<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'ga_measurement_id',
        'ads_enabled',
        'gam_vast_ad_unit',
        'gam_audio_vast_url',
        'ads_head_code',
        'ad_watch_sidebar_code',
        'ad_home_banner_code',
        'ad_audio_bar_code',
        'custom_head_scripts',
        'looker_enabled',
        'looker_api_token',
        'theme_settings',
    ];

    protected $casts = [
        'ads_enabled' => 'boolean',
        'looker_enabled' => 'boolean',
        'theme_settings' => 'array',
    ];

    protected static ?self $instance = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$instance = null);
        static::deleted(fn () => static::$instance = null);
    }

    public static function current(): self
    {
        if (static::$instance instanceof self) {
            return static::$instance;
        }

        return static::$instance = static::firstOrCreate(
            ['id' => 1],
            [
                'ads_enabled' => true,
                'gam_vast_ad_unit' => '/269222276/fluxo',
            ]
        );
    }

    public static function defaultTheme(): array
    {
        return [
            'enabled' => false,
            'bg_color' => '#0a0a0c',
            'text_color' => '#ffffff',
            'accent_color' => '#e11d48',
            'nav_bg_color' => '#0a0a0c',
            'nav_opacity' => 92,
            'nav_text_color' => '#d1d5db',
            'nav_style' => 'pill',
            'rail_bg_color' => '#141821',
            'rail_opacity' => 0,
            'card_radius' => '12',
            'glass_color' => '#141821',
            'glass_opacity' => 85,
            'glass_blur' => 12,
            'radio_btn_bg_color' => '#e11d48',
            'radio_btn_text_color' => '#ffffff',
            'radio_btn_icon' => '▶',
        ];
    }

    public function theme(): array
    {
        return array_merge(static::defaultTheme(), is_array($this->theme_settings) ? $this->theme_settings : []);
    }
}
