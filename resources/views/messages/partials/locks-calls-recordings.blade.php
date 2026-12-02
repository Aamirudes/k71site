{{-- K71 Messages Extensions: 4-Digit Chat PIN Lock, WebRTC Voice/Video Calls, Consent Call Recording & Private Playback Library --}}
<style>
    .k71-badge-lock {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        background: rgba(201, 162, 74, 0.16);
        color: #b45309;
        margin-left: 6px;
        flex-shrink: 0;
    }
    .dark .k71-badge-lock {
        background: rgba(236, 210, 243, 0.16);
        color: #ECD2F3;
    }
    .k71-locked-preview {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-style: italic;
        opacity: 0.85;
    }
    .k71-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1200;
        background: rgba(10, 8, 16, 0.72);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .k71-modal-backdrop.open {
        display: flex;
    }
    .k71-dialog-card {
        width: 100%;
        max-width: 400px;
        background: var(--glass-card, #ffffff);
        color: var(--color-text-main, #111827);
        border: 1px solid var(--glass-border, rgba(148, 163, 184, 0.28));
        border-radius: 24px;
        box-shadow: 0 28px 70px rgba(0, 0, 0, 0.35);
        padding: 24px;
        position: relative;
    }
    .k71-pin-input {
        width: 100%;
        font-size: 26px;
        letter-spacing: 0.45em;
        text-align: center;
        padding: 14px 16px;
        border-radius: 16px;
        border: 1.5px solid var(--glass-border, rgba(148, 163, 184, 0.4));
        background: rgba(148, 163, 184, 0.08);
        color: var(--color-text-main, #111827);
        font-weight: 800;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .k71-pin-input:focus {
        border-color: #C9A24A;
        box-shadow: 0 0 0 3px rgba(201, 162, 74, 0.18);
    }
    .k71-btn-primary {
        width: 100%;
        padding: 12px 18px;
        border-radius: 14px;
        border: none;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        background: linear-gradient(135deg, #1A1018 0%, #3B1E47 100%);
        color: #ECD2F3;
        transition: transform 0.15s, opacity 0.15s;
    }
    .k71-btn-primary:hover {
        opacity: 0.94;
    }
    .k71-btn-primary:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .k71-btn-secondary {
        width: 100%;
        padding: 11px 16px;
        border-radius: 14px;
        border: 1px solid var(--glass-border, rgba(148, 163, 184, 0.35));
        background: transparent;
        color: var(--color-text-main, #111827);
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
    }
    .k71-btn-danger {
        padding: 11px 16px;
        border-radius: 14px;
        border: none;
        background: #dc2626;
        color: #ffffff;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
    }
    /* Responsive Locked Chat Popup */
    .k71-locked-popup-shell {
        width: 100%;
        max-width: 900px;
        height: min(88vh, 780px);
        background: var(--glass-bg, #ffffff);
        border: 1px solid var(--glass-border, rgba(148, 163, 184, 0.35));
        border-radius: 26px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 32px 90px rgba(0, 0, 0, 0.45);
    }
    @media (max-width: 768px) {
        .k71-locked-popup-shell {
            height: 94vh;
            border-radius: 18px;
        }
        #k71LockedChatPopupModal {
            padding: 8px;
        }
    }
    .k71-locked-popup-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 16px;
        background: linear-gradient(90deg, rgba(26,16,24,0.95), rgba(59,30,71,0.95));
        color: #ECD2F3;
        font-size: 12.5px;
        font-weight: 700;
        flex-shrink: 0;
    }
    #k71LockedChatPopupMount {
        flex: 1 1 auto;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    /* Call Overlays */
    .k71-call-shell {
        width: 100%;
        max-width: 960px;
        height: min(90vh, 740px);
        border-radius: 28px;
        background: radial-gradient(circle at top right, #2e1538 0%, #120b14 60%, #09060a 100%);
        color: #f8fafc;
        border: 1px solid rgba(236, 210, 243, 0.18);
        box-shadow: 0 36px 96px rgba(0, 0, 0, 0.65);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        position: relative;
    }
    @media (max-width: 640px) {
        .k71-call-shell {
            height: 96vh;
            border-radius: 20px;
        }
    }
    .k71-call-stage {
        flex: 1 1 auto;
        min-height: 0;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    #k71RemoteVideo {
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #09060a;
        display: none;
    }
    #k71LocalVideo {
        position: absolute;
        right: 18px;
        bottom: 18px;
        width: clamp(110px, 24vw, 195px);
        aspect-ratio: 3 / 4;
        object-fit: cover;
        border-radius: 18px;
        border: 2px solid rgba(236, 210, 243, 0.55);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.5);
        background: #1a1018;
        display: none;
        z-index: 4;
    }
    .k71-call-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 16px 20px;
        background: rgba(12, 8, 15, 0.85);
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        flex-shrink: 0;
    }
    .k71-call-ctrl-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 11px 15px;
        border-radius: 9999px;
        border: 1px solid rgba(255, 255, 255, 0.16);
        background: rgba(255, 255, 255, 0.1);
        color: #f8fafc;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s, transform 0.15s;
    }
    .k71-call-ctrl-btn:hover {
        background: rgba(255, 255, 255, 0.2);
    }
    .k71-call-ctrl-btn.is-active {
        background: #ECD2F3;
        color: #1A1018;
        border-color: #ECD2F3;
    }
    .k71-call-ctrl-btn.is-recording {
        background: #dc2626;
        color: #ffffff;
        border-color: #ef4444;
    }
    .k71-call-ctrl-btn.is-hangup {
        background: #e11d48;
        color: #ffffff;
        border-color: #fb7185;
        padding: 11px 20px;
    }
    .k71-rec-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #ffffff;
        animation: k71Pulse 1s infinite ease-in-out;
    }
    @keyframes k71Pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.35; transform: scale(0.8); }
    }
    /* Recordings Library Pane */
    #k71RecordingsPane {
        display: none;
        height: 100%;
        flex-direction: column;
        overflow: hidden;
        padding: 18px 20px;
        gap: 14px;
    }
    .k71-recordings-grid {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding-right: 4px;
    }
    .k71-recording-card {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 16px;
        border-radius: 18px;
        border: 1px solid var(--glass-border, rgba(148, 163, 184, 0.25));
        background: rgba(255, 255, 255, 0.6);
    }
    .dark .k71-recording-card {
        background: rgba(25, 18, 30, 0.72);
    }
</style>

{{-- 1. RESPONSIVE LOCKED CHAT POPUP --}}
<div id="k71LockedChatPopupModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="k71LockedPopupTitle">
    <div class="k71-locked-popup-shell">
        <div class="k71-locked-popup-banner">
            <div style="display:flex;align-items:center;gap:8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span id="k71LockedPopupTitle">Protected Conversation (Unlocked Session)</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <button type="button" id="k71LockedPopupRemoveBtn" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.2);border-radius:10px;padding:5px 10px;font-size:11.5px;font-weight:700;cursor:pointer;">
                    Remove Lock
                </button>
                <button type="button" id="k71LockedPopupCloseBtn" style="background:#ECD2F3;color:#1A1018;border:none;border-radius:10px;padding:5px 12px;font-size:12px;font-weight:800;cursor:pointer;">
                    Lock &amp; Close
                </button>
            </div>
        </div>
        <div id="k71LockedChatPopupMount"></div>
    </div>
</div>

{{-- 2. CREATE & CONFIRM 4-DIGIT PIN MODAL --}}
<div id="k71PinSetupModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="k71PinSetupTitle">
    <div class="k71-dialog-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 id="k71PinSetupTitle" style="margin:0;font-size:18px;font-weight:800;">Lock this chat</h3>
            <button type="button" id="k71PinSetupCancelX" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--color-text-muted);line-height:1;">&times;</button>
        </div>
        <p id="k71PinSetupSubtitle" style="margin:0 0 14px;font-size:13px;color:var(--color-text-muted);line-height:1.45;">
            Enter a 4-digit numeric PIN. Leading zeroes such as 0042 are preserved.
        </p>

        <div id="k71PinSetupStep1">
            <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" id="k71PinCreateInput" class="k71-pin-input" placeholder="••••" aria-label="Enter 4-digit PIN">
            <div id="k71PinCreateError" style="display:none;margin-top:10px;font-size:12.5px;font-weight:700;color:#dc2626;text-align:center;"></div>
            <div style="display:flex;gap:10px;margin-top:18px;">
                <button type="button" id="k71PinSetupCancelBtn" class="k71-btn-secondary">Cancel</button>
                <button type="button" id="k71PinSetupContinueBtn" class="k71-btn-primary">Continue</button>
            </div>
        </div>

        <div id="k71PinSetupStep2" style="display:none;">
            <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" id="k71PinConfirmInput" class="k71-pin-input" placeholder="••••" aria-label="Confirm 4-digit PIN">
            <div id="k71PinConfirmError" style="display:none;margin-top:10px;font-size:12.5px;font-weight:700;color:#dc2626;text-align:center;"></div>
            <div style="display:flex;gap:10px;margin-top:18px;">
                <button type="button" id="k71PinSetupBackBtn" class="k71-btn-secondary">Back</button>
                <button type="button" id="k71PinSetupSaveBtn" class="k71-btn-primary">Lock Chat</button>
            </div>
        </div>
    </div>
