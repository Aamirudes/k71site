<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'product_id',
        'variant_id',
        'gig_package_id',
        'selected_modifiers_json',
        'option_selections_json',
        'customization_data',
        'booking_date_time',
        'special_instructions',
        'vendor_id',
        'table_session_id',
        'quantity',
        'price_at_add',
        'allergy_notes',
    ];

    protected $casts = [
        'selected_modifiers_json' => 'array',
        'option_selections_json' => 'array',
        'customization_data' => 'array',
        'booking_date_time' => 'datetime',
    ];

    public function hasGiftCustomization(): bool
    {
        return !empty($this->customization_data) && is_array($this->customization_data);
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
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

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
