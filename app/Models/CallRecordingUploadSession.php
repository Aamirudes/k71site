<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallRecordingUploadSession extends Model
{
    protected $table = 'call_recording_upload_sessions';

    protected $fillable = [
        'upload_uuid',
        'recording_id',
        'user_id',
        'total_chunks',
        'received_chunks_json',
        'received_bytes',
        'total_bytes',
        'mime_type',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'recording_id' => 'integer',
            'user_id' => 'integer',
            'total_chunks' => 'integer',
            'received_chunks_json' => 'array',
            'received_bytes' => 'integer',
            'total_bytes' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function recording(): BelongsTo
    {
        return $this->belongsTo(CallRecording::class, 'recording_id');
    }
}