</div>

{{-- 3. UNLOCK CHAT MODAL --}}
<div id="k71PinUnlockModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="k71PinUnlockTitle">
    <div class="k71-dialog-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
            <h3 id="k71PinUnlockTitle" style="margin:0;font-size:18px;font-weight:800;">Unlock Chat</h3>
            <button type="button" id="k71PinUnlockCancelX" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--color-text-muted);line-height:1;">&times;</button>
        </div>
        <p id="k71PinUnlockSubtitle" style="margin:0 0 14px;font-size:13px;color:var(--color-text-muted);line-height:1.45;">
            Enter your 4-digit PIN to open this protected conversation.
        </p>
        <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" id="k71PinUnlockInput" class="k71-pin-input" placeholder="••••" aria-label="Enter PIN to unlock">
        <div id="k71PinUnlockError" style="display:none;margin-top:10px;font-size:12.5px;font-weight:700;color:#dc2626;text-align:center;"></div>
        <div style="display:flex;gap:10px;margin-top:18px;">
            <button type="button" id="k71PinUnlockCancelBtn" class="k71-btn-secondary">Cancel</button>
            <button type="button" id="k71PinUnlockSubmitBtn" class="k71-btn-primary">Unlock</button>
        </div>
    </div>
</div>

{{-- 4. REMOVE CHAT LOCK VERIFICATION MODAL --}}
<div id="k71PinRemoveModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="k71PinRemoveTitle">
    <div class="k71-dialog-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
            <h3 id="k71PinRemoveTitle" style="margin:0;font-size:18px;font-weight:800;">Remove Chat Lock</h3>
            <button type="button" id="k71PinRemoveCancelX" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--color-text-muted);line-height:1;">&times;</button>
        </div>
        <p style="margin:0 0 14px;font-size:13px;color:var(--color-text-muted);line-height:1.45;">
            Verify your current 4-digit PIN before removing the lock from this chat.
        </p>
        <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" id="k71PinRemoveInput" class="k71-pin-input" placeholder="••••" aria-label="Current 4-digit PIN">
        <div id="k71PinRemoveError" style="display:none;margin-top:10px;font-size:12.5px;font-weight:700;color:#dc2626;text-align:center;"></div>
        <div style="display:flex;gap:10px;margin-top:18px;">
            <button type="button" id="k71PinRemoveCancelBtn" class="k71-btn-secondary">Cancel</button>
            <button type="button" id="k71PinRemoveSubmitBtn" class="k71-btn-danger" style="width:100%;">Remove Lock</button>
        </div>
    </div>
</div>

{{-- 5. INCOMING VOICE / VIDEO CALL OVERLAY --}}
<div id="k71IncomingCallOverlay" class="k71-modal-backdrop" role="dialog" aria-modal="true" style="z-index:1260;">
    <div class="k71-dialog-card" style="background:linear-gradient(160deg,#1A1018 0%,#2E1638 100%);color:#fff;border-color:rgba(236,210,243,0.28);text-align:center;">
        <div style="font-size:11px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:#ECD2F3;margin-bottom:14px;" id="k71IncomingCallTypeBadge">
            Incoming Voice Call
        </div>
        <img id="k71IncomingCallerAvatar" src="" alt="" style="width:86px;height:86px;border-radius:50%;object-fit:cover;border:3px solid #ECD2F3;margin:0 auto 12px;display:block;">
        <h3 id="k71IncomingCallerName" style="margin:0;font-size:19px;font-weight:800;">Caller</h3>
        <div id="k71IncomingCallerUsername" style="font-size:13px;color:rgba(255,255,255,0.72);margin-top:4px;">&#64;user</div>
        <p style="margin:12px 0 20px;font-size:12px;color:rgba(255,255,255,0.72);">Your microphone and camera remain off until you accept.</p>
        <div style="display:flex;gap:12px;">
            <button type="button" id="k71IncomingDeclineBtn" class="k71-btn-danger" style="flex:1;">Decline</button>
            <button type="button" id="k71IncomingAcceptBtn" style="flex:1;padding:11px 16px;border-radius:14px;border:none;background:#10b981;color:#fff;font-weight:800;font-size:14px;cursor:pointer;">Accept</button>
        </div>
    </div>
</div>

{{-- 6. ACTIVE VOICE / VIDEO CALL OVERLAY --}}
<div id="k71ActiveCallOverlay" class="k71-modal-backdrop" role="dialog" aria-modal="true" style="z-index:1250;">
    <div class="k71-call-shell">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:rgba(0,0,0,0.35);border-bottom:1px solid rgba(255,255,255,0.08);gap:12px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:10px;">
                <span id="k71CallModePill" style="font-size:11px;font-weight:800;text-transform:uppercase;padding:4px 10px;border-radius:9999px;background:rgba(236,210,243,0.18);color:#ECD2F3;">Voice Call</span>
                <strong id="k71CallPeerTitle" style="font-size:15px;">User</strong>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <span id="k71CallRecordingBadge" style="display:none;align-items:center;gap:6px;padding:4px 10px;border-radius:9999px;background:#dc2626;color:#fff;font-size:11.5px;font-weight:800;">
                    <span class="k71-rec-dot"></span>
                    <span id="k71CallRecordingBadgeText">REC</span>
                </span>
                <span id="k71CallStatusTimer" style="font-size:13px;font-weight:700;color:rgba(255,255,255,0.85);">Connecting...</span>
            </div>
        </div>

        <div id="k71CallAlertBanner" style="display:none;padding:10px 18px;background:rgba(220,38,38,0.92);color:#fff;font-size:12.5px;font-weight:700;text-align:center;"></div>

        {{-- Mutual Recording Consent Prompt inside Active Call --}}
        <div id="k71RecordingConsentPrompt" style="display:none;padding:12px 18px;background:rgba(30,41,59,0.96);border-bottom:1px solid rgba(236,210,243,0.28);align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div style="font-size:13px;font-weight:600;color:#f8fafc;">
                <strong id="k71ConsentRequesterLabel">@user</strong> wants to record this call. Both participants must consent before recording begins.
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" id="k71ConsentDeclineBtn" style="padding:7px 14px;border-radius:10px;border:1px solid rgba(255,255,255,0.25);background:transparent;color:#fff;font-size:12.5px;font-weight:700;cursor:pointer;">Decline</button>
                <button type="button" id="k71ConsentAcceptBtn" style="padding:7px 14px;border-radius:10px;border:none;background:#10b981;color:#fff;font-size:12.5px;font-weight:800;cursor:pointer;">Allow Recording</button>
            </div>
        </div>

        <div class="k71-call-stage">
            <video id="k71RemoteVideo" autoplay playsinline></video>
            <video id="k71LocalVideo" autoplay muted playsinline></video>
            <audio id="k71RemoteAudio" autoplay playsinline></audio>

            <div id="k71VoiceStageCard" style="text-align:center;padding:24px;">
                <img id="k71CallPeerAvatar" src="" alt="" style="width:112px;height:112px;border-radius:50%;object-fit:cover;border:3px solid rgba(236,210,243,0.6);box-shadow:0 16px 40px rgba(0,0,0,0.45);margin:0 auto 14px;display:block;">
                <div id="k71CallPeerHeadline" style="font-size:20px;font-weight:800;">User</div>
                <div id="k71CallStageStateText" style="font-size:13.5px;color:rgba(255,255,255,0.72);margin-top:6px;">Calling...</div>
            </div>
        </div>

        <div id="k71UploadProgressBarWrap" style="display:none;padding:8px 20px;background:rgba(15,23,42,0.92);font-size:12px;font-weight:700;color:#ECD2F3;text-align:center;"></div>

        <div class="k71-call-controls">
            <button type="button" id="k71CallMuteBtn" class="k71-call-ctrl-btn">Mute</button>
            <button type="button" id="k71CallAudioOutputBtn" class="k71-call-ctrl-btn" title="Switch audio output">Speaker</button>
            <button type="button" id="k71CallCameraBtn" class="k71-call-ctrl-btn" style="display:none;">Camera Off</button>
            <button type="button" id="k71CallFlipCameraBtn" class="k71-call-ctrl-btn" style="display:none;">Flip Camera</button>
            <button type="button" id="k71CallRecordBtn" class="k71-call-ctrl-btn">Record Call</button>
            <button type="button" id="k71CallWithdrawConsentBtn" class="k71-call-ctrl-btn" style="display:none;">Withdraw Consent</button>
            <button type="button" id="k71CallHangupBtn" class="k71-call-ctrl-btn is-hangup">End Call</button>
        </div>
    </div>
</div>

