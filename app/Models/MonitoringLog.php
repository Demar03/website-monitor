<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'status',
        'response_time',
        'http_status_code',
        'error_message',
        'notification_sent',
        'checked_at',
    ];

    protected $casts = [
        'notification_sent' => 'boolean',
        'checked_at' => 'datetime',
        'response_time' => 'integer',
        'http_status_code' => 'integer',
    ];

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function scopeDown($query)
    {
        return $query->where('status', 'down');
    }

    public function scopeUp($query)
    {
        return $query->where('status', 'up');
    }

    public function scopeNotificationNotSent($query)
    {
        return $query->where('notification_sent', false);
    }
}
