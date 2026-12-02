<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CallSession extends Model
{
    protected $table = 'call_sessions';

    protected $fillable = [
        'call_uuid',
        'conversation_id',
        'caller_id',
        'callee_id',
        'call_type',
        'status',
        'recording_policy',
        'recording_state',
        'recording_initiator_id',
        'caller_consent_status',
        'callee_consent_status',
        'caller_consented_at',
        'callee_consented_at',
        'started_at',
        'answered_at',
        'ended_at',
        'duration_seconds',
        'end_reason',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'conversation_id' => 'integer',
            'caller_id' => 'integer',
            'callee_id' => 'integer',
            'recording_initiator_id' => 'integer',
            'duration_seconds' => 'integer',
            'caller_consented_at' => 'datetime',
            'callee_consented_at' => 'datetime',
            'started_at' => 'datetime',
            'answered_at' => 'datetime',
            'ended_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caller_id');
    }

    public function callee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'callee_id');
    }

    public function signals(): HasMany
    {
        return $this->hasMany(CallSignal::class, 'call_session_id');
    }

    public function recordings(): HasMany
    {
        return $this->hasMany(CallRecording::class, 'call_session_id');
    }

    public function isParticipant(int $userId): bool
    {
        return $this->caller_id === $userId || $this->callee_id === $userId;
    }

    public function otherParticipantId(int $userId): int
    {
        return $this->caller_id === $userId ? (int) $this->callee_id : (int) $this->caller_id;
    }

    public function hasMutualRecordingConsent(): bool
    {
        return $this->caller_consent_status === 'consented'
            && $this->callee_consent_status === 'consented';
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['ended', 'declined', 'missed', 'cancelled', 'busy', 'failed'], true);
    }
}