{{-- 7. INTEGRATED RECORDING PLAYBACK POPUP --}}
<div id="k71RecordingPlayerModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" style="z-index:1240;">
    <div class="k71-dialog-card" style="max-width:680px;padding:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
            <div>
                <h3 id="k71PlayerTitle" style="margin:0;font-size:16px;font-weight:800;">Call Recording</h3>
                <div id="k71PlayerMeta" style="font-size:12px;color:var(--color-text-muted);margin-top:3px;"></div>
            </div>
            <button type="button" id="k71PlayerCloseBtn" style="background:none;border:none;font-size:24px;cursor:pointer;color:var(--color-text-muted);line-height:1;">&times;</button>
        </div>

        <div style="background:#09060a;border-radius:18px;overflow:hidden;padding:8px;">
            <video id="k71PlayerVideo" controls playsinline style="width:100%;max-height:380px;display:none;border-radius:12px;"></video>
            <audio id="k71PlayerAudio" controls style="width:100%;display:none;"></audio>
        </div>

        <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-top:14px;">
            <a id="k71PlayerDownloadLink" href="#" class="k71-btn-secondary" style="width:auto;text-decoration:none;text-align:center;">Download</a>
            <button type="button" id="k71PlayerDeleteBtn" class="k71-btn-danger">Delete Recording</button>
        </div>
    </div>
</div>

