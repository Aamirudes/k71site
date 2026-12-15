<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorShippingWalletTransaction extends Model
{
    protected $fillable = [
        'vendor_id',
        'order_id',
        'topup_id',
        'type',
        'amount_paise',
        'balance_after_paise',
        'description',
        'meta_json',
    ];

    protected $casts = [
        'amount_paise' => 'integer',
        'balance_after_paise' => 'integer',
        'meta_json' => 'array',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
