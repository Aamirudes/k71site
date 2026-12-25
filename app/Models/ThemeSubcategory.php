<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThemeSubcategory extends Model
{
    protected $table = 'theme_subcategories';

    protected $fillable = [
        'category_id',
        'slug',
        'name',
        'group_label',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ThemeCategory::class, 'category_id');
    }
}
