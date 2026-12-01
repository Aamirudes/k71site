<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenTicketEvent extends Model
{
    protected $fillable = [
        'vendor_id',
        'order_id',
        'order_item_id',
        'kitchen_station_id',
        'event_type',
        'payload_json',
        'actor_user_id',
    ];

    protected $casts = [
        'payload_json' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class, 'kitchen_station_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
