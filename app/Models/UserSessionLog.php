<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSessionLog extends Model
{
    protected $fillable = [
        'user_id',
        'session_id',
        'role_context',
        'login_method',
        'login_at',
        'last_activity_at',
        'logout_at',
        'logout_reason',
        'duration_seconds',
        'ip_address',
        'user_agent',
        'device_summary',
        'is_active',
    ];

    protected $casts = [
        'login_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'logout_at' => 'datetime',
        'duration_seconds' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Calculate exact elapsed seconds (logout_at when closed, or now/last_activity when active).
     */
    public function getEffectiveDurationSecondsAttribute(): int
    {
        if (!$this->is_active && $this->duration_seconds !== null) {
            return max(0, (int) $this->duration_seconds);
        }

        if ($this->login_at) {
            $end = $this->logout_at ?: now();
            return max(0, (int) ($end->getTimestamp() - $this->login_at->getTimestamp()));
        }

        return max(0, (int) ($this->duration_seconds ?? 0));
    }

    public function getFormattedDurationAttribute(): string
    {
        return self::formatSeconds($this->effective_duration_seconds);
    }

    public static function formatSeconds(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %02ds', $hours, $minutes, $secs);
        }
        if ($minutes > 0) {
            return sprintf('%dm %02ds', $minutes, $secs);
        }
        return sprintf('%ds', $secs);
    }
}
