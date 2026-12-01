<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class TableSession extends Model
{
    protected $fillable = [
        'vendor_id',
        'table_id',
        'session_code',
        'status',
        'guest_count',
        'host_guest_name',
        'opened_by_user_id',
        'closed_by_user_id',
        'opened_at',
        'closed_at',
        'notes',
    ];

    protected $casts = [
        'guest_count' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $session) {
            if (empty($session->session_code)) {
                $session->session_code = 'SES-' . strtoupper(Str::random(10));
            }
            if (empty($session->opened_at)) {
                $session->opened_at = now();
            }
        });
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_session_id')->orderBy('id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'table_session_id')->latest('id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(RestaurantBill::class, 'table_session_id')->latest('id');
    }

    public function activeBill(): HasOne
    {
        return $this->hasOne(RestaurantBill::class, 'table_session_id')
            ->where('status', '!=', 'void')
            ->latestOfMany('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(TableStatusLog::class, 'table_session_id')->latest('id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['open', 'awaiting_bill'], true);
    }

    public function getElapsedMinutesAttribute(): int
    {
        $start = $this->opened_at ?? $this->created_at ?? now();
        $end = $this->closed_at ?? now();
        return (int) max(0, $start->diffInMinutes($end));
    }
}
