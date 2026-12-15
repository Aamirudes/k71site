<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $masterName }} &amp; {{ $safiyaName }} — Full Chat Archive</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #090b10;
            --surface: #111520;
            --surface-2: #191f2e;
            --border: rgba(255, 255, 255, 0.08);
            --text: #f3f4f6;
            --muted: #9ca3af;
            --left-bubble: #1b2131;
            --right-grad: linear-gradient(135deg, #6d28d9 0%, #4f46e5 100%);
            --accent: #a78bfa;
            --read: #38bdf8;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Color Emoji", sans-serif;
            line-height: 1.5;
            scroll-behavior: smooth;
        }
        .app-shell {
            max-width: 860px;
            margin: 0 auto;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--surface);
            border-left: 1px solid var(--border);
            border-right: 1px solid var(--border);
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(17, 21, 32, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
            padding: 14px 18px;
        }
        .topbar-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .participants {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .avatars {
            display: flex;
            align-items: center;
        }
        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.04em;
            border: 2px solid var(--surface);
            text-transform: uppercase;
        }
        .avatar-master { background: linear-gradient(135deg, #7c3aed, #4338ca); color: #fff; }
        .avatar-safiya { background: linear-gradient(135deg, #ec4899, #be185d); color: #fff; margin-left: -10px; }
        .title-wrap h1 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -0.01em;
        }
        .subtitle {
            font-size: 12px;
            color: var(--muted);
            margin-top: 2px;
        }
        .controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .search-input {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 12px;
            width: 210px;
            outline: none;
        }
        .search-input:focus {
            border-color: var(--accent);
        }
        .nav-btn {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: 999px;
            padding: 7px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .nav-btn:hover { background: #232b40; }
        .meta-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 18px;
            font-size: 11px;
            color: var(--muted);
            background: rgba(9, 11, 16, 0.45);
            border-bottom: 1px solid var(--border);
        }
        .chat-stream {
            flex: 1;
            padding: 20px 18px 40px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .date-divider {
            display: flex;
            justify-content: center;
            margin: 18px 0 10px;
        }
        .date-divider span {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: #cbd5e1;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 999px;
            letter-spacing: 0.02em;
        }
        .msg-row {
            display: flex;
            flex-direction: column;
            max-width: 78%;
            margin-top: 8px;
        }
        .msg-row.same-sender { margin-top: 2px; }
        .msg-row.left { align-self: flex-start; align-items: flex-start; }
        .msg-row.right { align-self: flex-end; align-items: flex-end; }
        .sender-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
            margin: 0 10px 3px;
        }
        .bubble {
            position: relative;
            padding: 10px 14px;
            border-radius: 18px;
            font-size: 14px;
            line-height: 1.48;
            word-break: break-word;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.18);
        }
        .msg-row.left .bubble {
            background: var(--left-bubble);
            border: 1px solid var(--border);
            border-bottom-left-radius: 6px;
            color: #f8fafc;
        }
        .msg-row.right .bubble {
            background: var(--right-grad);
            border-bottom-right-radius: 6px;
            color: #ffffff;
        }
        .reply-box {
            background: rgba(0, 0, 0, 0.24);
            border-left: 3px solid var(--accent);
            border-radius: 8px;
            padding: 6px 10px;
            margin-bottom: 8px;
            font-size: 12px;
        }
        .reply-author {
            font-weight: 700;
            font-size: 11px;
            color: #ddd6fe;
            margin-bottom: 2px;
        }
        .reply-text {
            color: rgba(255, 255, 255, 0.8);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .msg-body {
            white-space: pre-wrap;
        }
        .attachment-wrap {
            margin-bottom: 6px;
        }
        .attachment-img {
            display: block;
            max-width: 100%;
            max-height: 360px;
            border-radius: 12px;
            object-fit: cover;
        }
        .attachment-video {
            display: block;
            max-width: 100%;
            max-height: 360px;
            border-radius: 12px;
            background: #000;
        }
        .attachment-audio {
            width: 260px;
            max-width: 100%;
            height: 38px;
        }
        .attachment-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 11px;
            border-radius: 10px;
            background: rgba(0, 0, 0, 0.25);
            color: #e0e7ff;
            font-size: 12px;
            text-decoration: none;
            word-break: break-all;
        }
        .attachment-link:hover { text-decoration: underline; }
        .reactions {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: -6px;
            padding: 0 6px;
            z-index: 2;
        }
        .reaction-pill {
            background: #22293c;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 12px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
        }
        .msg-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 10.5px;
            color: var(--muted);
            margin: 3px 8px 0;
        }
        .ticks { font-weight: 700; letter-spacing: -1px; }
        .ticks.read { color: var(--read); }
        .empty-state {
            text-align: center;
            padding: 64px 20px;
            color: var(--muted);
            font-size: 14px;
        }
        .hidden-by-search { display: none !important; }
        @media (max-width: 640px) {
            .msg-row { max-width: 88%; }
            .search-input { width: 100%; }
            .topbar { padding: 12px; }
            .chat-stream { padding: 14px 10px 32px; }
        }
        @media print {
            body, .app-shell { background: #fff; color: #111; border: none; }
            .topbar .controls { display: none; }
            .topbar { position: static; background: #fff; color: #111; border-bottom: 1px solid #ddd; }
            .msg-row.left .bubble { background: #f3f4f6; color: #111; border-color: #d1d5db; }
            .msg-row.right .bubble { background: #ede9fe; color: #111; border: 1px solid #c4b5fd; }
            .date-divider span { background: #f3f4f6; color: #374151; border-color: #d1d5db; }
        }
    </style>
</head>
<body>
    <div id="top-anchor"></div>
    <div class="app-shell">
        <header class="topbar">
            <div class="topbar-row">
                <div class="participants">
                    <div class="avatars" aria-hidden="true">
                        <span class="avatar avatar-master">{{ $masterInitials }}</span>
                        <span class="avatar avatar-safiya">{{ $safiyaInitials }}</span>
                    </div>
                    <div class="title-wrap">
                        <h1>{{ $masterName }} &amp; {{ $safiyaName }}</h1>
                        <div class="subtitle">
                            {{ '@' . $masterUsername }} &harr; {{ '@' . $safiyaUsername }} &middot; Complete Chat (Oldest &rarr; Latest)
                        </div>
                    </div>
                </div>
                <div class="controls">
                    <input type="search" id="chatSearchInput" class="search-input" placeholder="Search messages..." aria-label="Search messages">
                    <a href="#top-anchor" class="nav-btn">Oldest &uarr;</a>
                    <a href="#bottom-anchor" class="nav-btn">Latest &darr;</a>
                </div>
            </div>
        </header>

        <div class="meta-bar">
            <span>Total Messages: <strong id="visibleCount">{{ $totalMessages }}</strong> / {{ $totalMessages }}</span>
            <span>Order: Oldest (top) &rarr; Latest (bottom) &middot; Timezone: Asia/Kolkata (IST) &middot; Exported {{ $exportedAtIst }}</span>
        </div>

        <main class="chat-stream" id="chatStream">
            @forelse($formattedMessages as $msg)
                @if($msg['show_date_divider'])
                    <div class="date-divider" data-date-group="{{ $msg['date_key'] }}">
                        <span>{{ $msg['date_label'] }}</span>
                    </div>
                @endif

                <article class="msg-row {{ $msg['is_master'] ? 'right' : 'left' }} {{ $msg['same_sender'] ? 'same-sender' : '' }}"
                         data-searchable="{{ mb_strtolower(($msg['sender_name'] ?? '') . ' ' . ($msg['body'] ?? '') . ' ' . ($msg['reply_to_body'] ?? '') . ' ' . ($msg['full_timestamp'] ?? '')) }}"
                         data-date-group="{{ $msg['date_key'] }}">
                    @if(!$msg['same_sender'])
                        <div class="sender-label">{{ $msg['sender_name'] }}</div>
                    @endif

                    <div class="bubble">
                        @if(!empty($msg['reply_to_body']))
                            <div class="reply-box">
                                <div class="reply-author">{{ $msg['reply_to_sender_name'] ?: 'Reply' }}</div>
                                <div class="reply-text">{{ $msg['reply_to_body'] }}</div>
                            </div>
                        @endif

                        @if(!empty($msg['attachment_url']))
                            <div class="attachment-wrap">
                                @if($msg['attachment_kind'] === 'image')
                                    <a href="{{ $msg['attachment_url'] }}" target="_blank" rel="noopener">
                                        <img src="{{ $msg['attachment_url'] }}" alt="Photo attachment" class="attachment-img" loading="lazy">
                                    </a>
                                @elseif($msg['attachment_kind'] === 'video')
                                    <video controls preload="metadata" src="{{ $msg['attachment_url'] }}" class="attachment-video"></video>
                                @elseif($msg['attachment_kind'] === 'audio')
                                    <audio controls preload="metadata" src="{{ $msg['attachment_url'] }}" class="attachment-audio"></audio>
                                @else
                                    <a href="{{ $msg['attachment_url'] }}" target="_blank" rel="noopener" class="attachment-link">
                                        Attachment ({{ $msg['attachment_type'] ?: 'file' }}) &rarr; {{ basename(parse_url($msg['attachment_url'], PHP_URL_PATH) ?: $msg['attachment_url']) }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if($msg['body'] !== '')
                            <div class="msg-body">{{ $msg['body'] }}</div>
                        @endif
                    </div>

                    @if(!empty($msg['reactions']))
                        <div class="reactions">
                            @foreach($msg['reactions'] as $reactionLabel)
                                <span class="reaction-pill">{{ $reactionLabel }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="msg-meta" title="{{ $msg['full_timestamp'] }}">
                        <span>{{ $msg['time_label'] }}</span>
                        @if($msg['is_edited'])
                            <span>&middot; edited</span>
                        @endif
                        @if($msg['is_master'])
                            <span class="ticks {{ $msg['is_read'] ? 'read' : '' }}" title="{{ $msg['is_read'] ? 'Seen' : 'Sent' }}">
                                {{ $msg['is_read'] ? '✓✓' : '✓' }}
                            </span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    No messages found between {{ $masterName }} and {{ $safiyaName }}.
                </div>
            @endforelse
            <div id="bottom-anchor"></div>
        </main>
    </div>

    <script>
        (function () {
            var input = document.getElementById('chatSearchInput');
            var countEl = document.getElementById('visibleCount');
            if (!input || !countEl) return;

            var rows = Array.prototype.slice.call(document.querySelectorAll('.msg-row'));
            var dividers = Array.prototype.slice.call(document.querySelectorAll('.date-divider'));

            input.addEventListener('input', function () {
                var q = (input.value || '').trim().toLowerCase();
                var visible = 0;
                var visibleDates = {};

                rows.forEach(function (row) {
                    var hay = row.getAttribute('data-searchable') || '';
                    var match = q === '' || hay.indexOf(q) !== -1;
                    row.classList.toggle('hidden-by-search', !match);
                    if (match) {
                        visible++;
                        visibleDates[row.getAttribute('data-date-group') || ''] = true;
                    }
                });

                dividers.forEach(function (div) {
                    var dk = div.getAttribute('data-date-group') || '';
                    div.classList.toggle('hidden-by-search', q !== '' && !visibleDates[dk]);
                });

                countEl.textContent = String(visible);
            });
        })();
    </script>
</body>
</html>
