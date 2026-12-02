<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Direct Messages • Chats — K71</title>
    <meta name="description" content="Real-time direct messaging and private message requests on K71. Connect with any user, buyer, or seller instantly.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://api.fontshare.com" crossorigin>
    <link href="https://api.fontshare.com/v2/css?f[]=switzer@300,400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Instant Dark Mode Preload (Zero FOUC) -->
    <script>
        (function() {
            try {
                const saved = localStorage.getItem('k71_chat_theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.classList.remove('light');
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                }
            } catch(e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Alpine.js (Defer) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        /* ======================================================================
           K71 GRAIL DIRECT MESSAGING DESIGN SYSTEM
           Scoped styles to guarantee 100% responsiveness without element merging
           ====================================================================== */
        :root {
            --glass-bg: #FAFAF8;
            --glass-surface: #F6F6F6;
            --glass-card: #FFFFFF;
            --glass-border: #E6E2E8;
            --glass-specular: rgba(255, 255, 255, 0.9);
            --glass-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.45);
            --glass-glow: rgba(236, 210, 243, 0.45);
            --color-text-main: #1A1018;
            --color-text-muted: rgba(26, 16, 24, 0.58);
            --color-bubble-received: #F6F6F6;
            --color-bubble-received-text: #1A1018;
            --color-bubble-sent-grad: linear-gradient(135deg, #1A1018 0%, #2E1D2B 100%);
            --color-active-item: #F8EFFA;
            --color-panel-bg: #FFFFFF;
        }

        .dark {
            --glass-bg: #0D0D0D;
            --glass-surface: #141414;
            --glass-card: #0D0D0D;
            --glass-border: rgba(255, 255, 255, 0.12);
            --glass-specular: rgba(255, 255, 255, 0.08);
            --glass-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.85);
            --glass-glow: rgba(236, 210, 243, 0.22);
            --color-text-main: #EFE9F2;
            --color-text-muted: rgba(239, 233, 242, 0.55);
            --color-bubble-received: #1B1B1B;
            --color-bubble-received-text: #EFE9F2;
            --color-bubble-sent-grad: linear-gradient(135deg, #ECD2F3 0%, #FFCDFF 100%);
            --color-active-item: rgba(236, 210, 243, 0.1);
            --color-panel-bg: #161616;
        }

        /* Dark / Light Toggle Icon Visibility */
        html.dark .sun-icon { display: block !important; }
        html.dark .moon-icon { display: none !important; }
        html:not(.dark) .sun-icon { display: none !important; }
        html:not(.dark) .moon-icon { display: block !important; }

        /* Minimalist High Contrast Mode Guarantees */
        html.dark body {
            background-color: #000000 !important;
            color: #EFE9F2 !important;
        }

        html.dark #k71-chat-wrapper,
        html.dark .glass-chat-frame {
            background: #0D0D0D !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }

        html.dark .glass-sidebar,
        html.dark .glass-sidebar-header,
        html.dark .glass-main-header,
        html.dark .glass-composer-area {
            background: #141414 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }

        html.dark .glass-user-name,
        html.dark .glass-main-user-name,
        html.dark .glass-conv-name,
        html.dark .glass-header-title {
            color: #FFFFFF !important;
            font-weight: 700 !important;
        }

        html.dark .glass-conv-preview,
        html.dark .glass-main-user-status {
            color: rgba(239, 233, 242, 0.58) !important;
        }

        html.dark .glass-search-box,
        html.dark .glass-search-input,
        html.dark .glass-composer-input {
            background-color: #1B1B1B !important;
            color: #FFFFFF !important;
            border-color: rgba(255, 255, 255, 0.14) !important;
        }

        html.dark .glass-search-input::placeholder,
        html.dark .glass-composer-input::placeholder {
            color: rgba(239, 233, 242, 0.45) !important;
        }

        html.dark .glass-msg-row.received .glass-msg-bubble,
        html.dark .glass-bubble.received {
            background: #1B1B1B !important;
            color: #EFE9F2 !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
        }
        html.dark .glass-msg-row.received .glass-msg-bubble *,
        html.dark .glass-bubble.received * {
            color: #EFE9F2 !important;
            -webkit-text-fill-color: #EFE9F2 !important;
        }

        html.dark .glass-msg-row.sent .glass-msg-bubble,
        html.dark .glass-bubble.sent {
            background: linear-gradient(135deg, #ECD2F3 0%, #FFCDFF 100%) !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            border: none !important;
        }
        html.dark .glass-msg-row.sent .glass-msg-bubble *,
        html.dark .glass-bubble.sent * {
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
        }

        html.dark .glass-icon-btn {
            background: rgba(255, 255, 255, 0.08) !important;
            color: #EFE9F2 !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        html.dark .glass-icon-btn:hover {
            background: rgba(255, 255, 255, 0.16) !important;
            color: #FFFFFF !important;
        }

        html.dark .glass-tab-btn {
            color: rgba(239, 233, 242, 0.58) !important;
        }
        html.dark .glass-tab-btn.active {
            color: #1A1018 !important;
            background: #ECD2F3 !important;
        }

        /* Light mode crystal-clear visibility */
        html:not(.dark) .glass-user-name,
        html:not(.dark) .glass-main-user-name,
        html:not(.dark) .glass-conv-name {
            color: #1A1018 !important;
            font-weight: 700 !important;
        }
        html:not(.dark) .glass-msg-row.received .glass-msg-bubble,
        html:not(.dark) .glass-bubble.received {
            background: #F6F6F6 !important;
            color: #1A1018 !important;
            border: 1px solid #E6E2E8 !important;
        }
        html:not(.dark) .glass-msg-row.received .glass-msg-bubble *,
        html:not(.dark) .glass-bubble.received * {
            color: #1A1018 !important;
            -webkit-text-fill-color: #1A1018 !important;
        }
        html:not(.dark) .glass-msg-row.sent .glass-msg-bubble,
        html:not(.dark) .glass-bubble.sent {
            background: linear-gradient(135deg, #1A1018 0%, #2E1D2B 100%) !important;
            color: #FFFFFF !important;
            border: none !important;
        }
        html:not(.dark) .glass-msg-row.sent .glass-msg-bubble *,
        html:not(.dark) .glass-bubble.sent * {
            color: #FFFFFF !important;
            -webkit-text-fill-color: #FFFFFF !important;
        }

        #k71-chat-wrapper {
            font-family: var(--font-grail-sans, 'Switzer', -apple-system, BlinkMacSystemFont, sans-serif);
            height: calc(100vh - 110px);
            min-height: 580px;
            max-height: 940px;
            display: flex;
            align-items: stretch;
            justify-content: center;
            padding: 12px 18px;
            box-sizing: border-box;
            background-color: transparent;
            overflow: hidden;
        }

        /* Master Glass Card Container */
        .glass-chat-frame {
            width: 100%;
            max-width: 1200px;
            height: 100%;
            min-height: 0;
            max-height: 100%;
            background: var(--glass-bg);
            backdrop-filter: blur(36px) saturate(200%);
            -webkit-backdrop-filter: blur(36px) saturate(200%);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            box-shadow: var(--glass-shadow), inset 0 1px 2px var(--glass-specular);
            display: flex;
            overflow: hidden;
            position: relative;
            transition: all 0.3s ease;
        }

        /* ---------------- LEFT SIDEBAR ---------------- */
        .glass-sidebar {
            width: 340px;
            min-width: 340px;
            max-width: 340px;
            border-right: 1px solid var(--glass-border);
            display: flex;
            flex-direction: column;
            background: var(--glass-surface);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            z-index: 10;
        }

        .glass-sidebar-header {
            height: 68px;
            padding: 0 20px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .glass-user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            min-width: 0;
        }

        .glass-user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid var(--glass-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            flex-shrink: 0;
            transition: opacity 0.2s ease;
        }

        .glass-user-avatar-wrap {
            position: relative;
            cursor: pointer;
            flex-shrink: 0;
            display: inline-flex;
        }
        .glass-user-avatar-wrap:hover .glass-avatar-camera-badge {
            transform: scale(1.15);
            background: #ECD2F3;
            color: #1A1018;
        }
        .glass-avatar-camera-badge {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 17px;
            height: 17px;
            border-radius: 50%;
            background: #1A1018;
            color: #ECD2F3;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--glass-card);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .glass-user-name {
            font-size: 14.5px;
            font-weight: 800;
            color: var(--color-text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            letter-spacing: -0.01em;
        }

        .glass-icon-btn {
            background: rgba(255, 255, 255, 0.4);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--color-text-main);
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            flex-shrink: 0;
        }

        .dark .glass-icon-btn {
            background: rgba(30, 41, 59, 0.5);
        }

        .glass-icon-btn:hover {
            background: rgba(255, 255, 255, 0.85);
            transform: translateY(-1px);
            box-shadow: 0 4px 14px var(--glass-glow);
        }

        .dark .glass-icon-btn:hover {
            background: rgba(51, 65, 85, 0.85);
        }

        /* Instagram Dual Inbox Segmented Tabs */
        .glass-tabs-bar {
            display: flex;
            padding: 8px 16px;
            gap: 6px;
            border-bottom: 1px solid var(--glass-border);
            background: rgba(255, 255, 255, 0.25);
        }
        .dark .glass-tabs-bar {
            background: rgba(15, 23, 42, 0.35);
        }

        .glass-tab-btn {
            flex: 1;
            padding: 8px 12px;
            border-radius: 12px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--color-text-muted);
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .glass-tab-btn.active {
            background: var(--glass-card);
            color: var(--color-text-main);
            border-color: var(--glass-border);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05), inset 0 1px 1px var(--glass-specular);
        }

        .glass-tab-badge {
            background: #EF4444;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 9999px;
            letter-spacing: 0;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
            animation: pulse-badge 2s infinite ease-in-out;
        }

        @keyframes pulse-badge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* In-Chat Filter Search */
        .glass-search-wrap {
            padding: 10px 16px;
            border-bottom: 1px solid var(--glass-border);
        }

        .glass-search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .glass-search-box svg {
            position: absolute;
            left: 14px;
            width: 15px;
            height: 15px;
            color: var(--color-text-muted);
            pointer-events: none;
        }

        .glass-search-input {
            width: 100%;
            padding: 9px 14px 9px 38px;
            border-radius: 14px;
            border: 1px solid var(--glass-border);
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            font-size: 13px;
            font-weight: 500;
            color: var(--color-text-main);
            outline: none;
            transition: all 0.2s ease;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.02);
        }

        .dark .glass-search-input {
            background: rgba(30, 41, 59, 0.4);
        }

        .glass-search-input:focus {
            background: var(--glass-card);
            border-color: #ECD2F3;
            box-shadow: 0 0 0 3px var(--glass-glow);
        }

        /* Conversations Stream */
        .glass-conv-list {
            flex: 1;
            overflow-y: auto;
            list-style: none;
            margin: 0;
            padding: 8px 10px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .glass-conv-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 14px;
            height: 64px;
            min-height: 64px;
            max-height: 64px;
            box-sizing: border-box;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid transparent;
            text-decoration: none;
            color: inherit;
        }

        .glass-conv-item:hover {
            background: rgba(255, 255, 255, 0.4);
            border-color: var(--glass-border);
        }

        .dark .glass-conv-item:hover {
            background: rgba(30, 41, 59, 0.4);
        }

        .glass-conv-item.active {
            background: var(--color-active-item);
            border-color: var(--glass-border);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03), inset 0 1px 1px var(--glass-specular);
        }

        .glass-avatar-wrap {
            position: relative;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
        }

        .glass-conv-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid var(--glass-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .glass-unread-dot {
            position: absolute;
            bottom: 0px;
            right: 0px;
            width: 11px;
            height: 11px;
            background: var(--primary, #1A1018);
            border: 2px solid #FFFFFF;
            border-radius: 50%;
            box-shadow: 0 0 8px rgba(26, 16, 24, 0.45);
        }

        .dark .glass-unread-dot {
            background: var(--primary, #ECD2F3);
            border-color: #0D0D0D;
            box-shadow: 0 0 8px rgba(236, 210, 243, 0.7);
        }

        @keyframes instagramRedDotPing {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }
            50% {
                transform: scale(1.15);
                box-shadow: 0 0 0 5px rgba(239, 68, 68, 0);
            }
        }

        .glass-conv-details {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .glass-conv-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }

        .glass-conv-username {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--color-text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .glass-conv-time {
            font-size: 11px;
            color: var(--color-text-muted);
            white-space: nowrap;
            flex-shrink: 0;
        }

        .glass-conv-last-msg {
            font-size: 12px;
            color: var(--color-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.35;
        }

        .glass-conv-last-msg.unread-bold {
            font-weight: 700;
            color: var(--color-text-main);
        }

        /* ---------------- RIGHT CHAT PANE ---------------- */
        .glass-chat-pane {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            position: relative;
            background: var(--glass-card);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
        }

        /* Empty State */
        .glass-empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px;
            text-align: center;
        }

        .glass-empty-circle {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(236, 210, 243, 0.22), rgba(201, 162, 74, 0.12));
            border: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08), inset 0 1px 2px var(--glass-specular);
        }

        .glass-empty-circle svg {
            width: 40px;
            height: 40px;
            color: #1A1018;
            transform: translate(2px, -1px);
        }

        .dark .glass-empty-circle svg {
            color: #ECD2F3;
        }

        .glass-empty-title {
            font-family: var(--font-grail-serif, 'Cormorant Garamond', Georgia, serif);
            font-size: 28px;
            font-weight: 600;
            color: var(--color-text-main);
            margin: 0 0 6px;
            letter-spacing: -0.02em;
        }

        .glass-empty-desc {
            font-size: 13.5px;
            color: var(--color-text-muted);
            max-width: 320px;
            margin: 0 0 20px;
            line-height: 1.45;
        }

        .glass-btn-primary {
            background: #1A1018;
            color: #ECD2F3;
            font-size: 13.5px;
            font-weight: 600;
            padding: 11px 26px;
            border-radius: 9999px;
            border: 1px solid rgba(236, 210, 243, 0.25);
            cursor: pointer;
            box-shadow: 0 8px 24px var(--glass-glow);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .dark .glass-btn-primary {
            background: #ECD2F3;
            color: #1A1018;
        }

        .glass-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px var(--glass-glow);
        }

        .glass-btn-primary:active {
            transform: translateY(0);
        }

        /* Active Chat Header - Sticky at Top of Conversation */
        .glass-chat-header {
            height: 68px;
            padding: 0 20px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--glass-surface);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            gap: 12px;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            z-index: 30;
        }

        .glass-chat-header-user {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .glass-back-btn {
            display: none;
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid var(--glass-border);
            color: var(--color-text-main);
            width: 38px;
            height: 38px;
            cursor: pointer;
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            margin-right: 2px;
        }
        .dark .glass-back-btn {
            background: rgba(30, 41, 59, 0.65);
        }
        .glass-back-btn:hover {
            background: rgba(255, 255, 255, 0.95);
            transform: scale(1.08);
            box-shadow: 0 4px 14px var(--glass-glow);
        }
        .dark .glass-back-btn:hover {
            background: rgba(51, 65, 85, 0.95);
        }
        .glass-back-btn:active {
            transform: scale(0.95);
        }

        .glass-chat-header-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid var(--glass-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            flex-shrink: 0;
        }

        .glass-chat-header-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .glass-chat-header-username {
            font-size: 14.5px;
            font-weight: 800;
            color: var(--color-text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .glass-chat-header-status {
            font-size: 11.5px;
            color: var(--color-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .glass-online-indicator {
            width: 6.5px;
            height: 6.5px;
            border-radius: 50%;
            background: #10B981;
            display: inline-block;
            box-shadow: 0 0 6px #10B981;
        }

        /* ⚡ INSTAGRAM DIRECT REQUEST ACTION BANNER */
        .glass-request-banner {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.12), rgba(239, 68, 68, 0.08));
            border-bottom: 1px solid rgba(245, 158, 11, 0.25);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 12px 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
            animation: slide-down 0.25s ease;
            flex-shrink: 0;
        }

        @keyframes slide-down {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .glass-request-banner-header {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .glass-request-badge-icon {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.2);
            color: #D97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .glass-request-banner-text {
            flex: 1;
            min-width: 0;
        }

        .glass-request-banner-title {
            font-size: 13px;
            font-weight: 800;
            color: var(--color-text-main);
            letter-spacing: -0.01em;
        }

        .glass-request-banner-sub {
            font-size: 11.5px;
            color: var(--color-text-muted);
            margin-top: 1px;
            line-height: 1.35;
        }

        .glass-request-banner-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }

        .glass-btn-decline {
            padding: 6px 14px;
            border-radius: 10px;
            border: 1px solid var(--glass-border);
            background: rgba(255, 255, 255, 0.4);
            color: #EF4444;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .glass-btn-decline {
            background: rgba(30, 41, 59, 0.4);
        }
        .glass-btn-decline:hover {
            background: rgba(239, 68, 68, 0.1);
        }

        .glass-btn-accept {
            padding: 6px 18px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
            transition: all 0.15s ease;
        }
        .glass-btn-accept:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);
        }

        /* Message Feed */
        .glass-chat-feed {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .glass-date-divider {
            text-align: center;
            margin: 14px 0;
            position: relative;
        }

        .glass-date-divider span {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--color-text-muted);
            background: var(--glass-surface);
            padding: 3px 12px;
            border-radius: 9999px;
            border: 1px solid var(--glass-border);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
        }

        .glass-msg-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            max-width: 72%;
        }

        .glass-msg-row.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .glass-msg-row.received {
            align-self: flex-start;
        }

        .glass-msg-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--glass-border);
            flex-shrink: 0;
            margin-bottom: 2px;
        }

        .glass-msg-bubble {
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.45;
            word-break: break-word;
            position: relative;
            max-width: 100%;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        html:not(.dark) .glass-msg-row.sent .glass-msg-bubble {
            background: linear-gradient(135deg, #1A1018 0%, #2E1D2B 100%) !important;
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
            border-bottom-right-radius: 4px;
            border: none !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        html:not(.dark) .glass-msg-row.sent .glass-msg-bubble * {
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
        }
        html.dark .glass-msg-row.sent .glass-msg-bubble,
        .dark .glass-msg-row.sent .glass-msg-bubble,
        html.dark .glass-bubble.sent,
        .dark .glass-bubble.sent {
            background: linear-gradient(135deg, #ECD2F3 0%, #FFCDFF 100%) !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            border-bottom-right-radius: 4px;
            border: none !important;
        }
        html.dark .glass-msg-row.sent .glass-msg-bubble *,
        .dark .glass-msg-row.sent .glass-msg-bubble *,
        html.dark .glass-bubble.sent *,
        .dark .glass-bubble.sent * {
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
        }

        .glass-msg-row.received .glass-msg-bubble {
            background: #ffffff !important;
            color: #0f172a !important;
            border-bottom-left-radius: 4px;
            border: 1px solid #E2E8F0 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .glass-msg-row.received .glass-msg-bubble * {
            color: #0f172a !important;
            -webkit-text-fill-color: #0f172a !important;
        }

        .glass-msg-bubble.optimistic {
            opacity: 0.7;
        }

        .glass-msg-meta {
            font-size: 10.5px;
            color: var(--muted, #64748B);
            margin-top: 3px;
            padding: 0 4px;
            display: block !important;
            text-align: right;
        }

        .glass-msg-row:hover .glass-msg-meta {
            display: block;
        }

        /* Quick Emojis Drawer */
        .glass-emoji-drawer {
            display: none;
            padding: 8px 16px;
            gap: 8px;
            background: var(--glass-surface);
            border-top: 1px solid var(--glass-border);
            overflow-x: auto;
        }

        .glass-emoji-drawer.open {
            display: flex;
        }

        .glass-emoji-chip {
            background: rgba(255, 255, 255, 0.45);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 4px 10px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.12s ease;
        }
        .dark .glass-emoji-chip {
            background: rgba(30, 41, 59, 0.45);
        }
        .glass-emoji-chip:hover {
            transform: scale(1.2);
        }

        /* Instagram Style Swipe to Reply Bar & Bubble Quote */
        .glass-reply-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 18px;
            background: var(--glass-surface);
            border-top: 1px solid var(--glass-border);
            border-left: 3px solid #623562;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            z-index: 41;
            animation: slideDownReply 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes slideDownReply {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .glass-reply-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
        }
        .glass-reply-text-col {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .glass-reply-title {
            font-size: 11px;
            font-weight: 800;
            color: #623562;
        }
        .dark .glass-reply-title {
            color: #ECD2F3;
        }
        .glass-reply-body {
            font-size: 11px;
            color: var(--color-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 280px;
        }
        .glass-reply-close-btn {
            background: transparent;
            border: none;
            font-size: 15px;
            font-weight: bold;
            color: var(--color-text-muted);
            cursor: pointer;
            padding: 4px 8px;
            line-height: 1;
            border-radius: 50%;
        }
        .glass-reply-close-btn:hover {
            color: var(--color-text-main);
            background: rgba(0, 0, 0, 0.05);
        }
        .glass-reply-quote {
            padding: 5px 10px;
            margin-bottom: 5px;
            background: rgba(0, 0, 0, 0.06);
            border-left: 3px solid #623562;
            border-radius: 8px;
            font-size: 11px;
            max-width: 260px;
        }
        .dark .glass-reply-quote {
            background: rgba(255, 255, 255, 0.08);
        }
        .glass-reply-quote-author {
            font-weight: 800;
            color: #623562;
            display: block;
            font-size: 10px;
            margin-bottom: 2px;
        }
        .dark .glass-reply-quote-author {
            color: #1A1018;
        }
        .glass-reply-quote-text {
            opacity: 0.85;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
        }

        /* Sticky Bottom Composer (Instagram Style Elevation & Responsiveness) */
        .glass-composer-bar {
            padding: 14px 20px max(18px, env(safe-area-inset-bottom, 16px));
            background: var(--glass-surface);
            border-top: 1px solid var(--glass-border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            flex-shrink: 0;
            position: relative;
            z-index: 40;
        }

        .glass-composer-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--glass-card);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            padding: 6px 12px;
            min-height: 52px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04), inset 0 1px 1px var(--glass-specular);
            transition: all 0.2s ease;
            position: relative;
        }

        .glass-composer-pill:focus-within {
            border-color: #ECD2F3;
            box-shadow: 0 0 0 3px rgba(236, 210, 243, 0.25), inset 0 1px 1px var(--glass-specular);
        }

        .glass-composer-emoji-btn {
            background: none;
            border: none;
            padding: 0;
            width: 36px;
            height: 36px;
            min-width: 36px;
            font-size: 20px;
            cursor: pointer;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.8;
            border-radius: 50%;
            transition: all 0.15s ease;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
            flex-shrink: 0;
        }
        .glass-composer-emoji-btn:hover {
            opacity: 1;
            transform: scale(1.1);
        }
        .glass-composer-emoji-btn:active {
            transform: scale(0.92);
        }

        .glass-composer-textarea {
            flex: 1;
            border: none;
            outline: none;
            font-size: 15px;
            font-family: inherit;
            color: var(--color-text-main);
            background: transparent;
            max-height: 100px;
            resize: none;
            padding: 8px 6px;
            line-height: 1.4;
            min-height: 24px;
        }

        .glass-composer-textarea::placeholder {
            color: var(--color-text-muted);
        }

        .glass-composer-send-btn {
            background: #1A1018;
            color: #ECD2F3;
            border: none;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 8px 18px;
            min-height: 38px;
            border-radius: 20px;
            transition: all 0.18s cubic-bezier(0.34, 1.56, 0.64, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
            white-space: nowrap;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
            flex-shrink: 0;
        }

        .dark .glass-composer-send-btn {
            background: #ECD2F3;
            color: #1A1018;
        }

        .glass-composer-send-btn:hover {
            background: #2E1D2B;
            transform: scale(1.04);
        }

        .dark .glass-composer-send-btn:hover {
            background: #FFCDFF;
        }

        .glass-composer-send-btn:active {
            transform: scale(0.94);
        }

        .glass-composer-send-btn.disabled {
            opacity: 0.45;
            background: transparent;
            color: var(--color-text-main);
            box-shadow: none;
        }

        /* ---------------- SEARCH USER MODAL ---------------- */
        .glass-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            z-index: 100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .glass-modal-backdrop.open {
            display: flex;
        }

        .glass-modal-card {
            width: 100%;
            max-width: 440px;
            max-height: 540px;
            background: var(--glass-card);
            backdrop-filter: blur(36px) saturate(200%);
            -webkit-backdrop-filter: blur(36px) saturate(200%);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: 0 28px 60px rgba(0, 0, 0, 0.2), inset 0 1px 2px var(--glass-specular);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            animation: modal-pop 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes modal-pop {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .glass-modal-header {
            padding: 14px 20px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .glass-modal-title {
            font-size: 15px;
            font-weight: 800;
            color: var(--color-text-main);
            letter-spacing: -0.01em;
        }

        .glass-modal-close {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--color-text-muted);
            cursor: pointer;
            padding: 4px;
            line-height: 1;
        }

        .glass-modal-search {
            padding: 12px 20px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .glass-modal-search-label {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--color-text-main);
        }

        .glass-modal-search-input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 13.5px;
            font-family: inherit;
            color: var(--color-text-main);
            background: transparent;
        }

        .glass-modal-user-list {
            flex: 1;
            overflow-y: auto;
            padding: 8px 0;
            list-style: none;
            margin: 0;
        }

        .glass-modal-user-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 20px;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .glass-modal-user-item:hover {
            background: rgba(255, 255, 255, 0.4);
        }
        .dark .glass-modal-user-item:hover {
            background: rgba(30, 41, 59, 0.4);
        }

        .glass-modal-user-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .glass-modal-user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--glass-border);
            flex-shrink: 0;
        }

        .glass-modal-user-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .glass-modal-username {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--color-text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .glass-modal-fullname {
            font-size: 12px;
            color: var(--color-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .glass-modal-msg-btn {
            background: #1A1018;
            color: #ECD2F3;
            border: none;
            border-radius: 9999px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            box-shadow: 0 4px 12px var(--glass-glow);
        }

        .dark .glass-modal-msg-btn {
            background: #ECD2F3;
            color: #1A1018;
        }

        .glass-modal-msg-btn:hover {
            transform: translateY(-1px);
        }

        /* ---------------- INSTAGRAM DIRECT UPGRADE STYLES ---------------- */
        .glass-online-badge {
            position: absolute;
            bottom: 1px;
            right: 1px;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: #10B981;
            border: 2px solid #FFFFFF;
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.7);
            z-index: 2;
        }
        .dark .glass-online-badge {
            border-color: #0F172A;
        }
        .glass-online-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #059669;
            font-weight: 700;
        }
        .dark .glass-online-pill {
            color: #34D399;
        }
        .glass-online-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
            display: inline-block;
            box-shadow: 0 0 6px rgba(16, 185, 129, 0.8);
            animation: pulseDot 2s infinite ease-in-out;
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.8; }
        }

        /* Instagram 3-Dot Bouncing Typing Bubble */
        .glass-typing-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            margin-bottom: 14px;
            padding-left: 2px;
            animation: fadeIn 0.2s ease;
        }
        .glass-typing-bubble {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 10px 16px;
            background: var(--color-bubble-received);
            border: 1px solid var(--glass-border);
            border-radius: 20px 20px 20px 6px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }
        .typing-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #94a3b8;
            display: inline-block;
            animation: igTypingBounce 1.1s infinite ease-in-out both;
        }
        .dark .typing-dot {
            background: #cbd5e1;
        }
        .typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .typing-dot:nth-child(2) { animation-delay: -0.16s; }
        .typing-dot:nth-child(3) { animation-delay: 0s; }
        @keyframes igTypingBounce {
            0%, 80%, 100% { transform: translateY(0); opacity: 0.45; }
            40% { transform: translateY(-7px); opacity: 1; background: #ECD2F3; box-shadow: 0 2px 6px rgba(236, 210, 243, 0.4); }
        }

        /* Instagram Voice Message Elements (Exact Parity) */
        .glass-composer-voice-btn {
            background: transparent;
            border: none;
            color: var(--color-text-muted);
            cursor: pointer;
            width: 38px;
            height: 38px;
            min-width: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
            user-select: none;
            -webkit-user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        .glass-composer-voice-btn:hover {
            color: #623562;
            background: rgba(236, 210, 243, 0.22);
            transform: scale(1.08);
        }
        .glass-composer-voice-btn:active {
            transform: scale(0.92);
        }
        .glass-composer-voice-btn.recording {
            color: #ffffff !important;
            background: #ef4444 !important;
            animation: pulseRecord 1s infinite alternate;
            transform: scale(1.1);
            box-shadow: 0 0 12px rgba(239, 68, 68, 0.5);
        }
        @keyframes pulseRecord {
            from { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.5); }
            to { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        }
        .glass-voice-recording-overlay {
            position: absolute;
            inset: 3px;
            background: var(--color-panel-bg);
            border-radius: 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 0 8px 0 12px;
            z-index: 25;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            border: 1.5px solid #ef4444;
        }
        .glass-voice-recording-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #ef4444;
            animation: pulseDot 1s infinite;
            flex-shrink: 0;
        }
        .glass-voice-timer {
            font-size: 13.5px;
            font-weight: 800;
            color: #ef4444;
            font-variant-numeric: tabular-nums;
            min-width: 32px;
        }
        .glass-voice-waveform {
            display: flex;
            align-items: center;
            gap: 2.5px;
            flex: 1;
            height: 22px;
            padding: 0 4px;
        }
        .glass-voice-waveform span {
            width: 2.5px;
            background: #ef4444;
            border-radius: 2px;
            animation: waveBounce 0.8s ease-in-out infinite alternate;
        }
        .glass-voice-waveform span:nth-child(1) { height: 6px; animation-delay: 0.1s; }
        .glass-voice-waveform span:nth-child(2) { height: 16px; animation-delay: 0.3s; }
        .glass-voice-waveform span:nth-child(3) { height: 22px; animation-delay: 0.2s; }
        .glass-voice-waveform span:nth-child(4) { height: 10px; animation-delay: 0.4s; }
        .glass-voice-waveform span:nth-child(5) { height: 18px; animation-delay: 0.15s; }
        .glass-voice-waveform span:nth-child(6) { height: 14px; animation-delay: 0.35s; }
        .glass-voice-waveform span:nth-child(7) { height: 20px; animation-delay: 0.25s; }
        .glass-voice-waveform span:nth-child(8) { height: 8px; animation-delay: 0.45s; }
        .glass-voice-waveform span:nth-child(9) { height: 16px; animation-delay: 0.2s; }
        .glass-voice-waveform span:nth-child(10) { height: 10px; animation-delay: 0.35s; }
        .glass-voice-cancel-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: none;
            background: rgba(239, 68, 68, 0.12);
            color: #ef4444;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
            flex-shrink: 0;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        .glass-voice-cancel-btn:hover {
            background: #ef4444;
            color: #ffffff;
            transform: scale(1.08);
        }
        .glass-voice-cancel-btn:active {
            transform: scale(0.92);
        }
        .glass-voice-confirm-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: #1A1018;
            color: #ECD2F3;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(26, 16, 24, 0.35);
            transition: all 0.18s cubic-bezier(0.34, 1.56, 0.64, 1);
            flex-shrink: 0;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        .glass-voice-confirm-btn:hover {
            background: #623562;
            color: #ffffff;
            transform: scale(1.08);
        }
        .glass-voice-confirm-btn:active {
            transform: scale(0.92);
        }

        /* Voice Player Message Bubble */
        .glass-voice-player {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 22px;
            min-width: 220px;
            max-width: 320px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            user-select: none;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            transition: transform 0.12s ease, box-shadow 0.15s ease;
        }
        .glass-voice-player:active {
            transform: scale(0.985);
        }
        .glass-voice-player.sent {
            background: linear-gradient(135deg, #1A1018 0%, #2E1D2B 100%);
            color: #ffffff;
            border-bottom-right-radius: 6px;
        }
        .dark .glass-voice-player.sent {
            background: linear-gradient(135deg, #ECD2F3 0%, #FFCDFF 100%);
            color: #000000;
        }
        .glass-voice-player.received {
            background: var(--color-bubble-received);
            color: var(--color-text-main);
            border: 1px solid var(--glass-border);
            border-bottom-left-radius: 6px;
        }
        .glass-voice-play-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .glass-voice-player.sent .glass-voice-play-btn {
            background: #ECD2F3;
            color: #1A1018;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }
        .dark .glass-voice-player.sent .glass-voice-play-btn {
            background: #1A1018;
            color: #ECD2F3;
        }
        .glass-voice-player.received .glass-voice-play-btn {
            background: #1A1018;
            color: #ECD2F3;
            box-shadow: 0 2px 6px rgba(26, 16, 24, 0.25);
        }
        .dark .glass-voice-player.received .glass-voice-play-btn {
            background: #ECD2F3;
            color: #1A1018;
        }
        .glass-voice-play-btn:hover {
            transform: scale(1.08);
        }
        .glass-voice-play-btn:active {
            transform: scale(0.92);
        }
        .glass-voice-wave-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
        }
        .glass-voice-bars {
            display: flex;
            align-items: center;
            gap: 2.5px;
            height: 20px;
        }
        .glass-voice-bars span {
            width: 2.5px;
            border-radius: 2px;
            transform-origin: bottom;
            transition: height 0.15s ease, opacity 0.2s ease;
        }
        .glass-voice-player.sent .glass-voice-bars span {
            background: rgba(255, 255, 255, 0.75);
        }
        .glass-voice-player.received .glass-voice-bars span {
            background: var(--color-text-muted);
        }
        @keyframes waveBounce {
            0% { transform: scaleY(0.35); opacity: 0.55; }
            50% { transform: scaleY(1.35); opacity: 1; }
            100% { transform: scaleY(0.35); opacity: 0.55; }
        }
        .glass-voice-player.is-playing .glass-voice-bars span {
            animation: waveBounce 0.9s ease-in-out infinite;
        }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(1) { animation-delay: 0.05s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(2) { animation-delay: 0.25s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(3) { animation-delay: 0.45s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(4) { animation-delay: 0.15s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(5) { animation-delay: 0.35s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(6) { animation-delay: 0.55s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(7) { animation-delay: 0.1s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(8) { animation-delay: 0.3s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(9) { animation-delay: 0.5s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(10) { animation-delay: 0.2s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(11) { animation-delay: 0.4s; }
        .glass-voice-player.is-playing .glass-voice-bars span:nth-child(12) { animation-delay: 0.6s; }
        .glass-voice-progress-track {
            width: 100%;
            height: 4px;
            border-radius: 2px;
            background: rgba(0, 0, 0, 0.1);
            overflow: hidden;
            position: relative;
            cursor: pointer;
        }
        .glass-voice-player.sent .glass-voice-progress-track {
            background: rgba(255, 255, 255, 0.3);
        }
        .glass-voice-progress-fill {
            height: 100%;
            border-radius: 2px;
            transition: width 0.08s linear;
        }
        .glass-voice-player.sent .glass-voice-progress-fill {
            background: #ffffff;
        }
        .glass-voice-player.received .glass-voice-progress-fill {
            background: #623562;
        }
        .dark .glass-voice-player.received .glass-voice-progress-fill {
            background: #ECD2F3;
        }
        .glass-voice-duration {
            font-size: 11.5px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .glass-voice-player.sent .glass-voice-duration {
            color: rgba(255, 255, 255, 0.9);
        }
        .dark .glass-voice-player.sent .glass-voice-duration {
            color: #000000;
        }
        .glass-voice-player.received .glass-voice-duration {
            color: var(--color-text-muted);
        }

        /* Chat Photo / Image Bubble */
        .glass-msg-image-wrap {
            max-width: 280px;
            border-radius: 18px;
            overflow: hidden;
            cursor: pointer;
            border: 1px solid var(--glass-border);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
        }
        .glass-msg-image-wrap:hover {
            transform: scale(1.02);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
        }
        .glass-msg-image-wrap img {
            width: 100%;
            max-height: 320px;
            object-fit: cover;
            display: block;
        }
        .glass-msg-image-caption {
            padding: 8px 12px;
            font-size: 13.5px;
            line-height: 1.4;
        }

        .glass-msg-video-wrap {
            max-width: 320px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--glass-border);
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
            position: relative;
            background: #000;
        }
        .glass-msg-video-wrap video {
            width: 100%;
            max-height: 380px;
            object-fit: contain;
            display: block;
            border-radius: 18px;
            background: #000;
        }

        /* Unsend Message Trigger */
        .glass-msg-row {
            position: relative;
        }
        .glass-msg-unsend-btn {
            opacity: 0;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(8px);
            border: 1px solid var(--glass-border);
            border-radius: 50%;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #EF4444;
            transition: all 0.18s ease;
            font-size: 11px;
            font-weight: 800;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            z-index: 5;
        }
        .dark .glass-msg-unsend-btn {
            background: rgba(30, 41, 59, 0.9);
        }
        .glass-msg-row.sent .glass-msg-unsend-btn {
            left: -32px;
        }
        .glass-msg-row:hover .glass-msg-unsend-btn {
            opacity: 1;
        }
        .glass-msg-unsend-btn:hover {
            background: #EF4444;
            color: #FFFFFF;
            transform: translateY(-50%) scale(1.1);
        }

        /* Long-press Instagram Action Sheet Modal */
        .glass-action-sheet-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            animation: fadeIn 0.15s ease-out;
        }
        .glass-action-sheet {
            width: 100%;
            max-width: 440px;
            margin: 0 16px 24px 16px;
            background: var(--glass-card);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            animation: slideUp 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes slideUp {
            from { transform: translateY(100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .glass-action-sheet-handle {
            width: 36px;
            height: 4px;
            border-radius: 2px;
            background: rgba(148, 163, 184, 0.4);
            margin: 0 auto 8px auto;
        }
        .glass-action-sheet-header {
            font-size: 13px;
            font-weight: 700;
            color: var(--color-text-muted);
            text-align: center;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--glass-border);
        }
        .glass-action-sheet-actions {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .glass-action-sheet-btn {
            width: 100%;
            padding: 14px 16px;
            border-radius: 14px;
            border: none;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            text-align: center;
        }
        .glass-action-sheet-btn.edit {
            background: rgba(236, 210, 243, 0.2);
            color: #1A1018;
        }
        .dark .glass-action-sheet-btn.edit {
            background: rgba(236, 210, 243, 0.16);
            color: #ECD2F3;
        }
        .glass-action-sheet-btn.edit:hover {
            background: #ECD2F3;
            color: #1A1018;
        }
        .glass-action-sheet-btn.danger {
            background: rgba(239, 68, 68, 0.1);
            color: #EF4444;
        }
        .glass-action-sheet-btn.danger:hover {
            background: #EF4444;
            color: #FFFFFF;
        }
        .glass-action-sheet-btn.cancel {
            background: rgba(148, 163, 184, 0.1);
            color: var(--color-text-main);
        }
        .glass-action-sheet-btn.cancel:hover {
            background: rgba(148, 163, 184, 0.2);
        }

        /* Image Lightbox Modal */
        .glass-lightbox-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(12px);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            cursor: zoom-out;
            animation: fadeIn 0.2s ease;
        }
        .glass-lightbox-overlay img {
            max-width: 90vw;
            max-height: 85vh;
            border-radius: 16px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
            object-fit: contain;
        }
        .glass-lightbox-close {
            position: absolute;
            top: 20px;
            right: 24px;
            background: rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            font-size: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }
        .glass-lightbox-close:hover {
            background: rgba(255, 255, 255, 0.4);
        }

        /* ---------------- RESPONSIVE BREAKPOINT (INSTAGRAM DIRECT NATIVE FEEL) ---------------- */
        @media (max-width: 768px) {
            body.chat-active {
                overflow: hidden !important;
                position: fixed !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
            }

            /* Hide the global store navbar when active chat is open */
            body.chat-active header,
            body.chat-active [x-data*="userMenuOpen"],
            body.chat-active .k71-mobile-bottom-nav,
            body.chat-active .k71-sticky-action-bar {
                display: none !important;
            }

            #k71-chat-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                height: calc(100dvh - 56px) !important;
                max-height: calc(100dvh - 56px) !important;
                min-height: 380px !important;
                overflow: hidden !important;
                display: flex !important;
                align-items: stretch !important;
                margin-bottom: 0 !important;
            }
            body.chat-active #k71-chat-wrapper {
                position: fixed !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                height: 100dvh !important;
                max-height: 100dvh !important;
                z-index: 9999 !important;
                background: var(--surface, #FFFFFF) !important;
            }
            .glass-chat-frame {
                border-radius: 0 !important;
                border: none !important;
                box-shadow: none !important;
                width: 100% !important;
                max-width: 100% !important;
                height: 100% !important;
                min-height: 100% !important;
                max-height: 100% !important;
                flex: 1 1 0% !important;
                overflow: hidden !important;
                position: relative;
            }
            .glass-sidebar {
                width: 100% !important;
                min-width: 100% !important;
                max-width: 100% !important;
                height: 100% !important;
                border-right: none !important;
                display: flex !important;
                flex-direction: column !important;
                flex: 1 1 0% !important;
                min-height: 0 !important;
                overflow: hidden !important;
            }
            .glass-conv-list {
                flex: 1 1 0% !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch;
            }
            .glass-chat-pane {
                display: none;
                position: absolute;
                inset: 0;
                width: 100% !important;
                height: 100% !important;
                z-index: 20;
                overflow: hidden;
                flex-direction: column;
            }
            body.chat-active .glass-sidebar,
            .glass-chat-frame.chat-active .glass-sidebar {
                display: none !important;
            }
            body.chat-active .glass-chat-pane,
            .glass-chat-frame.chat-active .glass-chat-pane {
                display: flex !important;
            }
            #glassActiveChat {
                height: 100% !important;
                max-height: 100% !important;
                min-height: 0 !important;
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
                width: 100% !important;
            }
            .glass-chat-header {
                height: 52px !important;
                min-height: 52px !important;
                max-height: 52px !important;
                padding: 0 10px 0 6px !important;
                gap: 8px !important;
                flex-shrink: 0 !important;
                position: sticky !important;
                top: 0 !important;
                z-index: 30 !important;
                background: var(--glass-card, #FFFFFF) !important;
                border-bottom: 1px solid var(--glass-border, #E2E8F0) !important;
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
            }
            .glass-chat-header-user {
                gap: 8px !important;
                min-width: 0 !important;
                flex: 1 1 auto !important;
                display: flex !important;
                align-items: center !important;
            }
            .glass-back-btn {
                display: flex !important;
                width: 38px !important;
                height: 38px !important;
                min-width: 38px !important;
                align-items: center !important;
                justify-content: center !important;
                border-radius: 50% !important;
                background: transparent !important;
                border: none !important;
                color: var(--color-text-main, #0F172A) !important;
                cursor: pointer !important;
                margin-right: 2px !important;
            }
            .glass-chat-header-avatar {
                width: 36px !important;
                height: 36px !important;
                border-radius: 50% !important;
            }
            .glass-chat-header-username {
                font-size: 14px !important;
                font-weight: 700 !important;
                max-width: 160px !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
            }
            .glass-chat-header-status {
                font-size: 11px !important;
            }
            .glass-chat-feed {
                flex: 1 1 0% !important;
                min-height: 0 !important;
                overflow-y: auto !important;
                overscroll-behavior: contain !important;
                -webkit-overflow-scrolling: touch;
                padding: 10px 12px !important;
                gap: 6px !important;
                display: flex !important;
                flex-direction: column !important;
            }
            .glass-msg-row {
                max-width: 80% !important;
            }
            .glass-msg-bubble {
                font-size: 14px !important;
                padding: 8px 13px !important;
                line-height: 1.4 !important;
                word-break: break-word !important;
            }
            .glass-composer-bar {
                flex-shrink: 0 !important;
                padding: 6px 10px max(8px, env(safe-area-inset-bottom, 8px)) !important;
                background: var(--glass-card, #FFFFFF) !important;
                z-index: 50 !important;
                border-top: 1px solid var(--glass-border, #E2E8F0) !important;
            }
            .glass-composer-pill {
                padding: 3px 6px 3px 10px !important;
                gap: 4px !important;
                border-radius: 22px !important;
                min-height: 42px !important;
                background: var(--glass-surface, #F1F5F9) !important;
                border: 1px solid var(--glass-border, #E2E8F0) !important;
                display: flex !important;
                align-items: center !important;
                width: 100% !important;
            }

            /* Dark Mode High-Contrast Mobile Overrides (Covers .dark, body.dark, and system dark preference) */
            html.dark .glass-chat-header,
            .dark .glass-chat-header,
            body.dark .glass-chat-header,
            #k71-chat-wrapper.dark .glass-chat-header {
                background: #090d16 !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
            }
            html.dark .glass-chat-header-username,
            .dark .glass-chat-header-username,
            body.dark .glass-chat-header-username,
            #k71-chat-wrapper.dark .glass-chat-header-username,
            html.dark .glass-back-btn,
            .dark .glass-back-btn,
            body.dark .glass-back-btn,
            html.dark .glass-chat-header button,
            .dark .glass-chat-header button {
                color: #ffffff !important;
                -webkit-text-fill-color: #ffffff !important;
            }
            html.dark .glass-back-btn svg,
            .dark .glass-back-btn svg,
            body.dark .glass-back-btn svg,
            html.dark .glass-chat-header button svg,
            .dark .glass-chat-header button svg {
                color: #ffffff !important;
                stroke: #ffffff !important;
            }
            html.dark .glass-chat-header-status,
            .dark .glass-chat-header-status,
            body.dark .glass-chat-header-status {
                color: #94a3b8 !important;
                -webkit-text-fill-color: #94a3b8 !important;
            }
            html.dark .glass-composer-bar,
            .dark .glass-composer-bar,
            body.dark .glass-composer-bar,
            #k71-chat-wrapper.dark .glass-composer-bar {
                background: #090d16 !important;
                border-top: 1px solid rgba(255, 255, 255, 0.12) !important;
            }
            html.dark .glass-composer-pill,
            .dark .glass-composer-pill,
            body.dark .glass-composer-pill,
            #k71-chat-wrapper.dark .glass-composer-pill {
                background: #141c2b !important;
                border: 1px solid rgba(255, 255, 255, 0.16) !important;
            }
            html.dark .glass-composer-textarea,
            .dark .glass-composer-textarea,
            html.dark .glass-composer-input,
            .dark .glass-composer-input,
            html.dark #glassMessageInput,
            .dark #glassMessageInput {
                color: #ffffff !important;
                -webkit-text-fill-color: #ffffff !important;
                background: transparent !important;
            }
            html.dark .glass-composer-textarea::placeholder,
            .dark .glass-composer-textarea::placeholder,
            html.dark .glass-composer-input::placeholder,
            .dark .glass-composer-input::placeholder,
            html.dark #glassMessageInput::placeholder,
            .dark #glassMessageInput::placeholder {
                color: #64748b !important;
                -webkit-text-fill-color: #64748b !important;
            }
            html.dark .glass-composer-bar .glass-icon-btn,
            .dark .glass-composer-bar .glass-icon-btn,
            html.dark .glass-composer-pill button,
            .dark .glass-composer-pill button {
                color: #cbd5e1 !important;
                -webkit-text-fill-color: #cbd5e1 !important;
            }
            html.dark .glass-composer-bar .glass-icon-btn svg,
            .dark .glass-composer-bar .glass-icon-btn svg,
            html.dark .glass-composer-pill button svg,
            .dark .glass-composer-pill button svg {
                color: #cbd5e1 !important;
                stroke: #cbd5e1 !important;
            }

            @media (prefers-color-scheme: dark) {
                html:not(.light) .glass-chat-header {
                    background: #090d16 !important;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
                }
                html:not(.light) .glass-chat-header-username,
                html:not(.light) .glass-back-btn,
                html:not(.light) .glass-chat-header button {
                    color: #ffffff !important;
                    -webkit-text-fill-color: #ffffff !important;
                }
                html:not(.light) .glass-back-btn svg,
                html:not(.light) .glass-chat-header button svg {
                    color: #ffffff !important;
                    stroke: #ffffff !important;
                }
                html:not(.light) .glass-chat-header-status {
                    color: #94a3b8 !important;
                    -webkit-text-fill-color: #94a3b8 !important;
                }
                html:not(.light) .glass-composer-bar {
                    background: #090d16 !important;
                    border-top: 1px solid rgba(255, 255, 255, 0.12) !important;
                }
                html:not(.light) .glass-composer-pill {
                    background: #141c2b !important;
                    border: 1px solid rgba(255, 255, 255, 0.16) !important;
                }
                html:not(.light) .glass-composer-textarea,
                html:not(.light) .glass-composer-input,
                html:not(.light) #glassMessageInput {
                    color: #ffffff !important;
                    -webkit-text-fill-color: #ffffff !important;
                    background: transparent !important;
                }
                html:not(.light) .glass-composer-textarea::placeholder,
                html:not(.light) .glass-composer-input::placeholder,
                html:not(.light) #glassMessageInput::placeholder {
                    color: #64748b !important;
                    -webkit-text-fill-color: #64748b !important;
                }
                html:not(.light) .glass-composer-bar .glass-icon-btn,
                html:not(.light) .glass-composer-pill button {
                    color: #cbd5e1 !important;
                    -webkit-text-fill-color: #cbd5e1 !important;
                }
                html:not(.light) .glass-composer-bar .glass-icon-btn svg,
                html:not(.light) .glass-composer-pill button svg {
                    color: #cbd5e1 !important;
                    stroke: #cbd5e1 !important;
                }
            }
            .glass-composer-textarea {
                font-size: 15px !important;
                padding: 6px 4px !important;
                min-height: 30px !important;
                max-height: 84px !important;
                line-height: 1.35 !important;
                border: none !important;
                outline: none !important;
                background: transparent !important;
                resize: none !important;
                flex: 1 1 auto !important;
                min-width: 0 !important;
            }
            .glass-composer-emoji-btn {
                width: 32px !important;
                height: 32px !important;
                min-width: 32px !important;
                font-size: 18px !important;
            }
            .glass-composer-send-btn {
                background: transparent !important;
                color: #623562 !important;
                border: none !important;
                font-size: 14px !important;
                font-weight: 700 !important;
                padding: 4px 8px !important;
                min-width: auto !important;
                min-height: auto !important;
                height: auto !important;
                cursor: pointer !important;
                box-shadow: none !important;
                border-radius: 8px !important;
            }
            .glass-composer-send-btn:not(.active) {
                display: none !important;
            }
            .glass-composer-send-btn.active {
                display: inline-flex !important;
            }
            .glass-composer-voice-btn.hidden-by-text {
                display: none !important;
            }
        }

        @media (min-width: 769px) {
            .glass-chat-frame.chat-active .glass-back-btn {
                display: none;
            }
        }
    </style>
</head>
<body class="grail-marketplace-body bg-[#000000] text-[#EFE9F2] min-h-screen antialiased selection:bg-[#ECD2F3] selection:text-[#1A1018]" style="font-family: var(--font-grail-sans, 'Switzer', sans-serif);">

    <!-- Standard Header Navbar without Search Bar and Category Slider per user instruction -->
    <x-k71-nav :hideSearch="true" :hideCategories="true" :grailTheme="true" />

    <div id="k71-chat-wrapper">
        <div class="glass-chat-frame" id="glassMainContainer">
            
            <!-- ==============================================================
                 LEFT SIDEBAR: INBOX CONVERSATIONS & DUAL TABS
                 ============================================================== -->
            <aside class="glass-sidebar" id="glassSidebar">
                <!-- Header: Current User + New Chat Button -->
                <div class="glass-sidebar-header">
                    <div class="glass-user-profile">
                        @php
                            $uName = $user?->name ?? ($user?->username ?? 'Guest');
                            $uHandle = $user?->username ?? 'guest';
                            $uAvatar = $user?->avatar ?? null;
                        @endphp
                        <div class="glass-user-avatar-wrap" id="sidebarAvatarBtn" title="Click to upload profile photo">
                            <img src="{{ format_user_avatar($uAvatar, $uName) }}" 
                                 alt="{{ $uHandle }}" 
                                 onerror="this.onerror=null;this.src='{{ asset('images/default-avatar.png') }}';"
                                 class="glass-user-avatar my-user-avatar"
                                 id="mySidebarAvatar">
                            <span class="glass-avatar-camera-badge" title="Change photo">
                                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </span>
                            <input type="file" id="sidebarAvatarInput" accept="image/jpeg,image/png,image/webp,image/jpg" style="display: none;">
                        </div>
                        <div style="display: flex; flex-direction: column; min-width: 0; cursor: pointer;" onclick="document.getElementById('sidebarAvatarInput').click()">
                            <span class="glass-user-name">&#64;{{ $uHandle }}</span>
                            <span style="font-size: 10px; font-weight: 600; color: #C9A24A; letter-spacing: 0.04em;">Edit Photo</span>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" class="glass-icon-btn chat-theme-toggle-btn" id="chatThemeToggleSidebar" title="Toggle Dark / Light Mode" style="cursor: pointer;">
                            <svg class="sun-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="5"></circle>
                                <line x1="12" y1="1" x2="12" y2="3"></line>
                                <line x1="12" y1="21" x2="12" y2="23"></line>
                                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                <line x1="1" y1="12" x2="3" y2="12"></line>
                                <line x1="21" y1="12" x2="23" y2="12"></line>
                                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                            </svg>
                            <svg class="moon-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                        </button>
                        <button type="button" class="glass-icon-btn" id="glassNewChatBtn" title="Search user or start message">
                            <!-- Instagram / Pencil Edit Icon -->
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Instagram Dual Inbox Segmented Tabs (Primary, Requests, Recordings) -->
                <div class="glass-tabs-bar">
                    <button type="button" class="glass-tab-btn active" id="tabPrimaryBtn" data-tab="primary">
                        <span>Primary</span>
                    </button>
                    <button type="button" class="glass-tab-btn" id="tabRequestsBtn" data-tab="requests">
                        <span>Requests</span>
                        <span class="glass-tab-badge" id="requestsCountBadge" style="display: none;">0</span>
                    </button>
                    <button type="button" class="glass-tab-btn" id="tabRecordingsBtn" data-tab="recordings">
                        <span>Recordings</span>
                    </button>
                </div>

                <!-- In-Chat Search / Filter Input -->
                <div class="glass-search-wrap">
                    <div class="glass-search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="glassFilterInput" class="glass-search-input" placeholder="Search conversations...">
                    </div>
                </div>

                <!-- Scrollable Conversations Stream -->
                <ul class="glass-conv-list" id="glassConversationsList">
                    <li style="padding: 36px 20px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                        Loading your direct messages...
                    </li>
                </ul>
            </aside>

            <!-- ==============================================================
                 RIGHT CHAT PANE: EMPTY STATE & ACTIVE CHAT
                 ============================================================== -->
            <main class="glass-chat-pane" id="glassChatPane">
                
                <!-- 1. EMPTY STATE (When no thread selected) -->
                <div class="glass-empty-state" id="glassEmptyState">
                    <div class="glass-empty-circle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </div>
                    <h2 class="glass-empty-title">Your Messages</h2>
                    <p class="glass-empty-desc">Send private messages and requests to any user, buyer, or creator across K71.</p>
                    <button type="button" class="glass-btn-primary" id="glassEmptySendBtn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Send Message</span>
                    </button>
                </div>

                <!-- 2. ACTIVE CHAT STATE -->
                <div id="glassActiveChat" style="display: none; height: 100%; flex-direction: column;">
                    
                    <!-- Chat Header -->
                    <div class="glass-chat-header">
                        <div class="glass-chat-header-user" id="headerUserClickable" style="cursor: pointer;" title="Click to view profile details">
                            <!-- Instagram-Style Back Button -->
                            <button type="button" class="glass-back-btn" id="glassBackBtn" title="Back to Inbox" aria-label="Back to Inbox" onclick="event.stopPropagation();">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="19" y1="12" x2="5" y2="12"></line>
                                    <polyline points="12 19 5 12 12 5"></polyline>
                                </svg>
                            </button>
                            
                            <div style="position: relative; flex-shrink: 0;">
                                <img src="" alt="" class="glass-chat-header-avatar" id="headerAvatar">
                                <span class="glass-online-badge" id="headerOnlineDot" style="display: none;" title="Active now"></span>
                            </div>
                            <div class="glass-chat-header-info">
                                <span class="glass-chat-header-username" id="headerUsername">&#64;username</span>
                                <span class="glass-chat-header-status" id="headerStatus">
                                    <span class="glass-online-indicator"></span> Active now
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 relative">
                            <button type="button" class="glass-icon-btn" id="headerVoiceCallBtn" title="Start Voice Call" aria-label="Voice Call">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </button>

                            <button type="button" class="glass-icon-btn" id="headerVideoCallBtn" title="Start Video Call" aria-label="Video Call">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="23 7 16 12 23 17 23 7"></polygon>
                                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                                </svg>
                            </button>

                            <button type="button" class="glass-icon-btn" id="headerInfoBtn" title="View Profile Details">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="16" x2="12" y2="12"></line>
                                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                </svg>
                            </button>

                            <!-- Dark Mode Toggle Button (Main Chat Header) -->
                            <button type="button" class="glass-icon-btn chat-theme-toggle-btn" id="chatThemeToggleMain" title="Toggle Dark / Light Mode" style="cursor: pointer;">
                                <svg class="sun-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="5"></circle>
                                    <line x1="12" y1="1" x2="12" y2="3"></line>
                                    <line x1="12" y1="21" x2="12" y2="23"></line>
                                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                    <line x1="1" y1="12" x2="3" y2="12"></line>
                                    <line x1="21" y1="12" x2="23" y2="12"></line>
                                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                                </svg>
                                <svg class="moon-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                </svg>
                            </button>

                            <!-- Instagram 3-Dot Conversation Options Menu -->
                            <button type="button" class="glass-icon-btn" id="headerMoreOptionsBtn" title="More Options">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="1.5"></circle>
                                    <circle cx="19" cy="12" r="1.5"></circle>
                                    <circle cx="5" cy="12" r="1.5"></circle>
                                </svg>
                            </button>

                            <!-- 3-Dot Dropdown Menu -->
                            <div id="chatOptionsDropdown" class="hidden absolute right-0 top-12 w-52 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl z-50 py-1 text-xs divide-y divide-slate-100 dark:divide-slate-800">
                                <div class="py-1">
                                    <button type="button" id="optToggleDarkMode" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200">
                                        <span>🌓</span> <span id="themeToggleLabel">Toggle Dark / Light Mode</span>
                                    </button>
                                </div>
                                <div class="py-1">
                                    <button type="button" id="optViewProfile" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200">
                                        <span>👤</span> View Profile &amp; Store
                                    </button>
                                    <button type="button" id="optSearchInChat" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200">
                                        <span>🔍</span> Search in Chat
                                    </button>
                                </div>
                                <div class="py-1">
                                    <button type="button" id="optLockChatToggle" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200">
                                        <span>🔒</span> <span id="optLockChatLabel">Lock Chat with PIN</span>
                                    </button>
                                    <button type="button" id="optMuteChat" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200">
                                        <span>🔔</span> Mute Notifications
                                    </button>
                                    <button type="button" id="optDeleteChat" class="w-full text-left px-3.5 py-2 hover:bg-rose-50 dark:hover:bg-rose-950/40 flex items-center gap-2 font-bold text-rose-600 dark:text-rose-400">
                                        <span>👁️‍🗨️</span> Hide / Clear Chat
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ⚡ INSTAGRAM DIRECT REQUEST ACTION BANNER (Shown for incoming unaccepted requests) -->
                    <div class="glass-request-banner" id="glassRequestBanner" style="display: none;">
                        <div class="glass-request-banner-header">
                            <div class="glass-request-badge-icon">⚡</div>
                            <div class="glass-request-banner-text">
                                <div class="glass-request-banner-title" id="requestBannerTitle">Message Request</div>
                                <div class="glass-request-banner-sub">They want to send you a message. Choose whether to accept or decline.</div>
                            </div>
                        </div>
                        <div class="glass-request-banner-actions">
                            <button type="button" class="glass-btn-decline" id="btnDeclineRequest">Decline</button>
                            <button type="button" class="glass-btn-accept" id="btnAcceptRequest">Accept Request</button>
                        </div>
                    </div>

                    <!-- Scrollable Messages Feed -->
                    <div class="glass-chat-feed" id="glassChatFeed">
                        <!-- Messages dynamically appended here -->
                    </div>

                    <!-- Quick Emojis Drawer -->
                    <div class="glass-emoji-drawer" id="glassEmojiDrawer">
                        <button type="button" class="glass-emoji-chip" data-emoji="❤️">❤️</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="😂">😂</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="🔥">🔥</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="👍">👍</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="😍">😍</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="🙌">🙌</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="🎉">🎉</button>
                        <button type="button" class="glass-emoji-chip" data-emoji="✨">✨</button>
                    </div>

                    <!-- Instagram-Style Reply Preview Bar -->
                    <div id="glassReplyBar" class="glass-reply-bar" style="display: none;">
                        <div class="glass-reply-left">
                            <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v3M3 10l6-6m-6 6l6 6"/></svg>
                            <div class="glass-reply-text-col">
                                <span class="glass-reply-title" id="glassReplyTargetName">Replying to...</span>
                                <span class="glass-reply-body" id="glassReplyTargetBody">Message preview</span>
                            </div>
                        </div>
                        <button type="button" id="glassReplyCancelBtn" class="glass-reply-close-btn" title="Cancel reply">✕</button>
                    </div>

                    <!-- Instagram-Style Editing Message Preview Bar -->
                    <div id="glassEditingBar" class="glass-reply-bar" style="display: none; background: rgba(236, 210, 243, 0.12); border-top: 1px solid rgba(236, 210, 243, 0.3);">
                        <div class="glass-reply-left">
                            <svg class="w-4 h-4 text-[#C9A24A] dark:text-[#ECD2F3]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            <div class="glass-reply-text-col">
                                <span class="glass-reply-title" style="color: #ECD2F3; font-weight: 700;">Editing message</span>
                                <span class="glass-reply-body" id="glassEditingText">Original message</span>
                            </div>
                        </div>
                        <button type="button" id="glassEditingCancelBtn" class="glass-reply-close-btn" title="Cancel edit">✕</button>
                    </div>

                    <!-- Sticky Bottom Input Composer -->
                    <div class="glass-composer-bar">
                        <div class="glass-composer-pill">
                            <button type="button" class="glass-composer-emoji-btn" id="glassEmojiToggleBtn" title="Insert Emoji">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                                    <line x1="9" y1="9" x2="9.01" y2="9"></line>
                                    <line x1="15" y1="9" x2="15.01" y2="9"></line>
                                </svg>
                            </button>
                            <button type="button" class="glass-composer-emoji-btn" id="glassAttachBtn" title="Send Photo">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </button>
                            <input type="file" id="glassPhotoInput" accept="image/*" style="display: none;">

                            <button type="button" class="glass-composer-emoji-btn" id="glassAttachVideoBtn" title="Send Video">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="23 7 16 12 23 17 23 7"></polygon>
                                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                                </svg>
                            </button>
                            <input type="file" id="glassVideoInput" accept="video/mp4,video/webm,video/quicktime,video/mov,video/*" style="display: none;">
                            
                            <textarea id="glassMessageInput" 
                                      class="glass-composer-textarea" 
                                      rows="1" 
                                      placeholder="Message..." 
                                      autocomplete="off"></textarea>

                            <!-- Voice Recording Active Overlay (Instagram Direct Exact Layout) -->
                            <div class="glass-voice-recording-overlay" id="glassVoiceOverlay" style="display: none;">
                                <button type="button" class="glass-voice-cancel-btn" id="glassVoiceCancelBtn" title="Discard voice note">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                </button>
                                <div class="glass-voice-recording-dot"></div>
                                <span class="glass-voice-timer" id="glassVoiceTimer">0:00</span>
                                <div class="glass-voice-waveform">
                                    <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                                </div>
                                <button type="button" class="glass-voice-confirm-btn" id="glassVoiceConfirmBtn" title="Send voice note">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                                </button>
                            </div>

                            <!-- Voice Note Mic Button (Tap to record) -->
                            <button type="button" class="glass-composer-voice-btn" id="glassVoiceBtn" title="Tap to record voice message (Instagram style)">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z"></path>
                                    <path d="M19 10v2a7 7 0 01-14 0v-2"></path>
                                    <line x1="12" y1="19" x2="12" y2="23"></line>
                                    <line x1="8" y1="23" x2="16" y2="23"></line>
                                </svg>
                            </button>

                            <button type="button" class="glass-composer-send-btn" id="glassSendBtn" title="Send" style="display: none;">
                                Send
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3. INTEGRATED CALL RECORDINGS LIBRARY PANE -->
                <div id="k71RecordingsPane">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border-bottom:1px solid var(--glass-border,rgba(148,163,184,0.22));padding-bottom:12px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <button type="button" class="glass-back-btn" id="k71RecMobileBackBtn" title="Back to Inbox" aria-label="Back to Inbox">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="19" y1="12" x2="5" y2="12"></line>
                                    <polyline points="12 19 5 12 12 5"></polyline>
                                </svg>
                            </button>
                            <div>
                                <h2 style="margin:0;font-size:18px;font-weight:800;letter-spacing:-0.02em;">Call Recordings</h2>
                                <p style="margin:2px 0 0;font-size:12px;color:var(--color-text-muted);">Mutual-consent encrypted voice and video recordings stored privately.</p>
                            </div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <select id="k71RecFilterType" class="glass-search-input" style="width:auto;padding:7px 12px;border-radius:12px;border:1px solid var(--glass-border,rgba(148,163,184,0.3));font-size:12.5px;">
                                <option value="all">All Types</option>
                                <option value="voice">Voice Calls</option>
                                <option value="video">Video Calls</option>
                            </select>
                            <input type="date" id="k71RecFilterDateFrom" class="glass-search-input" style="width:auto;padding:7px 10px;border-radius:12px;border:1px solid var(--glass-border,rgba(148,163,184,0.3));font-size:12.5px;" title="From Date">
                            <input type="text" id="k71RecFilterSearch" class="glass-search-input" placeholder="Filter by @username..." style="width:170px;padding:7px 12px;border-radius:12px;border:1px solid var(--glass-border,rgba(148,163,184,0.3));font-size:12.5px;">
                        </div>
                    </div>
                    <div id="k71RecordingsGrid" class="k71-recordings-grid">
                        <div style="padding:36px;text-align:center;color:var(--color-text-muted);font-size:13px;">Loading private call recordings...</div>
                    </div>
                </div>

            </main>
        </div>

        <!-- ==============================================================
             SEARCH ANY USER MODAL (Instagram Style)
             ============================================================== -->
        <div class="glass-modal-backdrop" id="glassSearchModal">
            <div class="glass-modal-card">
                <div class="glass-modal-header">
                    <div style="width: 20px;"></div>
                    <div class="glass-modal-title">New Message</div>
                    <button type="button" class="glass-modal-close" id="glassCloseModalBtn">&times;</button>
                </div>
                
                <div class="glass-modal-search">
                    <span class="glass-modal-search-label">To:</span>
                    <input type="text" id="glassUserSearchInput" class="glass-modal-search-input" placeholder="Search any username or name..." autocomplete="off">
                </div>

                <ul class="glass-modal-user-list" id="glassModalUserList">
                    <li style="padding: 32px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                        Type a username to find any buyer, customer, or seller across K71.
                    </li>
                </ul>
            </div>
        </div>

        <!-- ==============================================================
             INSTAGRAM ACTION SHEET MODAL (Long-Press / Touch / Context Menu)
             ============================================================== -->
        <div class="glass-action-sheet-overlay" id="glassActionSheetModal" style="display: none;">
            <div class="glass-action-sheet">
                <div class="glass-action-sheet-handle"></div>
                <div class="glass-action-sheet-header" id="actionSheetHeader">Options</div>
                <div class="glass-action-sheet-actions">
                    <button type="button" class="glass-action-sheet-btn edit" id="actionSheetEditBtn" style="display: none;">Edit Message</button>
                    <button type="button" class="glass-action-sheet-btn edit" id="actionSheetLockBtn" style="display: none;">Lock Chat</button>
                    <button type="button" class="glass-action-sheet-btn edit" id="actionSheetUnlockBtn" style="display: none;">Unlock Chat</button>
                    <button type="button" class="glass-action-sheet-btn edit" id="actionSheetRemoveLockBtn" style="display: none;">Remove Chat Lock</button>
                    <button type="button" class="glass-action-sheet-btn danger" id="actionSheetDangerBtn">Hide</button>
                    <button type="button" class="glass-action-sheet-btn cancel" id="actionSheetCancelBtn">Cancel</button>
                </div>
            </div>
        </div>

        <!-- ==============================================================
             IMAGE LIGHTBOX VIEWER
             ============================================================== -->
        <div class="glass-lightbox-overlay" id="glassImageLightbox" style="display: none;">
            <button type="button" class="glass-lightbox-close" id="glassLightboxClose">&times;</button>
            <img id="lightboxImg" src="" alt="Enlarged photo">
        </div>

        <!-- ==============================================================
             USER / VENDOR PROFILE POPUP MODAL (Glassmorphic)
             ============================================================== -->
        <div class="glass-modal-backdrop" id="glassUserProfileModal" style="display: none; z-index: 1050; align-items: center; justify-content: center; backdrop-filter: blur(12px);">
            <div class="glass-modal-card" style="max-height: 90vh; overflow-y: auto; overflow-x: hidden; border-radius: 28px; width: 100%; max-width: 440px; box-shadow: 0 32px 80px rgba(0,0,0,0.32);">
                <!-- Header with Close Button -->
                <div class="glass-modal-header" style="position: relative; border-bottom: none; padding: 16px 20px 8px;">
                    <div style="width: 24px;"></div>
                    <div class="glass-modal-title" style="font-size: 15px; font-weight: 800; letter-spacing: -0.01em;">Profile Information</div>
                    <button type="button" class="glass-modal-close" id="profileModalCloseBtn" style="cursor: pointer; font-size: 24px; line-height: 1;">&times;</button>
                </div>

                <!-- Profile Banner / Header Cover -->
                <div style="position: relative; margin: 8px 16px 0; border-radius: 20px; overflow: hidden; height: 110px; background: linear-gradient(135deg, #0D0D0D 0%, #1A1018 55%, #3B1E47 100%);">
                    <img id="profileModalBanner" src="" alt="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                    <div style="position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(0,0,0,0.08), rgba(0,0,0,0.45));"></div>
                </div>

                <!-- Avatar and Details -->
                <div style="padding: 0 20px; position: relative; margin-top: -46px; text-align: center;">
                    <div style="position: relative; display: inline-block;">
                        <img id="profileModalAvatar" src="" alt="" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 4px solid var(--glass-card); box-shadow: 0 8px 24px rgba(0,0,0,0.18);">
                        <span id="profileModalOnlineBadge" style="position: absolute; bottom: 4px; right: 4px; width: 18px; height: 18px; border-radius: 50%; background: #10B981; border: 3px solid var(--glass-card);" title="Active now"></span>
                    </div>

                    <div style="margin-top: 10px;">
                        <h3 id="profileModalName" style="font-size: 18px; font-weight: 800; color: var(--color-text-main); margin: 0; letter-spacing: -0.02em;">User Name</h3>
                        <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 5px;">
                            <span id="profileModalUsername" style="font-size: 13.5px; font-weight: 600; color: var(--color-text-muted);">&#64;user</span>
                            <span id="profileModalRoleBadge" style="font-size: 11px; font-weight: 700; padding: 2px 10px; border-radius: 9999px; background: rgba(236, 210, 243, 0.25); color: var(--color-text-main); border: 1px solid rgba(201, 162, 74, 0.35);">Verified</span>
                        </div>
                    </div>

                    <!-- Online Status & Member Info -->
                    <div id="profileModalStatusPill" style="margin-top: 8px; font-size: 12px; color: var(--color-text-muted); font-weight: 600;">
                        Active now
                    </div>

                    <!-- Bio / Tagline Quote -->
                    <div id="profileModalBioWrap" style="margin-top: 14px; padding: 12px 14px; background: rgba(255, 255, 255, 0.4); border: 1px solid var(--glass-border); border-radius: 14px; font-size: 12.5px; color: var(--color-text-main); line-height: 1.45; text-align: left;">
                        <span id="profileModalBio">Member of K71 Direct Commerce community.</span>
                    </div>

                    <!-- Vendor Specific Storefront Card -->
                    <div id="profileModalVendorBox" style="margin-top: 14px; padding: 14px; background: linear-gradient(135deg, rgba(236,210,243,0.14) 0%, rgba(201,162,74,0.08) 100%); border: 1px solid rgba(236,210,243,0.35); border-radius: 16px; text-align: left; display: none;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; color: #C9A24A;">Official Storefront</span>
                            <span id="profileModalRating" style="font-size: 12px; font-weight: 800; color: #f59e0b; display: flex; align-items: center; gap: 3px;">
                                ★ 4.9
                            </span>
                        </div>
                        <div id="profileModalStoreName" style="font-size: 15.5px; font-weight: 800; color: var(--color-text-main); margin-bottom: 2px;">Store Name</div>
                        <div id="profileModalLocation" style="font-size: 12px; color: var(--color-text-muted); margin-bottom: 10px;">Location</div>

                        <div style="display: flex; align-items: center; justify-content: space-between; background: var(--glass-card); border: 1px solid var(--glass-border); padding: 8px 12px; border-radius: 12px; margin-bottom: 12px;">
                            <div style="display: flex; align-items: center; gap: 6px; min-width: 0;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#C9A24A" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                                <span id="profileModalSubdomain" style="font-size: 12px; font-weight: 700; color: var(--color-text-main); text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">store.marblemandi.org</span>
                            </div>
                            <button type="button" id="profileModalCopySubdomainBtn" title="Copy URL" style="background: none; border: none; cursor: pointer; color: var(--color-text-muted); padding: 2px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                            </button>
                        </div>

                        <a id="profileModalStoreBtn" href="#" target="_blank" rel="noopener" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 11px 16px; background: #1A1018; color: #ECD2F3; text-decoration: none; border-radius: 9999px; font-size: 13px; font-weight: 700; box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25); transition: transform 0.15s ease;">
                            <span>Visit Official Store</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        </a>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div style="display: flex; gap: 10px; margin: 18px 0 20px;">
                        <button type="button" id="profileModalShareBtn" style="flex: 1; padding: 10px 14px; background: var(--glass-card); border: 1px solid var(--glass-border); border-radius: 12px; font-size: 12.5px; font-weight: 700; color: var(--color-text-main); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                            <span id="profileModalShareBtnText">Share Profile</span>
                        </button>
                        <button type="button" id="profileModalCloseBottomBtn" style="flex: 1; padding: 10px 14px; background: rgba(241, 245, 249, 0.85); border: 1px solid var(--glass-border); border-radius: 12px; font-size: 12.5px; font-weight: 700; color: var(--color-text-muted); cursor: pointer;">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Real-time Direct Messaging Engine -->
    <script>
    (function() {
        'use strict';

        const CURRENT_USER_ID = {{ auth()->id() }};
        const INITIAL_TARGET_USER_ID = {{ !empty($targetUserId) ? (int)$targetUserId : 'null' }};
        let myCurrentAvatarUrl = '{{ format_user_avatar($uAvatar, $uName) }}';
        let currentTab = 'primary';
        let currentConversationId = null;
        let activeRecipientId = null;
        let activeConversationStatus = 'accepted';
        let conversationsCache = [];
        let messagesCache = [];
        let threadMemoryCache = {};
        let currentRecipientData = null;
        let isPollingActive = true;
        let searchDebounceTimer = null;
        let messagePollTimer = null;
        let inboxPollTimer = null;
        let lastTypingPing = 0;
        let pendingAction = null; // { type: 'conversation'|'message', id: 123, label: '...' }

        // DOM References
        const mainContainer = document.getElementById('glassMainContainer');
        const conversationsList = document.getElementById('glassConversationsList');
        const filterInput = document.getElementById('glassFilterInput');
        const emptyState = document.getElementById('glassEmptyState');
        const activeChat = document.getElementById('glassActiveChat');
        const chatFeed = document.getElementById('glassChatFeed');
        const headerAvatar = document.getElementById('headerAvatar');
        const headerUsername = document.getElementById('headerUsername');
        const headerStatus = document.getElementById('headerStatus');
        const messageInput = document.getElementById('glassMessageInput');
        const sendBtn = document.getElementById('glassSendBtn');
        const backBtn = document.getElementById('glassBackBtn');
        const newChatBtn = document.getElementById('glassNewChatBtn');
        const emptySendBtn = document.getElementById('glassEmptySendBtn');
        const searchModal = document.getElementById('glassSearchModal');
        const closeModalBtn = document.getElementById('glassCloseModalBtn');
        const userSearchInput = document.getElementById('glassUserSearchInput');
        const modalUserList = document.getElementById('glassModalUserList');
        const emojiToggleBtn = document.getElementById('glassEmojiToggleBtn');
        const emojiDrawer = document.getElementById('glassEmojiDrawer');
        const tabPrimaryBtn = document.getElementById('tabPrimaryBtn');
        const tabRequestsBtn = document.getElementById('tabRequestsBtn');
        const tabRecordingsBtn = document.getElementById('tabRecordingsBtn');
        const recordingsPane = document.getElementById('k71RecordingsPane');
        const requestsCountBadge = document.getElementById('requestsCountBadge');
        const requestBanner = document.getElementById('glassRequestBanner');
        const requestBannerTitle = document.getElementById('requestBannerTitle');
        const btnAcceptRequest = document.getElementById('btnAcceptRequest');
        const btnDeclineRequest = document.getElementById('btnDeclineRequest');

        // Upgraded Instagram Feature Elements
        const attachBtn = document.getElementById('glassAttachBtn');
        const photoInput = document.getElementById('glassPhotoInput');
        const attachVideoBtn = document.getElementById('glassAttachVideoBtn');
        const videoInput = document.getElementById('glassVideoInput');
        const actionSheetModal = document.getElementById('glassActionSheetModal');
        const actionSheetHeader = document.getElementById('actionSheetHeader');
        const actionSheetDangerBtn = document.getElementById('actionSheetDangerBtn');
        const actionSheetCancelBtn = document.getElementById('actionSheetCancelBtn');
        const lightboxModal = document.getElementById('glassImageLightbox');
        const lightboxImg = document.getElementById('lightboxImg');
        const lightboxClose = document.getElementById('glassLightboxClose');

        // ---------------------------------------------------------------------
        // 1. INBOX TABS & CONVERSATIONS ENGINE
        // ---------------------------------------------------------------------
        function switchTab(tab) {
            currentTab = tab;
            if (tabPrimaryBtn) tabPrimaryBtn.classList.toggle('active', tab === 'primary');
            if (tabRequestsBtn) tabRequestsBtn.classList.toggle('active', tab === 'requests');
            if (tabRecordingsBtn) tabRecordingsBtn.classList.toggle('active', tab === 'recordings');

            if (tab === 'recordings') {
                if (activeChat) activeChat.style.display = 'none';
                if (emptyState) emptyState.style.display = 'none';
                if (recordingsPane) recordingsPane.style.display = 'flex';
                if (window.innerWidth <= 768) {
                    mainContainer.classList.add('chat-active');
                    document.body.classList.add('chat-active');
                }
                if (window.K71ChatFeatures && window.K71ChatFeatures.fetchAndRenderRecordings) {
                    window.K71ChatFeatures.fetchAndRenderRecordings();
                }
                return;
            }

            if (recordingsPane) recordingsPane.style.display = 'none';
            if (!currentConversationId && emptyState) {
                emptyState.style.display = 'flex';
            }
            fetchConversations(false);
        }

        tabPrimaryBtn.addEventListener('click', () => switchTab('primary'));
        tabRequestsBtn.addEventListener('click', () => switchTab('requests'));
        if (tabRecordingsBtn) {
            tabRecordingsBtn.addEventListener('click', () => switchTab('recordings'));
        }
        const recMobileBackBtn = document.getElementById('k71RecMobileBackBtn');
        if (recMobileBackBtn) {
            recMobileBackBtn.addEventListener('click', () => {
                mainContainer.classList.remove('chat-active');
                document.body.classList.remove('chat-active');
                switchTab('primary');
            });
        }

        function fetchConversations(silent = false) {
            const apiTab = (currentTab === 'recordings') ? 'primary' : currentTab;
            fetch(`/chat/api/conversations?tab=${encodeURIComponent(apiTab)}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(async res => {
                const data = await res.json().catch(() => null);
                if (!res.ok || !data) {
                    throw new Error((data && data.error) ? data.error : `HTTP ${res.status}`);
                }
                return data;
            })
            .then(result => {
                if (result.success && Array.isArray(result.data)) {
                    conversationsCache = result.data;

                    // Update Requests badge count dynamically
                    const reqCount = parseInt(result.requests_count, 10) || 0;
                    if (reqCount > 0) {
                        requestsCountBadge.textContent = reqCount;
                        requestsCountBadge.style.display = 'inline-block';
                    } else {
                        requestsCountBadge.style.display = 'none';
                    }

                    renderConversations(filterInput.value.trim());
                } else if (!silent) {
                    conversationsList.innerHTML = `
                        <li style="padding: 36px 20px; text-align: center; color: var(--color-text-muted); font-size: 13px; line-height: 1.5;">
                            No messages yet.<br>Click the edit icon above to start chatting!
                        </li>`;
                }
            })
            .catch(err => {
                if (!silent) {
                    console.error('Error fetching conversations:', err);
                    conversationsList.innerHTML = `
                        <li style="padding: 36px 20px; text-align: center; color: var(--color-text-muted); font-size: 13px; line-height: 1.5;">
                            Could not load conversations (${escapeHtml(err.message || 'Network error')}).
                        </li>`;
                }
            });
        }

        function renderConversations(filterKeyword = '') {
            const query = filterKeyword.toLowerCase();
            const filtered = conversationsCache.filter(c => {
                const username = (c.recipient && c.recipient.username) ? c.recipient.username.toLowerCase() : '';
                const name = (c.recipient && c.recipient.name) ? c.recipient.name.toLowerCase() : '';
                const lastBody = (c.last_message && c.last_message.body) ? c.last_message.body.toLowerCase() : '';
                return username.includes(query) || name.includes(query) || lastBody.includes(query);
            });

            if (filtered.length === 0) {
                const emptyMsg = currentTab === 'requests' 
                    ? 'No incoming message requests.' 
                    : (query ? 'No matching conversations.' : 'No messages yet.<br>Click the pencil icon above to start a chat!');
                conversationsList.innerHTML = `
                    <li style="padding: 36px 20px; text-align: center; color: var(--color-text-muted); font-size: 13px; line-height: 1.5;">
                        ${emptyMsg}
                    </li>`;
                return;
            }

            conversationsList.innerHTML = filtered.map(c => {
                const isActive = (c.id === currentConversationId);
                const isUnread = (c.unread_count > 0);
                const isLocked = Boolean(c.is_locked);
                const isOnline = Boolean(c.recipient && c.recipient.is_online);
                const prefix = (!isLocked && c.last_message && c.last_message.is_sent_by_me) ? 'You: ' : '';
                const lastMsgText = isLocked
                    ? 'Locked conversation'
                    : ((c.last_message && c.last_message.body) ? c.last_message.body : 'Tap to start chatting');
                const lastMsgTime = (c.last_message && c.last_message.time_formatted) ? c.last_message.time_formatted : '';
                const recUsername = (c.recipient && c.recipient.username) ? c.recipient.username : 'user';
                const recName = (c.recipient && c.recipient.name) ? c.recipient.name : 'User';
                const recAvatar = (c.recipient && c.recipient.profile_pic) ? c.recipient.profile_pic : 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';
                const recId = (c.recipient && c.recipient.id) ? c.recipient.id : 0;
                const lockBadgeHtml = isLocked
                    ? `<span class="k71-badge-lock" title="Locked with 4-digit PIN"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>`
                    : '';

                return `
                    <li class="glass-conv-item ${isActive ? 'active' : ''}" data-conv-id="${c.id}" data-recipient-id="${recId}" data-username="${escapeHtml(recUsername)}" data-locked="${isLocked ? '1' : '0'}">
                        <div class="glass-avatar-wrap" style="position: relative;">
                            <img src="${escapeHtml(recAvatar)}" alt="${escapeHtml(recName)}" class="glass-conv-avatar">
                            ${isOnline ? '<span class="glass-online-badge" title="Active now"></span>' : ''}
                            ${isUnread ? '<div class="glass-unread-dot"></div>' : ''}
                        </div>
                        <div class="glass-conv-details">
                            <div class="glass-conv-top">
                                <div class="glass-conv-username">&#64;${escapeHtml(recUsername)}${lockBadgeHtml}</div>
                                <div class="glass-conv-time">${escapeHtml(lastMsgTime)}</div>
                            </div>
                            <div class="glass-conv-last-msg ${isUnread ? 'unread-bold' : ''}">
                                ${isLocked
                                    ? `<span class="k71-locked-preview">🔒 ${escapeHtml(lastMsgText)}</span>`
                                    : (c.is_typing
                                        ? '<span style="color:#ECD2F3; font-weight:700; display:inline-flex; align-items:center; gap:4px;"><span style="display:inline-block; width:6px; height:6px; border-radius:50%; background:#ECD2F3; animation:igTypingBounce 1s infinite;"></span> typing...</span>'
                                        : `<span>${escapeHtml(prefix + lastMsgText)}</span>`)}
                            </div>
                        </div>
                    </li>
                `;
            }).join('');

            // Click & Long-Press Handlers on Conversation Items
            conversationsList.querySelectorAll('.glass-conv-item').forEach(item => {
                const convId = parseInt(item.getAttribute('data-conv-id'), 10);
                const recId = parseInt(item.getAttribute('data-recipient-id'), 10);
                const uName = item.getAttribute('data-username') || 'user';
                const isLocked = item.getAttribute('data-locked') === '1';

                // Standard Click to open (PIN prompt for locked chats!)
                item.addEventListener('click', (e) => {
                    if (e.defaultPrevented) return;
                    if (isLocked && window.K71ChatFeatures) {
                        window.K71ChatFeatures.openPinUnlockModal(convId, recId, uName);
                        return;
                    }
                    loadConversation(convId, recId);
                });

                // Long-Press for Mobile Touch Devices (~500ms, ignores scrolling/swiping)
                let pressTimer = null;
                let longPressed = false;
                let startX = 0;
                let startY = 0;
                item.addEventListener('touchstart', (e) => {
                    longPressed = false;
                    const t = e.touches && e.touches[0];
                    startX = t ? t.clientX : 0;
                    startY = t ? t.clientY : 0;
                    pressTimer = setTimeout(() => {
                        longPressed = true;
                        if (navigator.vibrate) navigator.vibrate(50);
                        openActionSheet('conversation', convId, uName, isLocked, recId);
                    }, 500);
                }, { passive: true });

                item.addEventListener('touchend', (e) => {
                    clearTimeout(pressTimer);
                    if (longPressed) e.preventDefault();
                });
                item.addEventListener('touchmove', (e) => {
                    const t = e.touches && e.touches[0];
                    if (t && (Math.abs(t.clientX - startX) > 8 || Math.abs(t.clientY - startY) > 8)) {
                        clearTimeout(pressTimer);
                    }
                });

                // Desktop Right-Click Context Menu
                item.addEventListener('contextmenu', (e) => {
                    e.preventDefault();
                    openActionSheet('conversation', convId, uName, isLocked, recId);
                });
            });
        }

        let sidebarSearchDebounceTimer = null;
        filterInput.addEventListener('input', (e) => {
            const val = e.target.value.trim();
            renderConversations(val);

            clearTimeout(sidebarSearchDebounceTimer);
            if (val.length >= 1) {
                sidebarSearchDebounceTimer = setTimeout(() => {
                    fetch(`/chat/api/search?q=${encodeURIComponent(val)}`, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    })
                    .then(res => res.json())
                    .then(result => {
                        if (result.success && Array.isArray(result.data) && result.data.length > 0 && filterInput.value.trim() === val) {
                            renderSidebarSearchResults(result.data);
                        }
                    })
                    .catch(() => {});
                }, 250);
            }
        });

        function renderSidebarSearchResults(users) {
            if (!users || users.length === 0) return;
            const currentFilter = filterInput.value.trim();
            if (!currentFilter) return;

            const displayedUserIds = new Set();
            conversationsList.querySelectorAll('.glass-conv-item:not(.glass-sidebar-search-item)').forEach(el => {
                const rId = parseInt(el.getAttribute('data-recipient-id'), 10);
                if (rId) displayedUserIds.add(rId);
            });

            const newUsers = users.filter(u => !displayedUserIds.has(u.id));
            if (newUsers.length === 0) return;

            const existingHeader = document.getElementById('glassSidebarSearchHeader');
            if (existingHeader) existingHeader.remove();
            conversationsList.querySelectorAll('.glass-sidebar-search-item').forEach(el => el.remove());

            const emptyNotice = conversationsList.querySelector('li:only-child');
            if (emptyNotice && emptyNotice.textContent.includes('No matching')) {
                emptyNotice.remove();
            }

            const headerLi = document.createElement('li');
            headerLi.id = 'glassSidebarSearchHeader';
            headerLi.style.cssText = 'padding: 12px 16px 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); border-top: 1px solid var(--glass-border); list-style: none;';
            headerLi.textContent = 'Users & Sellers (Tap to Chat)';
            conversationsList.appendChild(headerLi);

            newUsers.forEach(u => {
                const li = document.createElement('li');
                li.className = 'glass-conv-item glass-sidebar-search-item';
                li.setAttribute('data-user-id', u.id);
                li.style.cursor = 'pointer';
                li.innerHTML = `
                    <div class="glass-avatar-wrap" style="position: relative;">
                        <img src="${escapeHtml(u.profile_pic)}" alt="${escapeHtml(u.name)}" class="glass-conv-avatar">
                    </div>
                    <div class="glass-conv-details">
                        <div class="glass-conv-top">
                            <div class="glass-conv-username">&#64;${escapeHtml(u.username)}</div>
                            <span style="font-size: 10px; font-weight: 700; color: #ECD2F3; background: rgba(236,210,243,0.12); padding: 1px 6px; border-radius: 9999px;">Chat</span>
                        </div>
                        <div class="glass-conv-last-msg">
                            <span>${escapeHtml(u.name || (u.shop_name ? u.shop_name : 'K71 Member'))}</span>
                        </div>
                    </div>
                `;
                li.addEventListener('click', () => {
                    startChatWithUser(u.id);
                });
                conversationsList.appendChild(li);
            });
        }

        // ---------------------------------------------------------------------
        // 2. ACTIVE THREAD & MESSAGES ENGINE
        // ---------------------------------------------------------------------
        function loadConversation(convId, recipientId) {
            currentConversationId = convId;
            activeRecipientId = recipientId;
            oldestChatMsgId = 0;
            hasMoreChatHistory = true;
            isFetchingOlderHistory = false;

            if (recordingsPane) recordingsPane.style.display = 'none';
            mainContainer.classList.add('chat-active');
            document.body.classList.add('chat-active');
            emptyState.style.display = 'none';
            activeChat.style.display = 'flex';

            const lockOptLbl = document.getElementById('optLockChatLabel');
            if (lockOptLbl) {
                const isProt = window.K71ChatFeatures && window.K71ChatFeatures.hasUnlockToken(convId);
                lockOptLbl.textContent = isProt ? 'Remove Chat Lock' : 'Lock Chat with PIN';
            }

            adjustMobileLayout();
            renderConversations(filterInput.value.trim());
            updateSendButtonState();

            // Instant thread restore from in-memory cache ONLY for non-locked conversations
            const isProtected = window.K71ChatFeatures && window.K71ChatFeatures.hasUnlockToken(convId);
            if (!isProtected && threadMemoryCache[convId] && threadMemoryCache[convId].messages && threadMemoryCache[convId].recipient) {
                const cached = threadMemoryCache[convId];
                currentRecipientData = cached.recipient;
                messagesCache = cached.messages;
                if (messagesCache.length > 0) {
                    oldestChatMsgId = messagesCache[0].id;
                }
                headerAvatar.src = cached.recipient.profile_pic || 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';
                headerAvatar.alt = cached.recipient.name || 'User';
                headerUsername.textContent = '@' + (cached.recipient.username || 'user');
                renderMessages(messagesCache, cached.recipient);
                scrollFeedToBottom(false);
            } else {
                messagesCache = [];
                chatFeed.innerHTML = `
                    <div style="padding: 40px; text-align: center; color: var(--color-text-muted); font-size: 13px;" class="flex flex-col items-center justify-center gap-2">
                        <svg class="animate-spin h-5 w-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <span>Loading messages...</span>
                    </div>`;
            }

            fetchMessages(true);
        }

        // ---------------------------------------------------------------------
        // Real-Time Typing Indicator & Cross-Tab Broadcast Synchronization
        // ---------------------------------------------------------------------
        let chatBroadcastChannel = null;
        let typingStopTimer = null;
        try {
            if (typeof window !== 'undefined' && 'BroadcastChannel' in window) {
                chatBroadcastChannel = new BroadcastChannel('k71_chat_sync_channel');
                chatBroadcastChannel.onmessage = (event) => {
                    const data = event.data;
                    if (!data) return;
                    if (data.type === 'typing' && data.conversation_id === currentConversationId && data.sender_id !== CURRENT_USER_ID) {
                        showTypingIndicator();
                    } else if (data.type === 'stop_typing' && data.conversation_id === currentConversationId) {
                        hideTypingIndicator();
                    } else if (data.type === 'new_message' && data.conversation_id === currentConversationId && data.sender_id !== CURRENT_USER_ID) {
                        hideTypingIndicator();
                        fetchMessages(false);
                    } else if (data.type === 'edit_message' && data.conversation_id === currentConversationId) {
                        const targetMsg = messagesCache.find(m => String(m.id) === String(data.message_id));
                        if (targetMsg) {
                            targetMsg.body = data.body;
                            targetMsg.is_edited = true;
                            renderMessages(messagesCache, currentRecipientData || {
                                username: headerUsername.textContent.replace('@', ''),
                                name: headerStatus.textContent,
                                profile_pic: headerAvatar.src
                            });
                        }
                    }
                };
            }
        } catch(e) {}

        function showTypingIndicator() {
            if (headerStatus) {
                headerStatus.innerHTML = '<span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-1"></span><span style="color:#ECD2F3; font-weight:700;">typing...</span>';
            }
            let existingTyping = document.getElementById('glassTypingRow');
            if (!existingTyping && chatFeed) {
                const recipientAvatar = (currentRecipientData && currentRecipientData.profile_pic)
                    ? currentRecipientData.profile_pic
                    : 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';
                const typingEl = document.createElement('div');
                typingEl.id = 'glassTypingRow';
                typingEl.className = 'glass-typing-row';
                typingEl.innerHTML = `
                    <img src="${escapeHtml(recipientAvatar)}" class="glass-msg-avatar" alt="">
                    <div class="glass-typing-bubble">
                        <span class="typing-dot"></span>
                        <span class="typing-dot"></span>
                        <span class="typing-dot"></span>
                    </div>
                `;
                chatFeed.appendChild(typingEl);
                if (isUserNearBottom()) scrollFeedToBottom(true);
            }
        }

        function hideTypingIndicator() {
            const existingTyping = document.getElementById('glassTypingRow');
            if (existingTyping) {
                existingTyping.remove();
            }
            if (headerStatus && headerStatus.textContent.includes('typing')) {
                if (currentRecipientData && currentRecipientData.is_online) {
                    headerStatus.innerHTML = `<span class="glass-online-pill"><span class="glass-online-dot"></span> Active now</span> • ${escapeHtml(currentRecipientData.name || 'User')}`;
                } else {
                    const statusTxt = (currentRecipientData && currentRecipientData.status_label) ? escapeHtml(currentRecipientData.status_label) : 'Offline';
                    headerStatus.innerHTML = `<span style="color:var(--color-text-muted);font-size:12px;">${statusTxt}</span> • ${escapeHtml((currentRecipientData && currentRecipientData.name) || 'User')}`;
                }
            }
        }

        function emitTypingPing() {
            if (!currentConversationId) return;
            const now = Date.now();

            if (chatBroadcastChannel) {
                try {
                    chatBroadcastChannel.postMessage({
                        type: 'typing',
                        conversation_id: currentConversationId,
                        sender_id: CURRENT_USER_ID
                    });
                } catch(e) {}
            }

            if (typingStopTimer) clearTimeout(typingStopTimer);
            typingStopTimer = setTimeout(() => {
                if (chatBroadcastChannel && currentConversationId) {
                    try {
                        chatBroadcastChannel.postMessage({
                            type: 'stop_typing',
                            conversation_id: currentConversationId,
                            sender_id: CURRENT_USER_ID
                        });
                    } catch(e) {}
                }
                if (currentConversationId) {
                    fetch('/chat/api/typing', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ conversation_id: currentConversationId, stop: 1 })
                    }).catch(() => {});
                }
            }, 3000);

            if (now - lastTypingPing > 2000) {
                lastTypingPing = now;
                fetch('/chat/api/typing', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ conversation_id: currentConversationId })
                }).catch(() => {});
            }
        }

        function fetchMessages(scrollToBottom = false) {
            if (!currentConversationId) return;

            fetch(`/chat/api/messages?conversation_id=${currentConversationId}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (res.status === 423 || data.locked) {
                    const lockedId = currentConversationId;
                    const recObj = conversationsCache.find(c => c.id === lockedId);
                    currentConversationId = null;
                    messagesCache = [];
                    chatFeed.innerHTML = '';
                    activeChat.style.display = 'none';
                    emptyState.style.display = 'flex';
                    if (window.K71ChatFeatures) {
                        window.K71ChatFeatures.openPinUnlockModal(lockedId, recObj?.recipient?.id || null, recObj?.recipient?.username || 'user');
                    }
                    return null;
                }
                return data;
            })
            .then(result => {
                if (!result) return;
                const recipient = result.recipient || (result.data ? result.data.recipient : null);
                if (result.success && recipient) {
                    currentRecipientData = recipient;
                    const convInfo = result.conversation || (result.data ? result.data.conversation : {});
                    activeConversationStatus = convInfo.status || 'accepted';

                    // Update Active Chat Header with Online Indicator
                    headerAvatar.src = recipient.profile_pic || 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';
                    headerAvatar.alt = recipient.name || 'User';
                    headerUsername.textContent = '@' + (recipient.username || 'user');

                    const isOnline = Boolean(recipient.is_online);
                    const headerOnlineDot = document.getElementById('headerOnlineDot');
                    if (headerOnlineDot) {
                        headerOnlineDot.style.display = isOnline ? 'block' : 'none';
                    }
                    if (isOnline) {
                        headerStatus.innerHTML = `<span class="glass-online-pill"><span class="glass-online-dot"></span> Active now</span> • ${escapeHtml(recipient.name || 'User')}`;
                    } else {
                        const statusTxt = recipient.status_label ? escapeHtml(recipient.status_label) : 'Offline';
                        headerStatus.innerHTML = `<span style="color:var(--color-text-muted);font-size:12px;">${statusTxt}</span> • ${escapeHtml(recipient.name || 'User')}`;
                    }

                    // Check Instagram Request Action Banner
                    if (convInfo.is_incoming_request) {
                        requestBannerTitle.textContent = `Message Request from @${recipient.username || 'user'}`;
                        requestBanner.style.display = 'flex';
                    } else {
                        requestBanner.style.display = 'none';
                    }

                    // Render Messages (Preserving scroll position & loaded history like Instagram)
                    const newMessages = result.messages || (result.data ? result.data.messages : []);
                    const wasNearBottom = isUserNearBottom();

                    // Update in-memory thread cache ONLY when conversation is not PIN-locked
                    if (!(window.K71ChatFeatures && window.K71ChatFeatures.hasUnlockToken(currentConversationId))) {
                        threadMemoryCache[currentConversationId] = {
                            messages: newMessages,
                            recipient: recipient
                        };
                    } else {
                        delete threadMemoryCache[currentConversationId];
                    }

                    if (!messagesCache || messagesCache.length === 0) {
                        // First load of conversation
                        messagesCache = newMessages;
                        if (newMessages.length > 0) {
                            oldestChatMsgId = newMessages[0].id;
                            hasMoreChatHistory = (typeof result.has_more !== 'undefined') ? Boolean(result.has_more) : (newMessages.length >= 40);
                        }
                        renderMessages(messagesCache, recipient);
                        scrollFeedToBottom(false);
                    } else {
                        // Incremental sync: only append genuinely new messages without discarding older loaded history
                        const existingIds = new Set(messagesCache.map(m => m.id));
                        const genuinelyNew = newMessages.filter(m => !existingIds.has(m.id));

                        if (genuinelyNew.length > 0) {
                            const prevScroll = chatFeed.scrollTop;
                            messagesCache = [...messagesCache, ...genuinelyNew];
                            renderMessages(messagesCache, recipient);
                            // Only scroll to bottom if user was already watching near the bottom
                            if (scrollToBottom || wasNearBottom) {
                                scrollFeedToBottom(true);
                            } else {
                                chatFeed.scrollTop = prevScroll;
                            }
                        }
                    }

                    // Dispatch unread update event for instant red-dot clearance
                    window.dispatchEvent(new CustomEvent('k71-messages-read'));

                    // Instagram-Style 3-Dot Bouncing Typing Indicator & Header Status
                    const isTyping = Boolean(result.is_typing);
                    if (isTyping) {
                        showTypingIndicator();
                    } else {
                        hideTypingIndicator();
                    }

                } else if (result.error) {
                    console.warn('Chat messages sync notice:', result.error);
                }
            })
            .catch(err => {
                console.error('Error fetching messages:', err);
            });
        }

        function renderMessages(messages, recipient) {
            const recipientAvatar = (recipient && recipient.profile_pic) 
                ? recipient.profile_pic 
                : ('https://ui-avatars.com/api/?name=' + encodeURIComponent((recipient && recipient.name) ? recipient.name : 'User') + '&background=1A1018&color=ECD2F3');

            if (messages.length === 0) {
                chatFeed.innerHTML = `
                    <div style="padding: 60px 20px; text-align: center; color: var(--color-text-muted);">
                        <div style="width: 68px; height: 68px; margin: 0 auto 12px; border-radius: 50%; overflow: hidden; border: 1.5px solid var(--glass-border);">
                            <img src="${escapeHtml(recipientAvatar)}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <h3 style="margin: 0; font-size: 16px; color: var(--color-text-main); font-weight: 800;">&#64;${escapeHtml((recipient && recipient.username) ? recipient.username : 'user')}</h3>
                        <p style="margin: 4px 0 16px; font-size: 12.5px;">${escapeHtml((recipient && recipient.name) ? recipient.name : 'User')} • Direct Messages</p>
                        <p style="font-size: 13px; color: var(--color-text-muted);">Say hello to start the conversation!</p>
                    </div>`;
                return;
            }

            let lastDate = '';
            let html = '';

            messages.forEach(msg => {
                if (msg.date_header && msg.date_header !== lastDate) {
                    lastDate = msg.date_header;
                    html += `<div class="glass-date-divider"><span>${escapeHtml(lastDate)}</span></div>`;
                }

                const isSent = msg.is_mine;
                const isVoice = (msg.attachment_type === 'voice') || (msg.attachment_url && (msg.attachment_url.includes('/chat_voice/') || /\.(webm|ogg|wav|mp3|m4a|aac)$/i.test(msg.attachment_url)));
                const isVideo = (msg.attachment_type === 'video') || (msg.attachment_url && (msg.attachment_url.includes('/chat_videos/') || /\.(mp4|webm|mov|ogg|ogv|avi|mkv|3gp|m4v)$/i.test(msg.attachment_url)));
                let attachmentHtml = '';

                if (isVoice) {
                    let durationLabel = '0:05';
                    if (msg.body && msg.body.includes(':')) {
                        const match = msg.body.match(/\((\d+:\d+)\)/);
                        if (match) durationLabel = match[1];
                    }
                    attachmentHtml = `
                        <div class="glass-voice-player ${isSent ? 'sent' : 'received'}" data-audio-url="${escapeHtml(msg.attachment_url)}">
                            <button type="button" class="glass-voice-play-btn" title="Play Voice Message" aria-label="Play Voice Message">
                                <svg class="play-icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                <svg class="pause-icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                            </button>
                            <div class="glass-voice-wave-container">
                                <div class="glass-voice-bars">
                                    <span style="height: 6px;"></span>
                                    <span style="height: 14px;"></span>
                                    <span style="height: 18px;"></span>
                                    <span style="height: 10px;"></span>
                                    <span style="height: 16px;"></span>
                                    <span style="height: 12px;"></span>
                                    <span style="height: 20px;"></span>
                                    <span style="height: 8px;"></span>
                                    <span style="height: 15px;"></span>
                                    <span style="height: 11px;"></span>
                                    <span style="height: 17px;"></span>
                                    <span style="height: 7px;"></span>
                                </div>
                                <div class="glass-voice-progress-track">
                                    <div class="glass-voice-progress-fill" style="width: 0%;"></div>
                                </div>
                            </div>
                            <span class="glass-voice-duration">${escapeHtml(durationLabel)}</span>
                            <audio preload="auto" playsinline src="${escapeHtml(msg.attachment_url)}"></audio>
                        </div>
                    `;
                } else if (isVideo) {
                    attachmentHtml = `
                        <div class="glass-msg-video-wrap" style="max-width: 320px; border-radius: 18px; overflow: hidden; background: #000; box-shadow: 0 4px 20px rgba(0,0,0,0.18); margin-bottom: ${msg.body && msg.body !== '🎥 Video' ? '6px' : '0'};">
                            <video src="${escapeHtml(msg.attachment_url)}" controls playsinline preload="metadata" style="width: 100%; max-height: 400px; object-fit: contain; border-radius: 18px; display: block; outline: none; background: #000;"></video>
                        </div>
                    `;
                } else if (msg.attachment_url) {
                    attachmentHtml = `
                        <div class="glass-msg-image-wrap" data-img-url="${escapeHtml(msg.attachment_url)}">
                            <img src="${escapeHtml(msg.attachment_url)}" alt="Photo" loading="lazy">
                        </div>
                    `;
                }

                let replyQuoteHtml = '';
                if (msg.reply_to_id && msg.reply_to_body) {
                    replyQuoteHtml = `
                        <div class="glass-reply-quote">
                            <span class="glass-reply-quote-author">${escapeHtml(msg.reply_to_sender_name || 'Replied')}</span>
                            <span class="glass-reply-quote-text">${escapeHtml(msg.reply_to_body)}</span>
                        </div>
                    `;
                }

                let bodyHtml = '';
                if (isVoice) {
                    // Do not show duplicated text bubble if body is voice note indicator
                    if (msg.body && !msg.body.startsWith('🎤 Voice message') && !msg.body.startsWith('🎤 Voice note')) {
                        bodyHtml = `<div class="glass-msg-bubble ${msg.is_optimistic ? 'optimistic' : ''}">${replyQuoteHtml}${escapeHtml(msg.body).replace(/\n/g, '<br>')}</div>`;
                    } else if (replyQuoteHtml) {
                        bodyHtml = `<div class="glass-msg-bubble">${replyQuoteHtml}</div>`;
                    }
                } else if (msg.body && msg.body !== '📷 Photo') {
                    bodyHtml = `<div class="glass-msg-bubble ${msg.is_optimistic ? 'optimistic' : ''}">${replyQuoteHtml}${escapeHtml(msg.body).replace(/\n/g, '<br>')}</div>`;
                } else if (!attachmentHtml) {
                    bodyHtml = `<div class="glass-msg-bubble">${replyQuoteHtml}📷 Photo</div>`;
                }

                const unsendBtnHtml = (isSent && !msg.is_optimistic)
                    ? `<button type="button" class="glass-msg-unsend-btn" data-msg-id="${msg.id}" title="Message options">&times;</button>`
                    : '';

                const editedTagHtml = (msg.is_edited)
                    ? `<span class="glass-edited-badge" style="font-size: 10px; opacity: 0.75; margin-left: 4px; font-style: italic;">(edited)</span>`
                    : '';

                html += `
                    <div class="glass-msg-row ${isSent ? 'sent' : 'received'}" data-msg-id="${msg.id}" data-is-mine="${isSent ? '1' : '0'}">
                        ${!isSent ? `<img src="${escapeHtml(recipientAvatar)}" alt="" class="glass-msg-avatar">` : `<img src="${escapeHtml(myCurrentAvatarUrl)}" alt="" class="glass-msg-avatar my-user-avatar">`}
                        <div>
                            ${attachmentHtml}
                            ${bodyHtml}
                            <div class="glass-msg-meta">${escapeHtml(msg.time_formatted || '')}${editedTagHtml}</div>
                        </div>
                        ${unsendBtnHtml}
                    </div>
                `;
            });

            chatFeed.innerHTML = html;

            // Bind click to open lightbox on photo thumbnails
            chatFeed.querySelectorAll('.glass-msg-image-wrap').forEach(wrap => {
                wrap.addEventListener('click', () => {
                    const url = wrap.getAttribute('data-img-url');
                    if (url) window.openLightbox(url);
                });
            });

            // Bind Voice Player audio playback controls (Fast Responsive Tap & Clean Replay)
            chatFeed.querySelectorAll('.glass-voice-player').forEach(player => {
                const audio = player.querySelector('audio');
                const playBtn = player.querySelector('.glass-voice-play-btn');
                const playIcon = playBtn ? playBtn.querySelector('.play-icon') : null;
                const pauseIcon = playBtn ? playBtn.querySelector('.pause-icon') : null;
                const progressFill = player.querySelector('.glass-voice-progress-fill');
                const durationSpan = player.querySelector('.glass-voice-duration');
                const originalDurationText = durationSpan ? durationSpan.textContent : '0:05';

                if (!audio) return;

                function formatTime(secs) {
                    if (isNaN(secs) || !isFinite(secs) || secs < 0) return '0:00';
                    const m = Math.floor(secs / 60);
                    const s = Math.floor(secs % 60);
                    return `${m}:${s < 10 ? '0' : ''}${s}`;
                }

                audio.addEventListener('loadedmetadata', () => {
                    if (audio.duration && !isNaN(audio.duration) && isFinite(audio.duration)) {
                        if (durationSpan && (originalDurationText === '0:00' || originalDurationText === '0:05')) {
                            durationSpan.textContent = formatTime(audio.duration);
                        }
                    }
                });

                audio.addEventListener('timeupdate', () => {
                    if (!audio.duration || isNaN(audio.duration)) return;
                    const pct = Math.min(100, Math.max(0, (audio.currentTime / audio.duration) * 100));
                    if (progressFill) progressFill.style.width = `${pct}%`;
                    const rem = Math.max(0, audio.duration - audio.currentTime);
                    if (durationSpan) {
                        durationSpan.textContent = formatTime(rem);
                    }
                });

                function resetToStart() {
                    player.classList.remove('is-playing');
                    if (playIcon) playIcon.style.display = 'block';
                    if (pauseIcon) pauseIcon.style.display = 'none';
                    if (progressFill) progressFill.style.width = '0%';
                    if (durationSpan) durationSpan.textContent = originalDurationText;
                }

                audio.addEventListener('ended', () => {
                    audio.currentTime = 0;
                    resetToStart();
                });

                audio.addEventListener('pause', () => {
                    player.classList.remove('is-playing');
                    if (playIcon) playIcon.style.display = 'block';
                    if (pauseIcon) pauseIcon.style.display = 'none';
                });

                audio.addEventListener('play', () => {
                    // Pause any other playing voice notes across the page
                    document.querySelectorAll('.glass-voice-player audio').forEach(otherAudio => {
                        if (otherAudio !== audio && !otherAudio.paused) {
                            otherAudio.pause();
                            otherAudio.currentTime = 0;
                        }
                    });
                    player.classList.add('is-playing');
                    if (playIcon) playIcon.style.display = 'none';
                    if (pauseIcon) pauseIcon.style.display = 'block';
                });

                // Toggle Playback: Play once -> Tap again pause -> Tap again replay
                function togglePlay(e) {
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }

                    // If audio finished or near the end, reset to 0 so it cleanly plays again from start
                    if (audio.ended || (audio.duration && audio.currentTime >= audio.duration - 0.2)) {
                        audio.currentTime = 0;
                        if (progressFill) progressFill.style.width = '0%';
                    }

                    if (audio.paused) {
                        // Pause all others first
                        document.querySelectorAll('.glass-voice-player audio').forEach(otherAudio => {
                            if (otherAudio !== audio && !otherAudio.paused) {
                                otherAudio.pause();
                                otherAudio.currentTime = 0;
                            }
                        });

                        const playPromise = audio.play();
                        if (playPromise !== undefined) {
                            playPromise.then(() => {
                                player.classList.add('is-playing');
                                if (playIcon) playIcon.style.display = 'none';
                                if (pauseIcon) pauseIcon.style.display = 'block';
                            }).catch(err => {
                                console.warn('Audio playback error, retrying with load():', err);
                                audio.load();
                                audio.play().catch(e2 => console.error('Audio play retry error:', e2));
                            });
                        }
                    } else {
                        audio.pause();
                        player.classList.remove('is-playing');
                        if (playIcon) playIcon.style.display = 'block';
                        if (pauseIcon) pauseIcon.style.display = 'none';
                    }
                }

                // Attach to Play Button
                if (playBtn) {
                    playBtn.addEventListener('click', togglePlay);
                }

                // Attach to entire voice bubble for ultra-responsive mobile tap
                player.addEventListener('click', (e) => {
                    if (e.target.closest('.glass-voice-progress-track') || e.target.closest('.glass-msg-unsend-btn')) {
                        return; // Let progress scrubbing or unsend action handle its own click
                    }
                    togglePlay(e);
                });

                const track = player.querySelector('.glass-voice-progress-track');
                if (track) {
                    track.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (!audio.duration || isNaN(audio.duration)) return;
                        const rect = track.getBoundingClientRect();
                        const pos = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                        audio.currentTime = pos * audio.duration;
                        if (progressFill) progressFill.style.width = `${pos * 100}%`;
                        if (audio.paused) {
                            audio.play().catch(() => {});
                        }
                    });
                }
            });

            // Bind Unsend Button clicks
            chatFeed.querySelectorAll('.glass-msg-unsend-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const msgId = parseInt(btn.getAttribute('data-msg-id'), 10);
                    if (msgId) {
                        openActionSheet('message', msgId, '');
                    }
                });
            });

            // Bind Long-press on Sent Messages
            chatFeed.querySelectorAll('.glass-msg-row.sent').forEach(row => {
                const msgId = parseInt(row.getAttribute('data-msg-id'), 10);
                if (!msgId) return;

                let pressTimer = null;
                row.addEventListener('touchstart', (e) => {
                    pressTimer = setTimeout(() => {
                        e.preventDefault();
                        if (navigator.vibrate) navigator.vibrate(50);
                        openActionSheet('message', msgId, '');
                    }, 400);
                }, { passive: false });

                row.addEventListener('touchend', () => clearTimeout(pressTimer));
                row.addEventListener('touchmove', () => clearTimeout(pressTimer));

                row.addEventListener('contextmenu', (e) => {
                    e.preventDefault();
                    openActionSheet('message', msgId, '');
                });
            });

            // Instagram-Style Swipe Gestures: Left slide on own chat to reply to self, Right slide on other's chat to reply to them
            chatFeed.querySelectorAll('.glass-msg-row').forEach(row => {
                const isSent = row.classList.contains('sent');
                const msgId = parseInt(row.getAttribute('data-msg-id'), 10);
                if (!msgId) return;

                const bubble = row.querySelector('.glass-msg-bubble') || row.querySelector('.glass-voice-player') || row.querySelector('.glass-msg-image-wrap') || row.querySelector('.glass-msg-video-wrap');
                const snippet = bubble ? (bubble.innerText.trim() || 'Attachment') : 'Message';
                const authorName = isSent ? 'You' : ((recipient && recipient.name) ? recipient.name : ('@' + (recipient?.username || 'user')));

                let startX = 0;
                let startY = 0;
                let movedX = 0;

                row.addEventListener('touchstart', (e) => {
                    startX = e.touches[0].clientX;
                    startY = e.touches[0].clientY;
                    movedX = 0;
                }, { passive: true });

                row.addEventListener('touchmove', (e) => {
                    const dx = e.touches[0].clientX - startX;
                    const dy = e.touches[0].clientY - startY;
                    if (Math.abs(dy) > Math.abs(dx)) return; // prioritize vertical scroll

                    // Left slide on own message to reply to self
                    if (isSent && dx < 0 && dx > -90) {
                        movedX = dx;
                        row.style.transform = `translateX(${dx}px)`;
                        row.style.transition = 'none';
                    }
                    // Right slide on other's message to reply to them
                    else if (!isSent && dx > 0 && dx < 90) {
                        movedX = dx;
                        row.style.transform = `translateX(${dx}px)`;
                        row.style.transition = 'none';
                    }
                }, { passive: true });

                row.addEventListener('touchend', () => {
                    row.style.transition = 'transform 0.22s cubic-bezier(0.16, 1, 0.3, 1)';
                    row.style.transform = 'translateX(0px)';

                    if (isSent && movedX < -40) {
                        if (navigator.vibrate) navigator.vibrate(25);
                        triggerReplyPreview(msgId, 'You', snippet);
                    } else if (!isSent && movedX > 40) {
                        if (navigator.vibrate) navigator.vibrate(25);
                        triggerReplyPreview(msgId, authorName, snippet);
                    }
                });

                // Desktop double-click to reply
                row.addEventListener('dblclick', () => {
                    triggerReplyPreview(msgId, authorName, snippet);
                });
            });
        }

        // Instagram Active Reply Target Manager
        let currentReplyTarget = null;

        function triggerReplyPreview(msgId, authorName, textSnippet) {
            currentReplyTarget = {
                id: msgId,
                author: authorName,
                text: textSnippet.slice(0, 150)
            };
            const bar = document.getElementById('glassReplyBar');
            const nameEl = document.getElementById('glassReplyTargetName');
            const bodyEl = document.getElementById('glassReplyTargetBody');
            if (bar && nameEl && bodyEl) {
                nameEl.textContent = 'Replying to ' + authorName;
                bodyEl.textContent = textSnippet.slice(0, 80);
                bar.style.display = 'flex';
            }
            if (messageInput) {
                messageInput.focus();
            }
        }

        function cancelReplyPreview() {
            currentReplyTarget = null;
            const bar = document.getElementById('glassReplyBar');
            if (bar) bar.style.display = 'none';
        }

        const cancelReplyBtn = document.getElementById('glassReplyCancelBtn');
        if (cancelReplyBtn) {
            cancelReplyBtn.addEventListener('click', cancelReplyPreview);
        }

        // Editing Message State Manager
        let currentEditingMessageId = null;

        function startEditingMessage(msg) {
            cancelReplyPreview();
            currentEditingMessageId = msg.id;
            const bar = document.getElementById('glassEditingBar');
            const textEl = document.getElementById('glassEditingText');
            if (bar && textEl) {
                textEl.textContent = msg.body;
                bar.style.display = 'flex';
            }
            if (messageInput) {
                messageInput.value = msg.body;
                messageInput.focus();
                messageInput.style.height = 'auto';
                messageInput.style.height = Math.min(messageInput.scrollHeight, 100) + 'px';
                updateSendButtonState();
            }
        }

        function cancelEditingMessage() {
            currentEditingMessageId = null;
            const bar = document.getElementById('glassEditingBar');
            if (bar) bar.style.display = 'none';
            if (messageInput) {
                messageInput.value = '';
                messageInput.style.height = 'auto';
                updateSendButtonState();
            }
        }
        window.cancelEditingMessage = cancelEditingMessage;
        const cancelEditBtn = document.getElementById('glassEditingCancelBtn');
        if (cancelEditBtn) {
            cancelEditBtn.addEventListener('click', cancelEditingMessage);
        }

        // Chunked Pagination & Long Chat Preserver
        let oldestChatMsgId = 0;
        let hasMoreChatHistory = true;
        let isFetchingOlderHistory = false;

        chatFeed.addEventListener('scroll', () => {
            if (chatFeed.scrollTop < 60 && !isFetchingOlderHistory && hasMoreChatHistory && oldestChatMsgId > 0 && currentConversationId) {
                isFetchingOlderHistory = true;
                const prevScrollHeight = chatFeed.scrollHeight;
                const prevScrollTop = chatFeed.scrollTop;

                fetch(`/chat/api/messages?conversation_id=${currentConversationId}&before_id=${oldestChatMsgId}&limit=40`, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                    .then(r => r.json())
                    .then(res => {
                        isFetchingOlderHistory = false;
                        if (res.success && res.messages && res.messages.length > 0) {
                            hasMoreChatHistory = Boolean(res.has_more);
                            oldestChatMsgId = res.messages[0].id;

                            // Filter out any duplicates
                            const existingIds = new Set(messagesCache.map(m => m.id));
                            const uniqueOlder = res.messages.filter(m => !existingIds.has(m.id));

                            if (uniqueOlder.length > 0) {
                                messagesCache = [...uniqueOlder, ...messagesCache];
                                renderMessages(messagesCache, {
                                    username: headerUsername.textContent.replace('@', ''),
                                    name: headerStatus.textContent,
                                    profile_pic: headerAvatar.src
                                });

                                // Exact Instagram scroll anchoring: keep exact reading position without jumping!
                                chatFeed.scrollTop = (chatFeed.scrollHeight - prevScrollHeight) + prevScrollTop;
                                requestAnimationFrame(() => {
                                    chatFeed.scrollTop = (chatFeed.scrollHeight - prevScrollHeight) + prevScrollTop;
                                });
                            }
                        } else {
                            hasMoreChatHistory = false;
                        }
                    })
                    .catch(() => { isFetchingOlderHistory = false; });
            }
        });

        function isUserNearBottom() {
            return (chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight) <= 120;
        }

        function scrollFeedToBottom(smooth = false) {
            if (smooth) {
                chatFeed.scrollTo({ top: chatFeed.scrollHeight, behavior: 'smooth' });
            } else {
                chatFeed.scrollTop = chatFeed.scrollHeight;
            }
        }

        // ---------------------------------------------------------------------
        // 3. SEND MESSAGE & INSTAGRAM AUTO-ACCEPT ON REPLY
        // ---------------------------------------------------------------------
        function sendMessage() {
            const text = messageInput.value.trim();
            if (!text || !currentConversationId) return;

            // Handle Message Edit
            if (currentEditingMessageId) {
                const editMsgId = currentEditingMessageId;
                cancelEditingMessage();

                // Optimistically update message in cache & UI
                const targetMsg = messagesCache.find(m => String(m.id) === String(editMsgId));
                if (targetMsg) {
                    targetMsg.body = text;
                    targetMsg.is_edited = true;
                    renderMessages(messagesCache, currentRecipientData || {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                }

                // POST edit to backend
                fetch('/chat/api/edit_message', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        message_id: editMsgId,
                        body: text
                    })
                }).then(res => res.json()).then(data => {
                    if (data.success && chatBroadcastChannel && currentConversationId) {
                        try {
                            chatBroadcastChannel.postMessage({
                                type: 'edit_message',
                                conversation_id: currentConversationId,
                                message_id: editMsgId,
                                body: text
                            });
                        } catch(e) {}
                    }
                }).catch(err => {
                    console.error('Error editing message:', err);
                });
                return;
            }

            const replyData = currentReplyTarget ? { ...currentReplyTarget } : null;
            cancelReplyPreview();

            messageInput.value = '';
            updateSendButtonState();
            messageInput.style.height = 'auto';

            if (typingStopTimer) clearTimeout(typingStopTimer);
            if (chatBroadcastChannel && currentConversationId) {
                try {
                    chatBroadcastChannel.postMessage({
                        type: 'stop_typing',
                        conversation_id: currentConversationId,
                        sender_id: CURRENT_USER_ID
                    });
                    chatBroadcastChannel.postMessage({
                        type: 'new_message',
                        conversation_id: currentConversationId,
                        sender_id: CURRENT_USER_ID
                    });
                } catch(e) {}
            }
            if (currentConversationId) {
                fetch('/chat/api/typing', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ conversation_id: currentConversationId, stop: 1 })
                }).catch(() => {});
            }

            // Optimistic UI Append
            const optimisticMsg = {
                id: 'opt_' + Date.now(),
                body: text,
                reply_to_id: replyData ? replyData.id : null,
                reply_to_body: replyData ? replyData.text : null,
                reply_to_sender_name: replyData ? replyData.author : null,
                sender_id: CURRENT_USER_ID,
                is_mine: true,
                is_optimistic: true,
                created_at: new Date().toISOString(),
                time_formatted: 'Sending...'
            };

            messagesCache.push(optimisticMsg);
            renderMessages(messagesCache, {
                username: headerUsername.textContent.replace('@', ''),
                name: headerStatus.textContent,
                profile_pic: headerAvatar.src
            });
            scrollFeedToBottom(true);

            // API POST with Reply Metadata
            const postBody = {
                conversation_id: currentConversationId,
                message: text
            };
            if (replyData) {
                postBody.reply_to_id = replyData.id;
                postBody.reply_to_body = replyData.text;
                postBody.reply_to_sender_name = replyData.author;
            }

            fetch('/chat/api/send', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: JSON.stringify(postBody)
            })
            .then(res => res.json())
            .then(result => {
                const sentMsg = result.data || result.message;
                if (result.success && sentMsg) {
                    const index = messagesCache.findIndex(m => m.id === optimisticMsg.id);
                    if (index !== -1) {
                        messagesCache[index] = sentMsg;
                    }
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                    
                    if (result.conversation_status === 'accepted') {
                        requestBanner.style.display = 'none';
                        activeConversationStatus = 'accepted';
                    }

                    fetchConversations(true);
                } else {
                    alert(result.error || 'Failed to send message.');
                    messagesCache = messagesCache.filter(m => m.id !== optimisticMsg.id);
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                }
            })
            .catch(err => {
                console.error('Error sending message:', err);
                alert('Network error while sending message.');
            });
        }

        function updateSendButtonState() {
            const hasText = messageInput && messageInput.value.trim().length > 0;
            if (hasText) {
                if (sendBtn) {
                    sendBtn.style.display = 'inline-flex';
                    sendBtn.classList.add('active');
                    sendBtn.classList.remove('disabled');
                }
                if (typeof voiceBtn !== 'undefined' && voiceBtn) {
                    voiceBtn.style.display = 'none';
                    voiceBtn.classList.add('hidden-by-text');
                }
            } else {
                if (sendBtn) {
                    sendBtn.style.display = 'none';
                    sendBtn.classList.remove('active');
                }
                if (typeof voiceBtn !== 'undefined' && voiceBtn) {
                    voiceBtn.style.display = 'inline-flex';
                    voiceBtn.classList.remove('hidden-by-text');
                }
            }
        }

        // Emit typing indicator with debounce and real-time cross-tab sync
        messageInput.addEventListener('input', () => {
            updateSendButtonState();
            messageInput.style.height = 'auto';
            messageInput.style.height = Math.min(messageInput.scrollHeight, 100) + 'px';
            emitTypingPing();
        });

        messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        sendBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const text = messageInput.value.trim();
            if (!text) {
                messageInput.focus();
                return;
            }
            sendMessage();
        });

        backBtn.addEventListener('click', () => {
            if (currentConversationId && window.K71ChatFeatures && window.K71ChatFeatures.hasUnlockToken(currentConversationId)) {
                window.K71ChatFeatures.closeLockedConversationPopup();
                return;
            }
            mainContainer.classList.remove('chat-active');
            document.body.classList.remove('chat-active');
            currentConversationId = null;
            activeRecipientId = null;
            if (window.innerWidth <= 768) {
                adjustMobileLayout();
            } else {
                activeChat.style.display = 'none';
                emptyState.style.display = 'flex';
            }
            conversationsList.querySelectorAll('.glass-conv-item').forEach(i => i.classList.remove('active'));
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        });

        // Photo Upload Handling
        attachBtn.addEventListener('click', () => {
            if (!currentConversationId) {
                alert('Please select or start a chat first to send a photo.');
                return;
            }
            photoInput.click();
        });

        photoInput.addEventListener('change', () => {
            const file = photoInput.files[0];
            if (!file || !currentConversationId) return;

            const optId = 'opt_img_' + Date.now();
            const tempUrl = URL.createObjectURL(file);
            const optimisticMsg = {
                id: optId,
                body: '📷 Uploading...',
                attachment_url: tempUrl,
                attachment_type: 'image',
                sender_id: CURRENT_USER_ID,
                is_mine: true,
                is_optimistic: true,
                created_at: new Date().toISOString(),
                time_formatted: 'Sending photo...'
            };

            messagesCache.push(optimisticMsg);
            renderMessages(messagesCache, {
                username: headerUsername.textContent.replace('@', ''),
                name: headerStatus.textContent,
                profile_pic: headerAvatar.src
            });
            scrollFeedToBottom(true);

            const formData = new FormData();
            formData.append('conversation_id', currentConversationId);
            formData.append('photo', file);
            formData.append('_token', '{{ csrf_token() }}');

            fetch('/chat/api/upload_photo', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: formData
            })
            .then(res => res.json())
            .then(result => {
                photoInput.value = '';
                const sentMsg = result.data || result.message;
                if (result.success && sentMsg) {
                    const idx = messagesCache.findIndex(m => m.id === optId);
                    if (idx !== -1) {
                        messagesCache[idx] = sentMsg;
                    }
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                    scrollFeedToBottom(true);
                    fetchConversations(true);
                } else {
                    alert(result.error || 'Failed to upload photo.');
                    messagesCache = messagesCache.filter(m => m.id !== optId);
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                }
            })
            .catch(err => {
                photoInput.value = '';
                console.error('Photo upload error:', err);
                alert('Network error while uploading photo.');
            });
        });

        // Video Upload Handling (Direct Inline Playback)
        if (attachVideoBtn && videoInput) {
            attachVideoBtn.addEventListener('click', () => {
                if (!currentConversationId) {
                    alert('Please select or start a chat first to send a video.');
                    return;
                }
                videoInput.click();
            });

            videoInput.addEventListener('change', () => {
                const file = videoInput.files[0];
                if (!file || !currentConversationId) return;

                if (file.size > 60 * 1024 * 1024) {
                    alert('Video size exceeds maximum limit of 60MB.');
                    videoInput.value = '';
                    return;
                }

                const optId = 'opt_vid_' + Date.now();
                const tempUrl = URL.createObjectURL(file);
                const optimisticMsg = {
                    id: optId,
                    body: '🎥 Uploading video...',
                    attachment_url: tempUrl,
                    attachment_type: 'video',
                    sender_id: CURRENT_USER_ID,
                    is_mine: true,
                    is_optimistic: true,
                    created_at: new Date().toISOString(),
                    time_formatted: 'Sending video...'
                };

                messagesCache.push(optimisticMsg);
                renderMessages(messagesCache, {
                    username: headerUsername.textContent.replace('@', ''),
                    name: headerStatus.textContent,
                    profile_pic: headerAvatar.src
                });
                scrollFeedToBottom(true);

                const formData = new FormData();
                formData.append('conversation_id', currentConversationId);
                formData.append('video', file);
                formData.append('_token', '{{ csrf_token() }}');

                fetch('/chat/api/upload_video', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin',
                    body: formData
                })
                .then(res => res.json())
                .then(result => {
                    videoInput.value = '';
                    const sentMsg = result.data || result.message;
                    if (result.success && sentMsg) {
                        const idx = messagesCache.findIndex(m => m.id === optId);
                        if (idx !== -1) {
                            messagesCache[idx] = sentMsg;
                        }
                        renderMessages(messagesCache, {
                            username: headerUsername.textContent.replace('@', ''),
                            name: headerStatus.textContent,
                            profile_pic: headerAvatar.src
                        });
                        scrollFeedToBottom(true);
                        fetchConversations(true);
                    } else {
                        alert(result.error || 'Failed to upload video.');
                        messagesCache = messagesCache.filter(m => m.id !== optId);
                        renderMessages(messagesCache, {
                            username: headerUsername.textContent.replace('@', ''),
                            name: headerStatus.textContent,
                            profile_pic: headerAvatar.src
                        });
                    }
                })
                .catch(err => {
                    videoInput.value = '';
                    console.error('Video upload error:', err);
                    alert('Network error while uploading video.');
                });
            });
        }

        // Lightbox Functions
        window.openLightbox = function(url) {
            lightboxImg.src = url;
            lightboxModal.style.display = 'flex';
        };
        lightboxClose.addEventListener('click', () => {
            lightboxModal.style.display = 'none';
        });
        lightboxModal.addEventListener('click', (e) => {
            if (e.target === lightboxModal || e.target === lightboxClose) {
                lightboxModal.style.display = 'none';
            }
        });

        const actionSheetEditBtn = document.getElementById('actionSheetEditBtn');
        const actionSheetLockBtn = document.getElementById('actionSheetLockBtn');
        const actionSheetUnlockBtn = document.getElementById('actionSheetUnlockBtn');
        const actionSheetRemoveLockBtn = document.getElementById('actionSheetRemoveLockBtn');

        // Instagram Long-Press & Right-Click Action Sheet Functions
        function openActionSheet(type, id, label, isLocked = false, recipientId = null) {
            pendingAction = { type, id, label, isLocked, recipientId };
            if (type === 'conversation') {
                actionSheetHeader.textContent = `Chat with @${label}`;
                if (actionSheetEditBtn) actionSheetEditBtn.style.display = 'none';
                if (actionSheetLockBtn) actionSheetLockBtn.style.display = isLocked ? 'none' : 'block';
                if (actionSheetUnlockBtn) actionSheetUnlockBtn.style.display = isLocked ? 'block' : 'none';
                if (actionSheetRemoveLockBtn) actionSheetRemoveLockBtn.style.display = isLocked ? 'block' : 'none';
                actionSheetDangerBtn.textContent = 'Hide Chat';
            } else {
                actionSheetHeader.textContent = 'Message Options';
                if (actionSheetLockBtn) actionSheetLockBtn.style.display = 'none';
                if (actionSheetUnlockBtn) actionSheetUnlockBtn.style.display = 'none';
                if (actionSheetRemoveLockBtn) actionSheetRemoveLockBtn.style.display = 'none';
                actionSheetDangerBtn.textContent = 'Unsend Message';

                const targetMsg = messagesCache.find(m => String(m.id) === String(id));
                const isEditable = targetMsg && targetMsg.is_mine && !targetMsg.is_optimistic && !targetMsg.attachment_url && targetMsg.body && !targetMsg.body.startsWith('🎤') && targetMsg.body !== '📷 Photo' && targetMsg.body !== '🎥 Video';

                if (actionSheetEditBtn) {
                    actionSheetEditBtn.style.display = isEditable ? 'block' : 'none';
                }
            }
            actionSheetModal.style.display = 'flex';
        }

        if (actionSheetLockBtn) {
            actionSheetLockBtn.addEventListener('click', () => {
                if (!pendingAction || pendingAction.type !== 'conversation') return;
                const { id, label } = pendingAction;
                closeActionSheet();
                if (window.K71ChatFeatures) window.K71ChatFeatures.openPinSetupModal(id, label);
            });
        }
        if (actionSheetUnlockBtn) {
            actionSheetUnlockBtn.addEventListener('click', () => {
                if (!pendingAction || pendingAction.type !== 'conversation') return;
                const { id, recipientId, label } = pendingAction;
                closeActionSheet();
                if (window.K71ChatFeatures) window.K71ChatFeatures.openPinUnlockModal(id, recipientId, label);
            });
        }
        if (actionSheetRemoveLockBtn) {
            actionSheetRemoveLockBtn.addEventListener('click', () => {
                if (!pendingAction || pendingAction.type !== 'conversation') return;
                const { id } = pendingAction;
                closeActionSheet();
                if (window.K71ChatFeatures) window.K71ChatFeatures.openPinRemoveModal(id);
            });
        }

        function closeActionSheet() {
            actionSheetModal.style.display = 'none';
            pendingAction = null;
        }

        if (actionSheetEditBtn) {
            actionSheetEditBtn.addEventListener('click', () => {
                if (!pendingAction || pendingAction.type !== 'message') return;
                const msgId = pendingAction.id;
                closeActionSheet();
                const targetMsg = messagesCache.find(m => String(m.id) === String(msgId));
                if (targetMsg) {
                    startEditingMessage(targetMsg);
                }
            });
        }

        actionSheetCancelBtn.addEventListener('click', closeActionSheet);
        actionSheetModal.addEventListener('click', (e) => {
            if (e.target === actionSheetModal) closeActionSheet();
        });

        actionSheetDangerBtn.addEventListener('click', () => {
            if (!pendingAction) return;
            const { type, id } = pendingAction;
            closeActionSheet();

            if (type === 'conversation') {
                if (!confirm('Hide this conversation? It will be removed from your chat list, but messages are safely preserved.')) return;
                fetch('/chat/api/delete_conversation', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ conversation_id: id })
                })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        if (currentConversationId === id) {
                            currentConversationId = null;
                            mainContainer.classList.remove('chat-active');
                            activeChat.style.display = 'none';
                            emptyState.style.display = 'flex';
                        }
                        fetchConversations(false);
                        showGlassToast('Conversation hidden from your list', 'info');
                    } else {
                        alert(result.error || 'Failed to hide chat.');
                    }
                })
                .catch(err => console.error('Hide chat error:', err));
            } else if (type === 'message') {
                unsendMessage(id);
            }
        });

        function unsendMessage(msgId) {
            fetch('/chat/api/unsend', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message_id: msgId })
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    messagesCache = messagesCache.filter(m => m.id !== msgId);
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                    fetchConversations(true);
                } else {
                    alert(result.error || 'Failed to unsend message.');
                }
            })
            .catch(err => console.error('Unsend error:', err));
        }

        // ---------------------------------------------------------------------
        // Instagram 3-Dot Conversation Options Menu
        // ---------------------------------------------------------------------
        const headerMoreOptionsBtn = document.getElementById('headerMoreOptionsBtn');
        const chatOptionsDropdown = document.getElementById('chatOptionsDropdown');
        const optViewProfile = document.getElementById('optViewProfile');
        const optSearchInChat = document.getElementById('optSearchInChat');
        const optMuteChat = document.getElementById('optMuteChat');
        const optDeleteChat = document.getElementById('optDeleteChat');

        if (headerMoreOptionsBtn && chatOptionsDropdown) {
            headerMoreOptionsBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                chatOptionsDropdown.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (!chatOptionsDropdown.contains(e.target) && e.target !== headerMoreOptionsBtn) {
                    chatOptionsDropdown.classList.add('hidden');
                }
            });
        }

        if (optViewProfile) {
            optViewProfile.addEventListener('click', () => {
                if (chatOptionsDropdown) chatOptionsDropdown.classList.add('hidden');
                if (currentRecipientData) {
                    if (currentRecipientData.store_url) {
                        window.open(currentRecipientData.store_url, '_blank');
                    } else if (currentRecipientData.username) {
                        window.location.href = '/' + currentRecipientData.username;
                    } else {
                        showGlassToast('User: ' + (currentRecipientData.name || 'Member'));
                    }
                }
            });
        }

        if (optSearchInChat) {
            optSearchInChat.addEventListener('click', () => {
                if (chatOptionsDropdown) chatOptionsDropdown.classList.add('hidden');
                const query = prompt('Search messages in this conversation:');
                if (!query) return;
                const terms = query.toLowerCase();
                const matchedBubbles = chatFeed.querySelectorAll('.glass-msg-bubble');
                let found = false;
                matchedBubbles.forEach(b => {
                    if (b.textContent.toLowerCase().includes(terms)) {
                        b.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        b.style.outline = '2px solid #ECD2F3';
                        b.style.borderRadius = '8px';
                        setTimeout(() => { b.style.outline = ''; }, 3000);
                        found = true;
                    }
                });
                if (!found) {
                    showGlassToast('No messages found matching "' + query + '"', 'info');
                }
            });
        }

        let isChatMuted = false;
        if (optMuteChat) {
            optMuteChat.addEventListener('click', () => {
                if (chatOptionsDropdown) chatOptionsDropdown.classList.add('hidden');
                isChatMuted = !isChatMuted;
                optMuteChat.innerHTML = isChatMuted ? '<span>🔕</span> Unmute Notifications' : '<span>🔔</span> Mute Notifications';
                showGlassToast(isChatMuted ? 'Notifications muted for this conversation' : 'Notifications unmuted', 'info');
            });
        }

        if (optDeleteChat) {
            optDeleteChat.addEventListener('click', () => {
                if (chatOptionsDropdown) chatOptionsDropdown.classList.add('hidden');
                if (!currentConversationId) return;
                if (!confirm('Hide this conversation? It will be removed from your chat list, but messages are safely preserved.')) return;
                fetch('/chat/api/delete_conversation', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ conversation_id: currentConversationId })
                })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        currentConversationId = null;
                        mainContainer.classList.remove('chat-active');
                        activeChat.style.display = 'none';
                        emptyState.style.display = 'flex';
                        fetchConversations(false);
                        showGlassToast('Conversation hidden from your list', 'info');
                    } else {
                        alert(result.error || 'Failed to delete chat.');
                    }
                })
                .catch(err => console.error('Delete chat error:', err));
            });
        }

        // Emoji Drawer
        emojiToggleBtn.addEventListener('click', () => {
            emojiDrawer.classList.toggle('open');
        });

        emojiDrawer.querySelectorAll('.glass-emoji-chip').forEach(chip => {
            chip.addEventListener('click', () => {
                messageInput.value += chip.getAttribute('data-emoji');
                updateSendButtonState();
                messageInput.focus();
            });
        });

        // ---------------------------------------------------------------------
        // 4. INSTAGRAM REQUEST ACTION BUTTONS (Accept / Decline)
        // ---------------------------------------------------------------------
        btnAcceptRequest.addEventListener('click', () => {
            if (!currentConversationId) return;
            btnAcceptRequest.disabled = true;
            btnAcceptRequest.textContent = 'Accepting...';

            fetch('/chat/api/request_action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    conversation_id: currentConversationId,
                    action: 'accept'
                })
            })
            .then(res => res.json())
            .then(result => {
                btnAcceptRequest.disabled = false;
                btnAcceptRequest.textContent = 'Accept Request';
                if (result.success) {
                    requestBanner.style.display = 'none';
                    activeConversationStatus = 'accepted';
                    switchTab('primary');
                    fetchConversations(true);
                } else {
                    alert(result.error || 'Failed to accept request.');
                }
            })
            .catch(err => {
                btnAcceptRequest.disabled = false;
                btnAcceptRequest.textContent = 'Accept Request';
                console.error('Accept request error:', err);
            });
        });

        btnDeclineRequest.addEventListener('click', () => {
            if (!currentConversationId) return;
            if (!confirm('Are you sure you want to decline this message request?')) return;

            btnDeclineRequest.disabled = true;
            btnDeclineRequest.textContent = 'Declining...';

            fetch('/chat/api/request_action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    conversation_id: currentConversationId,
                    action: 'decline'
                })
            })
            .then(res => res.json())
            .then(result => {
                btnDeclineRequest.disabled = false;
                btnDeclineRequest.textContent = 'Decline';
                if (result.success) {
                    currentConversationId = null;
                    mainContainer.classList.remove('chat-active');
                    activeChat.style.display = 'none';
                    emptyState.style.display = 'flex';
                    fetchConversations(false);
                } else {
                    alert(result.error || 'Failed to decline request.');
                }
            })
            .catch(err => {
                btnDeclineRequest.disabled = false;
                btnDeclineRequest.textContent = 'Decline';
                console.error('Decline request error:', err);
            });
        });

        // ---------------------------------------------------------------------
        // 5. UNIVERSAL USER SEARCH MODAL & INSTANT CHAT INITIALIZATION
        // ---------------------------------------------------------------------
        function openModal() {
            searchModal.classList.add('open');
            userSearchInput.value = '';
            modalUserList.innerHTML = `
                <li style="padding: 32px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                    Type a username to find any buyer, customer, or seller across K71.
                </li>`;
            setTimeout(() => userSearchInput.focus(), 100);
        }

        function closeModal() {
            searchModal.classList.remove('open');
        }

        newChatBtn.addEventListener('click', openModal);
        emptySendBtn.addEventListener('click', openModal);
        closeModalBtn.addEventListener('click', closeModal);

        searchModal.addEventListener('click', (e) => {
            if (e.target === searchModal) closeModal();
        });

        // ---------------------------------------------------------------------
        // USER / VENDOR PROFILE POPUP MODAL LOGIC
        // ---------------------------------------------------------------------
        const userProfileModal = document.getElementById('glassUserProfileModal');
        const headerInfoBtn = document.getElementById('headerInfoBtn');
        const headerUserClickable = document.getElementById('headerUserClickable');
        const profileModalCloseBtn = document.getElementById('profileModalCloseBtn');
        const profileModalCloseBottomBtn = document.getElementById('profileModalCloseBottomBtn');
        const profileModalShareBtn = document.getElementById('profileModalShareBtn');
        const profileModalCopySubdomainBtn = document.getElementById('profileModalCopySubdomainBtn');

        function openUserProfileModal(data) {
            if (!data && currentRecipientData) {
                data = currentRecipientData;
            }
            if (!data) return;

            const modal = document.getElementById('glassUserProfileModal');
            if (!modal) return;

            const avatarEl = document.getElementById('profileModalAvatar');
            if (avatarEl) {
                avatarEl.src = data.profile_pic || 'https://ui-avatars.com/api/?name=User&background=1A1018&color=ECD2F3';
                avatarEl.alt = data.raw_name || data.name || 'User';
            }

            const nameEl = document.getElementById('profileModalName');
            if (nameEl) nameEl.textContent = data.raw_name || data.name || 'User';

            const usernameEl = document.getElementById('profileModalUsername');
            if (usernameEl) usernameEl.textContent = '@' + (data.username || 'user');

            const roleBadgeEl = document.getElementById('profileModalRoleBadge');
            if (roleBadgeEl) roleBadgeEl.textContent = data.role_label || (data.is_vendor ? 'Verified Merchant' : 'K71 Member');

            const bioEl = document.getElementById('profileModalBio');
            if (bioEl) bioEl.textContent = data.bio || 'Member of K71 Direct Commerce community.';

            const bannerImg = document.getElementById('profileModalBanner');
            if (bannerImg) {
                if (data.banner_url) {
                    bannerImg.src = data.banner_url;
                    bannerImg.style.display = 'block';
                } else {
                    bannerImg.style.display = 'none';
                }
            }

            const onlineDot = document.getElementById('profileModalOnlineBadge');
            if (onlineDot) {
                onlineDot.style.background = data.is_online ? '#10B981' : '#94A3B8';
                onlineDot.title = data.is_online ? 'Active now' : 'Offline';
            }

            const statusPill = document.getElementById('profileModalStatusPill');
            if (statusPill) {
                let statusHtml = data.is_online 
                    ? '<span style="color:#10B981; font-weight:700;">● Active now</span>' 
                    : `<span style="color:var(--color-text-muted);">${escapeHtml(data.status_label || 'Offline')}</span>`;
                if (data.member_since) {
                    statusHtml += ` • Member since ${escapeHtml(data.member_since)}`;
                }
                statusPill.innerHTML = statusHtml;
            }

            const vendorBox = document.getElementById('profileModalVendorBox');
            if (vendorBox) {
                if (data.is_vendor && (data.store_url || data.vendor_slug)) {
                    vendorBox.style.display = 'block';
                    const storeNameEl = document.getElementById('profileModalStoreName');
                    if (storeNameEl) storeNameEl.textContent = data.shop_name || data.name;

                    const ratingEl = document.getElementById('profileModalRating');
                    if (ratingEl) ratingEl.textContent = '★ ' + (data.vendor_rating || '4.9');

                    const locationEl = document.getElementById('profileModalLocation');
                    if (locationEl) locationEl.textContent = (data.vendor_city || 'India') + (data.vendor_state ? ', ' + data.vendor_state : '');

                    const subdomainEl = document.getElementById('profileModalSubdomain');
                    const storeDomainText = data.store_domain || (data.vendor_slug + '.marblemandi.org');
                    if (subdomainEl) subdomainEl.textContent = storeDomainText;

                    const storeBtn = document.getElementById('profileModalStoreBtn');
                    if (storeBtn) storeBtn.href = data.store_url || ('https://' + storeDomainText);
                } else {
                    vendorBox.style.display = 'none';
                }
            }

            modal.style.display = 'flex';
        }

        function closeUserProfileModal() {
            if (userProfileModal) {
                userProfileModal.style.display = 'none';
            }
        }

        if (headerInfoBtn) {
            headerInfoBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                openUserProfileModal(currentRecipientData);
            });
        }

        if (headerUserClickable) {
            headerUserClickable.addEventListener('click', (e) => {
                if (e.target.closest('#glassBackBtn')) return;
                openUserProfileModal(currentRecipientData);
            });
        }

        if (profileModalCloseBtn) {
            profileModalCloseBtn.addEventListener('click', closeUserProfileModal);
        }
        if (profileModalCloseBottomBtn) {
            profileModalCloseBottomBtn.addEventListener('click', closeUserProfileModal);
        }
        if (userProfileModal) {
            userProfileModal.addEventListener('click', (e) => {
                if (e.target === userProfileModal) closeUserProfileModal();
            });
        }

        if (profileModalCopySubdomainBtn) {
            profileModalCopySubdomainBtn.addEventListener('click', () => {
                const storeDomain = document.getElementById('profileModalSubdomain')?.textContent?.trim();
                if (storeDomain) {
                    const fullUrl = storeDomain.startsWith('http') ? storeDomain : 'https://' + storeDomain;
                    navigator.clipboard.writeText(fullUrl).then(() => {
                        const originalSvg = profileModalCopySubdomainBtn.innerHTML;
                        profileModalCopySubdomainBtn.innerHTML = '<span style="font-size:10px; font-weight:800; color:#10B981;">Copied!</span>';
                        setTimeout(() => { profileModalCopySubdomainBtn.innerHTML = originalSvg; }, 2000);
                    });
                }
            });
        }

        if (profileModalShareBtn) {
            profileModalShareBtn.addEventListener('click', () => {
                const shareText = currentRecipientData?.is_vendor && currentRecipientData.store_url 
                    ? currentRecipientData.store_url 
                    : window.location.origin + '/messages?target_user_id=' + (currentRecipientData?.id || '');
                navigator.clipboard.writeText(shareText).then(() => {
                    const shareTextEl = document.getElementById('profileModalShareBtnText');
                    if (shareTextEl) {
                        const prev = shareTextEl.textContent;
                        shareTextEl.textContent = 'Link Copied!';
                        setTimeout(() => { shareTextEl.textContent = prev; }, 2000);
                    }
                });
            });
        }

        userSearchInput.addEventListener('input', (e) => {
            clearTimeout(searchDebounceTimer);
            const query = e.target.value.trim();

            if (query.length < 1) {
                modalUserList.innerHTML = `
                    <li style="padding: 32px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                        Type a username to find any buyer, customer, or seller across K71.
                    </li>`;
                return;
            }

            modalUserList.innerHTML = `
                <li style="padding: 24px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                    Searching users...
                </li>`;

            searchDebounceTimer = setTimeout(() => {
                fetch(`/chat/api/search?q=${encodeURIComponent(query)}`, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                .then(async res => {
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data) {
                        throw new Error((data && data.error) ? data.error : `HTTP ${res.status}`);
                    }
                    return data;
                })
                .then(result => {
                    if (result.success && Array.isArray(result.data)) {
                        renderSearchResults(result.data);
                    } else {
                        modalUserList.innerHTML = `
                            <li style="padding: 32px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                                ${escapeHtml((result && result.error) || 'Could not search users right now.')}
                            </li>`;
                    }
                })
                .catch(err => {
                    console.error('Search error:', err);
                    modalUserList.innerHTML = `
                        <li style="padding: 32px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                            Search unavailable (${escapeHtml(err.message || 'Network error')}).
                        </li>`;
                });
            }, 250);
        });

        let isStartingChat = false;
        function startChatWithUser(targetId) {
            if (!targetId || isStartingChat) return;
            isStartingChat = true;

            fetch('/chat/api/search', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'start_or_find',
                    target_user_id: targetId
                })
            })
            .then(async res => {
                const data = await res.json().catch(() => null);
                if (!res.ok || !data) {
                    throw new Error((data && data.error) ? data.error : `HTTP ${res.status}`);
                }
                return data;
            })
            .then(result => {
                isStartingChat = false;
                if (result.success && result.conversation_id) {
                    closeModal();
                    loadConversation(result.conversation_id, targetId);
                    fetchConversations(true);
                    setTimeout(() => messageInput.focus(), 200);
                } else {
                    alert(result.error || 'Failed to start conversation.');
                }
            })
            .catch(err => {
                isStartingChat = false;
                console.error('Start chat error:', err);
                alert(err.message || 'Could not start conversation.');
            });
        }

        function renderSearchResults(users) {
            if (users.length === 0) {
                modalUserList.innerHTML = `
                    <li style="padding: 32px; text-align: center; color: var(--color-text-muted); font-size: 13px;">
                        No accounts found matching your query.
                    </li>`;
                return;
            }

            modalUserList.innerHTML = users.map(u => `
                <li class="glass-modal-user-item" data-user-id="${u.id}">
                    <div class="glass-modal-user-meta">
                        <img src="${escapeHtml(u.profile_pic)}" alt="${escapeHtml(u.name)}" class="glass-modal-user-avatar">
                        <div class="glass-modal-user-info">
                            <span class="glass-modal-username">&#64;${escapeHtml(u.username)}</span>
                            <span class="glass-modal-fullname">${escapeHtml(u.name)}</span>
                        </div>
                    </div>
                    <div>
                        <button type="button" class="glass-modal-msg-btn" data-user-id="${u.id}">
                            Message
                        </button>
                    </div>
                </li>
            `).join('');

            modalUserList.querySelectorAll('.glass-modal-user-item').forEach(row => {
                row.addEventListener('click', (e) => {
                    const targetId = parseInt(row.getAttribute('data-user-id'), 10);
                    startChatWithUser(targetId);
                });
            });
            modalUserList.querySelectorAll('.glass-modal-msg-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const targetId = parseInt(btn.getAttribute('data-user-id'), 10);
                    startChatWithUser(targetId);
                });
            });
        }

        // ---------------------------------------------------------------------
        // 6. REAL-TIME POLLING SYNC (Fast 2.5s message, 5s inbox)
        // ---------------------------------------------------------------------
        function startPolling() {
            messagePollTimer = setInterval(() => {
                if (isPollingActive && currentConversationId) {
                    fetchMessages(false);
                }
            }, 2500);

            inboxPollTimer = setInterval(() => {
                if (isPollingActive) {
                    fetchConversations(true);
                }
            }, 5000);
        }

        document.addEventListener('visibilitychange', () => {
            isPollingActive = !document.hidden;
            if (isPollingActive) {
                fetchConversations(true);
                if (currentConversationId) fetchMessages(false);
            }
        });

        function escapeHtml(text) {
            if (!text) return '';
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }

        // ---------------------------------------------------------------------
        // 7. INITIAL BOOTSTRAP
        // ---------------------------------------------------------------------
        fetchConversations();
        startPolling();

        // 8. Auto-load conversation if target user or conversation passed in URL
        const urlParams = new URLSearchParams(window.location.search);
        const qConv = urlParams.get('conversation');
        const qUser = INITIAL_TARGET_USER_ID || urlParams.get('user') || urlParams.get('chat_with') || urlParams.get('uid') || urlParams.get('vendor');

        if (qConv) {
            loadConversation(parseInt(qConv, 10), null);
        } else if (qUser) {
            fetch('/chat/api/search', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'start_or_find',
                    target_user_id: parseInt(qUser, 10)
                })
            })
            .then(res => res.json())
            .then(result => {
                if (result.success && result.conversation_id) {
                    loadConversation(result.conversation_id, parseInt(qUser, 10));
                }
            })
            .catch(err => console.error('Direct chat auto-start error:', err));
        }

        // ---------------------------------------------------------------------
        // 9. DYNAMIC MOBILE VIEWPORT & HEIGHT ADJUSTER
        // ---------------------------------------------------------------------
        function adjustMobileLayout() {
            const isMobile = window.innerWidth <= 768;
            const isChatActive = mainContainer && (mainContainer.classList.contains('chat-active') || document.body.classList.contains('chat-active'));
            const wrapper = document.getElementById('k71-chat-wrapper');
            if (!wrapper) return;

            if (isMobile) {
                const vh = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                if (isChatActive) {
                    document.body.classList.add('chat-active');
                    wrapper.style.height = `${vh}px`;
                    wrapper.style.maxHeight = `${vh}px`;
                    if (chatFeed) {
                        requestAnimationFrame(() => {
                            chatFeed.scrollTop = chatFeed.scrollHeight;
                        });
                    }
                } else {
                    document.body.classList.remove('chat-active');
                    const nav = document.querySelector('header');
                    const navHeight = (nav && nav.offsetHeight > 0) ? nav.offsetHeight : 56;
                    const availableHeight = Math.max(280, Math.floor(vh - navHeight));
                    wrapper.style.height = `${availableHeight}px`;
                    wrapper.style.maxHeight = `${availableHeight}px`;
                }
            } else {
                document.body.classList.remove('chat-active');
                wrapper.style.height = '';
                wrapper.style.maxHeight = '';
            }
        }
        window.addEventListener('resize', adjustMobileLayout);
        window.addEventListener('orientationchange', () => setTimeout(adjustMobileLayout, 100));
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', () => {
                adjustMobileLayout();
                if (chatFeed && isUserNearBottom()) chatFeed.scrollTop = chatFeed.scrollHeight;
            });
        }
        adjustMobileLayout();

        // ---------------------------------------------------------------------
        // 10. GLASS TOAST NOTIFICATION SYSTEM
        // ---------------------------------------------------------------------
        function showGlassToast(message, type = 'success') {
            let toast = document.getElementById('glassNotificationToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'glassNotificationToast';
                toast.style.cssText = `
                    position: fixed;
                    bottom: 24px;
                    left: 50%;
                    transform: translateX(-50%) translateY(100px);
                    background: rgba(15, 23, 42, 0.94);
                    backdrop-filter: blur(16px);
                    -webkit-backdrop-filter: blur(16px);
                    color: #ffffff;
                    padding: 10px 20px;
                    border-radius: 9999px;
                    font-size: 13px;
                    font-weight: 700;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.35);
                    border: 1px solid rgba(255,255,255,0.18);
                    z-index: 9999;
                    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                    pointer-events: none;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                `;
                document.body.appendChild(toast);
            }
            toast.innerHTML = (type === 'success' ? '<span style="color:#10B981;">✓</span> ' : '<span style="color:#EF4444;">⚠️</span> ') + escapeHtml(message);
            toast.style.transform = 'translateX(-50%) translateY(0)';
            clearTimeout(toast._timeout);
            toast._timeout = setTimeout(() => {
                toast.style.transform = 'translateX(-50%) translateY(100px)';
            }, 3200);
        }

        // ---------------------------------------------------------------------
        // 11. PROFILE PICTURE INSTANT UPLOAD
        // ---------------------------------------------------------------------
        const sidebarAvatarBtn = document.getElementById('sidebarAvatarBtn');
        const sidebarAvatarInput = document.getElementById('sidebarAvatarInput');
        const mySidebarAvatar = document.getElementById('mySidebarAvatar');

        if (sidebarAvatarBtn && sidebarAvatarInput) {
            sidebarAvatarBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                sidebarAvatarInput.click();
            });

            sidebarAvatarInput.addEventListener('change', () => {
                const file = sidebarAvatarInput.files[0];
                if (!file) return;

                // Preview immediately
                const reader = new FileReader();
                reader.onload = (e) => {
                    myCurrentAvatarUrl = e.target.result;
                    if (mySidebarAvatar) mySidebarAvatar.src = e.target.result;
                    document.querySelectorAll('.my-user-avatar').forEach(img => img.src = e.target.result);
                };
                reader.readAsDataURL(file);

                const formData = new FormData();
                formData.append('avatar', file);

                showGlassToast('Uploading profile picture...');

                fetch('/api/user/avatar', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.avatar_url) {
                        myCurrentAvatarUrl = data.avatar_url;
                        if (mySidebarAvatar) mySidebarAvatar.src = data.avatar_url;
                        document.querySelectorAll('.my-user-avatar').forEach(img => img.src = data.avatar_url);
                        showGlassToast(data.message || 'Profile picture updated successfully!');
                        // Refresh conversations so our avatar is updated if needed
                        fetchConversations();
                    } else {
                        showGlassToast(data.error || 'Failed to upload photo.', 'error');
                    }
                })
                .catch(err => {
                    console.error('Avatar upload error:', err);
                    showGlassToast('Error uploading photo. Please try again.', 'error');
                });
            });
        }

        // ---------------------------------------------------------------------
        // 12. INSTAGRAM-STYLE HOLD/TAP VOICE MESSAGES & PERMISSION ONBOARDING
        // ---------------------------------------------------------------------
        const voiceBtn = document.getElementById('glassVoiceBtn');
        const voiceOverlay = document.getElementById('glassVoiceOverlay');
        const voiceTimer = document.getElementById('glassVoiceTimer');
        const voiceConfirmBtn = document.getElementById('glassVoiceConfirmBtn');
        const voiceCancelBtn = document.getElementById('glassVoiceCancelBtn');

        let mediaRecorder = null;
        let audioChunks = [];
        let recordingStream = null;
        let recordStartTime = 0;
        let recordTimerInterval = null;
        let isRecordingActive = false;
        let isRecordCancelled = false;

        function formatRecordDuration(seconds) {
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return `${m}:${s < 10 ? '0' : ''}${s}`;
        }

        async function startVoiceRecording(e) {
            if (e && e.cancelable) e.preventDefault();
            if (!currentConversationId) {
                showGlassToast('Please open or start a chat first before recording a voice message.', 'error');
                return;
            }
            if (isRecordingActive) return;

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                showGlassToast('Microphone access is not supported on this browser or requires HTTPS.', 'error');
                return;
            }

            try {
                recordingStream = await navigator.mediaDevices.getUserMedia({ audio: true });

                let mimeType = 'audio/webm;codecs=opus';
                if (!window.MediaRecorder || !MediaRecorder.isTypeSupported(mimeType)) {
                    mimeType = (window.MediaRecorder && MediaRecorder.isTypeSupported('audio/mp4')) 
                        ? 'audio/mp4' 
                        : ((window.MediaRecorder && MediaRecorder.isTypeSupported('audio/ogg')) ? 'audio/ogg' : '');
                }

                const options = mimeType ? { mimeType } : {};
                mediaRecorder = new MediaRecorder(recordingStream, options);
                audioChunks = [];
                isRecordingActive = true;
                isRecordCancelled = false;
                recordStartTime = Date.now();

                mediaRecorder.ondataavailable = (event) => {
                    if (event.data && event.data.size > 0) {
                        audioChunks.push(event.data);
                    }
                };

                mediaRecorder.onstop = () => {
                    clearInterval(recordTimerInterval);
                    if (voiceOverlay) voiceOverlay.style.display = 'none';
                    if (voiceBtn) voiceBtn.classList.remove('recording');

                    if (recordingStream) {
                        recordingStream.getTracks().forEach(t => t.stop());
                        recordingStream = null;
                    }

                    if (isRecordCancelled) {
                        audioChunks = [];
                        isRecordingActive = false;
                        return;
                    }

                    const elapsedSec = (Date.now() - recordStartTime) / 1000;
                    if (elapsedSec < 0.3) {
                        audioChunks = [];
                        isRecordingActive = false;
                        showGlassToast('Recording too short', 'error');
                        return;
                    }

                    const audioBlob = new Blob(audioChunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                    audioChunks = [];
                    isRecordingActive = false;
                    sendVoiceMessage(audioBlob, elapsedSec);
                };

                mediaRecorder.start(100);
                if (voiceOverlay) voiceOverlay.style.display = 'flex';
                if (voiceBtn) voiceBtn.classList.add('recording');
                if (voiceTimer) voiceTimer.textContent = '0:00';

                recordTimerInterval = setInterval(() => {
                    const elapsed = (Date.now() - recordStartTime) / 1000;
                    if (voiceTimer) voiceTimer.textContent = formatRecordDuration(elapsed);
                }, 250);

                if (navigator.vibrate) navigator.vibrate(40);

            } catch (err) {
                console.error('Microphone access error:', err);
                isRecordingActive = false;
                if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                    showGlassToast('Microphone access blocked. Please tap the lock/settings icon in your browser URL bar and allow Microphone.', 'error');
                } else {
                    showGlassToast('Microphone error: ' + (err.message || 'Please check mic permissions.'), 'error');
                }
            }
        }

        function stopVoiceRecording(e) {
            if (e && e.cancelable && e.type !== 'touchend') e.preventDefault();
            if (!isRecordingActive || !mediaRecorder) return;
            if (mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
        }

        function cancelVoiceRecording(e) {
            if (e) {
                if (e.cancelable) e.preventDefault();
                e.stopPropagation();
            }
            if (!isRecordingActive) return;
            isRecordCancelled = true;
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
            showGlassToast('Voice recording cancelled');
        }

        function sendVoiceMessage(blob, durationSec) {
            if (!currentConversationId) return;

            const formattedDuration = formatRecordDuration(durationSec);
            const optId = 'opt_voice_' + Date.now();
            const tempUrl = URL.createObjectURL(blob);

            const optimisticMsg = {
                id: optId,
                body: `🎤 Voice message (${formattedDuration})`,
                attachment_url: tempUrl,
                attachment_type: 'voice',
                sender_id: CURRENT_USER_ID,
                is_mine: true,
                is_optimistic: true,
                created_at: new Date().toISOString(),
                time_formatted: 'Sending voice...'
            };

            messagesCache.push(optimisticMsg);
            renderMessages(messagesCache, {
                username: headerUsername.textContent.replace('@', ''),
                name: headerStatus.textContent,
                profile_pic: headerAvatar.src
            });
            scrollFeedToBottom(true);

            const formData = new FormData();
            formData.append('conversation_id', currentConversationId);
            formData.append('duration', Math.round(durationSec));
            formData.append('voice', blob, `voice_${Date.now()}.webm`);
            formData.append('_token', '{{ csrf_token() }}');

            fetch('/chat/api/upload-voice', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                credentials: 'same-origin',
                body: formData
            })
            .then(res => res.json())
            .then(result => {
                const sentMsg = result.data || result.message;
                if (result.success && sentMsg) {
                    const idx = messagesCache.findIndex(m => m.id === optId);
                    if (idx !== -1) {
                        messagesCache[idx] = sentMsg;
                    }
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                    scrollFeedToBottom(true);
                    fetchConversations(true);
                } else {
                    showGlassToast(result.error || 'Failed to send voice message.', 'error');
                    messagesCache = messagesCache.filter(m => m.id !== optId);
                    renderMessages(messagesCache, {
                        username: headerUsername.textContent.replace('@', ''),
                        name: headerStatus.textContent,
                        profile_pic: headerAvatar.src
                    });
                }
            })
            .catch(err => {
                console.error('Voice send error:', err);
                showGlassToast('Network error while uploading voice note.', 'error');
            });
        }

        if (voiceBtn) {
            // Tap / Click to record (Exact Instagram Direct parity)
            voiceBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (!isRecordingActive) {
                    startVoiceRecording(e);
                } else {
                    stopVoiceRecording(e);
                }
            });
        }

        if (voiceConfirmBtn) {
            voiceConfirmBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                stopVoiceRecording(e);
            });
        }

        if (voiceCancelBtn) {
            voiceCancelBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                cancelVoiceRecording(e);
            });
        }

        // ---------------------------------------------------------------------
        // 13. MINIMAL PROFESSIONAL DARK / LIGHT THEME TOGGLE
        // ---------------------------------------------------------------------
        function applyChatTheme(theme) {
            const isDark = (theme === 'dark');
            const wrapper = document.getElementById('k71-chat-wrapper');
            if (isDark) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
                if (wrapper) wrapper.classList.add('dark');
                const lbl = document.getElementById('themeToggleLabel');
                if (lbl) lbl.textContent = 'Switch to Light Mode';
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
                if (wrapper) wrapper.classList.remove('dark');
                const lbl = document.getElementById('themeToggleLabel');
                if (lbl) lbl.textContent = 'Switch to Dark Mode';
            }
        }

        const savedTheme = localStorage.getItem('k71_chat_theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        applyChatTheme(savedTheme);

        document.querySelectorAll('.chat-theme-toggle-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const isCurrentlyDark = document.documentElement.classList.contains('dark');
                const newTheme = isCurrentlyDark ? 'light' : 'dark';
                applyChatTheme(newTheme);
                localStorage.setItem('k71_chat_theme', newTheme);
            });
        });

        const optToggleDarkMode = document.getElementById('optToggleDarkMode');
        if (optToggleDarkMode) {
            optToggleDarkMode.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const isCurrentlyDark = document.documentElement.classList.contains('dark');
                const newTheme = isCurrentlyDark ? 'light' : 'dark';
                applyChatTheme(newTheme);
                localStorage.setItem('k71_chat_theme', newTheme);
                const dropdown = document.getElementById('chatOptionsDropdown');
                if (dropdown) dropdown.classList.add('hidden');
            });
        }

        updateSendButtonState();

        // Voice Call, Video Call & Header Lock Hook Buttons
        const headerVoiceCallBtn = document.getElementById('headerVoiceCallBtn');
        const headerVideoCallBtn = document.getElementById('headerVideoCallBtn');
        const optLockChatToggle = document.getElementById('optLockChatToggle');

        if (headerVoiceCallBtn) {
            headerVoiceCallBtn.addEventListener('click', () => {
                if (window.K71ChatFeatures) window.K71ChatFeatures.initiateCall(currentConversationId, 'voice');
            });
        }
        if (headerVideoCallBtn) {
            headerVideoCallBtn.addEventListener('click', () => {
                if (window.K71ChatFeatures) window.K71ChatFeatures.initiateCall(currentConversationId, 'video');
            });
        }
        if (optLockChatToggle) {
            optLockChatToggle.addEventListener('click', () => {
                const dropdown = document.getElementById('chatOptionsDropdown');
                if (dropdown) dropdown.classList.add('hidden');
                if (!currentConversationId || !window.K71ChatFeatures) return;
                if (window.K71ChatFeatures.hasUnlockToken(currentConversationId)) {
                    window.K71ChatFeatures.openPinRemoveModal(currentConversationId);
                } else {
                    window.K71ChatFeatures.openPinSetupModal(currentConversationId, headerUsername?.textContent?.replace('@', '') || 'user');
                }
            });
        }

        window.K71ChatHooks = {
            getCurrentConversationId: () => currentConversationId,
            loadUnlockedConversation: (convId, recId) => loadConversation(convId, recId),
            clearProtectedChatState: (convId) => {
                if (convId) delete threadMemoryCache[convId];
                messagesCache = [];
                chatFeed.innerHTML = '';
                currentConversationId = null;
                activeRecipientId = null;
                activeChat.style.display = 'none';
                emptyState.style.display = 'flex';
                mainContainer.classList.remove('chat-active');
                document.body.classList.remove('chat-active');
                renderConversations(filterInput.value.trim());
            },
            onConversationLocked: (convId) => {
                if (convId) delete threadMemoryCache[convId];
                if (currentConversationId === convId) {
                    messagesCache = [];
                    chatFeed.innerHTML = '';
                    currentConversationId = null;
                    activeRecipientId = null;
                    activeChat.style.display = 'none';
                    emptyState.style.display = 'flex';
                    mainContainer.classList.remove('chat-active');
                    document.body.classList.remove('chat-active');
                }
                fetchConversations(false);
                showGlassToast('Chat locked with 4-digit PIN', 'info');
            },
            refreshConversations: () => fetchConversations(false),
            refreshRecordingsIfVisible: () => {
                if (currentTab === 'recordings' && window.K71ChatFeatures) {
                    window.K71ChatFeatures.fetchAndRenderRecordings();
                }
            },
            toast: (msg) => showGlassToast(msg, 'info'),
        };

    })();
    </script>

    @include('messages.partials.locks-calls-recordings')

    <x-k71-hamburger />
    <x-k71-mini-cart />
    <x-k71-mini-wishlist />
    <x-k71-auth-modal />
</body>
</html>
