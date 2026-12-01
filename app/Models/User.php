<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use \App\Traits\LogsActivity;
use Illuminate\Support\Facades\Crypt;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'avatar',
        'first_name',
        'last_name',
        'birth_date',
        'email',
        'password',
        'is_admin',
        'phone',
        'cpf',
        'country',
        'state',
        'city',
        'address',
        'gender',
        'sexual_orientation',
        'is_vip',
        'vip_until',
       'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'is_admin' => 'boolean',
            'is_vip' => 'boolean',
            'vip_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin && filled($this->two_factor_confirmed_at);
    }

    public function isMinor(): bool
    {
        if ($this->is_admin || ! $this->birth_date) {
            return false;
        }

        return $this->birth_date->age < 18;
    }
    
    public function videoLists()
{
    return $this->belongsToMany(\App\Models\Video::class, 'user_video_lists')
        ->withPivot('type')
        ->withTimestamps();
}

public function favoriteVideos()
{
    return $this->videoLists()
        ->wherePivot('type', 'favorite')
        ->orderByPivot('created_at', 'desc');
}

public function watchLaterVideos()
{
    return $this->videoLists()
        ->wherePivot('type', 'watch_later')
        ->orderByPivot('created_at', 'desc');
}

public function hiddenVideos()
{
    return $this->videoLists()
        ->wherePivot('type', 'hidden')
        ->orderByPivot('created_at', 'desc');
}
public function isVipActive(): bool
    {
        if (! $this->is_vip) {
            return false;
        }

        return is_null($this->vip_until) || $this->vip_until->isFuture();
    }
    
    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function getDecryptedTwoFactorSecret(): ?string
    {
        if (! filled($this->two_factor_secret)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->two_factor_secret);
        } catch (\Throwable) {
            return null;
        }
    }

    public function getDecryptedRecoveryCodes(): array
    {
        if (! filled($this->two_factor_recovery_codes)) {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($this->two_factor_recovery_codes), true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public const PRESET_AVATARS = [
        'fluxo-red'   => ['label' => 'Fluxo Play', 'file' => 'fluxo-red.svg'],
        'radio-waves' => ['label' => 'Rádio',      'file' => 'radio-waves.svg'],
        'headphones'  => ['label' => 'Fones',      'file' => 'headphones.svg'],
        'cinema'      => ['label' => 'Cinema',     'file' => 'cinema.svg'],
        'vinyl'       => ['label' => 'Vinil',      'file' => 'vinyl.svg'],
        'star-gold'   => ['label' => 'Estrela',    'file' => 'star-gold.svg'],
        'podcast-mic' => ['label' => 'Podcast',    'file' => 'podcast-mic.svg'],
        'night-moon'  => ['label' => 'Noturno',    'file' => 'night-moon.svg'],
    ];

    public function avatarUrl(): ?string
    {
        if (! filled($this->avatar)) {
            return null;
        }

        if (str_starts_with($this->avatar, 'preset:')) {
            $key = substr($this->avatar, 7);
            if (isset(self::PRESET_AVATARS[$key])) {
                return asset('images/avatars/' . self::PRESET_AVATARS[$key]['file']);
            }
            return null;
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar)) {
            return asset('storage/' . $this->avatar);
        }

        return null;
    }
}
