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
}