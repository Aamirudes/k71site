<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPortfolioItem extends Model
{
    protected $table = 'vendor_portfolio_items';

    protected $fillable = [
        'vendor_id',
        'title',
        'slug',
        'category',
        'client_name',
        'year',
        'summary',
        'body',
        'cover_image',
        'gallery_images',
        'video_url',
        'external_url',
        'is_featured',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'gallery_images' => 'array',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
