<?php

namespace App\Services;

use App\Models\CallRecording;
use App\Models\CallRecordingUploadSession;
use App\Models\CallSession;
use App\Models\CallSignal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CallRecordingService
{
    public const ALLOWED_AUDIO_MIMES = [
        'audio/webm',
        'audio/ogg',
        'audio/mp4',
        'audio/mpeg',
        'video/webm', // Chromium sometimes labels opus-in-webm as video/webm or application/octet-stream
    ];

    public const ALLOWED_VIDEO_MIMES = [
        'video/webm',
        'video/mp4',
        'video/x-matroska',
        'audio/webm',
    ];

    /**
     * Request mutual recording consent for an active call.
     *
     * @return array{ok:bool, session?:CallSession, error?:string, status_code?:int}
     */
    public function requestConsent(string $callUuid, int $userId): array
    {
        $session = $this->findParticipantSession($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->status !== 'active') {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Call must be active before requesting recording consent.'];
        }

        if ($session->recording_state === 'recording') {
            return ['ok' => true, 'session' => $session];
        }

        $isCaller = $session->caller_id === $userId;
        $session->forceFill([
            'recording_state' => 'consent_requested',
            'recording_initiator_id' => $userId,
            'caller_consent_status' => $isCaller ? 'consented' : 'pending',
            'callee_consent_status' => $isCaller ? 'pending' : 'consented',
            'caller_consented_at' => $isCaller ? now() : null,
            'callee_consented_at' => $isCaller ? null : now(),
        ])->save();

        CallSignal::query()->create([
            'call_session_id' => $session->id,
            'sender_id' => $userId,
            'recipient_id' => $session->otherParticipantId($userId),
            'signal_type' => 'recording_sync',
            'payload_json' => [
                'action' => 'consent_requested',
                'recording_state' => 'consent_requested',
                'initiator_id' => $userId,
                'call_type' => $session->call_type,
            ],
        ]);

        return ['ok' => true, 'session' => $session->fresh()];
    }

    /**
     * Respond to or withdraw recording consent.
     *
     * @return array{ok:bool, session?:CallSession, error?:string, status_code?:int}
     */
    public function respondConsent(string $callUuid, int $userId, string $decision): array
    {
        if (!in_array($decision, ['accept', 'decline', 'withdraw'], true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Invalid consent decision.'];
        }

        $session = $this->findParticipantSession($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->isTerminal()) {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Call session has ended.'];
        }

        $isCaller = $session->caller_id === $userId;
        $wasRecording = $session->recording_state === 'recording';

        if ($decision === 'accept') {
            if ($session->recording_state === 'not_started') {
                return ['ok' => false, 'status_code' => 409, 'error' => 'No active recording consent request to accept.'];
            }

            if ($isCaller) {
                $session->caller_consent_status = 'consented';
                $session->caller_consented_at = now();
            } else {
                $session->callee_consent_status = 'consented';
                $session->callee_consented_at = now();
            }

            if ($session->hasMutualRecordingConsent()) {
                $session->recording_state = 'recording';
            }

            $session->save();

            CallSignal::query()->create([
                'call_session_id' => $session->id,
                'sender_id' => $userId,
                'recipient_id' => $session->otherParticipantId($userId),
                'signal_type' => 'recording_sync',
                'payload_json' => [
                    'action' => $session->recording_state === 'recording' ? 'recording_started' : 'consent_accepted',
                    'recording_state' => $session->recording_state,
                    'responder_id' => $userId,
                ],
            ]);

            return ['ok' => true, 'session' => $session->fresh()];
        }

        // Decline or Withdraw consent immediately prevents / stops recording
        $statusValue = $decision === 'withdraw' ? 'withdrawn' : 'declined';
        if ($isCaller) {
            $session->caller_consent_status = $statusValue;
        } else {
            $session->callee_consent_status = $statusValue;
        }
        $session->recording_state = $wasRecording ? 'stopped_by_withdrawal' : 'declined';
        $session->save();

        CallSignal::query()->create([
            'call_session_id' => $session->id,
            'sender_id' => $userId,
            'recipient_id' => $session->otherParticipantId($userId),
            'signal_type' => 'recording_sync',
            'payload_json' => [
                'action' => $decision === 'withdraw' ? 'consent_withdrawn' : 'consent_declined',
                'recording_state' => $session->recording_state,
                'responder_id' => $userId,
            ],
        ]);

        return ['ok' => true, 'session' => $session->fresh()];
    }

    /**
     * @return array{ok:bool, session?:CallSession, error?:string, status_code?:int}
     */
    public function stopRecording(string $callUuid, int $userId): array
    {
        $session = $this->findParticipantSession($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->recording_state === 'recording') {
            $session->recording_state = 'finalizing';
            $session->save();

            CallSignal::query()->create([
                'call_session_id' => $session->id,
                'sender_id' => $userId,
                'recipient_id' => $session->otherParticipantId($userId),
                'signal_type' => 'recording_sync',
                'payload_json' => [
                    'action' => 'recording_stopped',
                    'recording_state' => 'finalizing',
                    'stopped_by_id' => $userId,
                ],
            ]);
        }

        return ['ok' => true, 'session' => $session->fresh()];
    }

    /**
     * Initialize private chunked upload after verifying mutual recording consent.
     *
     * @return array{ok:bool, recording?:CallRecording, upload_session?:CallRecordingUploadSession, error?:string, status_code?:int}
     */
    public function initUpload(int $userId, array $data): array
    {
        $callUuid = (string) ($data['call_uuid'] ?? '');
        $mediaType = (string) ($data['media_type'] ?? 'voice');
        $rawMime = strtolower(trim(explode(';', (string) ($data['mime_type'] ?? 'audio/webm'))[0]));
        $totalChunks = max(1, (int) ($data['total_chunks'] ?? 1));
        $totalBytes = max(0, (int) ($data['total_bytes'] ?? 0));

        if (!in_array($mediaType, ['voice', 'video'], true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Invalid media_type.'];
        }

        $allowedMimes = $mediaType === 'video' ? self::ALLOWED_VIDEO_MIMES : self::ALLOWED_AUDIO_MIMES;
        if (!in_array($rawMime, $allowedMimes, true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Unsupported recording MIME type: ' . $rawMime];
        }

        $maxBytes = max(1, (int) config('marketplace.messages.recording_max_mb', 250)) * 1024 * 1024;
        if ($totalBytes > $maxBytes) {
            return ['ok' => false, 'status_code' => 413, 'error' => 'Recording exceeds the maximum allowed file size.'];
        }

        $session = $this->findParticipantSession($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found or unauthorized.'];
        }

        // Enforce recording authorization based on call recording_policy
        if ($session->recording_policy === 'server_archive') {
            if ($session->answered_at === null) {
                return [
                    'ok' => false,
                    'status_code' => 403,
                    'error' => 'Call must be answered before archiving call audio/video.',
                ];
            }
        } else {
            // Strict mutual consent rule when policy is mutual_consent
            $bothConsented = $session->caller_consented_at !== null && $session->callee_consented_at !== null;
            if (!$bothConsented || in_array('declined', [$session->caller_consent_status, $session->callee_consent_status], true)) {
                return [
                    'ok' => false,
                    'status_code' => 403,
                    'error' => 'Mutual consent from both call participants is required before storing a recording.',
                ];
            }
        }

        $disk = (string) config('marketplace.messages.recording_storage_disk', 'local');
        $recordingUuid = (string) Str::uuid();
        $ext = $this->extensionForMime($rawMime, $mediaType);
        $storagePath = sprintf('call-recordings/%s/%s.%s', now()->format('Y/m'), $recordingUuid, $ext);
        $participantIds = [(int) $session->caller_id, (int) $session->callee_id];

        $recording = DB::transaction(function () use ($session, $userId, $participantIds, $mediaType, $disk, $storagePath, $recordingUuid, $rawMime, $ext, $totalBytes) {
            $rec = CallRecording::query()->create([
                'recording_uuid' => $recordingUuid,
                'call_session_id' => $session->id,
                'conversation_id' => $session->conversation_id,
                'initiator_user_id' => $userId,
                'participant_ids_json' => $participantIds,
                'owner_user_ids_json' => $participantIds,
                'media_type' => $mediaType,
                'storage_disk' => $disk,
                'storage_path' => $storagePath,
                'original_filename' => sprintf('k71-%s-call-%s.%s', $mediaType, now()->format('Ymd-His'), $ext),
                'mime_type' => $rawMime,
                'file_size_bytes' => $totalBytes,
                'duration_seconds' => 0,
                'status' => 'uploading',
                'consent_status' => $session->recording_policy === 'server_archive'
                    ? 'server_archive'
                    : ($session->recording_state === 'stopped_by_withdrawal'
                        ? 'mutual_consented_until_withdrawal'
                        : 'mutual_consented'),
                'consent_snapshot_json' => [
                    'caller_id' => (int) $session->caller_id,
                    'callee_id' => (int) $session->callee_id,
                    'caller_consented_at' => $session->caller_consented_at?->toIso8601String(),
                    'callee_consented_at' => $session->callee_consented_at?->toIso8601String(),
                    'caller_consent_status' => $session->caller_consent_status,
                    'callee_consent_status' => $session->callee_consent_status,
                ],
            ]);

            return $rec;
        });

        $ttlHours = max(1, (int) config('marketplace.messages.recording_upload_ttl_hours', 6));
        $uploadSession = CallRecordingUploadSession::query()->create([
            'upload_uuid' => (string) Str::uuid(),
            'recording_id' => $recording->id,
            'user_id' => $userId,
            'total_chunks' => $totalChunks,
            'received_chunks_json' => [],
            'received_bytes' => 0,
            'total_bytes' => $totalBytes,
            'mime_type' => $rawMime,
            'status' => 'active',
            'expires_at' => now()->addHours($ttlHours),
        ]);

        return [
            'ok' => true,
            'recording' => $recording,
            'upload_session' => $uploadSession,
        ];
    }

    /**
     * Store a single uploaded binary chunk privately.
     *
     * @return array{ok:bool, upload_session?:CallRecordingUploadSession, error?:string, status_code?:int}
     */
    public function storeChunk(string $uploadUuid, int $userId, int $chunkIndex, string $binaryContent): array
    {
        $upload = CallRecordingUploadSession::query()->with('recording')->where('upload_uuid', $uploadUuid)->first();
        if (!$upload || $upload->user_id !== $userId) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Upload session not found or unauthorized.'];
        }

        if ($upload->status !== 'active') {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Upload session is no longer active.'];
        }

        if ($chunkIndex < 0 || $chunkIndex >= $upload->total_chunks) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Invalid chunk_index.'];
        }

        $chunkLen = strlen($binaryContent);
        if ($chunkLen === 0) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Chunk cannot be empty.'];
        }

        $maxChunkBytes = max(1, (int) config('marketplace.messages.recording_chunk_max_mb', 8)) * 1024 * 1024;
        if ($chunkLen > $maxChunkBytes) {
            return ['ok' => false, 'status_code' => 413, 'error' => 'Chunk exceeds maximum allowed chunk size.'];
        }

        $maxTotalBytes = max(1, (int) config('marketplace.messages.recording_max_mb', 250)) * 1024 * 1024;
        $receivedMap = $upload->received_chunks_json ?? [];
        $previousChunkSize = isset($receivedMap[(string) $chunkIndex]) ? (int) $receivedMap[(string) $chunkIndex] : 0;
        $newTotalBytes = max(0, (int) $upload->received_bytes - $previousChunkSize + $chunkLen);
        if ($newTotalBytes > $maxTotalBytes) {
            return ['ok' => false, 'status_code' => 413, 'error' => 'Recording exceeds total maximum allowed file size.'];
        }

        $disk = $upload->recording?->storage_disk ?: (string) config('marketplace.messages.recording_storage_disk', 'local');
        $chunkRelPath = $this->tempChunkPath($upload->upload_uuid, $chunkIndex);
        Storage::disk($disk)->put($chunkRelPath, $binaryContent);

        $receivedMap[(string) $chunkIndex] = $chunkLen;
        $upload->forceFill([
            'received_chunks_json' => $receivedMap,
            'received_bytes' => $newTotalBytes,
        ])->save();

        return ['ok' => true, 'upload_session' => $upload->fresh()];
    }

    /**
     * Stitch chunks, validate server-side media MIME/headers, store on private disk, and clean temp chunks.
     *
     * @return array{ok:bool, recording?:CallRecording, error?:string, status_code?:int}
     */
    public function finalizeUpload(string $uploadUuid, int $userId, int $durationSeconds = 0): array
    {
        $upload = CallRecordingUploadSession::query()->with('recording.callSession')->where('upload_uuid', $uploadUuid)->first();
        if (!$upload || $upload->user_id !== $userId || !$upload->recording) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Upload session not found or unauthorized.'];
        }

        $recording = $upload->recording;
        if ($upload->status === 'completed' && $recording->status === 'ready') {
            return ['ok' => true, 'recording' => $recording];
        }

        if ($upload->status !== 'active') {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Upload session is not active.'];
        }

        $diskName = $recording->storage_disk ?: 'local';
        $disk = Storage::disk($diskName);

        for ($i = 0; $i < $upload->total_chunks; $i++) {
            $chunkRel = $this->tempChunkPath($upload->upload_uuid, $i);
            if (!$disk->exists($chunkRel)) {
                return ['ok' => false, 'status_code' => 422, 'error' => "Missing recording chunk #{$i}."];
            }
        }

        $recording->forceFill(['status' => 'validating'])->save();

        // Ensure parent directory exists and stitch sequentially without buffering huge files into RAM
        $finalRel = $recording->storage_path;
        $disk->makeDirectory(dirname($finalRel));
        $finalAbs = $disk->path($finalRel);

        $outHandle = @fopen($finalAbs, 'wb');
        if ($outHandle === false) {
            return $this->failUpload($upload, $recording, 'Failed to allocate private storage file.');
        }

        $writtenBytes = 0;
        for ($i = 0; $i < $upload->total_chunks; $i++) {
            $chunkAbs = $disk->path($this->tempChunkPath($upload->upload_uuid, $i));
            $inHandle = @fopen($chunkAbs, 'rb');
            if ($inHandle === false) {
                fclose($outHandle);
                @unlink($finalAbs);
                return $this->failUpload($upload, $recording, "Failed reading chunk #{$i}.");
            }
            $copied = stream_copy_to_stream($inHandle, $outHandle);
            fclose($inHandle);
            if ($copied === false) {
                fclose($outHandle);
                @unlink($finalAbs);
                return $this->failUpload($upload, $recording, "Failed assembling chunk #{$i}.");
            }
            $writtenBytes += $copied;
        }
        fclose($outHandle);

        if ($writtenBytes <= 0 || !file_exists($finalAbs)) {
            @unlink($finalAbs);
            return $this->failUpload($upload, $recording, 'Assembled recording file is empty.');
        }

        // Server-side MIME & container verification
        $detectedMime = $this->detectMediaMime($finalAbs);
        if (!$this->isTrustedMediaFile($finalAbs, $detectedMime, $recording->media_type)) {
            @unlink($finalAbs);
            return $this->failUpload($upload, $recording, 'Server MIME inspection rejected non-media payload (' . ($detectedMime ?: 'unknown') . ').');
        }

        $this->deleteTempFolder($diskName, $upload->upload_uuid);

        $finalMime = $recording->mime_type;
        if ($detectedMime) {
            if ($recording->media_type === 'video' && str_starts_with($detectedMime, 'video/')) {
                $finalMime = $detectedMime;
            } elseif ($recording->media_type === 'voice' && str_starts_with($detectedMime, 'audio/')) {
                $finalMime = $detectedMime;
            }
        }

        $retentionDays = max(1, (int) config('marketplace.messages.recording_retention_days', 90));
        $recording->forceFill([
            'status' => 'ready',
            'file_size_bytes' => $writtenBytes,
            'duration_seconds' => max(0, $durationSeconds),
            'mime_type' => $finalMime,
            'finalized_at' => now(),
            'retain_until' => now()->addDays($retentionDays),
        ])->save();

        $upload->forceFill([
            'status' => 'completed',
            'received_bytes' => $writtenBytes,
        ])->save();

        if ($recording->callSession && in_array($recording->callSession->recording_state, ['recording', 'finalizing'], true)) {
            $recording->callSession->forceFill(['recording_state' => 'saved'])->save();
        }

        return ['ok' => true, 'recording' => $recording->fresh()];
    }

    public function abortUpload(string $uploadUuid, int $userId): bool
    {
        $upload = CallRecordingUploadSession::query()->with('recording')->where('upload_uuid', $uploadUuid)->first();
        if (!$upload || $upload->user_id !== $userId) {
            return false;
        }

        $disk = $upload->recording?->storage_disk ?: 'local';
        $this->deleteTempFolder($disk, $upload->upload_uuid);

        $upload->forceFill(['status' => 'aborted'])->save();
        if ($upload->recording && $upload->recording->status === 'uploading') {
            $upload->recording->forceFill([
                'status' => 'failed',
                'failure_reason' => 'Upload aborted by user.',
            ])->save();
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(int $userId, array $filters = [], bool $isAdmin = false): array
    {
        $query = CallRecording::query()
            ->with(['callSession'])
            ->where('status', 'ready')
            ->whereNull('deleted_at')
            ->orderByDesc('finalized_at')
            ->orderByDesc('id');

        $type = trim((string) ($filters['type'] ?? 'all'));
        if (in_array($type, ['voice', 'video'], true)) {
            $query->where('media_type', $type);
        }

        $conversationId = (int) ($filters['conversation_id'] ?? 0);
        if ($conversationId > 0) {
            $query->where('conversation_id', $conversationId);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        // Restrict non-admin visibility cleanly; admins inspect all stored recordings
        $rows = $query->limit(200)->get();
        if (!$isAdmin) {
            $rows = $rows->filter(fn (CallRecording $rec) => $rec->isAccessibleBy($userId))->values();
        }

        if ($rows->isEmpty()) {
            return [];
        }

        $partnerIds = $rows->map(function (CallRecording $rec) use ($userId) {
            $participants = array_map('intval', $rec->participant_ids_json ?? []);
            foreach ($participants as $pid) {
                if ($pid !== $userId) {
                    return $pid;
                }
            }
            return $userId;
        })->unique()->values()->all();

        $usersMap = User::withTrashed()
            ->with(['vendor' => fn ($q) => $q->withoutGlobalScopes()])
            ->whereIn('id', $partnerIds)
            ->get()
            ->keyBy('id');

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        $result = [];
        foreach ($rows as $rec) {
            $participants = array_map('intval', $rec->participant_ids_json ?? []);
            $partnerId = $userId;
            foreach ($participants as $pid) {
                if ($pid !== $userId) {
                    $partnerId = $pid;
                    break;
                }
            }

            $partner = $usersMap->get($partnerId);
            $partnerName = 'User #' . $partnerId;
            $partnerUsername = 'user_' . $partnerId;
            $partnerAvatar = 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';

            if ($partner) {
                $full = trim(($partner->first_name ?? '') . ' ' . ($partner->last_name ?? ''));
                if ($full === '') {
                    $full = $partner->username ?: $partnerName;
                }
                $partnerName = ($partner->vendor && !empty($partner->vendor->shop_name))
                    ? ($partner->vendor->shop_name . ' (' . $full . ')')
                    : $full;
                $partnerUsername = $partner->username ?: $partnerUsername;
                $partnerAvatar = !empty($partner->avatar)
                    ? (str_starts_with($partner->avatar, 'http') ? $partner->avatar : Storage::url($partner->avatar))
                    : ('https://ui-avatars.com/api/?name=' . urlencode($partnerName) . '&background=1A1018&color=ECD2F3');
            }

            if ($search !== '') {
                $hay = mb_strtolower($partnerName . ' ' . $partnerUsername . ' ' . ($rec->original_filename ?? ''));
                if (!str_contains($hay, $search)) {
                    continue;
                }
            }

            $result[] = [
                'recording_uuid' => $rec->recording_uuid,
                'call_uuid' => $rec->callSession?->call_uuid,
                'conversation_id' => (int) $rec->conversation_id,
                'media_type' => $rec->media_type,
                'mime_type' => $rec->mime_type,
                'file_size_bytes' => (int) $rec->file_size_bytes,
                'file_size_formatted' => $this->formatBytes((int) $rec->file_size_bytes),
                'duration_seconds' => (int) $rec->duration_seconds,
                'duration_formatted' => $this->formatDuration((int) $rec->duration_seconds),
                'consent_status' => $rec->consent_status,
                'original_filename' => $rec->original_filename,
                'created_at' => $rec->created_at?->toIso8601String(),
                'finalized_at' => $rec->finalized_at?->toIso8601String(),
                'date_label' => ($rec->finalized_at ?? $rec->created_at)?->timezone('Asia/Kolkata')->format('M d, Y • h:i A'),
                'retain_until' => $rec->retain_until?->toDateString(),
                'is_initiator' => ((int) $rec->initiator_user_id === $userId),
                'stream_url' => route('chat.api.recordings.stream', ['recordingUuid' => $rec->recording_uuid]),
                'download_url' => route('chat.api.recordings.download', ['recordingUuid' => $rec->recording_uuid]),
                'partner' => [
                    'id' => $partnerId,
                    'name' => $partnerName,
                    'username' => $partnerUsername,
                    'profile_pic' => $partnerAvatar,
                ],
            ];
        }

        return $result;
    }

    /**
     * Permanently revoke access and delete physical media file for privacy.
     *
     * @return array{ok:bool, error?:string, status_code?:int}
     */
    public function deleteRecording(string $recordingUuid, int $userId, bool $isAdmin = false): array
    {
        $recording = CallRecording::query()->where('recording_uuid', $recordingUuid)->first();
        if (!$recording || (!$isAdmin && !$recording->isAccessibleBy($userId)) || $recording->status === 'deleted' || $recording->deleted_at !== null) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Recording not found or access denied.'];
        }

        $disk = Storage::disk($recording->storage_disk ?: 'local');
        if ($recording->storage_path && $disk->exists($recording->storage_path)) {
            $disk->delete($recording->storage_path);
        }

        $recording->forceFill([
            'status' => 'deleted',
            'owner_user_ids_json' => [],
            'deleted_by_user_id' => $userId,
            'deleted_at' => now(),
        ])->save();

        return ['ok' => true];
    }

    /**
     * Purge expired recordings & stale incomplete upload chunk directories.
     *
     * @return array{expired_recordings:int, expired_uploads:int}
     */
    public function cleanupExpiredAndAbandoned(): array
    {
        $expiredRecordings = 0;
        $expired = CallRecording::query()
            ->where('status', 'ready')
            ->whereNull('deleted_at')
            ->whereNotNull('retain_until')
            ->where('retain_until', '<=', now())
            ->get();

        foreach ($expired as $rec) {
            $disk = Storage::disk($rec->storage_disk ?: 'local');
            if ($rec->storage_path && $disk->exists($rec->storage_path)) {
                $disk->delete($rec->storage_path);
            }
            $rec->forceFill([
                'status' => 'deleted',
                'owner_user_ids_json' => [],
                'deleted_at' => now(),
                'failure_reason' => 'Retention period expired.',
            ])->save();
            $expiredRecordings++;
        }

        $expiredUploads = 0;
        $abandonedUploads = CallRecordingUploadSession::query()
            ->with('recording')
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($abandonedUploads as $upload) {
            $diskName = $upload->recording?->storage_disk ?: 'local';
            $this->deleteTempFolder($diskName, $upload->upload_uuid);
            $upload->forceFill(['status' => 'expired'])->save();
            if ($upload->recording && $upload->recording->status === 'uploading') {
                $upload->recording->forceFill([
                    'status' => 'failed',
                    'failure_reason' => 'Upload session expired before finalization.',
                ])->save();
            }
            $expiredUploads++;
        }

        return [
            'expired_recordings' => $expiredRecordings,
            'expired_uploads' => $expiredUploads,
        ];
    }

    private function findParticipantSession(string $callUuid, int $userId): ?CallSession
    {
        $session = CallSession::query()->where('call_uuid', $callUuid)->first();
        if (!$session || !$session->isParticipant($userId)) {
            return null;
        }

        return $session;
    }

    private function tempChunkPath(string $uploadUuid, int $index): string
    {
        return "call-recordings/tmp/{$uploadUuid}/chunk_{$index}.part";
    }

    private function deleteTempFolder(string $diskName, string $uploadUuid): void
    {
        $dir = "call-recordings/tmp/{$uploadUuid}";
        $disk = Storage::disk($diskName);
        if ($disk->exists($dir)) {
            $disk->deleteDirectory($dir);
        }
    }

    private function extensionForMime(string $mime, string $mediaType): string
    {
        return match (true) {
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'mp4') => $mediaType === 'video' ? 'mp4' : 'm4a',
            str_contains($mime, 'mpeg') => 'mp3',
            str_contains($mime, 'matroska') => 'mkv',
            default => 'webm',
        };
    }

    private function detectMediaMime(string $absPath): ?string
    {
        if (!function_exists('finfo_open')) {
            return null;
        }

        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            return null;
        }

        $mime = @finfo_file($finfo, $absPath);
        @finfo_close($finfo);

        return is_string($mime) ? strtolower($mime) : null;
    }

    private function isTrustedMediaFile(string $absPath, ?string $detectedMime, string $mediaType): bool
    {
        $allowedPrefixes = ['audio/', 'video/'];
        if ($detectedMime) {
            foreach ($allowedPrefixes as $prefix) {
                if (str_starts_with($detectedMime, $prefix)) {
                    return true;
                }
            }
        }

        // WebM/Matroska EBML header (1A 45 DF A3), OggS (4F 67 67 53), MP4 ftyp box, MP3 ID3/sync
        $fh = @fopen($absPath, 'rb');
        if (!$fh) {
            return false;
        }
        $header = @fread($fh, 16);
        fclose($fh);
        if ($header === false || strlen($header) < 4) {
            return false;
        }

        if (str_starts_with($header, "\x1A\x45\xDF\xA3")) {
            return true; // WebM / MKV
        }
        if (str_starts_with($header, 'OggS')) {
            return true;
        }
        if ($this->containsAnyBox($header, ['ftyp', 'moov', 'mdat', 'free'])) {
            return true; // MP4 / M4A / QuickTime
        }
        if (str_starts_with($header, 'ID3') || ($mediaType === 'voice' && ord($header[0]) === 0xFF && (ord($header[1]) & 0xE0) === 0xE0)) {
            return true;
        }

        return false;
    }

    private function containsAnyBox(string $header, array $boxes): bool
    {
        if (strlen($header) < 8) {
            return false;
        }
        $tag = substr($header, 4, 4);
        return in_array($tag, $boxes, true);
    }

    /**
     * @return array{ok:bool, error:string, status_code:int}
     */
    private function failUpload(CallRecordingUploadSession $upload, CallRecording $recording, string $reason): array
    {
        \Illuminate\Support\Facades\Log::warning('K71 CallRecording upload failed', [
            'recording_uuid' => $recording->recording_uuid,
            'upload_uuid' => $upload->upload_uuid,
            'reason' => $reason,
        ]);
        $this->deleteTempFolder($recording->storage_disk ?: 'local', $upload->upload_uuid);
        $upload->forceFill(['status' => 'failed'])->save();
        $recording->forceFill([
            'status' => 'failed',
            'failure_reason' => Str::limit($reason, 250, ''),
        ])->save();

        return ['ok' => false, 'status_code' => 422, 'error' => $reason];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return round($bytes / 1048576, 2) . ' MB';
    }

    private function formatDuration(int $seconds): string
    {
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;
        return sprintf('%02d:%02d', $m, $s);
    }
}
