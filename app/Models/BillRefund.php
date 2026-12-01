<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillRefund extends Model
{
    protected $fillable = [
        'bill_id',
        'bill_payment_id',
        'vendor_id',
        'amount_paise',
        'reason',
        'status',
        'provider_reference',
        'refunded_by_user_id',
    ];

    protected $casts = [
        'amount_paise' => 'integer',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(RestaurantBill::class, 'bill_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(BillPayment::class, 'bill_payment_id');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by_user_id');
    }
}
