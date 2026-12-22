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
        'ad_radio_banner_code',
        'ad_radio_middle_banner_code',
        'ad_audio_bar_code',
        'custom_head_scripts',
        'looker_enabled',
        'looker_api_token',
        'theme_settings',
        'footer_settings',
        'privacy_policy_html',
        'mail_enabled',
        'mail_host',
        'mail_port',
        'mail_encryption',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
        'onesignal_enabled',
        'onesignal_app_id',
        'onesignal_rest_api_key',
    ];

    protected $casts = [
        'ads_enabled' => 'boolean',
        'looker_enabled' => 'boolean',
        'theme_settings' => 'array',
        'footer_settings' => 'array',
        'mail_enabled' => 'boolean',
        'mail_port' => 'integer',
        'mail_password' => 'encrypted',
        'onesignal_enabled' => 'boolean',
        'onesignal_rest_api_key' => 'encrypted',
    ];

    protected static ?self $instance = null;

    public const CACHE_KEY = 'site_setting:current:v1';

    protected static function booted(): void
    {
        $flush = static function (): void {
            static::$instance = null;
            try {
                \Illuminate\Support\Facades\Cache::forget(static::CACHE_KEY);
            } catch (\Throwable) {
                // Ignore cache errors during boot/console edge cases
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public static function current(): self
    {
        if (static::$instance instanceof self) {
            return static::$instance;
        }

        try {
            $cached = \Illuminate\Support\Facades\Cache::remember(
                static::CACHE_KEY,
                now()->addMinutes(10),
                static fn () => static::firstOrCreate(
                    ['id' => 1],
                    [
                        'ads_enabled' => true,
                        'gam_vast_ad_unit' => '/269222276/fluxo',
                    ]
                )
            );

            if ($cached instanceof self) {
                return static::$instance = $cached;
            }
        } catch (\Throwable) {
            // Fallback direto ao banco se o cache ainda não estiver disponível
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
            'jornal_title_color' => '#0074e8',
            'enabled' => false,
            'preset' => 'custom',
            'bg_color' => '#0a0a0c',
            'surface_color' => '#141821',
            'text_color' => '#ffffff',
            'muted_text_color' => '#9ca3af',
            'accent_color' => '#e50914',
            'border_color' => '#ffffff',
            'border_opacity' => 12,
            'nav_bg_color' => '#0a0a0c',
            'nav_opacity' => 90,
            'nav_text_color' => '#e5e7eb',
            'nav_style' => 'pill',
            'card_radius' => 12,
            'card_hover_scale' => 'subtle',
            'card_shadow' => 'soft',
            'hero_shadow' => 'strong',
            'font_family' => 'system',
            'rail_bg_color' => '#141821',
            'rail_opacity' => 0,
            'glass_color' => '#141821',
            'glass_opacity' => 80,
            'glass_blur' => 12,
            'radio_btn_bg_color' => '#e11d48',
            'radio_btn_text_color' => '#ffffff',
            'radio_btn_icon' => '▶',
            'brand_text' => 'FLUXO',
            'brand_logo' => null,
            'brand_logo_height' => 32,
            'player_show_share' => true,
            'player_show_embed' => true,
            'player_show_ends_at' => true,
            'player_show_miniplayer' => true,
            'radio_progress_enabled' => true,
            'radio_progress_use_station_color' => false,
            'radio_progress_color' => '#f59e0b',
            'radio_progress_height' => '4',
            'rewind_card_enabled' => true,
            'rewind_card_badge' => 'RETROSPECTIVA FLUXO',
            'rewind_card_title' => 'Meu Rewind',
            'rewind_card_subtitle' => 'O que eu assisti e ouvi na plataforma',
            'rewind_card_cta' => 'Descubra o seu em flx.xyz.br',
            'rewind_card_footer' => 'flx.xyz.br',
            'rewind_card_logo' => null,
            'rewind_card_bg_type' => 'gradient',
            'rewind_card_bg_start' => '#0f1018',
            'rewind_card_bg_end' => '#2b091c',
            'rewind_card_bg_image' => null,
            'rewind_card_overlay_opacity' => 55,
            'rewind_card_accent_color' => '#ec007b',
            'rewind_card_secondary_color' => '#f59e0b',
            'rewind_card_surface_color' => '#141821',
            'rewind_card_text_color' => '#ffffff',
            'rewind_card_show_user' => true,
            'rewind_card_show_member_since' => true,
            'rewind_card_show_watch_time' => true,
            'rewind_card_show_radio_time' => true,
            'rewind_card_show_polls' => true,
            'rewind_card_show_curadoria' => true,
            'rewind_card_show_top_video' => true,
            'rewind_card_show_top_radio' => true,
        ];
    }

    public function theme(): array
    {
        return array_merge(static::defaultTheme(), is_array($this->theme_settings) ? $this->theme_settings : []);
    }

    public function applyMailConfig(): void
    {
        if (! $this->mail_enabled || blank($this->mail_host)) {
            return;
        }

        $encryption = $this->mail_encryption ?: null;
        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            default => 'smtp',
        };

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $this->mail_host,
            'mail.mailers.smtp.port' => $this->mail_port ?: 587,
            'mail.mailers.smtp.encryption' => $encryption,
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.username' => $this->mail_username,
            'mail.mailers.smtp.password' => $this->mail_password,
            'mail.from.address' => $this->mail_from_address ?: config('mail.from.address'),
            'mail.from.name' => $this->mail_from_name ?: config('mail.from.name'),
        ]);
    }

    public static function defaultFooter(): array
    {
        return [
            'enabled' => true,
            'description' => 'Vídeos, programação ao vivo, emissoras de rádio e podcasts em um só lugar.',
            'copyright' => 'Fluxo Streaming. Todos os direitos reservados.',
            'right_text' => 'flx.xyz.br',
            'links' => [
                ['label' => 'Início', 'url' => '/', 'new_tab' => false],
                ['label' => 'Rádios', 'url' => '/radios', 'new_tab' => false],
                ['label' => 'Buscar', 'url' => '/buscar', 'new_tab' => false],
                ['label' => 'Política de Privacidade', 'url' => '/privacidade', 'new_tab' => false],
            ],
            'social_instagram' => null,
            'social_youtube' => null,
            'social_x' => null,
            'social_facebook' => null,
            'social_tiktok' => null,
            'social_whatsapp' => null,
        ];
    }

    public function footer(): array
    {
        $saved = is_array($this->footer_settings) ? $this->footer_settings : [];
        return array_merge(static::defaultFooter(), $saved);
    }
}
