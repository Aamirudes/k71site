<?php

namespace App\Services\Admin;

use App\Http\Controllers\MessageController;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminAutomationService
{
    public const SETTING_PRESENCE_ENABLED = 'admin_presence_cycle_enabled';
    public const SETTING_PRESENCE_ANCHOR_TS = 'admin_presence_cycle_anchor_ts';

    public const SETTING_AUTO_MSG_ENABLED = 'admin_auto_message_enabled';
    public const SETTING_AUTO_MSG_TEXT = 'admin_auto_message_text';
    public const SETTING_AUTO_MSG_SENDER_ID = 'admin_auto_message_sender_id';
    public const SETTING_AUTO_MSG_RECIPIENT_ID = 'admin_auto_message_recipient_id';
    public const SETTING_AUTO_MSG_LAST_DATE = 'admin_auto_message_last_sent_date';
    public const SETTING_AUTO_MSG_LAST_SENT_AT = 'admin_auto_message_last_sent_at';
    public const SETTING_AUTO_MSG_LAST_STATUS = 'admin_auto_message_last_status';

    public const DEFAULT_AUTO_MESSAGE = 'may allah make us very very happy and give us a very beautiful life together🥺.';

    public const CYCLE_TOTAL_SECONDS = 3600; // 60 minutes
    public const CYCLE_ACTIVE_SECONDS = 300; // 5 minutes active, 55 minutes offline

    public function isPresenceCycleEnabled(): bool
    {
        try {
            if (!Schema::hasTable('settings')) {
                return false;
            }
            return (bool) Setting::get(self::SETTING_PRESENCE_ENABLED, true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function setPresenceCycleEnabled(bool $enabled, bool $resetAnchor = false): void
    {
        Setting::set(self::SETTING_PRESENCE_ENABLED, $enabled, 'admin_automation', 'boolean');
        if ($enabled && ($resetAnchor || (int) Setting::get(self::SETTING_PRESENCE_ANCHOR_TS, 0) <= 0)) {
            Setting::set(self::SETTING_PRESENCE_ANCHOR_TS, (string) time(), 'admin_automation', 'integer');
        }
    }

    public function getOrInitAnchorTimestamp(): int
    {
        try {
            $anchor = (int) Setting::get(self::SETTING_PRESENCE_ANCHOR_TS, 0);
            if ($anchor <= 0) {
                $anchor = time();
                Setting::set(self::SETTING_PRESENCE_ANCHOR_TS, (string) $anchor, 'admin_automation', 'integer');
            }
            return $anchor;
        } catch (\Throwable $e) {
            return time();
        }
    }

    public function isAutoMessageEnabled(): bool
    {
        try {
            if (!Schema::hasTable('settings')) {
                return false;
            }
            return (bool) Setting::get(self::SETTING_AUTO_MSG_ENABLED, true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function setAutoMessageEnabled(bool $enabled): void
    {
        Setting::set(self::SETTING_AUTO_MSG_ENABLED, $enabled, 'admin_automation', 'boolean');
    }

    public function getAutoMessageText(): string
    {
        try {
            if (!Schema::hasTable('settings')) {
                return self::DEFAULT_AUTO_MESSAGE;
            }
            $val = trim((string) Setting::get(self::SETTING_AUTO_MSG_TEXT, self::DEFAULT_AUTO_MESSAGE));
            return $val !== '' ? $val : self::DEFAULT_AUTO_MESSAGE;
        } catch (\Throwable $e) {
            return self::DEFAULT_AUTO_MESSAGE;
        }
    }

    public function resolveMasterAdminUser(): ?User
    {
        try {
            if (!Schema::hasTable('users')) {
                return null;
            }

            $overrideId = Schema::hasTable('settings')
                ? (int) Setting::get(self::SETTING_AUTO_MSG_SENDER_ID, 0)
                : 0;
            if ($overrideId > 0) {
                $u = User::find($overrideId);
                if ($u) {
                    return $u;
                }
            }

            $byUsername = User::whereRaw('LOWER(username) = ?', ['masteradmin'])->first();
            if ($byUsername) {
                return $byUsername;
            }

            $byAdminEmail = User::whereRaw('LOWER(email) IN (?, ?, ?, ?)', [
                'crab.hashir@gmail.com',
                'hashir0867@gmail.com',
                'admin@marblemandi.org',
                'admin@k71.in',
            ])->first();
            if ($byAdminEmail) {
                return $byAdminEmail;
            }

            return User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                ->orderBy('id')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function resolveSafiyaUser(?int $excludeId = null): ?User
    {
        try {
            if (!Schema::hasTable('users')) {
                return null;
            }

            $overrideId = Schema::hasTable('settings')
                ? (int) Setting::get(self::SETTING_AUTO_MSG_RECIPIENT_ID, 0)
                : 0;
            if ($overrideId > 0 && $overrideId !== $excludeId) {
                $u = User::find($overrideId);
                if ($u) {
                    return $u;
                }
            }

            $base = User::query();
            if ($excludeId) {
                $base->where('id', '!=', $excludeId);
            }

            $exactUsername = (clone $base)->whereRaw('LOWER(username) = ?', ['safiya'])->first();
            if ($exactUsername) {
                return $exactUsername;
            }

            $exactFirst = (clone $base)->whereRaw('LOWER(first_name) = ?', ['safiya'])->first();
            if ($exactFirst) {
                return $exactFirst;
            }

            return (clone $base)->where(function ($q) {
                $q->whereRaw('LOWER(username) LIKE ?', ['%safiya%'])
                  ->orWhereRaw('LOWER(first_name) LIKE ?', ['%safiya%'])
                  ->orWhereRaw('LOWER(last_name) LIKE ?', ['%safiya%'])
                  ->orWhereRaw('LOWER(email) LIKE ?', ['%safiya%']);
            })->orderBy('id')->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Evaluate current 5m active / 55m offline cycle state for MasterAdmin.
     */
    public function getPresenceCycleStatus(?int $nowTs = null): array
    {
        $now = $nowTs ?? time();
        $enabled = $this->isPresenceCycleEnabled();
        $anchor = $enabled ? $this->getOrInitAnchorTimestamp() : 0;
        $master = $this->resolveMasterAdminUser();

        if (!$enabled) {
            return [
                'enabled' => false,
                'currently_online' => false,
                'phase_label' => 'Paused (Normal Real Activity)',
                'remaining_seconds' => 0,
                'next_transition_at' => null,
                'anchor_ts' => $anchor,
                'master_admin' => $master,
            ];
        }

        $elapsed = max(0, $now - $anchor);
        $pos = $elapsed % self::CYCLE_TOTAL_SECONDS;
        $isActive = $pos < self::CYCLE_ACTIVE_SECONDS;
        $remaining = $isActive
            ? (self::CYCLE_ACTIVE_SECONDS - $pos)
            : (self::CYCLE_TOTAL_SECONDS - $pos);

        return [
            'enabled' => true,
            'currently_online' => $isActive,
            'phase_label' => $isActive ? 'Active (5-Min Online Window)' : 'Offline (55-Min Rest Window)',
            'remaining_seconds' => $remaining,
            'next_transition_at' => Carbon::createFromTimestamp($now + $remaining, 'Asia/Kolkata')->format('g:i:s A T'),
            'anchor_ts' => $anchor,
            'master_admin' => $master,
        ];
    }

    /**
     * Authoritative presence computation for Messages APIs.
     * Applies the 5m active / 55m offline cycle strictly to MasterAdmin when enabled.
     */
    public function resolveUserPresence(User $targetUser, ?int $viewerUserId = null, ?int $nowTs = null): array
    {
        $now = $nowTs ?? time();
        $master = $this->isPresenceCycleEnabled() ? $this->resolveMasterAdminUser() : null;

        if ($master && (int) $targetUser->id === (int) $master->id && (int) $viewerUserId !== (int) $master->id) {
            $status = $this->getPresenceCycleStatus($now);
            if ($status['currently_online']) {
                $tsStr = Carbon::createFromTimestamp($now, 'Asia/Kolkata')->toDateTimeString();
                return [
                    'is_online' => true,
                    'last_seen_at' => $tsStr,
                    'status_label' => 'Active now',
                    'is_cycled_presence' => true,
                ];
            }

            $elapsed = max(0, $now - (int) $status['anchor_ts']);
            $pos = $elapsed % self::CYCLE_TOTAL_SECONDS;
            $lastEndedAt = $now - max(1, $pos - self::CYCLE_ACTIVE_SECONDS);

            return [
                'is_online' => false,
                'last_seen_at' => Carbon::createFromTimestamp($lastEndedAt, 'Asia/Kolkata')->toDateTimeString(),
                'status_label' => 'Offline',
                'is_cycled_presence' => true,
            ];
        }

        $lastSeenTime = !empty($targetUser->last_seen_at)
            ? strtotime((string) $targetUser->last_seen_at)
            : (int) Cache::get("user_last_seen_{$targetUser->id}", 0);

        $isOnline = ($lastSeenTime > ($now - 180));

        return [
            'is_online' => $isOnline,
            'last_seen_at' => $targetUser->last_seen_at ?? null,
            'status_label' => $isOnline ? 'Active now' : ($lastSeenTime ? 'Active ' . $this->formatAgo($lastSeenTime, $now) . ' ago' : 'Offline'),
            'is_cycled_presence' => false,
        ];
    }

    /**
     * Sync masteradmin's persisted last_seen_at / cache gently to match the active cycle phase.
     */
    public function syncPresenceCycleHeartbeat(?int $nowTs = null): void
    {
        if (!$this->isPresenceCycleEnabled()) {
            return;
        }

        $master = $this->resolveMasterAdminUser();
        if (!$master) {
            return;
        }

        $status = $this->getPresenceCycleStatus($nowTs);
        $now = $nowTs ?? time();

        if ($status['currently_online']) {
            Cache::put("user_last_seen_{$master->id}", $now, 300);
            try {
                DB::table('users')->where('id', $master->id)->update(['last_seen_at' => Carbon::createFromTimestamp($now)]);
            } catch (\Throwable $e) {
            }
        } else {
            Cache::forget("user_last_seen_{$master->id}");
            $elapsed = max(0, $now - (int) $status['anchor_ts']);
            $pos = $elapsed % self::CYCLE_TOTAL_SECONDS;
            $lastEndedAt = $now - max(300, $pos - self::CYCLE_ACTIVE_SECONDS);
            try {
                DB::table('users')->where('id', $master->id)->update(['last_seen_at' => Carbon::createFromTimestamp($lastEndedAt)]);
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * Automatically sends the daily evening message between 8:00 PM and 9:00 PM IST from masteradmin to safiya.
     */
    public function dispatchDailyAutoMessageIfDue(?Carbon $nowIst = null, bool $forceNow = false): array
    {
        if (!$forceNow && !$this->isAutoMessageEnabled()) {
            return ['sent' => false, 'reason' => 'disabled'];
        }

        $ist = ($nowIst ?: Carbon::now('Asia/Kolkata'))->copy()->timezone('Asia/Kolkata');
        $today = $ist->format('Y-m-d');

        if (!$forceNow) {
            if ((int) $ist->hour !== 20) {
                return ['sent' => false, 'reason' => 'outside_8pm_to_9pm_window'];
            }

            if ((string) Setting::get(self::SETTING_AUTO_MSG_LAST_DATE, '') === $today) {
                return ['sent' => false, 'reason' => 'already_sent_today'];
            }
        }

        $executeSend = function () use ($ist, $today, $forceNow): array {
            if (!$forceNow && (string) Setting::get(self::SETTING_AUTO_MSG_LAST_DATE, '') === $today) {
                return ['sent' => false, 'reason' => 'already_sent_today'];
            }

            $sender = $this->resolveMasterAdminUser();
            $recipient = $this->resolveSafiyaUser($sender?->id);

            if (!$sender || !$recipient || (int) $sender->id === (int) $recipient->id) {
                $err = !$sender
                    ? 'Sender (masteradmin) user account not found.'
                    : 'Recipient (safiya) user account not found.';
                Setting::set(self::SETTING_AUTO_MSG_LAST_STATUS, 'Pending: ' . $err, 'admin_automation', 'string');
                return ['sent' => false, 'reason' => $err];
            }

            MessageController::ensureChatSchema();

            $u1 = min((int) $sender->id, (int) $recipient->id);
            $u2 = max((int) $sender->id, (int) $recipient->id);
            $nowStr = $ist->toDateTimeString();
            $body = $this->getAutoMessageText();

            $conv = DB::table('chat_conversations')
                ->where('user_one_id', $u1)
                ->where('user_two_id', $u2)
                ->first();

            if (!$conv) {
                $convId = DB::table('chat_conversations')->insertGetId([
                    'user_one_id' => $u1,
                    'user_two_id' => $u2,
                    'last_message_at' => $nowStr,
                    'status' => 'accepted',
                    'requested_by' => (int) $sender->id,
                ]);
            } else {
                $convId = (int) $conv->id;
            }

            $messageId = DB::table('chat_messages')->insertGetId([
                'conversation_id' => $convId,
                'sender_id' => (int) $sender->id,
                'body' => $body,
                'is_read' => 0,
                'created_at' => $nowStr,
            ]);

            $convUpdate = ['last_message_at' => $nowStr, 'status' => 'accepted'];
            if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                $convUpdate['user_one_hidden_at'] = null;
                $convUpdate['user_two_hidden_at'] = null;
            }
            DB::table('chat_conversations')->where('id', $convId)->update($convUpdate);

            if (!$forceNow) {
                Setting::set(self::SETTING_AUTO_MSG_LAST_DATE, $today, 'admin_automation', 'string');
            }
            Setting::set(self::SETTING_AUTO_MSG_LAST_SENT_AT, $ist->format('d M Y, g:i A') . ' IST', 'admin_automation', 'string');
            Setting::set(
                self::SETTING_AUTO_MSG_LAST_STATUS,
                ($forceNow ? 'Manual send delivered' : 'Delivered automatically') . " to {$recipient->username} (#{$recipient->id})",
                'admin_automation',
                'string'
            );

            return [
                'sent' => true,
                'conversation_id' => $convId,
                'message_id' => $messageId,
                'sender_id' => (int) $sender->id,
                'recipient_id' => (int) $recipient->id,
            ];
        };

        try {
            return Cache::lock('k71_daily_auto_msg_lock_' . $today, 15)->block(3, $executeSend);
        } catch (\Throwable $e) {
            return $executeSend();
        }
    }

    /**
     * Ultra-lightweight throttled tick called safely during web & chat requests
     * so automations execute reliably even on hosts without system cron.
     */
    public function tickIfNeeded(): void
    {
        try {
            if (Cache::has('k71_admin_auto_tick_throttle')) {
                return;
            }
            Cache::put('k71_admin_auto_tick_throttle', 1, 45);

            $ist = Carbon::now('Asia/Kolkata');
            if ((int) $ist->hour === 20 && $this->isAutoMessageEnabled()) {
                $this->dispatchDailyAutoMessageIfDue($ist);
            }
        } catch (\Throwable $e) {
            // Never disrupt storefront/chat requests on background tick failure
        }
    }

    protected function formatAgo(int $timestamp, int $now): string
    {
        $diff = max(0, $now - $timestamp);
        if ($diff < 60) {
            return 'now';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . 'm';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . 'h';
        }
        if ($diff < 604800) {
            return floor($diff / 86400) . 'd';
        }
        return floor($diff / 604800) . 'w';
    }
}
