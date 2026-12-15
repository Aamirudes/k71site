<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MessageController;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserSessionLog;
use App\Services\Admin\AdminAutomationService;
use App\Services\Admin\UserSessionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionAutomationController extends Controller
{
    public function __construct(
        protected AdminAutomationService $automation,
        protected UserSessionLogService $sessionLogs
    ) {}

    public function index(Request $request)
    {
        $this->sessionLogs->closeExpiredSessions();

        $query = UserSessionLog::with('user')->latest('login_at')->latest('id');

        if ($userId = (int) $request->input('user_id', 0)) {
            $query->where('user_id', $userId);
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                  ->orWhere('device_summary', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($role = trim((string) $request->input('role', ''))) {
            $query->where('role_context', $role);
        }

        $statusFilter = trim((string) $request->input('status', ''));
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'closed') {
            $query->where('is_active', false);
        }

        if ($dateFrom = trim((string) $request->input('date_from', ''))) {
            try {
                $start = Carbon::parse($dateFrom, 'Asia/Kolkata')->startOfDay()->utc();
                $query->where('login_at', '>=', $start);
            } catch (\Throwable $e) {}
        }

        if ($dateTo = trim((string) $request->input('date_to', ''))) {
            try {
                $end = Carbon::parse($dateTo, 'Asia/Kolkata')->endOfDay()->utc();
                $query->where('login_at', '<=', $end);
            } catch (\Throwable $e) {}
        }

        $logs = $query->paginate(30)->withQueryString();

        $todayStart = Carbon::now('Asia/Kolkata')->startOfDay()->utc();
        $stats = [
            'total_logs' => UserSessionLog::count(),
            'active_now' => UserSessionLog::where('is_active', true)->count(),
            'today_logins' => UserSessionLog::where('login_at', '>=', $todayStart)->count(),
            'unique_users' => UserSessionLog::distinct('user_id')->count('user_id'),
        ];

        $masterUser = $this->automation->resolveMasterAdminUser();
        $safiyaUser = $this->automation->resolveSafiyaUser($masterUser?->id);

        $presenceCycle = $this->automation->getPresenceCycleStatus();
        $autoMsgEnabled = $this->automation->isAutoMessageEnabled();
        $autoMsgText = $this->automation->getAutoMessageText();
        $autoMsgLastSentAt = Setting::get(AdminAutomationService::SETTING_AUTO_MSG_LAST_SENT_AT, null);
        $autoMsgLastStatus = Setting::get(AdminAutomationService::SETTING_AUTO_MSG_LAST_STATUS, 'Waiting for 8:00 PM – 9:00 PM IST window');
        $loggingEnabled = $this->sessionLogs->isEnabled();

        $selectedUser = $userId > 0 ? User::withTrashed()->find($userId) : null;
        $directoryUsers = User::orderBy('id')->limit(150)->get(['id', 'first_name', 'last_name', 'username', 'email']);

        return view('admin.session-activity.index', compact(
            'logs',
            'stats',
            'masterUser',
            'safiyaUser',
            'presenceCycle',
            'autoMsgEnabled',
            'autoMsgText',
            'autoMsgLastSentAt',
            'autoMsgLastStatus',
            'loggingEnabled',
            'selectedUser',
            'directoryUsers'
        ));
    }

    public function toggleSessionLogging(Request $request)
    {
        $next = $request->has('enabled')
            ? $request->boolean('enabled')
            : !$this->sessionLogs->isEnabled();

        $this->sessionLogs->setEnabled($next);

        return back()->with('success', $next
            ? 'User Login/Logout session logging is now ON.'
            : 'User Login/Logout session logging is now PAUSED (OFF).');
    }

    public function togglePresenceCycle(Request $request)
    {
        $resetAnchor = $request->boolean('reset_anchor');
        if ($resetAnchor) {
            $this->automation->setPresenceCycleEnabled(true, true);
            $this->automation->syncPresenceCycleHeartbeat();
            return back()->with('success', 'Hourly 5m Active / 55m Offline cycle restarted: ACTIVE NOW for the next 5 minutes.');
        }

        $next = $request->has('enabled')
            ? $request->boolean('enabled')
            : !$this->automation->isPresenceCycleEnabled();

        $this->automation->setPresenceCycleEnabled($next, $next);
        $this->automation->syncPresenceCycleHeartbeat();

        return back()->with('success', $next
            ? '24/7 Hourly Active Cycle enabled (5 min Active now / 55 min Offline every hour).'
            : '24/7 Hourly Active Cycle turned OFF (standard presence restored).');
    }

    public function toggleAutoMessage(Request $request)
    {
        $next = $request->has('enabled')
            ? $request->boolean('enabled')
            : !$this->automation->isAutoMessageEnabled();

        $this->automation->setAutoMessageEnabled($next);

        return back()->with('success', $next
            ? 'Daily 8:00 PM – 9:00 PM IST auto-message to Safiya is now ON.'
            : 'Daily 8:00 PM – 9:00 PM IST auto-message to Safiya is now OFF.');
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'sender_id' => 'nullable|integer|exists:users,id',
            'recipient_id' => 'nullable|integer|exists:users,id',
            'message_text' => 'required|string|max:2000',
        ]);

        if (!empty($validated['sender_id'])) {
            Setting::set(AdminAutomationService::SETTING_AUTO_MSG_SENDER_ID, (string) $validated['sender_id'], 'admin_automation', 'integer');
        }
        if (!empty($validated['recipient_id'])) {
            Setting::set(AdminAutomationService::SETTING_AUTO_MSG_RECIPIENT_ID, (string) $validated['recipient_id'], 'admin_automation', 'integer');
        }
        Setting::set(AdminAutomationService::SETTING_AUTO_MSG_TEXT, trim($validated['message_text']), 'admin_automation', 'string');

        return back()->with('success', 'Auto-message & recipient configuration updated.');
    }

    public function sendAutoMessageNow(Request $request)
    {
        $res = $this->automation->dispatchDailyAutoMessageIfDue(Carbon::now('Asia/Kolkata'), true);

        if (!empty($res['sent'])) {
            return back()->with('success', 'Message delivered to recipient chat thread cleanly.');
        }

        return back()->with('error', 'Could not send message: ' . ($res['reason'] ?? 'Target user missing.'));
    }

    public function closeStaleSessions()
    {
        $closed = $this->sessionLogs->closeExpiredSessions();
        return back()->with('success', "Closed {$closed} expired inactive session log(s).");
    }

    public function closeSingleSession(UserSessionLog $sessionLog)
    {
        if ($sessionLog->is_active) {
            $this->sessionLogs->finalizeLog($sessionLog, 'admin_closed');
            return back()->with('success', 'Session log closed cleanly with exact final duration.');
        }

        return back()->with('info', 'Session log was already closed.');
    }

    /**
     * Download complete chat transcript between MasterAdmin and Safiya sorted Old -> New (top to bottom) in one file.
     */
    public function exportSafiyaChat(Request $request)
    {
        $senderId = (int) $request->input('sender_id', 0);
        $recipientId = (int) $request->input('recipient_id', 0);

        $masterUser = $senderId > 0 ? User::withTrashed()->find($senderId) : $this->automation->resolveMasterAdminUser();
        $safiyaUser = $recipientId > 0 ? User::withTrashed()->find($recipientId) : $this->automation->resolveSafiyaUser($masterUser?->id);

        if (!$masterUser || !$safiyaUser) {
            return back()->with('error', 'Could not resolve both MasterAdmin and Safiya user accounts for chat export.');
        }

        MessageController::ensureChatSchema();

        $u1 = min((int) $masterUser->id, (int) $safiyaUser->id);
        $u2 = max((int) $masterUser->id, (int) $safiyaUser->id);

        $conv = Schema::hasTable('chat_conversations')
            ? DB::table('chat_conversations')
                ->where('user_one_id', $u1)
                ->where('user_two_id', $u2)
                ->first()
            : null;

        $messages = collect();
        if ($conv && Schema::hasTable('chat_messages')) {
            $messages = DB::table('chat_messages')
                ->where('conversation_id', $conv->id)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();
        }

        $masterName = trim(($masterUser->first_name ?? '') . ' ' . ($masterUser->last_name ?? '')) ?: ($masterUser->username ?: 'Master Admin');
        $safiyaName = trim(($safiyaUser->first_name ?? '') . ' ' . ($safiyaUser->last_name ?? '')) ?: ($safiyaUser->username ?: 'Safiya');

        $lines = [];
        $lines[] = '====================================================================';
        $lines[] = 'K71 FULL CHAT TRANSCRIPT (SORTED OLD TO NEW - TOP TO BOTTOM)';
        $lines[] = 'Exported At : ' . Carbon::now('Asia/Kolkata')->format('d M Y, h:i:s A') . ' IST';
        $lines[] = "Participant 1: {$masterName} (@" . ($masterUser->username ?? 'masteradmin') . ", ID #{$masterUser->id})";
        $lines[] = "Participant 2: {$safiyaName} (@" . ($safiyaUser->username ?? 'safiya') . ", ID #{$safiyaUser->id})";
        $lines[] = 'Total Messages: ' . $messages->count();
        $lines[] = '====================================================================';
        $lines[] = '';

        if ($messages->isEmpty()) {
            $lines[] = '[No messages found between these two accounts.]';
        } else {
            $prevDate = null;
            foreach ($messages as $m) {
                $dt = Carbon::parse($m->created_at)->timezone('Asia/Kolkata');
                $dateHeading = $dt->format('d M Y (l)');
                if ($dateHeading !== $prevDate) {
                    if ($prevDate !== null) {
                        $lines[] = '';
                    }
                    $lines[] = "--- {$dateHeading} ---";
                    $prevDate = $dateHeading;
                }

                $who = ((int) $m->sender_id === (int) $masterUser->id) ? $masterName : $safiyaName;
                $timeStr = $dt->format('h:i:s A');
                $body = trim((string) ($m->body ?? ''));
                $att = !empty($m->attachment_url)
                    ? ' [Attachment (' . ($m->attachment_type ?? 'file') . '): ' . $m->attachment_url . ']'
                    : '';

                $lines[] = "[{$dt->format('Y-m-d')} {$timeStr} IST] {$who}: {$body}{$att}";
            }
        }

        $content = "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
        $filename = 'masteradmin_safiya_full_chat_' . Carbon::now('Asia/Kolkata')->format('Ymd_His') . '.txt';

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
