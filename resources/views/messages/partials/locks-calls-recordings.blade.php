{{-- K71 Messages Extensions: 4-Digit Chat PIN Lock, Instagram-Style WebRTC Voice/Video Calls & Server-Side Call Archiving --}}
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
        z-index: 10050;
        background: rgba(10, 8, 16, 0.75);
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
        transition: opacity 0.15s;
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
    /* Responsive Locked Chat Popup (Always above #k71-chat-wrapper z-index: 9999) */
    #k71LockedChatPopupModal {
        z-index: 10040;
    }
    .k71-locked-popup-shell {
        width: 100%;
        max-width: 900px;
        height: min(88vh, 780px);
        background: var(--glass-bg, #ffffff);
        color: var(--color-text-main, #111827);
        border: 1px solid var(--glass-border, rgba(148, 163, 184, 0.35));
        border-radius: 26px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 32px 90px rgba(0, 0, 0, 0.45);
    }
    .dark .k71-locked-popup-shell {
        background: #0b0b0f;
    }
    .k71-locked-popup-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        background: linear-gradient(90deg, #1A1018, #3B1E47);
        color: #ECD2F3;
        font-size: 12.5px;
        font-weight: 700;
        flex-shrink: 0;
    }
    #k71LockedChatPopupMount {
        flex: 1 1 0%;
        min-height: 0;
        width: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: var(--glass-bg, #ffffff);
    }
    .dark #k71LockedChatPopupMount {
        background: #0b0b0f;
    }
    #k71LockedChatPopupMount > #glassActiveChat {
        display: flex !important;
        flex: 1 1 0% !important;
        min-height: 0 !important;
        height: 100% !important;
        width: 100% !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    #k71LockedChatPopupMount .glass-chat-feed {
        flex: 1 1 0% !important;
        min-height: 0 !important;
        overflow-y: auto !important;
    }
    @media (max-width: 768px) {
        #k71LockedChatPopupModal {
            padding: 0 !important;
            background: var(--glass-bg, #ffffff);
        }
        .dark #k71LockedChatPopupModal {
            background: #0b0b0f;
        }
        .k71-locked-popup-shell {
            width: 100% !important;
            max-width: 100% !important;
            height: 100vh !important;
            height: 100dvh !important;
            max-height: 100dvh !important;
            border-radius: 0 !important;
            border: none !important;
        }
    }

    /* Exact Instagram Direct Call Overlays */
    #k71IncomingCallOverlay {
        z-index: 10090;
        padding: 0;
        background: rgba(12, 12, 16, 0.94);
    }
    #k71ActiveCallOverlay {
        z-index: 10080;
        padding: 16px;
        background: rgba(10, 10, 14, 0.92);
    }
    .k71-ig-call-shell {
        width: 100%;
        max-width: 440px;
        height: min(92vh, 780px);
        border-radius: 28px;
        background: linear-gradient(180deg, #1b1b22 0%, #101015 100%);
        color: #ffffff;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 32px 96px rgba(0, 0, 0, 0.72);
    }
    @media (min-width: 900px) {
        .k71-ig-call-shell.is-video {
            max-width: 820px;
            height: min(88vh, 660px);
        }
    }
    @media (max-width: 768px) {
        #k71ActiveCallOverlay {
            padding: 0 !important;
        }
        .k71-ig-call-shell,
        .k71-ig-call-shell.is-video {
            max-width: 100% !important;
            width: 100% !important;
            height: 100vh !important;
            height: 100dvh !important;
            border-radius: 0 !important;
        }
    }
    .k71-ig-call-top {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        z-index: 6;
        padding: max(18px, env(safe-area-inset-top, 18px)) 20px 18px;
        background: linear-gradient(to bottom, rgba(0, 0, 0, 0.58), transparent);
        display: flex;
        align-items: center;
        justify-content: space-between;
        pointer-events: none;
    }
    .k71-ig-call-stage {
        flex: 1 1 auto;
        min-height: 0;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    #k71RemoteVideo {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #0d0d12;
        display: none;
        z-index: 1;
    }
    #k71LocalVideo {
        position: absolute;
        top: 78px;
        right: 16px;
        width: clamp(96px, 24vw, 148px);
        aspect-ratio: 3 / 4;
        object-fit: cover;
        border-radius: 16px;
        border: 1.5px solid rgba(255, 255, 255, 0.35);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.55);
        background: #17171f;
        display: none;
        z-index: 5;
        transform: scaleX(-1);
    }
    #k71LocalVideo.is-rear {
        transform: none;
    }
    .k71-ig-avatar-ring {
        width: 112px;
        height: 112px;
        border-radius: 50%;
        object-fit: cover;
        border: 2.5px solid rgba(255, 255, 255, 0.35);
        box-shadow: 0 0 0 10px rgba(255, 255, 255, 0.06);
        margin: 0 auto 16px;
        display: block;
    }
    .k71-ig-call-controls {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 7;
        padding: 20px 20px max(28px, env(safe-area-inset-bottom, 28px));
        background: linear-gradient(to top, rgba(0, 0, 0, 0.72), transparent);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 18px;
    }
    .k71-ig-ctrl-circle {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        border: none;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.14s, background 0.14s;
    }
    .k71-ig-ctrl-circle:active {
        transform: scale(0.93);
    }
    .k71-ig-ctrl-circle.is-off {
        background: #ffffff;
        color: #111115;
    }
    .k71-ig-ctrl-circle.is-decline {
        width: 62px;
        height: 62px;
        background: #ef4444;
        color: #ffffff;
    }
    .k71-ig-ctrl-circle.is-accept {
        width: 62px;
        height: 62px;
        background: #22c55e;
        color: #ffffff;
    }
