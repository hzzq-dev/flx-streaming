<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationCampaign extends Model
{
    protected $fillable = [
        'title',
        'body',
        'url',
        'send_local',
        'send_onesignal',
        'send_email',
        'audience',
        'local_count',
        'email_count',
        'onesignal_status',
        'created_by',
    ];

    protected $casts = [
        'send_local' => 'boolean',
        'send_onesignal' => 'boolean',
        'send_email' => 'boolean',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
