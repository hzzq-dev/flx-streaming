<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadioSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'radio_station_id',
        'program_name',
        'host_name',
        'day_of_week',
        'start_time',
        'end_time',
        'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_active' => 'boolean',
    ];

    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
    }

    public function isOnAirAt(int $dayOfWeek, string $currentHm): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->day_of_week !== null && (int) $this->day_of_week !== $dayOfWeek) {
            return false;
        }

        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        if ($start === '' || $end === '') {
            return false;
        }

        // Intervalo normal no mesmo dia (ex.: 08:00 até 12:00)
        if ($start <= $end) {
            return $currentHm >= $start && $currentHm < $end;
        }

        // Intervalo que vira a meia-noite (ex.: 22:00 até 02:00)
        return $currentHm >= $start || $currentHm < $end;
    }

    public function progressPercent(?\Carbon\CarbonInterface $now = null): int
    {
        $tz = config('app.timezone') ?: 'America/Sao_Paulo';
        $now = $now ? $now->copy()->setTimezone($tz) : now($tz);

        $startMinutes = self::timeToMinutes((string) $this->start_time);
        $endMinutes = self::timeToMinutes((string) $this->end_time);

        if ($startMinutes === null || $endMinutes === null) {
            return 0;
        }

        $nowMinutes = ($now->hour * 60) + $now->minute + ($now->second / 60);

        if ($startMinutes <= $endMinutes) {
            $duration = $endMinutes - $startMinutes;
            if ($duration <= 0) {
                return 0;
            }
            $elapsed = $nowMinutes - $startMinutes;
        } else {
            $duration = (1440 - $startMinutes) + $endMinutes;
            if ($duration <= 0) {
                return 0;
            }
            $elapsed = $nowMinutes >= $startMinutes
                ? ($nowMinutes - $startMinutes)
                : ((1440 - $startMinutes) + $nowMinutes);
        }

        return (int) max(0, min(100, round(($elapsed / $duration) * 100)));
    }

    private static function timeToMinutes(string $time): ?int
    {
        $hm = substr(trim($time), 0, 5);
        if (! preg_match('/^(\d{1,2}):(\d{2})$/', $hm, $m)) {
            return null;
        }

        $h = (int) $m[1];
        $min = (int) $m[2];

        if ($h === 24 && $min === 0) {
            return 1440;
        }

        if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
            return null;
        }

        return ($h * 60) + $min;
    }
}
