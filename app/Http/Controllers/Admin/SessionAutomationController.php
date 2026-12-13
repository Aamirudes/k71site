<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserSessionLog;
use App\Services\Admin\AdminAutomationService;
use App\Services\Admin\UserSessionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
}
