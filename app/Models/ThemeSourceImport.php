<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThemeSourceImport extends Model
{
    protected $table = 'theme_source_imports';

    protected $fillable = [
        'source_filename',
        'theme_id',
        'sha256',
        'byte_size',
        'page_title',
        'status',
        'duplicate_of_filename',
        'assigned_main_category',
        'assigned_subcategory',
        'has_threejs',
        'has_gsap',
        'has_canvas',
        'has_video',
        'svg_count',
        'base64_asset_count',
        'has_dark_light_toggle',
        'external_domains',
        'relative_asset_refs',
        'fonts_detected',
        'notes',
        'imported_by',
    ];

    protected $casts = [
        'byte_size' => 'integer',
        'has_threejs' => 'boolean',
        'has_gsap' => 'boolean',
        'has_canvas' => 'boolean',
        'has_video' => 'boolean',
        'svg_count' => 'integer',
        'base64_asset_count' => 'integer',
        'has_dark_light_toggle' => 'boolean',
        'external_domains' => 'array',
        'relative_asset_refs' => 'array',
        'fonts_detected' => 'array',
    ];

    public function theme(): BelongsTo
    {
        return $this->belongsTo(StorefrontTheme::class, 'theme_id', 'theme_id');
    }
}