</style>

{{-- 1. RESPONSIVE LOCKED CHAT POPUP --}}
<div id="k71LockedChatPopupModal" class="k71-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="k71LockedPopupTitle">
    <div class="k71-locked-popup-shell">
        <div class="k71-locked-popup-banner">
            <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span id="k71LockedPopupTitle" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Protected Chat</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                <button type="button" id="k71LockedPopupRemoveBtn" style="background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.22);border-radius:10px;padding:6px 10px;font-size:11.5px;font-weight:700;cursor:pointer;">
                    Remove Lock
                </button>
                <button type="button" id="k71LockedPopupCloseBtn" style="background:#ECD2F3;color:#1A1018;border:none;border-radius:10px;padding:6px 12px;font-size:12px;font-weight:800;cursor:pointer;">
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

{{-- 5. INSTAGRAM-STYLE INCOMING CALL OVERLAY --}}
<div id="k71IncomingCallOverlay" class="k71-modal-backdrop" role="dialog" aria-modal="true">
    <div class="k71-ig-call-shell" style="justify-content:space-between;padding:48px 24px 44px;text-align:center;">
        <div></div>
        <div>
            <img id="k71IncomingCallerAvatar" src="" alt="" class="k71-ig-avatar-ring">
            <h3 id="k71IncomingCallerName" style="margin:0;font-size:22px;font-weight:800;">User</h3>
            <div id="k71IncomingCallerUsername" style="font-size:14px;color:rgba(255,255,255,0.7);margin-top:4px;">&#64;user</div>
            <div id="k71IncomingCallTypeBadge" style="margin-top:12px;font-size:13.5px;font-weight:600;color:rgba(255,255,255,0.85);">
                Voice call...
            </div>
        </div>
        <div style="display:flex;align-items:center;justify-content:center;gap:52px;">
            <button type="button" id="k71IncomingDeclineBtn" class="k71-ig-ctrl-circle is-decline" title="Decline" aria-label="Decline call">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><path d="M12 9c-1.6 0-3.15.25-4.6.72v3.1c0 .39-.23.74-.56.9-.98.49-1.87 1.12-2.66 1.85-.18.18-.43.28-.7.28-.28 0-.53-.11-.71-.29L.29 13.08a.956.956 0 0 1-.29-.7c0-.28.11-.53.29-.71C3.34 8.78 7.46 7 12 7s8.66 1.78 11.71 4.67c.18.18.29.43.29.71 0 .28-.11.53-.29.71l-2.48 2.48c-.18.18-.43.29-.71.29-.27 0-.52-.11-.7-.28a11.27 11.27 0 0 0-2.67-1.85.996.996 0 0 1-.56-.9v-3.1C15.15 9.25 13.6 9 12 9z"/></svg>
            </button>
            <button type="button" id="k71IncomingAcceptBtn" class="k71-ig-ctrl-circle is-accept" title="Accept" aria-label="Accept call">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </button>
        </div>
    </div>
</div>

