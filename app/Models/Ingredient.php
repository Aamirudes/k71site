<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = [
        'vendor_id',
        'name',
        'unit',
        'current_stock',
        'low_stock_threshold',
        'cost_per_unit_paise',
        'supplier_name',
        'supplier_contact',
        'is_active',
    ];

    protected $casts = [
        'current_stock' => 'float',
        'low_stock_threshold' => 'float',
        'cost_per_unit_paise' => 'integer',
        'is_active' => 'boolean',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('id');
    }

    public function recipeLinks(): HasMany
    {
        return $this->hasMany(MenuItemIngredient::class);
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->low_stock_threshold;
    }
}
