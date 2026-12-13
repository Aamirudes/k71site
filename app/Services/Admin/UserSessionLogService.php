<?php

namespace App\Services\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserSessionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class UserSessionLogService
{
    public const SETTING_ENABLED = 'admin_session_logging_enabled';

    protected static ?bool $tableExistsCache = null;

    public static function clearSchemaCache(): void
    {
        self::$tableExistsCache = null;
    }

    public function hasTable(): bool
    {
        if (self::$tableExistsCache !== null) {
            return self::$tableExistsCache;
        }

        try {
            self::$tableExistsCache = Schema::hasTable('user_session_logs');
        } catch (\Throwable $e) {
            return false;
        }

        return self::$tableExistsCache;
    }

    public function isEnabled(): bool
    {
        try {
            if (!Schema::hasTable('settings')) {
                return true;
            }
            return (bool) Setting::get(self::SETTING_ENABLED, true);
        } catch (\Throwable $e) {
            return true;
        }
    }

    public function setEnabled(bool $enabled): void
    {
        Setting::set(self::SETTING_ENABLED, $enabled, 'admin_automation', 'boolean');
    }

    public function recordLogin(User $user, ?Request $request = null, bool $remember = false, ?string $method = null): ?UserSessionLog
    {
        if (!$this->isEnabled() || !$this->hasTable() || $user->is_blocked) {
            return null;
        }

        $req = $request ?: (app()->bound('request') ? request() : null);
        $sessionId = null;
        if ($req && method_exists($req, 'hasSession') && $req->hasSession()) {
            $sessionId = $req->session()->getId();
        }

        // Prevent duplicate open records for the exact same PHP session
        if ($sessionId) {
            UserSessionLog::where('session_id', $sessionId)
                ->where('is_active', true)
                ->where('user_id', $user->id)
                ->get()
                ->each(fn (UserSessionLog $old) => $this->finalizeLog($old, 'session_replaced'));
        }

        $now = now();
        $ip = $req?->ip();
        $ua = $req?->userAgent();

        $detectedMethod = $method ?: $this->inferLoginMethod($req);
        $roleContext = $this->inferRoleContext($user, $req);

        $log = UserSessionLog::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'role_context' => $roleContext,
            'login_method' => $detectedMethod,
            'login_at' => $now,
            'last_activity_at' => $now,
            'logout_at' => null,
            'logout_reason' => null,
            'duration_seconds' => 0,
            'ip_address' => $ip ? mb_substr($ip, 0, 45) : null,
            'user_agent' => $ua ? mb_substr($ua, 0, 1000) : null,
            'device_summary' => $this->summarizeUserAgent($ua),
            'is_active' => true,
        ]);

        if ($req && method_exists($req, 'hasSession') && $req->hasSession()) {
            $req->session()->put('k71_session_log_id', $log->id);
            $req->session()->put('k71_session_login_ts', $now->getTimestamp());
            $req->session()->put('k71_last_session_touch_ts', $now->getTimestamp());
        }

        return $log;
    }

    public function touchActiveSession(?User $user, ?Request $request = null): void
    {
        if (!$user || !$this->isEnabled() || !$this->hasTable()) {
            return;
        }

        $req = $request ?: (app()->bound('request') ? request() : null);
        if (!$req || !method_exists($req, 'hasSession') || !$req->hasSession()) {
            return;
        }

        $session = $req->session();
        $nowTs = time();
        $lastTouch = (int) $session->get('k71_last_session_touch_ts', 0);
        $logId = (int) $session->get('k71_session_log_id', 0);

        // If user entered via Remember Me or pre-existing login without a tracked log row
        if ($logId <= 0) {
            $existing = UserSessionLog::where('user_id', $user->id)
                ->where('session_id', $session->getId())
                ->where('is_active', true)
                ->latest('id')
                ->first();

            if ($existing) {
                $session->put('k71_session_log_id', $existing->id);
                $session->put('k71_session_login_ts', $existing->login_at?->getTimestamp() ?? $nowTs);
                $logId = $existing->id;
            } else {
                $this->recordLogin($user, $req, true, 'session_resumed');
                return;
            }
        }

        if (($nowTs - $lastTouch) < 60) {
            return;
        }

        $session->put('k71_last_session_touch_ts', $nowTs);

        $log = UserSessionLog::find($logId);
        if (!$log || !$log->is_active || (int) $log->user_id !== (int) $user->id) {
            return;
        }

        $loginTs = $log->login_at ? $log->login_at->getTimestamp() : $nowTs;
        $log->update([
            'session_id' => $session->getId(),
            'last_activity_at' => now(),
            'duration_seconds' => max(0, $nowTs - $loginTs),
        ]);
    }

    public function recordLogout(?User $user, ?Request $request = null, string $reason = 'manual_logout'): void
    {
        if (!$this->isEnabled() || !$this->hasTable()) {
            return;
        }

        $req = $request ?: (app()->bound('request') ? request() : null);
        $session = ($req && method_exists($req, 'hasSession') && $req->hasSession()) ? $req->session() : null;
        $logId = $session ? (int) $session->get('k71_session_log_id', 0) : 0;
        $sessionId = $session ? $session->getId() : null;

        $log = null;
        if ($logId > 0) {
            $log = UserSessionLog::where('id', $logId)->where('is_active', true)->first();
        }
        if (!$log && $sessionId && $user) {
            $log = UserSessionLog::where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->where('is_active', true)
                ->latest('id')
                ->first();
        }
        if (!$log && $user) {
            $log = UserSessionLog::where('user_id', $user->id)
                ->where('is_active', true)
                ->latest('id')
                ->first();
        }

        if ($log) {
            $effectiveReason = ($user && $user->is_blocked) ? 'blocked_account' : $reason;
            $this->finalizeLog($log, $effectiveReason);
        }

        if ($session) {
            $session->forget(['k71_session_log_id', 'k71_session_login_ts', 'k71_last_session_touch_ts']);
        }
    }

    public function finalizeLog(UserSessionLog $log, string $reason = 'manual_logout', ?\DateTimeInterface $endAt = null): void
    {
        $closedAt = $endAt ? \Carbon\Carbon::instance($endAt) : now();
        $loginTs = $log->login_at ? $log->login_at->getTimestamp() : $closedAt->getTimestamp();
        $duration = max(0, $closedAt->getTimestamp() - $loginTs);

        $log->update([
            'logout_at' => $closedAt,
            'last_activity_at' => $log->last_activity_at && $log->last_activity_at->gt($closedAt) ? $log->last_activity_at : $closedAt,
            'logout_reason' => $reason,
            'duration_seconds' => $duration,
            'is_active' => false,
        ]);
    }

    public function closeExpiredSessions(): int
    {
        if (!$this->hasTable()) {
            return 0;
        }

        $lifetimeMinutes = max(15, (int) config('session.lifetime', 120));
        $cutoff = now()->subMinutes($lifetimeMinutes);

        $stale = UserSessionLog::where('is_active', true)
            ->where(function ($q) use ($cutoff) {
                $q->where('last_activity_at', '<', $cutoff)
                  ->orWhere(function ($q2) use ($cutoff) {
                      $q2->whereNull('last_activity_at')->where('login_at', '<', $cutoff);
                  });
            })
            ->limit(250)
            ->get();

        $closed = 0;
        foreach ($stale as $row) {
            $end = $row->last_activity_at ?: $row->login_at ?: now();
            $this->finalizeLog($row, 'session_expired', $end);
            $closed++;
        }

        return $closed;
    }

    protected function inferLoginMethod(?Request $req): string
    {
        if (!$req) {
            return 'web';
        }
        $path = strtolower((string) $req->path());
        if (str_contains($path, 'admin')) {
            return 'admin_2fa';
        }
        if (str_contains($path, 'google')) {
            return 'google_oauth';
        }
        if (str_contains($path, 'otp')) {
            return 'otp';
        }
        if (str_contains($path, 'register') || str_contains($path, 'sell')) {
            return 'registration';
        }
        return 'password';
    }

    protected function inferRoleContext(User $user, ?Request $req): string
    {
        if ($req) {
            $reqRole = strtolower(trim((string) $req->input('role', '')));
            if (in_array($reqRole, ['customer', 'vendor', 'fleet', 'admin'], true)) {
                return $reqRole;
            }
            if (str_contains(strtolower((string) $req->path()), 'admin')) {
                return 'admin';
            }
        }

        if ($user->hasRole('admin')) {
            return 'admin';
        }
        if ($user->vendor) {
            return 'vendor';
        }
        return 'customer';
    }

    protected function summarizeUserAgent(?string $ua): string
    {
        $uaStr = trim((string) $ua);
        if ($uaStr === '') {
            return 'Unknown Device';
        }

        $browser = match (true) {
            str_contains($uaStr, 'Edg/') => 'Edge',
            str_contains($uaStr, 'OPR/') || str_contains($uaStr, 'Opera') => 'Opera',
            str_contains($uaStr, 'Chrome/') => 'Chrome',
            str_contains($uaStr, 'Firefox/') => 'Firefox',
            str_contains($uaStr, 'Safari/') => 'Safari',
            str_contains($uaStr, 'Symfony') || str_contains($uaStr, 'PHP') => 'Test / API Client',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($uaStr, 'iPhone') || str_contains($uaStr, 'iPad') => 'iOS',
            str_contains($uaStr, 'Android') => 'Android',
            str_contains($uaStr, 'Windows') => 'Windows',
            str_contains($uaStr, 'Macintosh') || str_contains($uaStr, 'Mac OS') => 'macOS',
            str_contains($uaStr, 'Linux') => 'Linux',
            default => 'Desktop',
        };

        return "{$browser} · {$os}";
    }
}
