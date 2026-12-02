<?php

namespace Tests\Feature;

use App\Models\CallRecording;
use App\Models\CallRecordingUploadSession;
use App\Models\CallSession;
use App\Models\ChatConversationLock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class K71MessagesCallRecordingLockTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;
    private User $bob;
    private User $intruder;
    private int $conversationId;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->alice = User::factory()->create([
            'username' => 'alice_k71',
            'first_name' => 'Alice',
            'last_name' => 'Sharma',
        ]);

        $this->bob = User::factory()->create([
            'username' => 'bob_k71',
            'first_name' => 'Bob',
            'last_name' => 'Verma',
        ]);

        $this->intruder = User::factory()->create([
            'username' => 'mallory_k71',
            'first_name' => 'Mallory',
            'last_name' => 'Intruder',
        ]);

        $u1 = min($this->alice->id, $this->bob->id);
        $u2 = max($this->alice->id, $this->bob->id);

        $this->conversationId = (int) DB::table('chat_conversations')->insertGetId([
            'user_one_id' => $u1,
            'user_two_id' => $u2,
            'status' => 'accepted',
            'requested_by' => $this->alice->id,
            'last_message_at' => now()->toDateTimeString(),
        ]);

        DB::table('chat_messages')->insert([
            'conversation_id' => $this->conversationId,
            'sender_id' => $this->bob->id,
            'body' => 'Secret message body 9912',
            'is_read' => 0,
            'created_at' => now()->toDateTimeString(),
        ]);
    }

    public function test_messages_page_renders_with_lock_call_and_recording_controls(): void
    {
        $response = $this->actingAs($this->alice)->get(route('messages.index'));

        $response->assertStatus(200);
        $response->assertSee('headerVoiceCallBtn', false);
        $response->assertSee('headerVideoCallBtn', false);
        $response->assertDontSee('tabRecordingsBtn', false);
        $response->assertDontSee('k71RecordingsPane', false);
        $response->assertSee('k71LockedChatPopupModal', false);
        $response->assertSee('k71PinSetupModal', false);
        $response->assertSee('k71PinUnlockModal', false);
        $response->assertSee('k71ActiveCallOverlay', false);
        $response->assertDontSee('k71CallAudioOutputBtn', false);
        $response->assertDontSee('k71CallRecordBtn', false);
        $response->assertDontSee('k71RecordingConsentPrompt', false);
        $response->assertDontSee('k71RecordingPlayerModal', false);
        $response->assertDontSee('k71RecordingDeleteConfirmModal', false);
    }

    public function test_chat_pin_lock_creation_leading_zeroes_and_isolation(): void
    {
        // Mismatched confirmation fails
        $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/lock', [
                'conversation_id' => $this->conversationId,
                'pin' => '0042',
                'confirm_pin' => '0043',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Matching 4-digit PIN with leading zeroes succeeds & stores hash only
        $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/lock', [
                'conversation_id' => $this->conversationId,
                'pin' => '0042',
                'confirm_pin' => '0042',
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'is_locked' => true]);

        $lock = ChatConversationLock::query()
            ->where('user_id', $this->alice->id)
            ->where('conversation_id', $this->conversationId)
            ->first();

        $this->assertNotNull($lock);
        $this->assertNotSame('0042', $lock->pin_hash);
        $this->assertTrue(password_verify('0042', $lock->pin_hash));

        // Unrelated user cannot lock or inspect someone else's conversation
        $this->actingAs($this->intruder)
            ->postJson('/chat/api/locks/lock', [
                'conversation_id' => $this->conversationId,
                'pin' => '1234',
                'confirm_pin' => '1234',
            ])
            ->assertStatus(404);

        // Bob (other participant) does NOT have lock on his side unless Bob sets his own lock
        $bobMsgs = $this->actingAs($this->bob)
            ->getJson('/chat/api/messages?conversation_id=' . $this->conversationId);
        $bobMsgs->assertOk()->assertJsonPath('success', true);
    }

    public function test_locked_chat_masks_preview_blocks_apis_rate_limits_and_revokes_on_close(): void
    {
        $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/lock', [
                'conversation_id' => $this->conversationId,
                'pin' => '0042',
                'confirm_pin' => '0042',
            ])
            ->assertOk();

        // Conversation list masks message body and exposes is_locked
        $convRes = $this->actingAs($this->alice)->getJson('/chat/api/conversations?tab=primary');
        $convRes->assertOk()
            ->assertJsonPath('data.0.is_locked', true)
            ->assertJsonPath('data.0.last_message.body', 'Locked conversation');
        $this->assertStringNotContainsString('Secret message body 9912', $convRes->getContent());

        // Direct API calls to fetch/send/react without unlock token fail with 423 Locked
        $this->actingAs($this->alice)
            ->getJson('/chat/api/messages?conversation_id=' . $this->conversationId)
            ->assertStatus(423)
            ->assertJson(['success' => false, 'locked' => true]);

        $this->actingAs($this->alice)
            ->postJson('/chat/api/send', [
                'conversation_id' => $this->conversationId,
                'message' => 'Should be blocked',
            ])
            ->assertStatus(423);

        // Incorrect attempts trigger server-side cooldown (429)
        $max = (int) config('marketplace.messages.lock_max_attempts', 5);
        for ($i = 1; $i < $max; $i++) {
            $this->actingAs($this->alice)
                ->postJson('/chat/api/locks/verify', [
                    'conversation_id' => $this->conversationId,
                    'pin' => '9999',
                ])
                ->assertStatus(422);
        }

        $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/verify', [
                'conversation_id' => $this->conversationId,
                'pin' => '9999',
            ])
            ->assertStatus(429);

        // Cooldown expires cleanly
        ChatConversationLock::query()
            ->where('user_id', $this->alice->id)
            ->where('conversation_id', $this->conversationId)
            ->update(['failed_attempts' => 0, 'locked_until' => null]);

        // Even while previous rate limiter cache exists, clear for clean verification test
        \Illuminate\Support\Facades\RateLimiter::clear("chat_pin_attempt:{$this->alice->id}:{$this->conversationId}");

        // Unlock with '0042' succeeds and issues temporary unlock token
        $verifyRes = $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/verify', [
                'conversation_id' => $this->conversationId,
                'pin' => '0042',
            ]);
        $verifyRes->assertOk()->assertJsonPath('success', true);
        $token = $verifyRes->json('unlock_token');
        $this->assertNotEmpty($token);

        // Authorized API fetch & send work with X-Chat-Unlock-Token
        $unlockedFetch = $this->actingAs($this->alice)
            ->withHeader('X-Chat-Unlock-Token', $token)
            ->getJson('/chat/api/messages?conversation_id=' . $this->conversationId);
        $unlockedFetch->assertOk();
        $this->assertStringContainsString('Secret message body 9912', $unlockedFetch->getContent());
        $this->assertStringContainsString('no-store', (string) $unlockedFetch->headers->get('Cache-Control'));

        $this->actingAs($this->alice)
            ->withHeader('X-Chat-Unlock-Token', $token)
            ->postJson('/chat/api/send', [
                'conversation_id' => $this->conversationId,
                'message' => 'Authorized reply inside popup',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Closing popup revokes token immediately -> subsequent fetch returns 423 again
        $this->actingAs($this->alice)
            ->withHeader('X-Chat-Unlock-Token', $token)
            ->postJson('/chat/api/locks/revoke', [
                'conversation_id' => $this->conversationId,
            ])
            ->assertOk();

        $this->actingAs($this->alice)
            ->withHeader('X-Chat-Unlock-Token', $token)
            ->getJson('/chat/api/messages?conversation_id=' . $this->conversationId)
            ->assertStatus(423);

        // Removing lock rejects wrong PIN and removes on valid PIN
        $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/remove', [
                'conversation_id' => $this->conversationId,
                'pin' => '1111',
            ])
            ->assertStatus(422);

        $this->actingAs($this->alice)
            ->postJson('/chat/api/locks/remove', [
                'conversation_id' => $this->conversationId,
                'pin' => '0042',
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'is_locked' => false]);

        $this->actingAs($this->alice)
            ->getJson('/chat/api/messages?conversation_id=' . $this->conversationId)
            ->assertOk();
    }

    public function test_voice_and_video_call_signaling_lifecycle_and_authorization(): void
    {
        // Voice call initiate
        $initRes = $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/initiate', [
                'conversation_id' => $this->conversationId,
                'call_type' => 'voice',
            ]);
        $initRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('call.status', 'ringing')
            ->assertJsonPath('call.call_type', 'voice');

        $callUuid = $initRes->json('call.call_uuid');
        $this->assertNotEmpty($initRes->json('ice_servers'));

        // Busy enforcement while another user tries calling Alice or Bob during ringing/active
        $otherConvId = (int) DB::table('chat_conversations')->insertGetId([
            'user_one_id' => min($this->alice->id, $this->intruder->id),
            'user_two_id' => max($this->alice->id, $this->intruder->id),
            'status' => 'accepted',
            'requested_by' => $this->intruder->id,
            'last_message_at' => now()->toDateTimeString(),
        ]);

        $this->actingAs($this->intruder)
            ->postJson('/chat/api/calls/initiate', [
                'conversation_id' => $otherConvId,
                'call_type' => 'video',
            ])
            ->assertStatus(409);

        // Intruder cannot poll or accept Alice/Bob's call
        $this->actingAs($this->intruder)
            ->getJson('/chat/api/calls/' . $callUuid . '/state')
            ->assertStatus(404);
        $this->actingAs($this->intruder)
            ->postJson('/chat/api/calls/' . $callUuid . '/accept')
            ->assertStatus(404);

        // Bob sees incoming call via poll and accepts
        $this->actingAs($this->bob)
            ->getJson('/chat/api/calls/poll')
            ->assertOk()
            ->assertJsonPath('incoming_call.call_uuid', $callUuid);

        $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/' . $callUuid . '/accept')
            ->assertOk()
            ->assertJsonPath('call.status', 'active');

        // Offer -> Answer -> ICE Candidate exchange preserving exact WebRTC CRLF endings
        $rawOfferSdp = "v=0\r\no=- 1 2 IN IP4 127.0.0.1\r\na=sendrecv\r\n";
        $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/' . $callUuid . '/signal', [
                'signal_type' => 'offer',
                'payload' => ['type' => 'offer', 'sdp' => $rawOfferSdp],
            ])
            ->assertOk();

        $bobPoll = $this->actingAs($this->bob)
            ->getJson('/chat/api/calls/poll?call_uuid=' . $callUuid . '&after_signal_id=0');
        $bobPoll->assertOk()
            ->assertJsonPath('signals.0.signal_type', 'offer')
            ->assertJsonPath('signals.0.payload.sdp', $rawOfferSdp);

        $rawAnswerSdp = "v=0\r\no=- 3 4 IN IP4 127.0.0.1\r\na=sendrecv\r\n";
        $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/' . $callUuid . '/signal', [
                'signal_type' => 'answer',
                'payload' => ['type' => 'answer', 'sdp' => $rawAnswerSdp],
            ])
            ->assertOk();

        $alicePoll = $this->actingAs($this->alice)
            ->getJson('/chat/api/calls/poll?call_uuid=' . $callUuid . '&after_signal_id=0');
        $alicePoll->assertOk()
            ->assertJsonPath('signals.0.signal_type', 'answer')
            ->assertJsonPath('signals.0.payload.sdp', $rawAnswerSdp);

        // End call cleanly
        $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/' . $callUuid . '/end', ['reason' => 'hangup'])
            ->assertOk()
            ->assertJsonPath('call.status', 'ended');

        // Video call initiate + decline flow
        $videoRes = $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/initiate', [
                'conversation_id' => $this->conversationId,
                'call_type' => 'video',
            ]);
        $videoRes->assertOk()->assertJsonPath('call.call_type', 'video');
        $videoUuid = $videoRes->json('call.call_uuid');

        $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/' . $videoUuid . '/decline')
            ->assertOk()
            ->assertJsonPath('call.status', 'declined');
    }

    public function test_mutual_consent_enforcement_private_chunked_upload_range_streaming_download_and_delete(): void
    {
        // Unanswered ringing call under server_archive policy cannot upload yet (403)
        $callUuid = $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/initiate', [
                'conversation_id' => $this->conversationId,
                'call_type' => 'video',
            ])
            ->json('call.call_uuid');

        $this->actingAs($this->alice)
            ->postJson('/chat/api/recordings/upload-init', [
                'call_uuid' => $callUuid,
                'media_type' => 'video',
                'mime_type' => 'video/webm',
                'total_chunks' => 1,
                'total_bytes' => 128,
            ])
            ->assertStatus(403);

        $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/' . $callUuid . '/cancel')
            ->assertOk();

        // When call policy is mutual_consent, explicit consent from both users is still enforced
        config(['marketplace.messages.recording_policy' => 'mutual_consent']);
        $consentCallUuid = $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/initiate', [
                'conversation_id' => $this->conversationId,
                'call_type' => 'video',
            ])
            ->json('call.call_uuid');

        $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/' . $consentCallUuid . '/accept')
            ->assertOk();

        $this->actingAs($this->bob)
            ->postJson('/chat/api/recordings/upload-init', [
                'call_uuid' => $consentCallUuid,
                'media_type' => 'video',
                'mime_type' => 'video/webm',
                'total_chunks' => 1,
                'total_bytes' => 128,
            ])
            ->assertStatus(403);

        $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/' . $consentCallUuid . '/recording/request-consent')
            ->assertOk()
            ->assertJsonPath('call.recording_state', 'consent_requested');

        $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/' . $consentCallUuid . '/recording/consent', ['decision' => 'decline'])
            ->assertOk()
            ->assertJsonPath('call.recording_state', 'declined');

        $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/' . $consentCallUuid . '/end')
            ->assertOk();

        // Default server_archive call (Hostinger File Manager storage without user-facing buttons)
        config(['marketplace.messages.recording_policy' => 'server_archive']);
        $callUuid = $this->actingAs($this->alice)
            ->postJson('/chat/api/calls/initiate', [
                'conversation_id' => $this->conversationId,
                'call_type' => 'video',
            ])
            ->json('call.call_uuid');

        $this->actingAs($this->bob)
            ->postJson('/chat/api/calls/' . $callUuid . '/accept')
            ->assertOk();

        // Spoofed non-media upload fails server MIME validation
        $badInit = $this->actingAs($this->alice)
            ->postJson('/chat/api/recordings/upload-init', [
                'call_uuid' => $callUuid,
                'media_type' => 'video',
                'mime_type' => 'video/webm',
                'total_chunks' => 1,
                'total_bytes' => 30,
            ]);
        $badInit->assertOk();
        $badUploadUuid = $badInit->json('upload_uuid');

        $this->actingAs($this->alice)
            ->call('POST', "/chat/api/recordings/upload-chunk/{$badUploadUuid}?chunk_index=0", [], [], [], [], '<?php echo "evil"; ?>')
            ->assertOk();

        $this->actingAs($this->alice)
            ->postJson("/chat/api/recordings/upload-finalize/{$badUploadUuid}", ['duration_seconds' => 4])
            ->assertStatus(422);

        // Valid 2-chunk WebM EBML video recording upload
        $chunk0 = "\x1A\x45\xDF\xA3" . str_repeat('A', 60);
        $chunk1 = str_repeat('B', 64);
        $totalBytes = strlen($chunk0) + strlen($chunk1);

        $initOk = $this->actingAs($this->alice)
            ->postJson('/chat/api/recordings/upload-init', [
                'call_uuid' => $callUuid,
                'media_type' => 'video',
                'mime_type' => 'video/webm',
                'total_chunks' => 2,
                'total_bytes' => $totalBytes,
            ]);
        $initOk->assertOk();
        $uploadUuid = $initOk->json('upload_uuid');
        $recordingUuid = $initOk->json('recording_uuid');

        $this->actingAs($this->alice)
            ->post('/chat/api/recordings/upload-chunk/' . $uploadUuid, [
                'chunk_index' => 0,
                'chunk' => \Illuminate\Http\UploadedFile::fake()->createWithContent('chunk_0.webm', $chunk0),
            ])
            ->assertOk();
        $this->actingAs($this->alice)
            ->post('/chat/api/recordings/upload-chunk/' . $uploadUuid, [
                'chunk_index' => 1,
                'chunk' => \Illuminate\Http\UploadedFile::fake()->createWithContent('chunk_1.webm', $chunk1),
            ])
            ->assertOk();

        $finRes = $this->actingAs($this->alice)
            ->postJson("/chat/api/recordings/upload-finalize/{$uploadUuid}", ['duration_seconds' => 19]);
        $finRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('recording.status', 'ready')
            ->assertJsonPath('recording.file_size_bytes', $totalBytes);

        $recording = CallRecording::query()->where('recording_uuid', $recordingUuid)->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($recording->storage_path));
        $this->assertStringStartsWith('call-recordings/', $recording->storage_path);
        $this->assertArrayNotHasKey('stream_url', $finRes->json('recording'));
        $this->assertArrayNotHasKey('download_url', $finRes->json('recording'));

        // Frontend users (participants AND outsiders) are blocked (403) from listing, streaming, downloading, or deleting recordings
        foreach ([$this->alice, $this->bob, $this->intruder] as $regularUser) {
            $this->actingAs($regularUser)->getJson('/chat/api/recordings')->assertStatus(403);
            $this->actingAs($regularUser)->get("/chat/api/recordings/{$recordingUuid}/stream")->assertStatus(403);
            $this->actingAs($regularUser)->get("/chat/api/recordings/{$recordingUuid}/download")->assertStatus(403);
            $this->actingAs($regularUser)->deleteJson("/chat/api/recordings/{$recordingUuid}")->assertStatus(403);
        }

        // Admin retains private server-side access, Range streaming & cleanup
        $admin = User::factory()->create(['email' => 'crab.hashir@gmail.com']);

        $this->actingAs($admin)
            ->getJson('/chat/api/recordings?type=video')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.recording_uuid', $recordingUuid);

        $this->actingAs($admin)
            ->getJson('/chat/api/recordings?type=voice')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $rangeRes = $this->actingAs($admin)
            ->get("/chat/api/recordings/{$recordingUuid}/stream", ['HTTP_RANGE' => 'bytes=0-9']);
        $rangeRes->assertStatus(206);
        $this->assertSame("bytes 0-9/{$totalBytes}", $rangeRes->headers->get('Content-Range'));
        $this->assertStringContainsString('no-store', (string) $rangeRes->headers->get('Cache-Control'));

        $this->flushHeaders();
        $dlRes = $this->actingAs($admin)
            ->get("/chat/api/recordings/{$recordingUuid}/download");
        $dlRes->assertOk();
        $this->assertStringContainsString('attachment', (string) $dlRes->headers->get('Content-Disposition'));

        $this->actingAs($admin)
            ->deleteJson("/chat/api/recordings/{$recordingUuid}")
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertFalse(Storage::disk('local')->exists($recording->storage_path));
        $this->actingAs($admin)->get("/chat/api/recordings/{$recordingUuid}/stream")->assertStatus(404);
        $this->actingAs($admin)->get("/chat/api/recordings/{$recordingUuid}/download")->assertStatus(404);
    }

    public function test_retention_and_abandoned_upload_cleanup_command(): void
    {
        $session = CallSession::query()->create([
            'call_uuid' => '11111111-1111-4111-8111-111111111111',
            'conversation_id' => $this->conversationId,
            'caller_id' => $this->alice->id,
            'callee_id' => $this->bob->id,
            'call_type' => 'voice',
            'status' => 'ended',
            'started_at' => now()->subDays(100),
            'ended_at' => now()->subDays(100),
        ]);

        Storage::disk('local')->put('call-recordings/expired-sample.webm', "\x1A\x45\xDF\xA3sample");
        $expiredRec = CallRecording::query()->create([
            'recording_uuid' => '22222222-2222-4222-8222-222222222222',
            'call_session_id' => $session->id,
            'conversation_id' => $this->conversationId,
            'initiator_user_id' => $this->alice->id,
            'participant_ids_json' => [$this->alice->id, $this->bob->id],
            'owner_user_ids_json' => [$this->alice->id, $this->bob->id],
            'media_type' => 'voice',
            'storage_disk' => 'local',
            'storage_path' => 'call-recordings/expired-sample.webm',
            'mime_type' => 'audio/webm',
            'file_size_bytes' => 10,
            'status' => 'ready',
            'retain_until' => now()->subDay(),
        ]);

        $abandonedRec = CallRecording::query()->create([
            'recording_uuid' => '33333333-3333-4333-8333-333333333333',
            'call_session_id' => $session->id,
            'conversation_id' => $this->conversationId,
            'initiator_user_id' => $this->alice->id,
            'participant_ids_json' => [$this->alice->id, $this->bob->id],
            'owner_user_ids_json' => [$this->alice->id, $this->bob->id],
            'media_type' => 'voice',
            'storage_disk' => 'local',
            'storage_path' => 'call-recordings/abandoned.webm',
            'mime_type' => 'audio/webm',
            'status' => 'uploading',
        ]);

        $uploadUuid = '44444444-4444-4444-8444-444444444444';
        Storage::disk('local')->put("call-recordings/tmp/{$uploadUuid}/chunk_0.part", 'orphan');
        $uploadSession = CallRecordingUploadSession::query()->create([
            'upload_uuid' => $uploadUuid,
            'recording_id' => $abandonedRec->id,
            'user_id' => $this->alice->id,
            'total_chunks' => 2,
            'mime_type' => 'audio/webm',
            'status' => 'active',
            'expires_at' => now()->subHour(),
        ]);

        $this->artisan('calls:cleanup-recordings')->assertExitCode(0);

        $this->assertFalse(Storage::disk('local')->exists('call-recordings/expired-sample.webm'));
        $this->assertFalse(Storage::disk('local')->exists("call-recordings/tmp/{$uploadUuid}/chunk_0.part"));
        $this->assertSame('deleted', $expiredRec->fresh()->status);
        $this->assertSame('expired', $uploadSession->fresh()->status);
        $this->assertSame('failed', $abandonedRec->fresh()->status);
    }
}