{{-- 8. DELETE RECORDING CONFIRMATION MODAL --}}
<div id="k71RecordingDeleteConfirmModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" style="z-index:1270;">
    <div class="k71-dialog-card" style="max-width:390px;">
        <h3 style="margin:0 0 8px;font-size:17px;font-weight:800;">Delete Call Recording?</h3>
        <p style="margin:0 0 18px;font-size:13px;color:var(--color-text-muted);line-height:1.5;">
            This permanently revokes access and removes the stored media file from private storage. This cannot be undone.
        </p>
        <div style="display:flex;gap:10px;">
            <button type="button" id="k71DeleteRecCancelBtn" class="k71-btn-secondary">Cancel</button>
            <button type="button" id="k71DeleteRecConfirmBtn" class="k71-btn-danger" style="width:100%;">Delete Permanently</button>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';

    const CSRF_TOKEN = '{{ csrf_token() }}';
    const CURRENT_USER_ID = {{ (int) auth()->id() }};

    // Per-conversation temporary unlock token map (cleared on popup close!)
    const activeUnlockTokens = {};

    // Wrap window.fetch cleanly so any /chat/api/* call for a locked conversation
    // automatically transmits its temporary unlock token when the protected popup is open.
    const nativeFetch = window.fetch.bind(window);
    window.fetch = function(input, init) {
        const url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
        const options = init ? { ...init } : {};
        if (url && (url.includes('/chat/api/') || url.includes('/api/chat/'))) {
            const activeId = window.K71ChatFeatures && window.K71ChatFeatures.getActiveConversationId
                ? window.K71ChatFeatures.getActiveConversationId()
                : null;
            const token = activeId ? activeUnlockTokens[activeId] : null;
            if (token) {
                const headers = new Headers(options.headers || {});
                if (!headers.has('X-Chat-Unlock-Token')) {
                    headers.set('X-Chat-Unlock-Token', token);
                }
                options.headers = headers;
            }
        }
        return nativeFetch(input, options);
    };

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));
    }

    function jsonHeaders(extra = {}) {
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            ...extra,
        };
    }

    function sanitizePinInput(el) {
        if (!el) return;
        el.addEventListener('input', () => {
            const digits = (el.value || '').replace(/\D/g, '').slice(0, 4);
            if (el.value !== digits) el.value = digits;
        });
    }

    function showErr(el, msg) {
        if (!el) return;
        if (msg) {
            el.textContent = msg;
            el.style.display = 'block';
        } else {
            el.textContent = '';
            el.style.display = 'none';
        }
    }

    // -------------------------------------------------------------------------
    // PART 1: 4-DIGIT CHAT PIN LOCK ENGINE & SECURE POPUP SESSION
    // -------------------------------------------------------------------------
    let activeProtectedConvId = null;
    let setupConvId = null;
    let setupFirstPin = '';
    let unlockTarget = null; // { convId, recId, username }
    let removeTargetConvId = null;

    const lockedPopupModal = document.getElementById('k71LockedChatPopupModal');
    const lockedPopupMount = document.getElementById('k71LockedChatPopupMount');
    const lockedPopupCloseBtn = document.getElementById('k71LockedPopupCloseBtn');
    const lockedPopupRemoveBtn = document.getElementById('k71LockedPopupRemoveBtn');

    const pinSetupModal = document.getElementById('k71PinSetupModal');
    const pinSetupTitle = document.getElementById('k71PinSetupTitle');
    const pinSetupStep1 = document.getElementById('k71PinSetupStep1');
    const pinSetupStep2 = document.getElementById('k71PinSetupStep2');
    const pinCreateInput = document.getElementById('k71PinCreateInput');
    const pinConfirmInput = document.getElementById('k71PinConfirmInput');
    const pinCreateError = document.getElementById('k71PinCreateError');
    const pinConfirmError = document.getElementById('k71PinConfirmError');

    const pinUnlockModal = document.getElementById('k71PinUnlockModal');
    const pinUnlockInput = document.getElementById('k71PinUnlockInput');
    const pinUnlockError = document.getElementById('k71PinUnlockError');
    const pinUnlockSubtitle = document.getElementById('k71PinUnlockSubtitle');

    const pinRemoveModal = document.getElementById('k71PinRemoveModal');
    const pinRemoveInput = document.getElementById('k71PinRemoveInput');
    const pinRemoveError = document.getElementById('k71PinRemoveError');

    [pinCreateInput, pinConfirmInput, pinUnlockInput, pinRemoveInput].forEach(sanitizePinInput);

    function openPinSetupModal(convId, label) {
        setupConvId = convId;
        setupFirstPin = '';
        pinSetupTitle.textContent = 'Lock this chat';
        pinCreateInput.value = '';
        pinConfirmInput.value = '';
        showErr(pinCreateError, '');
        showErr(pinConfirmError, '');
        pinSetupStep1.style.display = 'block';
        pinSetupStep2.style.display = 'none';
        pinSetupModal.classList.add('open');
        setTimeout(() => pinCreateInput.focus(), 40);
    }

    function closePinSetupModal() {
        pinSetupModal.classList.remove('open');
        setupConvId = null;
        setupFirstPin = '';
        pinCreateInput.value = '';
        pinConfirmInput.value = '';
    }

    document.getElementById('k71PinSetupCancelX').addEventListener('click', closePinSetupModal);
    document.getElementById('k71PinSetupCancelBtn').addEventListener('click', closePinSetupModal);
    document.getElementById('k71PinSetupBackBtn').addEventListener('click', () => {
        pinSetupTitle.textContent = 'Lock this chat';
        pinConfirmInput.value = '';
        showErr(pinConfirmError, '');
        pinSetupStep2.style.display = 'none';
        pinSetupStep1.style.display = 'block';
        pinCreateInput.focus();
    });

    document.getElementById('k71PinSetupContinueBtn').addEventListener('click', () => {
        const pin = String(pinCreateInput.value || '');
        if (!/^\d{4}$/.test(pin)) {
            showErr(pinCreateError, 'Please enter a valid 4-digit numeric PIN.');
            return;
        }
        setupFirstPin = pin;
        showErr(pinCreateError, '');
        pinSetupTitle.textContent = 'Confirm your PIN';
        pinSetupStep1.style.display = 'none';
        pinSetupStep2.style.display = 'block';
        pinConfirmInput.value = '';
        setTimeout(() => pinConfirmInput.focus(), 40);
    });

    document.getElementById('k71PinSetupSaveBtn').addEventListener('click', async () => {
        const confirmPin = String(pinConfirmInput.value || '');
        if (!/^\d{4}$/.test(confirmPin)) {
            showErr(pinConfirmError, 'Please enter all 4 digits to confirm.');
            return;
        }
        if (confirmPin !== setupFirstPin) {
            showErr(pinConfirmError, 'PIN entries do not match. Please try again.');
            pinConfirmInput.value = '';
            pinConfirmInput.focus();
            return;
        }
        showErr(pinConfirmError, '');
        const saveBtn = document.getElementById('k71PinSetupSaveBtn');
        saveBtn.disabled = true;
        try {
            const res = await nativeFetch('/chat/api/locks/lock', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({
                    conversation_id: setupConvId,
                    pin: setupFirstPin,
                    confirm_pin: confirmPin,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showErr(pinConfirmError, data.error || 'Could not save lock.');
                return;
            }
            const lockedId = setupConvId;
            closePinSetupModal();
            if (window.K71ChatHooks && window.K71ChatHooks.onConversationLocked) {
                window.K71ChatHooks.onConversationLocked(lockedId);
            }
        } catch (err) {
            showErr(pinConfirmError, 'Network error while saving chat lock.');
        } finally {
            saveBtn.disabled = false;
        }
    });

    function openPinUnlockModal(convId, recId, username) {
        unlockTarget = { convId, recId, username };
        pinUnlockInput.value = '';
        showErr(pinUnlockError, '');
        pinUnlockSubtitle.textContent = `Enter your 4-digit PIN to open @${username || 'user'}.`;
        pinUnlockModal.classList.add('open');
        setTimeout(() => pinUnlockInput.focus(), 40);
    }

    function closePinUnlockModal() {
        pinUnlockModal.classList.remove('open');
        unlockTarget = null;
        pinUnlockInput.value = '';
        showErr(pinUnlockError, '');
    }

    document.getElementById('k71PinUnlockCancelX').addEventListener('click', closePinUnlockModal);
    document.getElementById('k71PinUnlockCancelBtn').addEventListener('click', closePinUnlockModal);
    pinUnlockInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('k71PinUnlockSubmitBtn').click();
        }
    });

    document.getElementById('k71PinUnlockSubmitBtn').addEventListener('click', async () => {
        if (!unlockTarget) return;
        const pin = String(pinUnlockInput.value || '');
        if (!/^\d{4}$/.test(pin)) {
            showErr(pinUnlockError, 'Enter your 4-digit PIN.');
            return;
        }
        const submitBtn = document.getElementById('k71PinUnlockSubmitBtn');
        submitBtn.disabled = true;
        showErr(pinUnlockError, '');

        try {
            const res = await nativeFetch('/chat/api/locks/verify', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({
                    conversation_id: unlockTarget.convId,
                    pin: pin,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success || !data.unlock_token) {
                showErr(pinUnlockError, data.error || 'Incorrect PIN.');
                pinUnlockInput.value = '';
                pinUnlockInput.focus();
                return;
            }

            const target = { ...unlockTarget };
            activeUnlockTokens[target.convId] = data.unlock_token;
            closePinUnlockModal();
            openLockedConversationPopup(target.convId, target.recId);
        } catch (err) {
            showErr(pinUnlockError, 'Network error while verifying PIN.');
        } finally {
            submitBtn.disabled = false;
        }
    });

    function openLockedConversationPopup(convId, recId) {
        const activeChatEl = document.getElementById('glassActiveChat');
        const mainPane = document.getElementById('glassChatPane');
        const emptyStateEl = document.getElementById('glassEmptyState');
        if (!activeChatEl || !lockedPopupMount) return;

        activeProtectedConvId = convId;
        lockedPopupMount.appendChild(activeChatEl);
        if (emptyStateEl) emptyStateEl.style.display = 'flex';
        lockedPopupModal.classList.add('open');

        if (window.K71ChatHooks && window.K71ChatHooks.loadUnlockedConversation) {
            window.K71ChatHooks.loadUnlockedConversation(convId, recId);
        }
    }

    async function closeLockedConversationPopup() {
        const convId = activeProtectedConvId;
        if (!convId && !lockedPopupModal.classList.contains('open')) return;

        const token = convId ? activeUnlockTokens[convId] : null;
        if (convId) delete activeUnlockTokens[convId];
        activeProtectedConvId = null;

        lockedPopupModal.classList.remove('open');

        // Move real active chat element safely back to main pane & wipe protected DOM/state
        const activeChatEl = document.getElementById('glassActiveChat');
        const mainPane = document.getElementById('glassChatPane');
        if (activeChatEl && mainPane) {
            mainPane.appendChild(activeChatEl);
        }
        if (window.K71ChatHooks && window.K71ChatHooks.clearProtectedChatState) {
            window.K71ChatHooks.clearProtectedChatState(convId);
        }

        if (convId) {
            try {
                await nativeFetch('/chat/api/locks/revoke', {
                    method: 'POST',
                    headers: jsonHeaders(),
                    credentials: 'same-origin',
                    body: JSON.stringify({ conversation_id: convId, unlock_token: token }),
                });
            } catch (_) {}
        }
    }

    lockedPopupCloseBtn.addEventListener('click', closeLockedConversationPopup);
    lockedPopupModal.addEventListener('click', (e) => {
        if (e.target === lockedPopupModal) closeLockedConversationPopup();
    });
    lockedPopupRemoveBtn.addEventListener('click', () => {
        if (activeProtectedConvId) openPinRemoveModal(activeProtectedConvId);
    });

    function openPinRemoveModal(convId) {
        removeTargetConvId = convId;
        pinRemoveInput.value = '';
        showErr(pinRemoveError, '');
        pinRemoveModal.classList.add('open');
        setTimeout(() => pinRemoveInput.focus(), 40);
    }

    function closePinRemoveModal() {
        pinRemoveModal.classList.remove('open');
        removeTargetConvId = null;
        pinRemoveInput.value = '';
    }

    document.getElementById('k71PinRemoveCancelX').addEventListener('click', closePinRemoveModal);
    document.getElementById('k71PinRemoveCancelBtn').addEventListener('click', closePinRemoveModal);
    document.getElementById('k71PinRemoveSubmitBtn').addEventListener('click', async () => {
        if (!removeTargetConvId) return;
        const pin = String(pinRemoveInput.value || '');
        if (!/^\d{4}$/.test(pin)) {
            showErr(pinRemoveError, 'Enter your 4-digit PIN.');
            return;
        }
        const btn = document.getElementById('k71PinRemoveSubmitBtn');
        btn.disabled = true;
        showErr(pinRemoveError, '');
        try {
            const res = await nativeFetch('/chat/api/locks/remove', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({
                    conversation_id: removeTargetConvId,
                    pin: pin,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showErr(pinRemoveError, data.error || 'Incorrect PIN.');
                pinRemoveInput.value = '';
                pinRemoveInput.focus();
                return;
            }
            const clearedConvId = removeTargetConvId;
            delete activeUnlockTokens[clearedConvId];
            closePinRemoveModal();
            if (activeProtectedConvId === clearedConvId) {
                await closeLockedConversationPopup();
            }
            if (window.K71ChatHooks && window.K71ChatHooks.refreshConversations) {
                window.K71ChatHooks.refreshConversations();
            }
            if (window.K71ChatHooks && window.K71ChatHooks.toast) {
                window.K71ChatHooks.toast('Chat lock removed.');
            }
        } catch (_) {
            showErr(pinRemoveError, 'Network error while removing lock.');
        } finally {
            btn.disabled = false;
        }
    });

    // -------------------------------------------------------------------------
    // PART 2: 1-TO-1 VOICE & VIDEO WEBRTC CALLING + DUAL-PARTY RECORDING
    // -------------------------------------------------------------------------
    const incomingOverlay = document.getElementById('k71IncomingCallOverlay');
    const activeCallOverlay = document.getElementById('k71ActiveCallOverlay');
    const remoteVideo = document.getElementById('k71RemoteVideo');
    const localVideo = document.getElementById('k71LocalVideo');
    const remoteAudio = document.getElementById('k71RemoteAudio');
    const voiceStageCard = document.getElementById('k71VoiceStageCard');
    const callAlertBanner = document.getElementById('k71CallAlertBanner');
    const callStatusTimer = document.getElementById('k71CallStatusTimer');
    const callStageStateText = document.getElementById('k71CallStageStateText');
    const callMuteBtn = document.getElementById('k71CallMuteBtn');
    const callOutputBtn = document.getElementById('k71CallAudioOutputBtn');
    const callCameraBtn = document.getElementById('k71CallCameraBtn');
    const callFlipBtn = document.getElementById('k71CallFlipCameraBtn');
    const callRecordBtn = document.getElementById('k71CallRecordBtn');
    const callWithdrawBtn = document.getElementById('k71CallWithdrawConsentBtn');
    const callHangupBtn = document.getElementById('k71CallHangupBtn');
    const consentPrompt = document.getElementById('k71RecordingConsentPrompt');
    const recBadge = document.getElementById('k71CallRecordingBadge');
    const recBadgeText = document.getElementById('k71CallRecordingBadgeText');
    const uploadProgressWrap = document.getElementById('k71UploadProgressBarWrap');

    let callState = {
        call: null,
        iceServers: [],
        peerConnection: null,
        localStream: null,
        remoteStream: null,
        lastSignalId: 0,
        pollTimer: null,
        durationTimer: null,
        micMuted: false,
        cameraOff: false,
        facingMode: 'user',
        audioOutputIndex: 0,
        isInitiatorOfferSent: false,
        pendingIceCandidates: [],
        // Recording subsystem
        recorder: null,
        recChunks: [],
        recContext: null,
        recCanvas: null,
        recAnimId: null,
        recTimer: null,
        recStartedAt: 0,
        isRecordingLocally: false,
        isUploadingRecording: false,
    };

    function showCallAlert(msg) {
        if (!msg) {
            callAlertBanner.style.display = 'none';
            callAlertBanner.textContent = '';
            return;
        }
        callAlertBanner.textContent = msg;
        callAlertBanner.style.display = 'block';
    }

    function formatClock(sec) {
        const s = Math.max(0, Math.floor(sec));
        const m = Math.floor(s / 60);
        const r = s % 60;
        return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
    }

    function startCallPollLoop() {
        if (callState.pollTimer) clearInterval(callState.pollTimer);
        callState.pollTimer = setInterval(pollCallSignaling, 1200);
    }

    async function pollCallSignaling() {
        try {
            const activeUuid = callState.call ? callState.call.call_uuid : '';
            const qs = new URLSearchParams();
            if (activeUuid) qs.set('call_uuid', activeUuid);
            if (callState.lastSignalId > 0) qs.set('after_signal_id', String(callState.lastSignalId));

            const res = await nativeFetch('/chat/api/calls/poll?' + qs.toString(), {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.success) return;

            if (Array.isArray(data.ice_servers) && data.ice_servers.length > 0) {
                callState.iceServers = data.ice_servers;
            }

            // Show incoming ring overlay when idle
            if (!callState.call && data.incoming_call) {
                showIncomingCallOverlay(data.incoming_call);
            } else if (!data.incoming_call && incomingOverlay.classList.contains('open')) {
                // Caller cancelled or ring timed out
                incomingOverlay.classList.remove('open');
                callState.incomingCall = null;
            }

            if (callState.call && data.active_call) {
                await syncActiveCallState(data.active_call);
            }

            if (Array.isArray(data.signals) && data.signals.length > 0) {
                for (const sig of data.signals) {
                    callState.lastSignalId = Math.max(callState.lastSignalId, Number(sig.id) || 0);
                    await handleIncomingSignal(sig);
                }
            }
        } catch (_) {}
    }

    function showIncomingCallOverlay(incoming) {
        callState.incomingCall = incoming;
        document.getElementById('k71IncomingCallTypeBadge').textContent =
            incoming.call_type === 'video' ? 'Incoming Video Call' : 'Incoming Voice Call';
        document.getElementById('k71IncomingCallerAvatar').src = incoming.peer?.profile_pic || '';
        document.getElementById('k71IncomingCallerName').textContent = incoming.peer?.name || 'User';
        document.getElementById('k71IncomingCallerUsername').textContent = '@' + (incoming.peer?.username || 'user');
        incomingOverlay.classList.add('open');
    }

    document.getElementById('k71IncomingDeclineBtn').addEventListener('click', async () => {
        const incoming = callState.incomingCall;
        incomingOverlay.classList.remove('open');
        callState.incomingCall = null;
        if (!incoming) return;
        await nativeFetch(`/chat/api/calls/${encodeURIComponent(incoming.call_uuid)}/decline`, {
            method: 'POST',
            headers: jsonHeaders(),
            credentials: 'same-origin',
        }).catch(() => {});
    });

    document.getElementById('k71IncomingAcceptBtn').addEventListener('click', async () => {
        const incoming = callState.incomingCall;
        if (!incoming) return;
        incomingOverlay.classList.remove('open');
        callState.incomingCall = null;

        try {
            const res = await nativeFetch(`/chat/api/calls/${encodeURIComponent(incoming.call_uuid)}/accept`, {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.error || 'Could not accept call.');
                return;
            }
            callState.iceServers = data.ice_servers || [];
            await enterActiveCallOverlay(data.call, false);
        } catch (err) {
            alert('Network error while accepting call.');
        }
    });

    async function initiateCall(conversationId, callType) {
        if (!conversationId) {
            alert('Select a conversation first.');
            return;
        }
        if (callState.call) {
            alert('You already have an active call.');
            return;
        }
        try {
            const res = await nativeFetch('/chat/api/calls/initiate', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({ conversation_id: conversationId, call_type: callType }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.error || 'Unable to start call.');
                return;
            }
            callState.iceServers = data.ice_servers || [];
            await enterActiveCallOverlay(data.call, true);
        } catch (err) {
            alert('Network error starting call.');
        }
    }

    async function enterActiveCallOverlay(call, isCaller) {
        callState.call = call;
        callState.lastSignalId = 0;
        callState.micMuted = false;
        callState.cameraOff = false;
        callState.facingMode = 'user';
        callState.isInitiatorOfferSent = false;
        callState.pendingIceCandidates = [];
        showCallAlert('');
        consentPrompt.style.display = 'none';
        uploadProgressWrap.style.display = 'none';

        const isVideo = call.call_type === 'video';
        document.getElementById('k71CallModePill').textContent = isVideo ? 'Video Call' : 'Voice Call';
        document.getElementById('k71CallPeerTitle').textContent = call.peer?.name || 'User';
        document.getElementById('k71CallPeerHeadline').textContent = call.peer?.name || 'User';
        document.getElementById('k71CallPeerAvatar').src = call.peer?.profile_pic || '';

        callCameraBtn.style.display = isVideo ? 'inline-flex' : 'none';
        callFlipBtn.style.display = isVideo ? 'inline-flex' : 'none';
        callMuteBtn.classList.remove('is-active');
        callMuteBtn.textContent = 'Mute';
        callCameraBtn.classList.remove('is-active');
        callCameraBtn.textContent = 'Camera Off';

        remoteVideo.style.display = 'none';
        localVideo.style.display = 'none';
        voiceStageCard.style.display = 'block';

        updateRecordingUiFromCall(call);
        activeCallOverlay.classList.add('open');

        // Capture local media only after explicit user action (start or accept)
        const mediaOk = await acquireLocalMedia(isVideo);
        if (!mediaOk) return;

        setupPeerConnection();

        if (!isCaller && call.status === 'active') {
            callStageStateText.textContent = 'Connecting WebRTC media...';
        } else {
            callStageStateText.textContent = 'Ringing...';
            callStatusTimer.textContent = 'Ringing...';
        }
    }

    async function acquireLocalMedia(isVideo) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showCallAlert('This browser or non-HTTPS context blocks camera/microphone capture.');
            return false;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
                video: isVideo ? { facingMode: callState.facingMode } : false,
            });
            callState.localStream = stream;
            if (isVideo) {
                localVideo.srcObject = stream;
                localVideo.style.display = 'block';
            }
            return true;
        } catch (err) {
            let msg = 'Could not access microphone/camera.';
            if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
                msg = 'Permission denied for microphone or camera. Please allow device permissions in your browser settings.';
            } else if (err && err.name === 'NotFoundError') {
                msg = 'No microphone or camera hardware detected on this device.';
            }
            showCallAlert(msg);
            return false;
        }
    }

    function setupPeerConnection() {
        if (callState.peerConnection) {
            callState.peerConnection.close();
        }

        const pc = new RTCPeerConnection({
            iceServers: callState.iceServers && callState.iceServers.length > 0
                ? callState.iceServers
                : [{ urls: 'stun:stun.l.google.com:19302' }],
        });
        callState.peerConnection = pc;
        callState.remoteStream = new MediaStream();

        if (callState.localStream) {
            callState.localStream.getTracks().forEach((track) => {
                pc.addTrack(track, callState.localStream);
            });
        }

        pc.onicecandidate = (event) => {
            if (event.candidate && callState.call) {
                sendCallSignal('ice_candidate', { candidate: event.candidate.toJSON ? event.candidate.toJSON() : event.candidate });
            }
        };

        pc.ontrack = (event) => {
            const track = event.track;
            if (track && !callState.remoteStream.getTracks().some((t) => t.id === track.id)) {
                callState.remoteStream.addTrack(track);
            }
            if (callState.call && callState.call.call_type === 'video' && callState.remoteStream.getVideoTracks().length > 0) {
                remoteVideo.srcObject = callState.remoteStream;
                remoteVideo.style.display = 'block';
                voiceStageCard.style.display = 'none';
            }
            remoteAudio.srcObject = callState.remoteStream;
            remoteAudio.play().catch(() => {});
        };

        pc.onconnectionstatechange = () => {
            const st = pc.connectionState;
            if (st === 'connected') {
                showCallAlert('');
                callStageStateText.textContent = 'Connected';
                startDurationClock();
            } else if (st === 'failed' || st === 'disconnected') {
                showCallAlert('Connection interrupted or NAT traversal blocked (' + st + ').');
            }
        };
    }

    async function sendCallSignal(signalType, payload) {
        if (!callState.call) return;
        await nativeFetch(`/chat/api/calls/${encodeURIComponent(callState.call.call_uuid)}/signal`, {
            method: 'POST',
            headers: jsonHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify({ signal_type: signalType, payload }),
        }).catch(() => {});
    }

    async function syncActiveCallState(latestCall) {
        const prevStatus = callState.call?.status;
        callState.call = latestCall;

        if (latestCall.status === 'active' && prevStatus === 'ringing') {
            startDurationClock();
            callStageStateText.textContent = 'Connected';
        }

        // Caller creates & sends WebRTC Offer once callee accepts!
        if (latestCall.status === 'active'
            && latestCall.viewer_role === 'caller'
            && !callState.isInitiatorOfferSent
            && callState.peerConnection) {
            callState.isInitiatorOfferSent = true;
            try {
                const offer = await callState.peerConnection.createOffer();
                await callState.peerConnection.setLocalDescription(offer);
                await sendCallSignal('offer', { sdp: offer.sdp, type: offer.type });
            } catch (err) {
                showCallAlert('Failed creating WebRTC offer: ' + (err.message || err));
            }
        }

        updateRecordingUiFromCall(latestCall);

        if (['ended', 'declined', 'missed', 'cancelled', 'failed'].includes(latestCall.status)) {
            await handleRemoteCallTermination(latestCall);
        }
    }

    async function handleIncomingSignal(sig) {
        const pc = callState.peerConnection;
        const payload = sig.payload || {};

        if (sig.signal_type === 'offer' && pc && payload.sdp) {
            try {
                await pc.setRemoteDescription(new RTCSessionDescription({ type: payload.type || 'offer', sdp: payload.sdp }));
                for (const c of callState.pendingIceCandidates) {
                    await pc.addIceCandidate(new RTCIceCandidate(c)).catch(() => {});
                }
                callState.pendingIceCandidates = [];
                const answer = await pc.createAnswer();
                await pc.setLocalDescription(answer);
                await sendCallSignal('answer', { sdp: answer.sdp, type: answer.type });
                startDurationClock();
            } catch (err) {
                showCallAlert('WebRTC negotiation failed: ' + (err.message || err));
            }
        } else if (sig.signal_type === 'answer' && pc && payload.sdp) {
            try {
                await pc.setRemoteDescription(new RTCSessionDescription({ type: payload.type || 'answer', sdp: payload.sdp }));
                for (const c of callState.pendingIceCandidates) {
                    await pc.addIceCandidate(new RTCIceCandidate(c)).catch(() => {});
                }
                callState.pendingIceCandidates = [];
            } catch (_) {}
        } else if (sig.signal_type === 'ice_candidate' && pc && payload.candidate) {
            if (pc.remoteDescription && pc.remoteDescription.type) {
                await pc.addIceCandidate(new RTCIceCandidate(payload.candidate)).catch(() => {});
            } else {
                callState.pendingIceCandidates.push(payload.candidate);
            }
        } else if (sig.signal_type === 'media_state') {
            if (payload.camera_off === true && callState.call?.call_type === 'video') {
                remoteVideo.style.display = 'none';
                voiceStageCard.style.display = 'block';
                callStageStateText.textContent = 'Peer turned camera off';
            } else if (payload.camera_off === false && callState.call?.call_type === 'video') {
                remoteVideo.style.display = 'block';
                voiceStageCard.style.display = 'none';
            }
        } else if (sig.signal_type === 'recording_sync') {
            if (payload.action === 'consent_withdrawn' || payload.action === 'recording_stopped') {
                if (callState.isRecordingLocally) {
                    await stopAndUploadLocalRecording(false);
                }
            }
        }
    }

    function startDurationClock() {
        if (callState.durationTimer) return;
        const base = Date.now();
        callState.durationTimer = setInterval(() => {
            const elapsed = (Date.now() - base) / 1000;
            callStatusTimer.textContent = formatClock(elapsed);
        }, 1000);
    }

    async function handleRemoteCallTermination(call) {
        if (callState.isRecordingLocally) {
            await stopAndUploadLocalRecording(false);
        }
        const msgMap = {
            declined: 'Call declined by recipient.',
            missed: 'No answer (ring timed out).',
            cancelled: 'Call cancelled.',
            ended: 'Call ended.',
        };
        callStageStateText.textContent = msgMap[call.status] || 'Call ended.';
        setTimeout(() => cleanupCallResources(true), callState.isUploadingRecording ? 2500 : 900);
    }

    callHangupBtn.addEventListener('click', async () => {
        const call = callState.call;
        if (!call) {
            cleanupCallResources(true);
            return;
        }
        if (callState.isRecordingLocally) {
            await stopAndUploadLocalRecording(false);
        }
        const endpoint = call.status === 'ringing' && call.viewer_role === 'caller'
            ? `/chat/api/calls/${encodeURIComponent(call.call_uuid)}/cancel`
            : `/chat/api/calls/${encodeURIComponent(call.call_uuid)}/end`;
        await nativeFetch(endpoint, {
            method: 'POST',
            headers: jsonHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify({ reason: 'hangup' }),
        }).catch(() => {});

        if (!callState.isUploadingRecording) {
            cleanupCallResources(true);
        }
    });

    function cleanupCallResources(closeModal) {
        if (callState.durationTimer) {
            clearInterval(callState.durationTimer);
            callState.durationTimer = null;
        }
        if (callState.recTimer) {
            clearInterval(callState.recTimer);
            callState.recTimer = null;
        }
        if (callState.recAnimId) {
            cancelAnimationFrame(callState.recAnimId);
            callState.recAnimId = null;
        }
        if (callState.recContext) {
            callState.recContext.close().catch(() => {});
            callState.recContext = null;
        }
        if (callState.localStream) {
            callState.localStream.getTracks().forEach((t) => t.stop());
            callState.localStream = null;
        }
        if (callState.peerConnection) {
            callState.peerConnection.close();
            callState.peerConnection = null;
        }
        remoteVideo.srcObject = null;
        localVideo.srcObject = null;
        remoteAudio.srcObject = null;
        callState.call = null;
        callState.remoteStream = null;
        callState.isRecordingLocally = false;
        consentPrompt.style.display = 'none';
        recBadge.style.display = 'none';
        if (closeModal && !callState.isUploadingRecording) {
            activeCallOverlay.classList.remove('open');
        }
    }

    callMuteBtn.addEventListener('click', () => {
        if (!callState.localStream) return;
        callState.micMuted = !callState.micMuted;
        callState.localStream.getAudioTracks().forEach((t) => { t.enabled = !callState.micMuted; });
        callMuteBtn.classList.toggle('is-active', callState.micMuted);
        callMuteBtn.textContent = callState.micMuted ? 'Unmute' : 'Mute';
    });

    callCameraBtn.addEventListener('click', () => {
        if (!callState.localStream) return;
        callState.cameraOff = !callState.cameraOff;
        callState.localStream.getVideoTracks().forEach((t) => { t.enabled = !callState.cameraOff; });
        callCameraBtn.classList.toggle('is-active', callState.cameraOff);
        callCameraBtn.textContent = callState.cameraOff ? 'Camera On' : 'Camera Off';
        sendCallSignal('media_state', { camera_off: callState.cameraOff });
    });

    callFlipBtn.addEventListener('click', async () => {
        if (!callState.localStream || !callState.peerConnection) return;
        callState.facingMode = callState.facingMode === 'user' ? 'environment' : 'user';
        try {
            const fresh = await navigator.mediaDevices.getUserMedia({ video: { facingMode: callState.facingMode } });
            const newTrack = fresh.getVideoTracks()[0];
            if (!newTrack) return;
            const sender = callState.peerConnection.getSenders().find((s) => s.track && s.track.kind === 'video');
            if (sender) await sender.replaceTrack(newTrack);
            callState.localStream.getVideoTracks().forEach((oldTrack) => {
                callState.localStream.removeTrack(oldTrack);
                oldTrack.stop();
            });
            callState.localStream.addTrack(newTrack);
            localVideo.srcObject = callState.localStream;
        } catch (err) {
            showCallAlert('Unable to switch camera on this device.');
        }
    });

    callOutputBtn.addEventListener('click', async () => {
        if (typeof remoteAudio.setSinkId !== 'function' || !navigator.mediaDevices?.enumerateDevices) {
            showCallAlert('Audio output switching is not supported in this browser.');
            return;
        }
        try {
            const devices = (await navigator.mediaDevices.enumerateDevices()).filter((d) => d.kind === 'audiooutput');
            if (devices.length <= 1) {
                callOutputBtn.textContent = 'Default Output';
                return;
            }
            callState.audioOutputIndex = (callState.audioOutputIndex + 1) % devices.length;
            const target = devices[callState.audioOutputIndex];
            await remoteAudio.setSinkId(target.deviceId);
            callOutputBtn.textContent = target.label ? target.label.slice(0, 16) : `Speaker ${callState.audioOutputIndex + 1}`;
        } catch (_) {
            showCallAlert('Failed switching audio output device.');
        }
    });

    // -------------------------------------------------------------------------
    // PART 3: CONSENT-BASED DUAL-PARTY RECORDING & CHUNKED PRIVATE UPLOAD
    // -------------------------------------------------------------------------
    function updateRecordingUiFromCall(call) {
        const st = call.recording_state || 'not_started';
        const viewerIsInitiator = Number(call.recording_initiator_id) === CURRENT_USER_ID;

        if (st === 'consent_requested' && !viewerIsInitiator) {
            document.getElementById('k71ConsentRequesterLabel').textContent = '@' + (call.peer?.username || 'user');
            consentPrompt.style.display = 'flex';
        } else {
            consentPrompt.style.display = 'none';
        }

        if (st === 'recording') {
            recBadge.style.display = 'inline-flex';
            callRecordBtn.classList.add('is-recording');
            callRecordBtn.textContent = 'Stop Recording';
            callWithdrawBtn.style.display = 'inline-flex';
            if (!callState.isRecordingLocally && callState.localStream) {
                startLocalDualPartyRecorder(call);
            }
        } else if (st === 'consent_requested') {
            recBadge.style.display = 'none';
            callRecordBtn.classList.remove('is-recording');
            callRecordBtn.textContent = viewerIsInitiator ? 'Waiting Consent...' : 'Consent Pending';
            callWithdrawBtn.style.display = 'none';
        } else {
            recBadge.style.display = 'none';
            callRecordBtn.classList.remove('is-recording');
            callRecordBtn.textContent = st === 'saved' ? 'Record Again' : 'Record Call';
            callWithdrawBtn.style.display = 'none';
            if (callState.isRecordingLocally && st !== 'finalizing') {
                stopAndUploadLocalRecording(false);
            }
        }
    }

    callRecordBtn.addEventListener('click', async () => {
        const call = callState.call;
        if (!call) return;
        if (call.status !== 'active') {
            showCallAlert('Wait until the call is answered before starting a recording.');
            return;
        }
        if (call.recording_state === 'recording') {
            await nativeFetch(`/chat/api/calls/${encodeURIComponent(call.call_uuid)}/recording/stop`, {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            }).catch(() => {});
            if (callState.isRecordingLocally) {
                await stopAndUploadLocalRecording(true);
            }
            return;
        }
        if (call.recording_state === 'consent_requested') return;

        const res = await nativeFetch(`/chat/api/calls/${encodeURIComponent(call.call_uuid)}/recording/request-consent`, {
            method: 'POST',
            headers: jsonHeaders(),
            credentials: 'same-origin',
        });
        const data = await res.json();
        if (res.ok && data.success && data.call) {
            updateRecordingUiFromCall(data.call);
            callState.call = data.call;
        } else {
            showCallAlert(data.error || 'Could not request recording consent.');
        }
    });

    document.getElementById('k71ConsentAcceptBtn').addEventListener('click', () => respondRecordingConsent('accept'));
    document.getElementById('k71ConsentDeclineBtn').addEventListener('click', () => respondRecordingConsent('decline'));
    callWithdrawBtn.addEventListener('click', () => respondRecordingConsent('withdraw'));

    async function respondRecordingConsent(decision) {
        const call = callState.call;
        if (!call) return;
        const res = await nativeFetch(`/chat/api/calls/${encodeURIComponent(call.call_uuid)}/recording/consent`, {
            method: 'POST',
            headers: jsonHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify({ decision }),
        });
        const data = await res.json();
        if (res.ok && data.success && data.call) {
            callState.call = data.call;
            updateRecordingUiFromCall(data.call);
        }
    }

    function startLocalDualPartyRecorder(call) {
        if (callState.isRecordingLocally || typeof MediaRecorder === 'undefined') return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            const ctx = new AudioCtx();
            const dest = ctx.createMediaStreamDestination();
            callState.recContext = ctx;

            if (callState.localStream && callState.localStream.getAudioTracks().length > 0) {
                const localSrc = ctx.createMediaStreamSource(new MediaStream(callState.localStream.getAudioTracks()));
                localSrc.connect(dest);
            }
            if (callState.remoteStream && callState.remoteStream.getAudioTracks().length > 0) {
                const remoteSrc = ctx.createMediaStreamSource(new MediaStream(callState.remoteStream.getAudioTracks()));
                remoteSrc.connect(dest);
            }

            let recordStream;
            let mimeType;
            const isVideo = call.call_type === 'video';

            if (isVideo) {
                const canvas = document.createElement('canvas');
                canvas.width = 960;
                canvas.height = 540;
                const c2d = canvas.getContext('2d');
                callState.recCanvas = canvas;

                const drawFrame = () => {
                    c2d.fillStyle = '#120b14';
                    c2d.fillRect(0, 0, canvas.width, canvas.height);

                    if (remoteVideo && remoteVideo.readyState >= 2) {
                        c2d.drawImage(remoteVideo, 0, 0, canvas.width, canvas.height);
                    }
                    if (localVideo && localVideo.readyState >= 2) {
                        const w = 220, h = 165;
                        c2d.drawImage(localVideo, canvas.width - w - 18, canvas.height - h - 18, w, h);
                    }
                    if (callState.isRecordingLocally) {
                        callState.recAnimId = requestAnimationFrame(drawFrame);
                    }
                };

                const canvasStream = canvas.captureStream(20);
                recordStream = new MediaStream([
                    ...canvasStream.getVideoTracks(),
                    ...dest.stream.getAudioTracks(),
                ]);
                const candidates = ['video/webm;codecs=vp8,opus', 'video/webm;codecs=vp9,opus', 'video/webm'];
                mimeType = candidates.find((m) => MediaRecorder.isTypeSupported(m)) || 'video/webm';
                callState.isRecordingLocally = true;
                drawFrame();
            } else {
                recordStream = dest.stream;
                const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus'];
                mimeType = candidates.find((m) => MediaRecorder.isTypeSupported(m)) || '';
                callState.isRecordingLocally = true;
            }

            const recorder = mimeType ? new MediaRecorder(recordStream, { mimeType }) : new MediaRecorder(recordStream);
            callState.recorder = recorder;
            callState.recChunks = [];
            callState.recStartedAt = Date.now();
            callState.recMimeType = mimeType || (isVideo ? 'video/webm' : 'audio/webm');
            callState.recMediaType = isVideo ? 'video' : 'voice';
            callState.recCallUuid = call.call_uuid;

            recorder.ondataavailable = (ev) => {
                if (ev.data && ev.data.size > 0) callState.recChunks.push(ev.data);
            };
            recorder.start(1000);

            if (callState.recTimer) clearInterval(callState.recTimer);
            callState.recTimer = setInterval(() => {
                recBadgeText.textContent = 'REC ' + formatClock((Date.now() - callState.recStartedAt) / 1000);
            }, 1000);
        } catch (err) {
            callState.isRecordingLocally = false;
            showCallAlert('Unable to start browser recording: ' + (err.message || err));
        }
    }

    async function stopAndUploadLocalRecording(closeAfter) {
        if (!callState.isRecordingLocally || !callState.recorder) return;
        callState.isRecordingLocally = false;
        if (callState.recTimer) {
            clearInterval(callState.recTimer);
            callState.recTimer = null;
        }
        if (callState.recAnimId) {
            cancelAnimationFrame(callState.recAnimId);
            callState.recAnimId = null;
        }

        const recorder = callState.recorder;
        const durationSec = Math.max(1, Math.round((Date.now() - callState.recStartedAt) / 1000));
        const callUuid = callState.recCallUuid;
        const mediaType = callState.recMediaType || 'voice';
        const mimeType = callState.recMimeType || (mediaType === 'video' ? 'video/webm' : 'audio/webm');

        await new Promise((resolve) => {
            recorder.onstop = resolve;
            try {
                if (recorder.state !== 'inactive') recorder.stop();
                else resolve();
            } catch (_) {
                resolve();
            }
        });

        const blob = new Blob(callState.recChunks, { type: mimeType });
        callState.recChunks = [];
        if (callState.recContext) {
            callState.recContext.close().catch(() => {});
            callState.recContext = null;
        }
        if (!blob || blob.size === 0 || !callUuid) return;

        callState.isUploadingRecording = true;
        uploadProgressWrap.style.display = 'block';
        uploadProgressWrap.textContent = 'Preparing encrypted private upload...';

        const CHUNK_BYTES = 1536 * 1024; // 1.5 MB chunks safe for shared hosting
        const totalChunks = Math.max(1, Math.ceil(blob.size / CHUNK_BYTES));

        try {
            const initRes = await nativeFetch('/chat/api/recordings/upload-init', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({
                    call_uuid: callUuid,
                    media_type: mediaType,
                    mime_type: mimeType,
                    total_chunks: totalChunks,
                    total_bytes: blob.size,
                }),
            });
            const initData = await initRes.json();
            if (!initRes.ok || !initData.success) {
                throw new Error(initData.error || 'Could not start recording upload.');
            }

            const uploadUuid = initData.upload_uuid;
            for (let i = 0; i < totalChunks; i++) {
                const start = i * CHUNK_BYTES;
                const slice = blob.slice(start, Math.min(blob.size, start + CHUNK_BYTES));
                let uploaded = false;
                for (let attempt = 0; attempt < 3 && !uploaded; attempt++) {
                    const form = new FormData();
                    form.append('chunk_index', String(i));
                    form.append('chunk', slice, `chunk_${i}.part`);
                    const chunkRes = await nativeFetch(`/chat/api/recordings/upload-chunk/${encodeURIComponent(uploadUuid)}`, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                        credentials: 'same-origin',
                        body: form,
                    });
                    if (chunkRes.ok) uploaded = true;
                }
                if (!uploaded) throw new Error(`Chunk ${i + 1}/${totalChunks} upload failed.`);
                uploadProgressWrap.textContent = `Uploading private recording: chunk ${i + 1} of ${totalChunks}...`;
            }

            const finRes = await nativeFetch(`/chat/api/recordings/upload-finalize/${encodeURIComponent(uploadUuid)}`, {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({ duration_seconds: durationSec }),
            });
            const finData = await finRes.json();
            if (!finRes.ok || !finData.success) {
                throw new Error(finData.error || 'Finalizing recording failed.');
            }
            uploadProgressWrap.textContent = 'Recording saved to your Call Recordings library.';
            if (window.K71ChatHooks && window.K71ChatHooks.refreshRecordingsIfVisible) {
                window.K71ChatHooks.refreshRecordingsIfVisible();
            }
        } catch (err) {
            showCallAlert('Recording upload failed: ' + (err.message || err));
            uploadProgressWrap.textContent = 'Upload failed.';
        } finally {
            callState.isUploadingRecording = false;
            if (!callState.call || closeAfter === false) {
                setTimeout(() => {
                    if (!callState.call) activeCallOverlay.classList.remove('open');
                }, 1200);
            }
        }
    }

    // -------------------------------------------------------------------------
    // PART 4: CALL RECORDINGS LIBRARY & INTEGRATED PLAYER
    // -------------------------------------------------------------------------
    const recPlayerModal = document.getElementById('k71RecordingPlayerModal');
    const recPlayerVideo = document.getElementById('k71PlayerVideo');
    const recPlayerAudio = document.getElementById('k71PlayerAudio');
    const recDeleteConfirmModal = document.getElementById('k71RecordingDeleteConfirmModal');
    let currentPlayingRecording = null;
    let pendingDeleteUuid = null;

    async function fetchAndRenderRecordings() {
        const grid = document.getElementById('k71RecordingsGrid');
        if (!grid) return;
        grid.innerHTML = '<div style="padding:36px;text-align:center;color:var(--color-text-muted);font-size:13px;">Loading private call recordings...</div>';

        const typeVal = document.getElementById('k71RecFilterType')?.value || 'all';
        const searchVal = document.getElementById('k71RecFilterSearch')?.value.trim() || '';
        const dateFromVal = document.getElementById('k71RecFilterDateFrom')?.value || '';

        const qs = new URLSearchParams({ type: typeVal });
        if (searchVal) qs.set('search', searchVal);
        if (dateFromVal) qs.set('date_from', dateFromVal);

        try {
            const res = await nativeFetch('/chat/api/recordings?' + qs.toString(), {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                grid.innerHTML = `<div style="padding:36px;text-align:center;color:#dc2626;font-size:13px;">${escapeHtml(data.error || 'Could not load recordings.')}</div>`;
                return;
            }
            const list = Array.isArray(data.data) ? data.data : [];
            if (list.length === 0) {
                grid.innerHTML = '<div style="padding:48px 20px;text-align:center;color:var(--color-text-muted);font-size:13.5px;">No call recordings found matching your filters.</div>';
                return;
            }
            grid.innerHTML = list.map((rec) => `
                <div class="k71-recording-card" data-rec-uuid="${escapeHtml(rec.recording_uuid)}">
                    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                        <img src="${escapeHtml(rec.partner?.profile_pic || '')}" alt="" style="width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                        <div style="min-width:0;">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <strong style="font-size:14px;">@${escapeHtml(rec.partner?.username || 'user')}</strong>
                                <span style="font-size:11px;font-weight:800;padding:2px 8px;border-radius:9999px;background:${rec.media_type === 'video' ? 'rgba(99,102,241,0.16)' : 'rgba(16,185,129,0.16)'};color:${rec.media_type === 'video' ? '#6366f1' : '#059669'};">
                                    ${rec.media_type === 'video' ? 'Video Call' : 'Voice Call'}
                                </span>
                                <span style="font-size:11px;font-weight:700;color:var(--color-text-muted);">Mutual Consent</span>
                            </div>
                            <div style="font-size:12px;color:var(--color-text-muted);margin-top:3px;">
                                ${escapeHtml(rec.date_label || '')} • ${escapeHtml(rec.duration_formatted || '00:00')} • ${escapeHtml(rec.file_size_formatted || '')}
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="k71-btn-primary k71-rec-play-btn" style="width:auto;padding:8px 14px;font-size:12.5px;" data-uuid="${escapeHtml(rec.recording_uuid)}">Play</button>
                        <a href="${escapeHtml(rec.download_url)}" class="k71-btn-secondary" style="width:auto;padding:8px 12px;font-size:12.5px;text-decoration:none;">Download</a>
                        <button type="button" class="k71-btn-danger k71-rec-del-btn" style="padding:8px 12px;font-size:12.5px;" data-uuid="${escapeHtml(rec.recording_uuid)}">Delete</button>
                    </div>
                </div>
            `).join('');

            grid.querySelectorAll('.k71-rec-play-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const uuid = btn.getAttribute('data-uuid');
                    const rec = list.find((r) => r.recording_uuid === uuid);
                    if (rec) openRecordingPlayer(rec);
                });
            });
            grid.querySelectorAll('.k71-rec-del-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    promptDeleteRecording(btn.getAttribute('data-uuid'));
                });
            });
        } catch (err) {
            grid.innerHTML = '<div style="padding:36px;text-align:center;color:#dc2626;font-size:13px;">Network error loading call recordings.</div>';
        }
    }

    function openRecordingPlayer(rec) {
        currentPlayingRecording = rec;
        document.getElementById('k71PlayerTitle').textContent =
            `${rec.media_type === 'video' ? 'Video' : 'Voice'} Call with @${rec.partner?.username || 'user'}`;
        document.getElementById('k71PlayerMeta').textContent =
            `${rec.date_label || ''} • ${rec.duration_formatted || ''} • ${rec.file_size_formatted || ''}`;
        document.getElementById('k71PlayerDownloadLink').href = rec.download_url;

        recPlayerVideo.pause();
        recPlayerAudio.pause();
        if (rec.media_type === 'video') {
            recPlayerAudio.style.display = 'none';
            recPlayerAudio.removeAttribute('src');
            recPlayerVideo.src = rec.stream_url;
            recPlayerVideo.style.display = 'block';
        } else {
            recPlayerVideo.style.display = 'none';
            recPlayerVideo.removeAttribute('src');
            recPlayerAudio.src = rec.stream_url;
            recPlayerAudio.style.display = 'block';
        }
        recPlayerModal.classList.add('open');
    }

    function closeRecordingPlayer() {
        recPlayerVideo.pause();
        recPlayerAudio.pause();
        recPlayerVideo.removeAttribute('src');
        recPlayerAudio.removeAttribute('src');
        recPlayerModal.classList.remove('open');
        currentPlayingRecording = null;
    }

    document.getElementById('k71PlayerCloseBtn').addEventListener('click', closeRecordingPlayer);
    document.getElementById('k71PlayerDeleteBtn').addEventListener('click', () => {
        if (currentPlayingRecording) promptDeleteRecording(currentPlayingRecording.recording_uuid);
    });

    function promptDeleteRecording(uuid) {
        pendingDeleteUuid = uuid;
        recDeleteConfirmModal.classList.add('open');
    }

    document.getElementById('k71DeleteRecCancelBtn').addEventListener('click', () => {
        pendingDeleteUuid = null;
        recDeleteConfirmModal.classList.remove('open');
    });

    document.getElementById('k71DeleteRecConfirmBtn').addEventListener('click', async () => {
        const uuid = pendingDeleteUuid;
        if (!uuid) return;
        const btn = document.getElementById('k71DeleteRecConfirmBtn');
        btn.disabled = true;
        try {
            const res = await nativeFetch(`/chat/api/recordings/${encodeURIComponent(uuid)}`, {
                method: 'DELETE',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.error || 'Could not delete recording.');
                return;
            }
            recDeleteConfirmModal.classList.remove('open');
            pendingDeleteUuid = null;
            if (currentPlayingRecording && currentPlayingRecording.recording_uuid === uuid) {
                closeRecordingPlayer();
            }
            fetchAndRenderRecordings();
        } catch (_) {
            alert('Network error deleting recording.');
        } finally {
            btn.disabled = false;
        }
    });

    ['k71RecFilterType', 'k71RecFilterDateFrom'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', fetchAndRenderRecordings);
    });
    const recSearchEl = document.getElementById('k71RecFilterSearch');
    if (recSearchEl) {
        let timer = null;
        recSearchEl.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(fetchAndRenderRecordings, 280);
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (activeProtectedConvId) closeLockedConversationPopup();
            if (pinSetupModal.classList.contains('open')) closePinSetupModal();
            if (pinUnlockModal.classList.contains('open')) closePinUnlockModal();
            if (pinRemoveModal.classList.contains('open')) closePinRemoveModal();
            if (recPlayerModal.classList.contains('open')) closeRecordingPlayer();
        }
    });

    // Global bridge for index.blade.php script
    window.K71ChatFeatures = {
        getActiveConversationId: () => activeProtectedConvId || (window.K71ChatHooks && window.K71ChatHooks.getCurrentConversationId ? window.K71ChatHooks.getCurrentConversationId() : null),
        hasUnlockToken: (convId) => Boolean(activeUnlockTokens[convId]),
        openPinSetupModal,
        openPinUnlockModal,
        openPinRemoveModal,
        closeLockedConversationPopup,
        initiateCall,
        fetchAndRenderRecordings,
    };

    startCallPollLoop();
    pollCallSignaling();
})();
</script>
