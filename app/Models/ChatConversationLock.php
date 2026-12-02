<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatConversationLock extends Model
{
    protected $table = 'chat_conversation_locks';

    protected $fillable = [
        'user_id',
        'conversation_id',
        'pin_hash',
        'failed_attempts',
        'locked_until',
        'last_unlocked_at',
    ];

    protected $hidden = [
        'pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'conversation_id' => 'integer',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_unlocked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
