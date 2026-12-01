<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    protected $fillable = [
        'vendor_id',
        'ingredient_id',
        'order_id',
        'movement_type',
        'quantity_delta',
        'balance_after',
        'unit_cost_paise',
        'note',
        'actor_user_id',
    ];

    protected $casts = [
        'quantity_delta' => 'float',
        'balance_after' => 'float',
        'unit_cost_paise' => 'integer',
    ];

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
