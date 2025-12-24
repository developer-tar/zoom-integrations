<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZoomMeeting extends Model
{
    protected $fillable = [
        'zoom_meeting_id',
        'topic',
        'description',
        'start_time',
        'duration',
        'timezone',
        'password',
        'join_url',
        'start_url',
        'host_email',
        'host_id',
        'settings',
        'status',
        'user_id',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'settings' => 'array',
        'duration' => 'integer',
    ];

    /**
     * Get the user that created the meeting.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
