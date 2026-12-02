<?php

namespace App\Http\Controllers;

use App\Services\ChatLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ChatLockController extends Controller
{
    public function __construct(private readonly ChatLockService $lockService)
    {
    }

    public function status(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        if ($conversationId <= 0 || !$this->lockService->isParticipant($userId, $conversationId)) {
            return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
        }

        $lock = $this->lockService->getLock($userId, $conversationId);
        $token = $request->header('X-Chat-Unlock-Token') ?: $request->input('unlock_token');

        return response()->json([
            'success' => true,
            'is_locked' => $lock !== null,
            'is_unlocked_for_session' => $lock ? $this->lockService->hasValidUnlockToken($userId, $conversationId, $token) : true,
            'locked_until' => $lock?->locked_until?->isFuture() ? $lock->locked_until->toIso8601String() : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function lock(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        $pin = (string) $request->input('pin', '');
        $confirmPin = (string) $request->input('confirm_pin', '');

        try {
            $lock = $this->lockService->setPin($userId, $conversationId, $pin, $confirmPin);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $firstMessage = collect($errors)->flatten()->first() ?: 'Invalid PIN.';
            $status = isset($errors['conversation_id']) ? 404 : 422;

            return response()->json([
                'success' => false,
                'error' => $firstMessage,
                'errors' => $errors,
            ], $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Chat locked with a 4-digit PIN.',
            'conversation_id' => (int) $lock->conversation_id,
            'is_locked' => true,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        $pin = (string) $request->input('pin', '');

        $result = $this->lockService->verifyPinAndIssueToken($userId, $conversationId, $pin);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Verification failed.',
                'retry_after' => $result['retry_after'] ?? null,
                'remaining_attempts' => $result['remaining_attempts'] ?? null,
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'conversation_id' => $conversationId,
            'unlock_token' => $result['unlock_token'],
            'expires_in' => $result['expires_in'],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function revoke(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        $token = $request->header('X-Chat-Unlock-Token') ?: $request->input('unlock_token');

        if ($conversationId > 0) {
            $this->lockService->revokeToken($token, $userId, $conversationId);
        }

        return response()->json([
            'success' => true,
            'revoked' => true,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function remove(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        $pin = (string) $request->input('pin', '');

        $result = $this->lockService->removeLock($userId, $conversationId, $pin);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Unable to remove chat lock.',
                'retry_after' => $result['retry_after'] ?? null,
                'remaining_attempts' => $result['remaining_attempts'] ?? null,
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'message' => 'Chat lock removed.',
            'conversation_id' => $conversationId,
            'is_locked' => false,
        ])->header('Cache-Control', 'private, no-store');
    }
}
