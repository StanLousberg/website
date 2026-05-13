<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminEmailNotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'event_key',
        'frequency',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
