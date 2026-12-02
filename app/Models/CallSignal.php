<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallSignal extends Model
{
    protected $table = 'call_signals';

    protected $fillable = [
        'call_session_id',
        'sender_id',
        'recipient_id',
        'signal_type',
        'payload_json',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'call_session_id' => 'integer',
            'sender_id' => 'integer',
            'recipient_id' => 'integer',
            'payload_json' => 'array',
            'delivered_at' => 'datetime',
        ];
    }

    public function callSession(): BelongsTo
    {
        return $this->belongsTo(CallSession::class, 'call_session_id');
    }
}
