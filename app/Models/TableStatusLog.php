<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableStatusLog extends Model
{
    protected $fillable = [
        'vendor_id',
        'table_id',
        'table_session_id',
        'from_status',
        'to_status',
        'actor_user_id',
        'note',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
