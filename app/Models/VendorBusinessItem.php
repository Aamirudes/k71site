<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorBusinessItem extends Model
{
    protected $table = 'vendor_business_items';

    protected $fillable = [
        'vendor_id',
        'type',
        'title',
        'subtitle',
        'description',
        'image_url',
        'meta',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'meta' => 'array',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
