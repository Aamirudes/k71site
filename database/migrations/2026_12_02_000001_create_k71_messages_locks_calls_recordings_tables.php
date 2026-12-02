<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chat_conversation_locks')) {
            Schema::create('chat_conversation_locks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('conversation_id');
                $table->string('pin_hash', 255);
                $table->unsignedInteger('failed_attempts')->default(0);
                $table->timestamp('locked_until')->nullable();
                $table->timestamp('last_unlocked_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'conversation_id'], 'chat_conv_lock_user_conv_unique');
                $table->index(['conversation_id', 'user_id'], 'chat_conv_lock_conv_user_idx');
            });
        }

        if (!Schema::hasTable('call_sessions')) {
            Schema::create('call_sessions', function (Blueprint $table) {
                $table->id();
                $table->uuid('call_uuid')->unique();
                $table->unsignedBigInteger('conversation_id');
                $table->unsignedBigInteger('caller_id');
                $table->unsignedBigInteger('callee_id');
                $table->string('call_type', 16)->default('voice'); // voice | video
                $table->string('status', 24)->default('ringing'); // ringing | active | ended | declined | missed | cancelled | busy | failed
                $table->string('recording_policy', 32)->default('mutual_consent');
                $table->string('recording_state', 32)->default('not_started'); // not_started | consent_requested | recording | finalizing | saved | declined | failed
                $table->unsignedBigInteger('recording_initiator_id')->nullable();
                $table->string('caller_consent_status', 24)->default('none'); // none | pending | consented | declined | withdrawn
                $table->string('callee_consent_status', 24)->default('none');
                $table->timestamp('caller_consented_at')->nullable();
                $table->timestamp('callee_consented_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('answered_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('end_reason', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamps();

                $table->index(['conversation_id', 'status'], 'call_sessions_conv_status_idx');
                $table->index(['caller_id', 'status'], 'call_sessions_caller_status_idx');
                $table->index(['callee_id', 'status'], 'call_sessions_callee_status_idx');
            });
        }

        if (!Schema::hasTable('call_signals')) {
            Schema::create('call_signals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('call_session_id');
                $table->unsignedBigInteger('sender_id');
                $table->unsignedBigInteger('recipient_id');
                $table->string('signal_type', 32); // offer | answer | ice_candidate | renegotiate | media_state | recording_sync
                $table->json('payload_json')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();

                $table->index(['call_session_id', 'recipient_id', 'id'], 'call_signals_session_rec_idx');
                $table->index(['recipient_id', 'delivered_at'], 'call_signals_rec_deliv_idx');
            });
        }

        if (!Schema::hasTable('call_recordings')) {
            Schema::create('call_recordings', function (Blueprint $table) {
                $table->id();
                $table->uuid('recording_uuid')->unique();
                $table->unsignedBigInteger('call_session_id');
                $table->unsignedBigInteger('conversation_id');
                $table->unsignedBigInteger('initiator_user_id');
                $table->json('participant_ids_json');
                $table->json('owner_user_ids_json');
                $table->string('media_type', 16)->default('voice'); // voice | video
                $table->string('storage_disk', 32)->default('local');
                $table->string('storage_path', 512);
                $table->string('original_filename', 255)->nullable();
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size_bytes')->default(0);
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('status', 24)->default('uploading'); // uploading | validating | ready | failed | deleted
                $table->string('consent_status', 32)->default('mutual_consented');
                $table->json('consent_snapshot_json')->nullable();
                $table->string('failure_reason', 255)->nullable();
                $table->timestamp('finalized_at')->nullable();
                $table->timestamp('retain_until')->nullable();
                $table->unsignedBigInteger('deleted_by_user_id')->nullable();
                $table->timestamp('deleted_at')->nullable();
                $table->timestamps();

                $table->index(['conversation_id', 'status'], 'call_rec_conv_status_idx');
                $table->index(['call_session_id', 'status'], 'call_rec_session_status_idx');
                $table->index(['initiator_user_id', 'status'], 'call_rec_init_status_idx');
                $table->index(['status', 'retain_until'], 'call_rec_retain_idx');
            });
        }

        if (!Schema::hasTable('call_recording_upload_sessions')) {
            Schema::create('call_recording_upload_sessions', function (Blueprint $table) {
                $table->id();
                $table->uuid('upload_uuid')->unique();
                $table->unsignedBigInteger('recording_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('total_chunks')->default(1);
                $table->json('received_chunks_json')->nullable();
                $table->unsignedBigInteger('received_bytes')->default(0);
                $table->unsignedBigInteger('total_bytes')->default(0);
                $table->string('mime_type', 120);
                $table->string('status', 24)->default('active'); // active | completed | aborted | expired | failed
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['recording_id', 'status'], 'call_rec_up_rec_status_idx');
                $table->index(['user_id', 'status'], 'call_rec_up_user_status_idx');
                $table->index(['status', 'expires_at'], 'call_rec_up_exp_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_recording_upload_sessions');
        Schema::dropIfExists('call_recordings');
        Schema::dropIfExists('call_signals');
        Schema::dropIfExists('call_sessions');
        Schema::dropIfExists('chat_conversation_locks');
    }
};
