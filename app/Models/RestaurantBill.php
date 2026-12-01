<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RestaurantBill extends Model
{
    protected $fillable = [
        'vendor_id',
        'table_session_id',
        'order_id',
        'bill_number',
        'status',
        'subtotal_paise',
        'discount_paise',
        'tax_paise',
        'service_charge_paise',
        'tip_paise',
        'total_paise',
        'paid_paise',
        'refunded_paise',
        'split_mode',
        'split_config_json',
        'tip_allocation_json',
        'snapshot_json',
        'created_by_user_id',
        'settled_at',
    ];

    protected $casts = [
        'subtotal_paise' => 'integer',
        'discount_paise' => 'integer',
        'tax_paise' => 'integer',
        'service_charge_paise' => 'integer',
        'tip_paise' => 'integer',
        'total_paise' => 'integer',
        'paid_paise' => 'integer',
        'refunded_paise' => 'integer',
        'split_config_json' => 'array',
        'tip_allocation_json' => 'array',
        'snapshot_json' => 'array',
        'settled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $bill) {
            if (empty($bill->bill_number)) {
                $bill->bill_number = 'BILL-' . strtoupper(Str::random(8));
            }
        });
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class, 'bill_id')->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(BillRefund::class, 'bill_id')->latest('id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(RestaurantReceipt::class, 'bill_id')->latest('id');
    }

    public function getRemainingPaiseAttribute(): int
    {
        return max(0, (int) $this->total_paise - (int) $this->paid_paise);
    }

    public function getFoodRevenueBasePaiseAttribute(): int
    {
        // Tips & taxes kept distinct from food revenue
        return max(0, (int) $this->subtotal_paise - (int) $this->discount_paise);
    }
}
