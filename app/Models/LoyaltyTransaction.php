<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyTransaction extends Model
{
    protected $fillable = [
        'vendor_id',
        'user_id',
        'order_id',
        'points_delta',
        'balance_after',
        'type',
        'note',
    ];

    protected $casts = [
        'points_delta' => 'integer',
        'balance_after' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
