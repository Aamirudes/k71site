<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorShippingWalletTopup extends Model
{
    protected $fillable = [
        'vendor_id',
        'user_id',
        'order_id',
        'amount_paise',
        'required_rate_paise',
        'utr_number',
        'proof_screenshot',
        'upi_vpa_used',
        'status',
        'admin_note',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'amount_paise' => 'integer',
        'required_rate_paise' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
