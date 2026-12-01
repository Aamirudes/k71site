<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodMenuCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'name',
        'slug',
        'description',
        'sort_order',
        'default_kitchen_station_id',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'default_kitchen_station_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function defaultStation(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class, 'default_kitchen_station_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'food_menu_category_id')->orderBy('menu_sort_order')->latest();
    }
}

