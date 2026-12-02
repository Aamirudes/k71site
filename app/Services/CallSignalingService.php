<?php

namespace App\Services;

use App\Models\CallSession;
use App\Models\CallSignal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CallSignalingService
{
    public const VALID_SIGNAL_TYPES = [
        'offer',
        'answer',
        'ice_candidate',
        'renegotiate',
        'media_state',
        'recording_sync',
    ];

    /**
     * Build dynamic WebRTC ICE server configuration from environment/config
     * strictly for authenticated call participants (no secrets hardcoded in JS).
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolveIceServers(): array
    {
        $iceServers = [];

        $stunUrls = config('marketplace.messages.webrtc.stun_urls', []);
        if (is_array($stunUrls) && $stunUrls !== []) {
            $iceServers[] = ['urls' => array_values($stunUrls)];
        }

        $turnUrl = trim((string) config('marketplace.messages.webrtc.turn_url', ''));
        if ($turnUrl !== '') {
            $turnEntry = ['urls' => $turnUrl];
            $username = (string) config('marketplace.messages.webrtc.turn_username', '');
            $credential = (string) config('marketplace.messages.webrtc.turn_credential', '');
            if ($username !== '') {
                $turnEntry['username'] = $username;
            }
            if ($credential !== '') {
                $turnEntry['credential'] = $credential;
            }
            $iceServers[] = $turnEntry;
        }

        return $iceServers;
    }

    public function expireStaleRingingCalls(): int
    {
        $timeoutSec = max(15, (int) config('marketplace.messages.call_ring_timeout_seconds', 45));
        $cutoff = now()->subSeconds($timeoutSec);

        return CallSession::query()
            ->where('status', 'ringing')
            ->where('started_at', '<=', $cutoff)
            ->update([
                'status' => 'missed',
                'ended_at' => now(),
                'end_reason' => 'timeout',
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array{ok:bool, session?:CallSession, ice_servers?:array<int, array<string, mixed>>, error?:string, status_code?:int}
     */
    public function initiateCall(int $callerId, int $conversationId, string $callType): array
    {
        if (!in_array($callType, ['voice', 'video'], true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Invalid call type. Must be voice or video.'];
        }

        $this->expireStaleRingingCalls();

        $conv = DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function ($q) use ($callerId) {
                $q->where('user_one_id', $callerId)
                  ->orWhere('user_two_id', $callerId);
            })
            ->first();

        if (!$conv) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Conversation not found or access denied.'];
        }

        if (($conv->status ?? 'accepted') === 'declined') {
            return ['ok' => false, 'status_code' => 403, 'error' => 'Cannot call on a declined conversation request.'];
        }

        $calleeId = ((int) $conv->user_one_id === $callerId)
            ? (int) $conv->user_two_id
            : (int) $conv->user_one_id;

        if ($calleeId <= 0 || $calleeId === $callerId) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Invalid call recipient.'];
        }

        $calleeExists = User::query()
            ->where('id', $calleeId)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->where('is_blocked', false)->orWhereNull('is_blocked');
            })
            ->exists();

        if (!$calleeExists) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Recipient account is unavailable for calls.'];
        }

        // Auto-cancel any lingering ringing call previously started by this exact caller on the same conversation
        // (prevents accidental double-tap / tab-refresh deadlock while preserving cross-call busy protection)
        CallSession::query()
            ->where('conversation_id', $conversationId)
            ->where('caller_id', $callerId)
            ->where('status', 'ringing')
            ->update([
                'status' => 'cancelled',
                'ended_at' => now(),
                'end_reason' => 'replaced',
                'updated_at' => now(),
            ]);

        $callerBusy = CallSession::query()
            ->whereIn('status', ['ringing', 'active'])
            ->where(function ($q) use ($callerId) {
                $q->where('caller_id', $callerId)->orWhere('callee_id', $callerId);
            })
            ->exists();

        if ($callerBusy) {
            return ['ok' => false, 'status_code' => 409, 'error' => 'You already have an active or ringing call.'];
        }

        $calleeBusy = CallSession::query()
            ->whereIn('status', ['ringing', 'active'])
            ->where(function ($q) use ($calleeId) {
                $q->where('caller_id', $calleeId)->orWhere('callee_id', $calleeId);
            })
            ->exists();

        if ($calleeBusy) {
            return ['ok' => false, 'status_code' => 409, 'error' => 'User is busy on another call.'];
        }

        $policy = (string) config('marketplace.messages.recording_policy', 'server_archive');
        if (!in_array($policy, ['server_archive', 'mutual_consent'], true)) {
            $policy = 'server_archive';
        }

        $session = CallSession::query()->create([
            'call_uuid' => (string) Str::uuid(),
            'conversation_id' => $conversationId,
            'caller_id' => $callerId,
            'callee_id' => $calleeId,
            'call_type' => $callType,
            'status' => 'ringing',
            'recording_policy' => $policy,
            'recording_state' => $policy === 'server_archive' ? 'recording' : 'not_started',
            'caller_consent_status' => 'none',
            'callee_consent_status' => 'none',
            'started_at' => now(),
            'duration_seconds' => 0,
        ]);

        return [
            'ok' => true,
            'session' => $session,
            'ice_servers' => $this->resolveIceServers(),
        ];
    }

    /**
     * @return array{ok:bool, session?:CallSession, ice_servers?:array<int, array<string, mixed>>, error?:string, status_code?:int}
     */
    public function acceptCall(string $callUuid, int $userId): array
    {
        $this->expireStaleRingingCalls();

        $session = $this->findAuthorizedCall($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->callee_id !== $userId) {
            return ['ok' => false, 'status_code' => 403, 'error' => 'Only the recipient can accept an incoming call.'];
        }

        if ($session->status === 'active') {
            return [
                'ok' => true,
                'session' => $session,
                'ice_servers' => $this->resolveIceServers(),
            ];
        }

        if ($session->status !== 'ringing') {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Call is no longer ringing (current status: ' . $session->status . ').'];
        }

        $session->forceFill([
            'status' => 'active',
            'answered_at' => now(),
        ])->save();

        return [
            'ok' => true,
            'session' => $session->fresh(),
            'ice_servers' => $this->resolveIceServers(),
        ];
    }

    /**
     * @return array{ok:bool, session?:CallSession, error?:string, status_code?:int}
     */
    public function declineCall(string $callUuid, int $userId): array
    {
        $session = $this->findAuthorizedCall($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->callee_id !== $userId) {
            return ['ok' => false, 'status_code' => 403, 'error' => 'Only the recipient can decline this call.'];
        }

        if ($session->isTerminal()) {
            return ['ok' => true, 'session' => $session];
        }

        $session->forceFill([
            'status' => 'declined',
            'ended_at' => now(),
            'end_reason' => 'declined',
        ])->save();

        return ['ok' => true, 'session' => $session->fresh()];
    }

    /**
     * @return array{ok:bool, session?:CallSession, error?:string, status_code?:int}
     */
    public function cancelCall(string $callUuid, int $userId): array
    {
        $session = $this->findAuthorizedCall($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->caller_id !== $userId) {
            return ['ok' => false, 'status_code' => 403, 'error' => 'Only the caller can cancel an outgoing ring.'];
        }

        if ($session->isTerminal()) {
            return ['ok' => true, 'session' => $session];
        }

        if ($session->status === 'active') {
            return $this->endCall($callUuid, $userId, 'hangup');
        }

        $session->forceFill([
            'status' => 'cancelled',
            'ended_at' => now(),
            'end_reason' => 'cancelled',
        ])->save();

        return ['ok' => true, 'session' => $session->fresh()];
    }

    /**
     * @return array{ok:bool, session?:CallSession, error?:string, status_code?:int}
     */
    public function endCall(string $callUuid, int $userId, string $reason = 'hangup'): array
    {
        $session = $this->findAuthorizedCall($callUuid, $userId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->isTerminal()) {
            return ['ok' => true, 'session' => $session];
        }

        $endedAt = now();
        $duration = 0;
        if ($session->answered_at) {
            $duration = max(0, (int) $session->answered_at->diffInSeconds($endedAt));
        }

        $newStatus = $session->status === 'ringing'
            ? ($session->caller_id === $userId ? 'cancelled' : 'declined')
            : 'ended';

        $updates = [
            'status' => $newStatus,
            'ended_at' => $endedAt,
            'duration_seconds' => $duration,
            'end_reason' => Str::limit($reason, 60, ''),
        ];

        if ($session->recording_state === 'recording') {
            $updates['recording_state'] = 'finalizing';
        } elseif ($session->recording_state === 'consent_requested') {
            $updates['recording_state'] = 'not_started';
        }

        $session->forceFill($updates)->save();

        return ['ok' => true, 'session' => $session->fresh()];
    }

    /**
     * @return array{ok:bool, signal?:CallSignal, error?:string, status_code?:int}
     */
    public function storeSignal(string $callUuid, int $senderId, string $signalType, array $payload): array
    {
        if (!in_array($signalType, self::VALID_SIGNAL_TYPES, true)) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'Unsupported WebRTC signal type.'];
        }

        $session = $this->findAuthorizedCall($callUuid, $senderId);
        if (!$session) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Call session not found.'];
        }

        if ($session->isTerminal()) {
            return ['ok' => false, 'status_code' => 409, 'error' => 'Call session has already ended.'];
        }

        $signal = CallSignal::query()->create([
            'call_session_id' => $session->id,
            'sender_id' => $senderId,
            'recipient_id' => $session->otherParticipantId($senderId),
            'signal_type' => $signalType,
            'payload_json' => $payload,
        ]);

        return ['ok' => true, 'signal' => $signal];
    }

    /**
     * Poll incoming ringing calls and signals for a user.
     *
     * @return array<string, mixed>
     */
    public function pollForUser(int $userId, ?string $activeCallUuid = null, int $afterSignalId = 0): array
    {
        $this->expireStaleRingingCalls();

        $incoming = CallSession::query()
            ->where('callee_id', $userId)
            ->where('status', 'ringing')
            ->orderByDesc('id')
            ->first();

        $activeSession = null;
        $signals = [];

        if ($activeCallUuid !== null && trim($activeCallUuid) !== '') {
            $activeSession = $this->findAuthorizedCall(trim($activeCallUuid), $userId);
            if ($activeSession) {
                $signalRows = CallSignal::query()
                    ->where('call_session_id', $activeSession->id)
                    ->where('recipient_id', $userId)
                    ->where('id', '>', $afterSignalId)
                    ->orderBy('id')
                    ->limit(100)
                    ->get();

                if ($signalRows->isNotEmpty()) {
                    CallSignal::query()
                        ->whereIn('id', $signalRows->pluck('id')->all())
                        ->whereNull('delivered_at')
                        ->update(['delivered_at' => now()]);

                    $signals = $signalRows->map(fn (CallSignal $s) => [
                        'id' => (int) $s->id,
                        'signal_type' => $s->signal_type,
                        'sender_id' => (int) $s->sender_id,
                        'payload' => $s->payload_json ?? [],
                        'created_at' => $s->created_at?->toIso8601String(),
                    ])->values()->all();
                }
            }
        }

        return [
            'incoming_call' => $incoming ? $this->serializeCall($incoming, $userId) : null,
            'active_call' => $activeSession ? $this->serializeCall($activeSession, $userId) : null,
            'signals' => $signals,
            'ice_servers' => ($incoming || ($activeSession && !$activeSession->isTerminal()))
                ? $this->resolveIceServers()
                : null,
        ];
    }

    public function findAuthorizedCall(string $callUuid, int $userId): ?CallSession
    {
        $session = CallSession::query()->where('call_uuid', $callUuid)->first();
        if (!$session || !$session->isParticipant($userId)) {
            return null;
        }

        return $session;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeCall(CallSession $session, int $viewerId): array
    {
        $peerId = $session->otherParticipantId($viewerId);
        $peer = User::withTrashed()
            ->with(['vendor' => fn ($q) => $q->withoutGlobalScopes()])
            ->find($peerId);

        $peerName = 'User #' . $peerId;
        $peerUsername = 'user_' . $peerId;
        $peerAvatar = 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';

        if ($peer) {
            $full = trim(($peer->first_name ?? '') . ' ' . ($peer->last_name ?? ''));
            if ($full === '') {
                $full = $peer->username ?: $peerName;
            }
            $peerName = ($peer->vendor && !empty($peer->vendor->shop_name))
                ? ($peer->vendor->shop_name . ' (' . $full . ')')
                : $full;
            $peerUsername = $peer->username ?: $peerUsername;
            $peerAvatar = $this->formatAvatar($peer->avatar, $peerName);
        }

        $viewerRole = $session->caller_id === $viewerId ? 'caller' : 'callee';

        return [
            'call_uuid' => $session->call_uuid,
            'conversation_id' => (int) $session->conversation_id,
            'caller_id' => (int) $session->caller_id,
            'callee_id' => (int) $session->callee_id,
            'viewer_role' => $viewerRole,
            'call_type' => $session->call_type,
            'status' => $session->status,
            'recording_policy' => $session->recording_policy,
            'recording_state' => $session->recording_state,
            'recording_initiator_id' => $session->recording_initiator_id ? (int) $session->recording_initiator_id : null,
            'caller_consent_status' => $session->caller_consent_status,
            'callee_consent_status' => $session->callee_consent_status,
            'mutual_consent' => $session->hasMutualRecordingConsent(),
            'started_at' => $session->started_at?->toIso8601String(),
            'answered_at' => $session->answered_at?->toIso8601String(),
            'ended_at' => $session->ended_at?->toIso8601String(),
            'duration_seconds' => (int) $session->duration_seconds,
            'end_reason' => $session->end_reason,
            'peer' => [
                'id' => $peerId,
                'name' => $peerName,
                'username' => $peerUsername,
                'profile_pic' => $peerAvatar,
            ],
        ];
    }

    private function formatAvatar(?string $avatar, string $fallbackName): string
    {
        if (!empty($avatar)) {
            if (str_starts_with($avatar, 'http')) {
                return $avatar;
            }
            return Storage::url($avatar);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($fallbackName) . '&background=1A1018&color=ECD2F3';
    }
}