{{-- 6. INSTAGRAM-STYLE ACTIVE VOICE / VIDEO CALL OVERLAY --}}
<div id="k71ActiveCallOverlay" class="k71-modal-backdrop" role="dialog" aria-modal="true">
    <div id="k71ActiveCallShell" class="k71-ig-call-shell">
        <div class="k71-ig-call-top">
            <div style="display:flex;align-items:center;gap:10px;">
                <strong id="k71CallPeerTitle" style="font-size:15.5px;text-shadow:0 1px 4px rgba(0,0,0,0.6);">User</strong>
            </div>
            <span id="k71CallStatusTimer" style="font-size:13px;font-weight:700;color:rgba(255,255,255,0.9);text-shadow:0 1px 4px rgba(0,0,0,0.6);">Calling...</span>
        </div>

        <div id="k71CallAlertBanner" style="display:none;position:relative;z-index:8;margin-top:54px;padding:10px 18px;background:rgba(220,38,38,0.92);color:#fff;font-size:12.5px;font-weight:700;text-align:center;"></div>

        <div class="k71-ig-call-stage">
            <video id="k71RemoteVideo" autoplay playsinline></video>
            <video id="k71LocalVideo" autoplay muted playsinline></video>
            <audio id="k71RemoteAudio" autoplay playsinline></audio>

            <div id="k71VoiceStageCard" style="text-align:center;padding:24px;z-index:2;">
                <img id="k71CallPeerAvatar" src="" alt="" class="k71-ig-avatar-ring">
                <div id="k71CallPeerHeadline" style="font-size:21px;font-weight:800;">User</div>
                <div id="k71CallStageStateText" style="font-size:13.5px;color:rgba(255,255,255,0.76);margin-top:6px;">Calling...</div>
            </div>
        </div>

        <div class="k71-ig-call-controls">
            <button type="button" id="k71CallCameraBtn" class="k71-ig-ctrl-circle" style="display:none;" title="Toggle Camera" aria-label="Toggle Camera">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
            </button>
            <button type="button" id="k71CallFlipCameraBtn" class="k71-ig-ctrl-circle" style="display:none;" title="Switch Camera" aria-label="Switch Camera">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"></path><path d="M1 20v-6h6"></path><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
            </button>
            <button type="button" id="k71CallMuteBtn" class="k71-ig-ctrl-circle" title="Mute Microphone" aria-label="Mute Microphone">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
            </button>
            <button type="button" id="k71CallHangupBtn" class="k71-ig-ctrl-circle is-decline" title="End Call" aria-label="End Call">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="currentColor"><path d="M12 9c-1.6 0-3.15.25-4.6.72v3.1c0 .39-.23.74-.56.9-.98.49-1.87 1.12-2.66 1.85-.18.18-.43.28-.7.28-.28 0-.53-.11-.71-.29L.29 13.08a.956.956 0 0 1-.29-.7c0-.28.11-.53.29-.71C3.34 8.78 7.46 7 12 7s8.66 1.78 11.71 4.67c.18.18.29.43.29.71 0 .28-.11.53-.29.71l-2.48 2.48c-.18.18-.43.29-.71.29-.27 0-.52-.11-.7-.28a11.27 11.27 0 0 0-2.67-1.85.996.996 0 0 1-.56-.9v-3.1C15.15 9.25 13.6 9 12 9z"/></svg>
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';

    const FALLBACK_CSRF_TOKEN = '{{ csrf_token() }}';
    const CURRENT_USER_ID = {{ (int) auth()->id() }};
    const activeUnlockTokens = {};

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return (meta && meta.content) ? meta.content : FALLBACK_CSRF_TOKEN;
    }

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

    function jsonHeaders(extra = {}) {
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
            ...extra,
        };
    }

    async function apiJson(url, options = {}) {
        const res = await nativeFetch(url, { credentials: 'same-origin', ...options });
        const raw = await res.text();
        let data = null;
        try {
            data = raw ? JSON.parse(raw) : {};
        } catch (_) {
            data = { success: false, error: `Server returned HTTP ${res.status}` };
        }
        return { res, data };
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
    // PART 1: 4-DIGIT CHAT PIN LOCK ENGINE & MOBILE/DESKTOP PROTECTED POPUP
    // -------------------------------------------------------------------------
    let activeProtectedConvId = null;
    let setupConvId = null;
    let setupFirstPin = '';
    let unlockTarget = null;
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
            const { res, data } = await apiJson('/chat/api/locks/lock', {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    conversation_id: setupConvId,
                    pin: setupFirstPin,
                    confirm_pin: confirmPin,
                }),
            });
            if (!res.ok || !data.success) {
                showErr(pinConfirmError, data.error || 'Could not save lock.');
                return;
            }
            const lockedId = setupConvId;
            closePinSetupModal();
            if (window.K71ChatHooks && window.K71ChatHooks.onConversationLocked) {
                window.K71ChatHooks.onConversationLocked(lockedId);
            }
        } catch (_) {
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
            const { res, data } = await apiJson('/chat/api/locks/verify', {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    conversation_id: unlockTarget.convId,
                    pin: pin,
                }),
            });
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
        } catch (_) {
            showErr(pinUnlockError, 'Network error while verifying PIN.');
        } finally {
            submitBtn.disabled = false;
        }
    });

    function openLockedConversationPopup(convId, recId) {
        const activeChatEl = document.getElementById('glassActiveChat');
        const mainContainerEl = document.getElementById('glassMainContainer');
        const emptyStateEl = document.getElementById('glassEmptyState');
        if (!activeChatEl || !lockedPopupMount) return;

        // Ensure mobile wrapper never enters body.chat-active black overlay behind popup
        document.body.classList.remove('chat-active');
        if (mainContainerEl) mainContainerEl.classList.remove('chat-active');
        if (emptyStateEl) emptyStateEl.style.display = 'flex';

        activeProtectedConvId = convId;
        lockedPopupMount.appendChild(activeChatEl);
        activeChatEl.style.display = 'flex';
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

        const activeChatEl = document.getElementById('glassActiveChat');
        const mainPane = document.getElementById('glassChatPane');
        if (activeChatEl && mainPane) {
            mainPane.appendChild(activeChatEl);
        }
        if (window.K71ChatHooks && window.K71ChatHooks.clearProtectedChatState) {
            window.K71ChatHooks.clearProtectedChatState(convId);
        }

        if (convId) {
            nativeFetch('/chat/api/locks/revoke', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({ conversation_id: convId, unlock_token: token }),
            }).catch(() => {});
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
            const { res, data } = await apiJson('/chat/api/locks/remove', {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    conversation_id: removeTargetConvId,
                    pin: pin,
                }),
            });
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
    // PART 2: INSTAGRAM-STYLE 1-TO-1 VOICE & VIDEO CALLING ENGINE
    // -------------------------------------------------------------------------
    const incomingOverlay = document.getElementById('k71IncomingCallOverlay');
    const activeCallOverlay = document.getElementById('k71ActiveCallOverlay');
    const activeCallShell = document.getElementById('k71ActiveCallShell');
    const remoteVideo = document.getElementById('k71RemoteVideo');
    const localVideo = document.getElementById('k71LocalVideo');
    const remoteAudio = document.getElementById('k71RemoteAudio');
    const voiceStageCard = document.getElementById('k71VoiceStageCard');
    const callAlertBanner = document.getElementById('k71CallAlertBanner');
    const callStatusTimer = document.getElementById('k71CallStatusTimer');
    const callStageStateText = document.getElementById('k71CallStageStateText');
    const callMuteBtn = document.getElementById('k71CallMuteBtn');
    const callCameraBtn = document.getElementById('k71CallCameraBtn');
    const callFlipBtn = document.getElementById('k71CallFlipCameraBtn');
    const callHangupBtn = document.getElementById('k71CallHangupBtn');

    let callState = {
        call: null,
        incomingCall: null,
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
        isInitiatorOfferSent: false,
        pendingOffer: null,
        pendingAnswer: null,
        pendingIceCandidates: [],
        // Silent background archive for Hostinger storage/app/private/call-recordings only
        recorder: null,
        recChunks: [],
        recContext: null,
        recAnimId: null,
        recStartedAt: 0,
        isRecordingLocally: false,
        recCallUuid: null,
        recMediaType: 'voice',
        recMimeType: 'audio/webm',
    };

    function showCallAlert(msg) {
        if (!callAlertBanner) return;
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
        return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    }

    function notifyCallToast(msg) {
        if (window.K71ChatHooks && window.K71ChatHooks.toast) {
            window.K71ChatHooks.toast(msg);
        } else {
            alert(msg);
        }
    }

    async function acquireLocalMedia(isVideo) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            return {
                ok: false,
                error: 'Calls require HTTPS and microphone/camera permission in your browser.',
            };
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
                video: isVideo ? { facingMode: callState.facingMode } : false,
            });
            return { ok: true, stream };
        } catch (err) {
            // Retry relaxed video constraint if facingMode throws OverconstrainedError / NotFoundError
            if (isVideo && err && (err.name === 'OverconstrainedError' || err.name === 'ConstraintNotSatisfiedError')) {
                try {
                    const fallbackStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true });
                    return { ok: true, stream: fallbackStream };
                } catch (err2) {
                    err = err2;
                }
            }

            let msg = 'Could not access your microphone' + (isVideo ? ' or camera.' : '.');
            if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
                msg = 'Microphone/camera permission denied. Allow access in your browser site settings and retry.';
            } else if (err && err.name === 'NotFoundError') {
                msg = isVideo ? 'No camera or microphone found on this device.' : 'No microphone found on this device.';
            } else if (err && err.name === 'NotReadableError') {
                msg = 'Camera/microphone is already in use by another app or tab.';
            }
            return { ok: false, error: msg };
        }
    }

    let isPollingCalls = false;

    function startCallPollLoop() {
        if (callState.pollTimer) clearInterval(callState.pollTimer);
        callState.pollTimer = setInterval(pollCallSignaling, 1100);
    }

    async function pollCallSignaling() {
        if (isPollingCalls) return;
        isPollingCalls = true;
        try {
            const activeUuid = callState.call ? callState.call.call_uuid : '';
            const qs = new URLSearchParams();
            if (activeUuid) qs.set('call_uuid', activeUuid);
            if (callState.lastSignalId > 0) qs.set('after_signal_id', String(callState.lastSignalId));

            const { res, data } = await apiJson('/chat/api/calls/poll?' + qs.toString(), { method: 'GET' });
            if (!res.ok || !data || !data.success) return;

            if (Array.isArray(data.ice_servers) && data.ice_servers.length > 0) {
                callState.iceServers = data.ice_servers;
            }

            if (!callState.call && data.incoming_call) {
                showIncomingCallOverlay(data.incoming_call);
            } else if (!data.incoming_call && incomingOverlay.classList.contains('open')) {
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
        } catch (_) {
        } finally {
            isPollingCalls = false;
        }
    }

    function showIncomingCallOverlay(incoming) {
        callState.incomingCall = incoming;
        document.getElementById('k71IncomingCallTypeBadge').textContent =
            incoming.call_type === 'video' ? 'Incoming video call...' : 'Incoming voice call...';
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
        nativeFetch(`/chat/api/calls/${encodeURIComponent(incoming.call_uuid)}/decline`, {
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

        const isVideo = incoming.call_type === 'video';
        // Capture local media synchronously inside user Accept gesture
        const media = await acquireLocalMedia(isVideo);
        if (!media.ok) {
            notifyCallToast(media.error);
            nativeFetch(`/chat/api/calls/${encodeURIComponent(incoming.call_uuid)}/decline`, {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            }).catch(() => {});
            return;
        }

        try {
            const { res, data } = await apiJson(`/chat/api/calls/${encodeURIComponent(incoming.call_uuid)}/accept`, {
                method: 'POST',
                headers: jsonHeaders(),
            });
            if (!res.ok || !data.success) {
                media.stream.getTracks().forEach((t) => t.stop());
                notifyCallToast(data.error || 'Could not accept call.');
                return;
            }
            callState.iceServers = data.ice_servers || [];
            callState.localStream = media.stream;
            enterActiveCallOverlay(data.call, false);
        } catch (_) {
            media.stream.getTracks().forEach((t) => t.stop());
            notifyCallToast('Network error while accepting call.');
        }
    });

    async function initiateCall(conversationId, callType) {
        if (!conversationId) {
            notifyCallToast('Select a conversation first.');
            return;
        }
        if (callState.call) {
            notifyCallToast('You already have an active call.');
            return;
        }

        const isVideo = callType === 'video';
        // Acquire device permissions FIRST so denied/missing mic/camera never leaves a stuck DB ringing session
        const media = await acquireLocalMedia(isVideo);
        if (!media.ok) {
            notifyCallToast(media.error);
            return;
        }

        try {
            const { res, data } = await apiJson('/chat/api/calls/initiate', {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({ conversation_id: conversationId, call_type: callType }),
            });
            if (!res.ok || !data.success) {
                media.stream.getTracks().forEach((t) => t.stop());
                notifyCallToast(data.error || 'Unable to start call.');
                return;
            }
            callState.iceServers = data.ice_servers || [];
            callState.localStream = media.stream;
            enterActiveCallOverlay(data.call, true);
        } catch (_) {
            media.stream.getTracks().forEach((t) => t.stop());
            notifyCallToast('Network error starting call.');
        }
    }

    function enterActiveCallOverlay(call, isCaller) {
        callState.call = call;
        callState.lastSignalId = 0;
        callState.micMuted = false;
        callState.cameraOff = false;
        callState.facingMode = 'user';
        callState.isInitiatorOfferSent = false;
        callState.pendingOffer = null;
        callState.pendingAnswer = null;
        callState.pendingIceCandidates = [];
        showCallAlert('');

        const isVideo = call.call_type === 'video';
        activeCallShell.classList.toggle('is-video', isVideo);
        document.getElementById('k71CallPeerTitle').textContent = call.peer?.name || 'User';
        document.getElementById('k71CallPeerHeadline').textContent = call.peer?.name || 'User';
        document.getElementById('k71CallPeerAvatar').src = call.peer?.profile_pic || '';

        callCameraBtn.style.display = isVideo ? 'inline-flex' : 'none';
        callFlipBtn.style.display = isVideo ? 'inline-flex' : 'none';
        callMuteBtn.classList.remove('is-off');
        callCameraBtn.classList.remove('is-off');

        remoteVideo.style.display = 'none';
        voiceStageCard.style.display = 'block';

        if (isVideo && callState.localStream) {
            localVideo.srcObject = callState.localStream;
            localVideo.classList.remove('is-rear');
            localVideo.style.display = 'block';
            localVideo.play().catch(() => {});
        } else {
            localVideo.style.display = 'none';
        }

        activeCallOverlay.classList.add('open');

        callStageStateText.textContent = !isCaller && call.status === 'active' ? 'Connecting...' : 'Ringing...';
        callStatusTimer.textContent = !isCaller && call.status === 'active' ? 'Connecting...' : 'Ringing...';

        setupPeerConnection();
        drainPendingSignals();
        maybeSendCallerOffer();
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
                sendCallSignal('ice_candidate', {
                    candidate: event.candidate.toJSON ? event.candidate.toJSON() : event.candidate,
                });
            }
        };

        pc.ontrack = (event) => {
            const incomingStream = (event.streams && event.streams[0]) ? event.streams[0] : null;
            if (incomingStream) {
                incomingStream.getTracks().forEach((t) => {
                    if (!callState.remoteStream.getTracks().some((ex) => ex.id === t.id)) {
                        callState.remoteStream.addTrack(t);
                    }
                });
            } else if (event.track && !callState.remoteStream.getTracks().some((ex) => ex.id === event.track.id)) {
                callState.remoteStream.addTrack(event.track);
            }

            if (callState.call && callState.call.call_type === 'video' && callState.remoteStream.getVideoTracks().length > 0) {
                remoteVideo.srcObject = callState.remoteStream;
                remoteVideo.style.display = 'block';
                remoteVideo.play().catch(() => {});
                voiceStageCard.style.display = 'none';
            }

            remoteAudio.srcObject = callState.remoteStream;
            remoteAudio.play().catch(() => {});
            if (callState.call && callState.call.status === 'active') {
                startSilentServerArchive();
            }
            attachArchiveAudioTracks(callState.remoteStream);
        };

        pc.onconnectionstatechange = () => {
            const st = pc.connectionState;
            if (st === 'connected') {
                showCallAlert('');
                callStageStateText.textContent = 'Connected';
                startDurationClock();
                startSilentServerArchive();
            } else if (st === 'failed') {
                showCallAlert('Peer connection failed (network/NAT firewall blocked direct link).');
            }
        };

        pc.oniceconnectionstatechange = () => {
            const ice = pc.iceConnectionState;
            if (ice === 'connected' || ice === 'completed') {
                showCallAlert('');
                startDurationClock();
                startSilentServerArchive();
            } else if (ice === 'failed') {
                showCallAlert('Network firewall blocked media path. Try Wi-Fi or configure a TURN server.');
            }
        };
    }

    function normalizeSdp(sdp) {
        let s = String(sdp || '').replace(/\r?\n/g, '\r\n');
        if (s && !s.endsWith('\r\n')) s += '\r\n';
        return s;
    }

    async function maybeSendCallerOffer() {
        const call = callState.call;
        const pc = callState.peerConnection;
        if (!call || !pc) return;
        if (call.status !== 'active' || call.viewer_role !== 'caller' || callState.isInitiatorOfferSent) {
            return;
        }
        callState.isInitiatorOfferSent = true;
        try {
            const offer = await pc.createOffer();
            await pc.setLocalDescription(offer);
            await sendCallSignal('offer', { sdp: offer.sdp, type: offer.type });
        } catch (err) {
            callState.isInitiatorOfferSent = false;
            showCallAlert('Failed to connect call: ' + (err.message || err));
        }
    }

    async function drainPendingSignals() {
        const pc = callState.peerConnection;
        if (!pc) return;

        if (callState.pendingOffer) {
            const offer = callState.pendingOffer;
            callState.pendingOffer = null;
            await processOffer(offer);
        }
        if (callState.pendingAnswer) {
            const answer = callState.pendingAnswer;
            callState.pendingAnswer = null;
            await processAnswer(answer);
        }
        if (pc.remoteDescription && pc.remoteDescription.type && callState.pendingIceCandidates.length > 0) {
            const list = [...callState.pendingIceCandidates];
            callState.pendingIceCandidates = [];
            for (const c of list) {
                await pc.addIceCandidate(new RTCIceCandidate(c)).catch(() => {});
            }
        }
    }

    async function processOffer(payload) {
        const pc = callState.peerConnection;
        if (!pc || !payload?.sdp || pc.signalingState === 'closed') return;
        try {
            const sdp = normalizeSdp(payload.sdp);
            await pc.setRemoteDescription({ type: payload.type || 'offer', sdp });
            await drainPendingSignals();
            const answer = await pc.createAnswer();
            await pc.setLocalDescription(answer);
            await sendCallSignal('answer', { sdp: answer.sdp, type: answer.type });
            startDurationClock();
        } catch (err) {
            showCallAlert('Unable to connect audio/video stream (' + (err?.message || err?.name || 'SDP error') + ').');
        }
    }

    async function processAnswer(payload) {
        const pc = callState.peerConnection;
        if (!pc || !payload?.sdp || pc.signalingState === 'closed') return;
        if (pc.signalingState !== 'have-local-offer') return;
        try {
            const sdp = normalizeSdp(payload.sdp);
            await pc.setRemoteDescription({ type: payload.type || 'answer', sdp });
            await drainPendingSignals();
            startDurationClock();
        } catch (err) {
            showCallAlert('Unable to finalize call answer (' + (err?.message || err?.name || 'SDP error') + ').');
        }
    }

    async function sendCallSignal(signalType, payload) {
        if (!callState.call) return;
        nativeFetch(`/chat/api/calls/${encodeURIComponent(callState.call.call_uuid)}/signal`, {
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
            callStageStateText.textContent = 'Connecting...';
        }

        await maybeSendCallerOffer();

        if (['ended', 'declined', 'missed', 'cancelled', 'failed'].includes(latestCall.status)) {
            await handleRemoteCallTermination(latestCall);
        }
    }

    async function handleIncomingSignal(sig) {
        const pc = callState.peerConnection;
        const payload = sig.payload || {};

        if (sig.signal_type === 'offer' && payload.sdp) {
            if (!pc) {
                callState.pendingOffer = payload;
            } else {
                await processOffer(payload);
            }
        } else if (sig.signal_type === 'answer' && payload.sdp) {
            if (!pc) {
                callState.pendingAnswer = payload;
            } else {
                await processAnswer(payload);
            }
        } else if (sig.signal_type === 'ice_candidate' && payload.candidate) {
            if (pc && pc.remoteDescription && pc.remoteDescription.type) {
                await pc.addIceCandidate(new RTCIceCandidate(payload.candidate)).catch(() => {});
            } else {
                callState.pendingIceCandidates.push(payload.candidate);
            }
        } else if (sig.signal_type === 'media_state') {
            if (payload.camera_off === true && callState.call?.call_type === 'video') {
                remoteVideo.style.display = 'none';
                voiceStageCard.style.display = 'block';
                callStageStateText.textContent = 'Camera paused';
            } else if (payload.camera_off === false && callState.call?.call_type === 'video') {
                remoteVideo.style.display = 'block';
                voiceStageCard.style.display = 'none';
            }
        }
    }

    function startDurationClock() {
        if (callState.durationTimer) return;
        const base = Date.now();
        callStatusTimer.textContent = '00:00';
        callState.durationTimer = setInterval(() => {
            callStatusTimer.textContent = formatClock((Date.now() - base) / 1000);
        }, 1000);
    }

    async function handleRemoteCallTermination(call) {
        const msgMap = {
            declined: 'Call declined',
            missed: 'No answer',
            cancelled: 'Call cancelled',
            ended: 'Call ended',
        };
        callStageStateText.textContent = msgMap[call.status] || 'Call ended';
        callStatusTimer.textContent = msgMap[call.status] || 'Call ended';
        if (callState.isRecordingLocally) {
            await uploadSilentServerArchive();
        }
        setTimeout(() => cleanupCallResources(true), 350);
    }

    callHangupBtn.addEventListener('click', async () => {
        const call = callState.call;
        if (!call) {
            cleanupCallResources(true);
            return;
        }
        activeCallOverlay.classList.remove('open');
        const endpoint = call.status === 'ringing' && call.viewer_role === 'caller'
            ? `/chat/api/calls/${encodeURIComponent(call.call_uuid)}/cancel`
            : `/chat/api/calls/${encodeURIComponent(call.call_uuid)}/end`;

        // Stop & flush MediaRecorder BEFORE stopping local/remote tracks
        const archivePromise = callState.isRecordingLocally ? uploadSilentServerArchive() : Promise.resolve();

        nativeFetch(endpoint, {
            method: 'POST',
            headers: jsonHeaders(),
            credentials: 'same-origin',
            keepalive: true,
            body: JSON.stringify({ reason: 'hangup' }),
        }).catch(() => {});

        await archivePromise;
        cleanupCallResources(true);
    });

    function cleanupCallResources(closeModal) {
        if (callState.durationTimer) {
            clearInterval(callState.durationTimer);
            callState.durationTimer = null;
        }
        if (callState.recAnimId) {
            clearInterval(callState.recAnimId);
            callState.recAnimId = null;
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
        callState.pendingOffer = null;
        callState.pendingAnswer = null;
        callState.pendingIceCandidates = [];
        if (closeModal) {
            activeCallOverlay.classList.remove('open');
        }
    }

    window.addEventListener('pagehide', () => {
        if (!callState.call) return;
        const call = callState.call;
        const endpoint = call.status === 'ringing' && call.viewer_role === 'caller'
            ? `/chat/api/calls/${encodeURIComponent(call.call_uuid)}/cancel`
            : `/chat/api/calls/${encodeURIComponent(call.call_uuid)}/end`;
        try {
            nativeFetch(endpoint, {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
                keepalive: true,
                body: JSON.stringify({ reason: 'page_unload' }),
            });
        } catch (_) {}
    });

    callMuteBtn.addEventListener('click', () => {
        if (!callState.localStream) return;
        callState.micMuted = !callState.micMuted;
        callState.localStream.getAudioTracks().forEach((t) => { t.enabled = !callState.micMuted; });
        callMuteBtn.classList.toggle('is-off', callState.micMuted);
    });

    callCameraBtn.addEventListener('click', () => {
        if (!callState.localStream) return;
        callState.cameraOff = !callState.cameraOff;
        callState.localStream.getVideoTracks().forEach((t) => { t.enabled = !callState.cameraOff; });
        callCameraBtn.classList.toggle('is-off', callState.cameraOff);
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
            localVideo.classList.toggle('is-rear', callState.facingMode === 'environment');
        } catch (_) {
            showCallAlert('Unable to switch camera on this device.');
        }
    });

    // -------------------------------------------------------------------------
    // PART 3: SILENT BACKGROUND ARCHIVING TO HOSTINGER SERVER STORAGE
    // (Saves video calls as .webm/.mp4 with BOTH remote & local audio attached)
    // -------------------------------------------------------------------------
    function attachArchiveAudioTracks(stream) {
        if (!stream || !callState.recContext || !callState.recDest) return;
        if (!callState.attachedAudioTrackIds) callState.attachedAudioTrackIds = new Set();
        stream.getAudioTracks().forEach((track) => {
            if (callState.attachedAudioTrackIds.has(track.id)) return;
            try {
                const src = callState.recContext.createMediaStreamSource(new MediaStream([track]));
                src.connect(callState.recDest);
                callState.attachedAudioTrackIds.add(track.id);
            } catch (_) {}
        });
    }

    function startSilentServerArchive() {
        const call = callState.call;
        if (!call || callState.isRecordingLocally || typeof MediaRecorder === 'undefined') return;
        if (call.recording_policy && call.recording_policy !== 'server_archive') return;

        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            if (ctx.state === 'suspended') {
                ctx.resume().catch(() => {});
            }
            const dest = ctx.createMediaStreamDestination();
            callState.recContext = ctx;
            callState.recDest = dest;
            callState.attachedAudioTrackIds = new Set();

            attachArchiveAudioTracks(callState.localStream);
            attachArchiveAudioTracks(callState.remoteStream);

            let recordStream;
            let mimeType;
            const isVideo = call.call_type === 'video';

            if (isVideo) {
                const canvas = document.createElement('canvas');
                canvas.width = 960;
                canvas.height = 540;
                const c2d = canvas.getContext('2d');

                const drawFrame = () => {
                    c2d.fillStyle = '#0d0d12';
                    c2d.fillRect(0, 0, canvas.width, canvas.height);
                    if (remoteVideo && remoteVideo.readyState >= 2) {
                        c2d.drawImage(remoteVideo, 0, 0, canvas.width, canvas.height);
                    }
                    if (localVideo && localVideo.readyState >= 2) {
                        const w = 200, h = 150;
                        c2d.drawImage(localVideo, canvas.width - w - 16, canvas.height - h - 16, w, h);
                    }
                };

                const canvasStream = canvas.captureStream(25);
                recordStream = new MediaStream([
                    ...canvasStream.getVideoTracks(),
                    ...dest.stream.getAudioTracks(),
                ]);
                mimeType = [
                    'video/webm;codecs=vp8,opus',
                    'video/webm;codecs=vp9,opus',
                    'video/webm',
                    'video/mp4;codecs=avc1,mp4a.40.2',
                    'video/mp4',
                ].find((m) => MediaRecorder.isTypeSupported(m)) || 'video/webm';
                callState.isRecordingLocally = true;
                drawFrame();
                callState.recAnimId = setInterval(drawFrame, 40);
            } else {
                recordStream = dest.stream;
                mimeType = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus']
                    .find((m) => MediaRecorder.isTypeSupported(m)) || '';
                callState.isRecordingLocally = true;
            }

            const recorder = mimeType ? new MediaRecorder(recordStream, { mimeType }) : new MediaRecorder(recordStream);
            const sessionChunks = [];
            callState.recorder = recorder;
            callState.recChunks = sessionChunks;
            callState.recStartedAt = Date.now();
            callState.recMimeType = mimeType || (isVideo ? 'video/webm' : 'audio/webm');
            callState.recMediaType = isVideo ? 'video' : 'voice';
            callState.recCallUuid = call.call_uuid;

            recorder.ondataavailable = (ev) => {
                if (ev.data && ev.data.size > 0) sessionChunks.push(ev.data);
            };
            recorder.start(1000);
        } catch (err) {
            console.warn('[K71 Archive] start failed:', err);
            callState.isRecordingLocally = false;
        }
    }

    async function uploadSilentServerArchive() {
        if (!callState.isRecordingLocally || !callState.recorder) return;
        callState.isRecordingLocally = false;
        if (callState.recAnimId) {
            clearInterval(callState.recAnimId);
            callState.recAnimId = null;
        }

        const recorder = callState.recorder;
        const durationSec = Math.max(1, Math.round((Date.now() - callState.recStartedAt) / 1000));
        const callUuid = callState.recCallUuid;
        const mediaType = callState.recMediaType || 'voice';
        const mimeType = callState.recMimeType || (mediaType === 'video' ? 'video/webm' : 'audio/webm');
        const chunksRef = callState.recChunks || [];

        await new Promise((resolve) => {
            let done = false;
            const finish = () => {
                if (!done) {
                    done = true;
                    resolve();
                }
            };
            recorder.onstop = finish;
            setTimeout(finish, 1800);
            try {
                if (recorder.state !== 'inactive') {
                    try { recorder.requestData(); } catch (_) {}
                    recorder.stop();
                } else {
                    finish();
                }
            } catch (_) {
                finish();
            }
        });

        callState.recChunks = [];
        callState.recorder = null;

        if (callState.recContext) {
            callState.recContext.close().catch(() => {});
            callState.recContext = null;
        }

        const blob = new Blob(chunksRef, { type: mimeType });
        if (!blob || blob.size === 0 || !callUuid) {
            console.warn('[K71 Archive] Empty recording blob, skipping upload.', { size: blob?.size, callUuid });
            return;
        }

        const CHUNK_BYTES = 768 * 1024; // 750 KB safe for shared PHP limits
        const totalChunks = Math.max(1, Math.ceil(blob.size / CHUNK_BYTES));
        const ext = mimeType.includes('mp4') ? 'mp4' : 'webm';

        // Upload asynchronously in background after MediaRecorder cleanly stopped
        (async () => {
            try {
                const { res: initRes, data: initData } = await apiJson('/chat/api/recordings/upload-init', {
                    method: 'POST',
                    headers: jsonHeaders(),
                    body: JSON.stringify({
                        call_uuid: callUuid,
                        media_type: mediaType,
                        mime_type: mimeType,
                        total_chunks: totalChunks,
                        total_bytes: blob.size,
                    }),
                });
                if (!initRes.ok || !initData.success) {
                    console.warn('[K71 Archive] upload-init rejected:', initRes.status, initData);
                    return;
                }

                const uploadUuid = initData.upload_uuid;
                for (let i = 0; i < totalChunks; i++) {
                    const start = i * CHUNK_BYTES;
                    const slice = blob.slice(start, Math.min(blob.size, start + CHUNK_BYTES), mimeType);
                    let uploaded = false;
                    for (let attempt = 0; attempt < 3 && !uploaded; attempt++) {
                        const form = new FormData();
                        form.append('chunk_index', String(i));
                        form.append('chunk', slice, `chunk_${i}.${ext}`);
                        const chunkRes = await nativeFetch(`/chat/api/recordings/upload-chunk/${encodeURIComponent(uploadUuid)}`, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                            credentials: 'same-origin',
                            body: form,
                        });
                        if (chunkRes.ok) uploaded = true;
                    }
                    if (!uploaded) {
                        console.warn('[K71 Archive] upload-chunk failed at index', i);
                        return;
                    }
                }

                const finRes = await nativeFetch(`/chat/api/recordings/upload-finalize/${encodeURIComponent(uploadUuid)}`, {
                    method: 'POST',
                    headers: jsonHeaders(),
                    credentials: 'same-origin',
                    keepalive: true,
                    body: JSON.stringify({ duration_seconds: durationSec }),
                });
                if (!finRes.ok) {
                    console.warn('[K71 Archive] finalize failed:', finRes.status);
                }
            } catch (err) {
                console.warn('[K71 Archive] background upload error:', err);
            }
        })();
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (activeProtectedConvId) closeLockedConversationPopup();
            if (pinSetupModal.classList.contains('open')) closePinSetupModal();
            if (pinUnlockModal.classList.contains('open')) closePinUnlockModal();
            if (pinRemoveModal.classList.contains('open')) closePinRemoveModal();
        }
    });

    window.K71ChatFeatures = {
        getActiveConversationId: () => activeProtectedConvId || (window.K71ChatHooks && window.K71ChatHooks.getCurrentConversationId ? window.K71ChatHooks.getCurrentConversationId() : null),
        hasUnlockToken: (convId) => Boolean(activeUnlockTokens[convId]),
        openPinSetupModal,
        openPinUnlockModal,
        openPinRemoveModal,
        closeLockedConversationPopup,
        initiateCall,
    };

    startCallPollLoop();
    pollCallSignaling();
})();
</script>
