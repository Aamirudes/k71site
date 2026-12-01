<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequest extends Model
{
    public const TYPES = [
        'waiter' => 'Call Waiter',
        'water' => 'Water Refill',
        'cutlery' => 'Cutlery',
        'napkins' => 'Napkins',
        'plates' => 'Extra Plates',
        'bill' => 'Request Bill',
        'order_help' => 'Order Help',
        'custom' => 'Custom Request',
    ];

    protected $fillable = [
        'vendor_id',
        'table_id',
        'table_session_id',
        'order_id',
        'request_type',
        'custom_message',
        'urgency',
        'status',
        'guest_identifier',
        'handled_by_user_id',
        'acknowledged_at',
        'resolved_at',
    ];

    protected $casts = [
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->request_type] ?? ucfirst(str_replace('_', ' ', (string) $this->request_type));
    }
}
