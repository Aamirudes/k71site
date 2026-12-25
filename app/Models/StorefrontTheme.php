<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorefrontTheme extends Model
{
    protected $table = 'storefront_themes';

    protected $fillable = [
        'theme_id',
        'slug',
        'name',
        'category',
        'main_category_slug',
        'subcategory_slug',
        'niche_tag',
        'compatible_categories',
        'design_attributes',
        'capabilities',
        'tagline',
        'description',
        'version',
        'is_legacy',
        'source_type',
        'conversion_mode',
        'layout_skin',
        'engine_version',
        'source_filename',
        'source_sha256',
        'appearance',
        'visual_style',
        'industry',
        'is_free',
        'implementation_status',
        'qa_verified',
        'is_visible_in_catalogue',
        'is_available_for_request',
        'is_featured',
        'is_experimental',
        'is_disabled',
        'is_preview_enabled',
        'price_paise',
        'currency',
        'preview_thumbnail',
        'sort_order',
        'manifest_overrides',
        'editor_schema',
        'dependencies_report',
    ];

    protected $casts = [
        'is_legacy' => 'boolean',
        'is_free' => 'boolean',
        'qa_verified' => 'boolean',
        'is_visible_in_catalogue' => 'boolean',
        'is_available_for_request' => 'boolean',
        'is_featured' => 'boolean',
        'is_experimental' => 'boolean',
        'is_disabled' => 'boolean',
        'is_preview_enabled' => 'boolean',
        'price_paise' => 'integer',
        'sort_order' => 'integer',
        'compatible_categories' => 'array',
        'design_attributes' => 'array',
        'capabilities' => 'array',
        'manifest_overrides' => 'array',
        'editor_schema' => 'array',
        'dependencies_report' => 'array',
    ];

    public function sourceImport(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ThemeSourceImport::class, 'theme_id', 'theme_id');
    }

    public function isHtmlSource(): bool
    {
        return ($this->source_type ?? 'native') === 'html_source';
    }

    public function isComponentEngine(): bool
    {
        return $this->isHtmlSource() && in_array($this->conversion_mode ?? 'component_native', ['component_native', 'hybrid_verified'], true);
    }

    public function getResolvedThumbnailAttribute(): ?string
    {
        $thumb = trim((string) ($this->preview_thumbnail ?? ''));
        if ($thumb !== '' && (str_starts_with($thumb, 'http') || file_exists(public_path(ltrim($thumb, '/'))))) {
            return str_starts_with($thumb, 'http') ? $thumb : '/' . ltrim($thumb, '/');
        }
        $archivePath = 'themes/archive/' . $this->theme_id . '.jpg';
        if (file_exists(public_path($archivePath))) {
            return '/' . $archivePath;
        }
        $baseArchive = preg_replace('/-\d+$/', '', (string) $this->theme_id);
        if ($baseArchive !== $this->theme_id && file_exists(public_path('themes/archive/' . $baseArchive . '.jpg'))) {
            return '/themes/archive/' . $baseArchive . '.jpg';
        }
        $nativeDesktop = 'themes/' . $this->theme_id . '/preview-desktop.webp';
        if (file_exists(public_path($nativeDesktop))) {
            return '/' . $nativeDesktop;
        }
        return null;
    }

    public function getMainCategoryLabelAttribute(): string
    {
        return match ($this->main_category_slug) {
            'portfolio-gallery' => 'Portfolio & Gallery',
            'ecommerce-stores' => 'E-commerce & Online Stores',
            'business-corporate' => 'Business & Corporate',
            default => ucfirst(str_replace(['-', '_'], ' ', (string) ($this->main_category_slug ?: $this->category))),
        };
    }

    public function getSubcategoryLabelAttribute(): string
    {
        if (!$this->subcategory_slug) {
            return ucfirst(str_replace(['-', '_'], ' ', (string) $this->category));
        }
        return ucwords(str_replace(['-', '_'], ' ', $this->subcategory_slug));
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(VendorThemeEntitlement::class, 'theme_id', 'theme_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(VendorThemeRequest::class, 'theme_id', 'theme_id');
    }

    /**
     * Pricing rule: A missing or invalid price NEVER silently makes a theme free.
     * A price of 0 is free ONLY when is_free is intentionally enabled by an administrator.
     */
    public function isIntentionallyFree(): bool
    {
        return (bool) $this->is_free;
    }

    public function getFormattedPriceAttribute(): string
    {
        if ($this->isIntentionallyFree()) {
            return 'Included';
        }
        if ($this->price_paise === null) {
            return 'Price on Request';
        }
        $symbol = ($this->currency === 'USD') ? '$' : '₹';
        return $symbol . number_format($this->price_paise / 100, $this->price_paise % 100 === 0 ? 0 : 2);
    }

    public function isReady(): bool
    {
        return $this->implementation_status === 'ready';
    }

    public function canBePreviewed(): bool
    {
        return $this->is_preview_enabled && $this->implementation_status !== 'deprecated';
    }

    public function canBeRequested(): bool
    {
        return $this->isReady()
            && $this->is_visible_in_catalogue
            && $this->is_available_for_request
            && !$this->isIntentionallyFree();
    }
}
