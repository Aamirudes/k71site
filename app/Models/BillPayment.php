<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillPayment extends Model
{
    protected $fillable = [
        'bill_id',
        'vendor_id',
        'guest_name',
        'payment_method',
        'amount_paise',
        'tip_paise',
        'status',
        'provider_reference',
        'idempotency_key',
        'allocated_items_json',
        'recorded_by_user_id',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'amount_paise' => 'integer',
        'tip_paise' => 'integer',
        'allocated_items_json' => 'array',
        'paid_at' => 'datetime',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(RestaurantBill::class, 'bill_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
