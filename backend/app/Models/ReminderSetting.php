<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReminderSetting extends Model
{
    // Tabel hanya punya updated_at
    const CREATED_AT = null;

    protected $fillable = [
        'user_id',
        'days_before',
        'notify_push',
        'notify_email',
        'notify_at',
    ];

    protected function casts(): array
    {
        return [
            'days_before' => 'array',
            'notify_push' => 'boolean',
            'notify_email' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
