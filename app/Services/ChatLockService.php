<?php

namespace App\Services;

use App\Models\ChatConversationLock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ChatLockService
{
    public function validatePinFormat(string $pin): bool
    {
        return preg_match('/^\d{4}$/', $pin) === 1;
    }

    public function isParticipant(int $userId, int $conversationId): bool
    {
        if ($userId <= 0 || $conversationId <= 0) {
            return false;
        }

        return DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function ($q) use ($userId) {
                $q->where('user_one_id', $userId)
                  ->orWhere('user_two_id', $userId);
            })
            ->exists();
    }

    public function getLock(int $userId, int $conversationId): ?ChatConversationLock
    {
        return ChatConversationLock::query()
            ->where('user_id', $userId)
            ->where('conversation_id', $conversationId)
            ->first();
    }

    public function isLocked(int $userId, int $conversationId): bool
    {
        return ChatConversationLock::query()
            ->where('user_id', $userId)
            ->where('conversation_id', $conversationId)
            ->exists();
    }

    /**
     * @param  array<int, int|string>  $conversationIds
     * @return array<int, bool>
     */
    public function getLockedMapForUser(int $userId, array $conversationIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $conversationIds))));
        if ($ids === []) {
            return [];
        }

        $locked = ChatConversationLock::query()
            ->where('user_id', $userId)
            ->whereIn('conversation_id', $ids)
            ->pluck('conversation_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $map = [];
        foreach ($locked as $cid) {
            $map[$cid] = true;
        }

        return $map;
    }

    public function setPin(int $userId, int $conversationId, string $pin, string $confirmPin): ChatConversationLock
    {
        if (!$this->isParticipant($userId, $conversationId)) {
            throw ValidationException::withMessages([
                'conversation_id' => ['Conversation not found or access denied.'],
            ]);
        }

        if (!$this->validatePinFormat($pin)) {
            throw ValidationException::withMessages([
                'pin' => ['PIN must be exactly 4 numeric digits (0-9).'],
            ]);
        }

        if (!hash_equals($pin, $confirmPin)) {
            throw ValidationException::withMessages([
                'confirm_pin' => ['PIN confirmation does not match. Please try again.'],
            ]);
        }

        $lock = ChatConversationLock::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'conversation_id' => $conversationId,
            ],
            [
                'pin_hash' => password_hash($pin, PASSWORD_DEFAULT),
                'failed_attempts' => 0,
                'locked_until' => null,
            ]
        );

        // Immediately revoke any pre-existing temporary unlock tokens
        $this->revokeAllTokens($userId, $conversationId);

        return $lock;
    }

    /**
     * @return array{ok:bool, unlock_token?:string, expires_in?:int, retry_after?:int, remaining_attempts?:int, error?:string, status_code?:int}
     */
    public function verifyPinAndIssueToken(int $userId, int $conversationId, string $pin): array
    {
        if (!$this->isParticipant($userId, $conversationId)) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Conversation not found or access denied.'];
        }

        $lock = $this->getLock($userId, $conversationId);
        if (!$lock) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'This chat does not have a PIN lock.'];
        }

        $guard = $this->checkRateAndCooldown($lock, $userId, $conversationId);
        if ($guard !== null) {
            return $guard;
        }

        if (!$this->validatePinFormat($pin) || !password_verify($pin, $lock->pin_hash)) {
            return $this->recordFailedAttempt($lock, $userId, $conversationId);
        }

        $lock->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_unlocked_at' => now(),
        ])->save();

        RateLimiter::clear($this->rateLimitKey($userId, $conversationId));

        $ttlSeconds = max(60, (int) config('marketplace.messages.lock_unlock_ttl_seconds', 900));
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        Cache::put($this->tokenCacheKey($tokenHash), [
            'user_id' => $userId,
            'conversation_id' => $conversationId,
            'issued_at' => time(),
        ], $ttlSeconds);

        $indexKey = $this->userTokensIndexKey($userId, $conversationId);
        $hashes = Cache::get($indexKey, []);
        if (!is_array($hashes)) {
            $hashes = [];
        }
        $hashes[] = $tokenHash;
        $hashes = array_slice(array_values(array_unique($hashes)), -10);
        Cache::put($indexKey, $hashes, $ttlSeconds);

        return [
            'ok' => true,
            'unlock_token' => $plainToken,
            'expires_in' => $ttlSeconds,
        ];
    }

    public function hasValidUnlockToken(int $userId, int $conversationId, ?string $plainToken): bool
    {
        if ($plainToken === null || $plainToken === '') {
            return false;
        }

        $tokenHash = hash('sha256', trim($plainToken));
        $payload = Cache::get($this->tokenCacheKey($tokenHash));

        if (!is_array($payload)) {
            return false;
        }

        return (int) ($payload['user_id'] ?? 0) === $userId
            && (int) ($payload['conversation_id'] ?? 0) === $conversationId;
    }

    public function revokeToken(?string $plainToken, int $userId, int $conversationId): void
    {
        if ($plainToken !== null && trim($plainToken) !== '') {
            $tokenHash = hash('sha256', trim($plainToken));
            $payload = Cache::get($this->tokenCacheKey($tokenHash));
            if (is_array($payload) && (int) ($payload['user_id'] ?? 0) === $userId) {
                Cache::forget($this->tokenCacheKey($tokenHash));
            }
        } else {
            $this->revokeAllTokens($userId, $conversationId);
        }
    }

    public function revokeAllTokens(int $userId, int $conversationId): void
    {
        $indexKey = $this->userTokensIndexKey($userId, $conversationId);
        $hashes = Cache::get($indexKey, []);
        if (is_array($hashes)) {
            foreach ($hashes as $hash) {
                if (is_string($hash) && $hash !== '') {
                    Cache::forget($this->tokenCacheKey($hash));
                }
            }
        }
        Cache::forget($indexKey);
    }

    /**
     * @return array{ok:bool, error?:string, retry_after?:int, remaining_attempts?:int, status_code?:int}
     */
    public function removeLock(int $userId, int $conversationId, string $pin): array
    {
        if (!$this->isParticipant($userId, $conversationId)) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Conversation not found or access denied.'];
        }

        $lock = $this->getLock($userId, $conversationId);
        if (!$lock) {
            return ['ok' => false, 'status_code' => 404, 'error' => 'Chat lock is not enabled for this conversation.'];
        }

        $guard = $this->checkRateAndCooldown($lock, $userId, $conversationId);
        if ($guard !== null) {
            return $guard;
        }

        if (!$this->validatePinFormat($pin) || !password_verify($pin, $lock->pin_hash)) {
            return $this->recordFailedAttempt($lock, $userId, $conversationId);
        }

        $lock->delete();
        $this->revokeAllTokens($userId, $conversationId);
        RateLimiter::clear($this->rateLimitKey($userId, $conversationId));

        return ['ok' => true];
    }

    /**
     * @return array{ok:bool, error:string, retry_after:int, status_code:int}|null
     */
    private function checkRateAndCooldown(ChatConversationLock $lock, int $userId, int $conversationId): ?array
    {
        if ($lock->locked_until && $lock->locked_until->isFuture()) {
            $retryAfter = max(1, (int) now()->diffInSeconds($lock->locked_until, false));
            return [
                'ok' => false,
                'status_code' => 429,
                'retry_after' => $retryAfter,
                'error' => "Too many incorrect PIN attempts. Try again in {$retryAfter} seconds.",
            ];
        }

        $rateKey = $this->rateLimitKey($userId, $conversationId);
        $maxPerMinute = max(3, (int) config('marketplace.messages.lock_max_attempts', 5));
        if (RateLimiter::tooManyAttempts($rateKey, $maxPerMinute)) {
            $retryAfter = max(1, (int) RateLimiter::availableIn($rateKey));
            return [
                'ok' => false,
                'status_code' => 429,
                'retry_after' => $retryAfter,
                'error' => "Too many incorrect PIN attempts. Try again in {$retryAfter} seconds.",
            ];
        }

        return null;
    }

    /**
     * @return array{ok:bool, error:string, retry_after?:int, remaining_attempts:int, status_code:int}
     */
    private function recordFailedAttempt(ChatConversationLock $lock, int $userId, int $conversationId): array
    {
        $maxAttempts = max(3, (int) config('marketplace.messages.lock_max_attempts', 5));
        $baseCooldown = max(15, (int) config('marketplace.messages.lock_cooldown_seconds', 60));

        $rateKey = $this->rateLimitKey($userId, $conversationId);
        RateLimiter::hit($rateKey, $baseCooldown);

        $attempts = (int) $lock->failed_attempts + 1;
        $lockedUntil = null;
        $retryAfter = null;

        if ($attempts >= $maxAttempts) {
            $multiplier = (int) min(5, max(1, intdiv($attempts, $maxAttempts)));
            $cooldown = $baseCooldown * $multiplier;
            $lockedUntil = now()->addSeconds($cooldown);
            $retryAfter = $cooldown;
        }

        $lock->forceFill([
            'failed_attempts' => $attempts,
            'locked_until' => $lockedUntil,
        ])->save();

        $remaining = max(0, $maxAttempts - $attempts);
        if ($retryAfter !== null) {
            return [
                'ok' => false,
                'status_code' => 429,
                'retry_after' => $retryAfter,
                'remaining_attempts' => 0,
                'error' => "Too many incorrect PIN attempts. Locked for {$retryAfter} seconds.",
            ];
        }

        return [
            'ok' => false,
            'status_code' => 422,
            'remaining_attempts' => $remaining,
            'error' => "Incorrect PIN. {$remaining} attempt" . ($remaining === 1 ? '' : 's') . ' remaining before cooldown.',
        ];
    }

    private function rateLimitKey(int $userId, int $conversationId): string
    {
        return "chat_pin_attempt:{$userId}:{$conversationId}";
    }

    private function tokenCacheKey(string $tokenHash): string
    {
        return "chat_unlock_token:{$tokenHash}";
    }

    private function userTokensIndexKey(int $userId, int $conversationId): string
    {
        return "chat_unlock_index:{$userId}:{$conversationId}";
    }
}
