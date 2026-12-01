<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'kitchen_station_id',
        'variant_id',
        'gig_package_id',
        'selected_modifiers_json',
        'booking_date_time',
        'special_instructions',
        'kds_status',
        'kds_started_at',
        'kds_ready_at',
        'kds_served_at',
        'modified_after_kitchen',
        'modification_note',
        'quantity',
        'unit_price',
        'addon_amount',
        'total_price',
        'tax_amount',
        'gst_rate',
        'hsn_code',
        'snapshot',
        'meta_json',
        'customization_data',
    ];

    protected $casts = [
        'snapshot' => 'json',
        'meta_json' => 'json',
        'customization_data' => 'array',
        'selected_modifiers_json' => 'array',
        'booking_date_time' => 'datetime',
        'addon_amount' => 'integer',
        'kitchen_station_id' => 'integer',
        'kds_started_at' => 'datetime',
        'kds_ready_at' => 'datetime',
        'kds_served_at' => 'datetime',
        'modified_after_kitchen' => 'boolean',
    ];

    public function kitchenStation(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class, 'kitchen_station_id');
    }

    public function hasGiftCustomization(): bool
    {
        return !empty($this->customization_data) && is_array($this->customization_data);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withoutGlobalScopes()->withTrashed();
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function gigPackage(): BelongsTo
    {
        return $this->belongsTo(ProductGigPackage::class, 'gig_package_id');
    }
}
