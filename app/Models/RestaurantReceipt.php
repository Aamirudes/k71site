<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RestaurantReceipt extends Model
{
    protected $fillable = [
        'bill_id',
        'order_id',
        'vendor_id',
        'receipt_number',
        'recipient_email',
        'delivery_channel',
        'delivery_status',
        'delivery_error',
        'sent_at',
        'sent_by_user_id',
        'payload_json',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'payload_json' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $receipt) {
            if (empty($receipt->receipt_number)) {
                $receipt->receipt_number = 'RCPT-' . strtoupper(Str::random(8));
            }
        });
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(RestaurantBill::class, 'bill_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
