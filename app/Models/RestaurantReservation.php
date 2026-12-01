<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RestaurantReservation extends Model
{
    protected $fillable = [
        'vendor_id',
        'table_id',
        'user_id',
        'reservation_code',
        'customer_name',
        'customer_phone',
        'customer_email',
        'party_size',
        'reserved_for',
        'duration_minutes',
        'seating_preference',
        'status',
        'customer_notes',
        'staff_notes',
        'confirmed_by_user_id',
    ];

    protected $casts = [
        'party_size' => 'integer',
        'duration_minutes' => 'integer',
        'reserved_for' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $res) {
            if (empty($res->reservation_code)) {
                $res->reservation_code = 'RES-' . strtoupper(Str::random(7));
            }
        });
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
