<?php

namespace App\Http\Controllers;

use App\Services\CallSignalingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CallSignalingController extends Controller
{
    public function __construct(private readonly CallSignalingService $signalingService)
    {
    }

    public function initiate(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        $callType = strtolower(trim((string) $request->input('call_type', 'voice')));

        $result = $this->signalingService->initiateCall($userId, $conversationId, $callType);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Failed to start call.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
            'ice_servers' => $result['ice_servers'],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function poll(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $activeCallUuid = $request->input('call_uuid');
        $afterSignalId = max(0, (int) $request->input('after_signal_id', 0));

        $payload = $this->signalingService->pollForUser(
            $userId,
            is_string($activeCallUuid) ? $activeCallUuid : null,
            $afterSignalId
        );

        return response()->json([
            'success' => true,
            'incoming_call' => $payload['incoming_call'],
            'active_call' => $payload['active_call'],
            'signals' => $payload['signals'],
            'ice_servers' => $payload['ice_servers'],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function state(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $this->signalingService->expireStaleRingingCalls();
        $session = $this->signalingService->findAuthorizedCall($callUuid, $userId);
        if (!$session) {
            return response()->json(['success' => false, 'error' => 'Call session not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($session, $userId),
            'ice_servers' => $this->signalingService->resolveIceServers(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function accept(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $result = $this->signalingService->acceptCall($callUuid, $userId);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Could not accept call.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
            'ice_servers' => $result['ice_servers'],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function decline(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $result = $this->signalingService->declineCall($callUuid, $userId);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Could not decline call.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $result = $this->signalingService->cancelCall($callUuid, $userId);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Could not cancel call.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function end(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $reason = (string) $request->input('reason', 'hangup');
        $result = $this->signalingService->endCall($callUuid, $userId, $reason);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Could not end call.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function signal(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        // Decode raw JSON directly so Laravel TrimStrings / ConvertEmptyStringsToNull
        // never strips mandatory trailing CRLF (\r\n) from WebRTC SDP or mutates ICE candidates.
        $rawJson = json_decode((string) $request->getContent(), true);
        if (is_array($rawJson)) {
            $signalType = trim((string) ($rawJson['signal_type'] ?? $request->input('signal_type', '')));
            $payload = is_array($rawJson['payload'] ?? null) ? $rawJson['payload'] : [];
        } else {
            $signalType = trim((string) $request->input('signal_type', ''));
            $payload = $request->input('payload', []);
            if (!is_array($payload)) {
                $payload = [];
            }
        }

        $result = $this->signalingService->storeSignal($callUuid, $userId, $signalType, $payload);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Signal failed.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'signal_id' => (int) $result['signal']->id,
        ])->header('Cache-Control', 'private, no-store');
    }
}
