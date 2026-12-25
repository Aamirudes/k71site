<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ThemeCategory extends Model
{
    protected $table = 'theme_categories';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function subcategories(): HasMany
    {
        return $this->hasMany(ThemeSubcategory::class, 'category_id')->orderBy('sort_order');
    }

    public function activeSubcategories(): HasMany
    {
        return $this->hasMany(ThemeSubcategory::class, 'category_id')->where('is_active', true)->orderBy('sort_order');
    }
}
