<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CallRecording extends Model
{
    protected $table = 'call_recordings';

    protected $fillable = [
        'recording_uuid',
        'call_session_id',
        'conversation_id',
        'initiator_user_id',
        'participant_ids_json',
        'owner_user_ids_json',
        'media_type',
        'storage_disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'duration_seconds',
        'status',
        'consent_status',
        'consent_snapshot_json',
        'failure_reason',
        'finalized_at',
        'retain_until',
        'deleted_by_user_id',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'call_session_id' => 'integer',
            'conversation_id' => 'integer',
            'initiator_user_id' => 'integer',
            'participant_ids_json' => 'array',
            'owner_user_ids_json' => 'array',
            'file_size_bytes' => 'integer',
            'duration_seconds' => 'integer',
            'consent_snapshot_json' => 'array',
            'finalized_at' => 'datetime',
            'retain_until' => 'datetime',
            'deleted_by_user_id' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function callSession(): BelongsTo
    {
        return $this->belongsTo(CallSession::class, 'call_session_id');
    }

    public function uploadSessions(): HasMany
    {
        return $this->hasMany(CallRecordingUploadSession::class, 'recording_id');
    }

    public function isAccessibleBy(int $userId): bool
    {
        if ($this->status === 'deleted' || $this->deleted_at !== null) {
            return false;
        }

        $owners = array_map('intval', $this->owner_user_ids_json ?? []);
        return in_array($userId, $owners, true);
    }
}
