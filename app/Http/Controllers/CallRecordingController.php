<?php

namespace App\Http\Controllers;

use App\Models\CallRecording;
use App\Services\CallRecordingService;
use App\Services\CallSignalingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CallRecordingController extends Controller
{
    public function __construct(
        private readonly CallRecordingService $recordingService,
        private readonly CallSignalingService $signalingService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $userId = (int) ($user?->id ?? 0);
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        if (!$user->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Call recordings are stored in server storage only.'], 403)
                ->header('Cache-Control', 'private, no-store');
        }

        $recordings = $this->recordingService->listForUser($userId, $request->only([
            'type',
            'conversation_id',
            'date_from',
            'date_to',
            'search',
        ]), true);

        return response()->json([
            'success' => true,
            'data' => $recordings,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function requestConsent(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $result = $this->recordingService->requestConsent($callUuid, $userId);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Unable to request recording consent.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function respondConsent(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $decision = strtolower(trim((string) $request->input('decision', '')));
        $result = $this->recordingService->respondConsent($callUuid, $userId, $decision);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Unable to update recording consent.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function stopRecording(Request $request, string $callUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $result = $this->recordingService->stopRecording($callUuid, $userId);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Unable to stop recording.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'call' => $this->signalingService->serializeCall($result['session'], $userId),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function initUpload(Request $request): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $result = $this->recordingService->initUpload($userId, $request->only([
            'call_uuid',
            'media_type',
            'mime_type',
            'total_chunks',
            'total_bytes',
        ]));

        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Unable to initialize recording upload.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'recording_uuid' => $result['recording']->recording_uuid,
            'upload_uuid' => $result['upload_session']->upload_uuid,
            'total_chunks' => (int) $result['upload_session']->total_chunks,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function uploadChunk(Request $request, string $uploadUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $chunkIndex = (int) $request->input('chunk_index', -1);
        $binary = '';

        if ($request->hasFile('chunk')) {
            $file = $request->file('chunk');
            if (!$file || !$file->isValid()) {
                return response()->json(['success' => false, 'error' => 'Invalid chunk file upload.'], 422);
            }
            $binary = (string) file_get_contents($file->getRealPath());
        } else {
            $binary = (string) $request->getContent();
        }

        $result = $this->recordingService->storeChunk($uploadUuid, $userId, $chunkIndex, $binary);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Chunk upload failed.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        $session = $result['upload_session'];
        return response()->json([
            'success' => true,
            'chunk_index' => $chunkIndex,
            'received_chunks' => count($session->received_chunks_json ?? []),
            'total_chunks' => (int) $session->total_chunks,
            'received_bytes' => (int) $session->received_bytes,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function finalizeUpload(Request $request, string $uploadUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $durationSeconds = max(0, (int) $request->input('duration_seconds', 0));
        $result = $this->recordingService->finalizeUpload($uploadUuid, $userId, $durationSeconds);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Recording finalization failed.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        $rec = $result['recording'];
        return response()->json([
            'success' => true,
            'recording' => [
                'recording_uuid' => $rec->recording_uuid,
                'media_type' => $rec->media_type,
                'mime_type' => $rec->mime_type,
                'file_size_bytes' => (int) $rec->file_size_bytes,
                'duration_seconds' => (int) $rec->duration_seconds,
                'status' => $rec->status,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function abortUpload(Request $request, string $uploadUuid): JsonResponse
    {
        $userId = (int) Auth::id();
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $ok = $this->recordingService->abortUpload($uploadUuid, $userId);
        return response()->json(['success' => $ok], $ok ? 200 : 404)->header('Cache-Control', 'private, no-store');
    }

    /**
     * Authenticated private HTTP Range streaming for video/audio playback.
     */
    public function stream(Request $request, string $recordingUuid): Response
    {
        $user = Auth::user();
        $userId = (int) ($user?->id ?? 0);
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        if (!$user->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Call recordings are not exposed to frontend users.'], 403);
        }

        $recording = CallRecording::query()->where('recording_uuid', $recordingUuid)->first();
        if (!$recording || $recording->status !== 'ready' || $recording->deleted_at !== null) {
            return response()->json(['success' => false, 'error' => 'Recording not found or access denied.'], 404);
        }

        $disk = Storage::disk($recording->storage_disk ?: 'local');
        if (!$recording->storage_path || !$disk->exists($recording->storage_path)) {
            return response()->json(['success' => false, 'error' => 'Recording media file no longer exists.'], 404);
        }

        $absPath = $disk->path($recording->storage_path);
        $size = (int) filesize($absPath);
        if ($size <= 0) {
            return response()->json(['success' => false, 'error' => 'Recording file is empty.'], 404);
        }

        $mime = $recording->mime_type ?: 'video/webm';
        $rangeHeader = $request->header('Range');

        if ($rangeHeader && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
            $start = $matches[1] !== '' ? (int) $matches[1] : 0;
            $end = $matches[2] !== '' ? (int) $matches[2] : ($size - 1);

            if ($matches[1] === '' && $matches[2] !== '') {
                $suffixLength = (int) $matches[2];
                $start = max(0, $size - $suffixLength);
                $end = $size - 1;
            }

            if ($start >= $size || $end >= $size || $start > $end) {
                return response('', 416, [
                    'Content-Range' => "bytes */{$size}",
                    'Accept-Ranges' => 'bytes',
                    'Cache-Control' => 'private, no-store',
                ]);
            }

            $length = $end - $start + 1;
            return response()->stream(function () use ($absPath, $start, $length) {
                $handle = fopen($absPath, 'rb');
                if ($handle === false) {
                    return;
                }
                fseek($handle, $start);
                $remaining = $length;
                while ($remaining > 0 && !feof($handle)) {
                    $chunk = fread($handle, min(8192, $remaining));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    echo $chunk;
                    $remaining -= strlen($chunk);
                }
                fclose($handle);
            }, 206, [
                'Content-Type' => $mime,
                'Content-Length' => (string) $length,
                'Content-Range' => "bytes {$start}-{$end}/{$size}",
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->stream(function () use ($absPath) {
            $handle = fopen($absPath, 'rb');
            if ($handle === false) {
                return;
            }
            while (!feof($handle)) {
                $chunk = fread($handle, 8192);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) $size,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Request $request, string $recordingUuid): Response
    {
        $user = Auth::user();
        $userId = (int) ($user?->id ?? 0);
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        if (!$user->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Call recordings are not exposed to frontend users.'], 403);
        }

        $recording = CallRecording::query()->where('recording_uuid', $recordingUuid)->first();
        if (!$recording || $recording->status !== 'ready' || $recording->deleted_at !== null) {
            return response()->json(['success' => false, 'error' => 'Recording not found or access denied.'], 404);
        }

        $disk = Storage::disk($recording->storage_disk ?: 'local');
        if (!$recording->storage_path || !$disk->exists($recording->storage_path)) {
            return response()->json(['success' => false, 'error' => 'Recording file missing.'], 404);
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) ($recording->original_filename ?: ('recording-' . $recording->recording_uuid . '.webm')));

        return response()->download($disk->path($recording->storage_path), $safeName, [
            'Content-Type' => $recording->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, string $recordingUuid): JsonResponse
    {
        $user = Auth::user();
        $userId = (int) ($user?->id ?? 0);
        if ($userId <= 0) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        if (!$user->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Call recordings are managed from server storage only.'], 403);
        }

        $result = $this->recordingService->deleteRecording($recordingUuid, $userId, true);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Could not delete recording.',
            ], $result['status_code'] ?? 422)->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'deleted' => true,
        ])->header('Cache-Control', 'private, no-store');
    }
}
