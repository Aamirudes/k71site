<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantBranch extends Model
{
    protected $fillable = [
        'vendor_id',
        'name',
        'code',
        'address',
        'city',
        'state',
        'pincode',
        'phone',
        'opening_time',
        'closing_time',
        'is_primary',
        'is_active',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(RestaurantArea::class, 'branch_id');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class, 'branch_id');
    }
}
