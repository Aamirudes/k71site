<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'slug',
        'shop_name',
        'vendor_type',
        'description',
        'logo',
        'banner',
        'contact_email',
        'contact_phone',
        'city',
        'state',
        'pincode',
        'address',
        'phone',
        'email',
        'pickup_address',
        'return_address',
        'gstin',
        'social_links',
        'store_policies',
        'seo_title',
        'seo_description',
        'og_image',
        'colour_palette',
        'layout_preset',
        'can_use_kinetic_scroll',
        'product_preset',
        'status',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'vacation_mode',
        'vacation_message',
        'slug_reserved_at',
        'slug_released_at',
        'tagline',
        'skills_json',
        'languages_json',
        'hourly_rate',
        'response_time',
        'rating',
        'completed_projects',
        'portfolio_items',
        'is_verified_pro',
        'provider_mode',
        'headline',
        'website_status',
        'website_published_at',
        'onboarding_step',
        'work_mode',
        'availability_status',
        'response_time_minutes',
        'years_experience',
        'public_contact_preferences',
        'external_links',
        'website_cache_version',
        'verification_status',
        'verification_notes',
        'verified_at',
        'verified_by',
        'whatsapp_number',
        'contact_person',
        'operating_sectors',
        'last_admin_action',
        'last_admin_action_at',
        'last_admin_action_by',
        'shipping_wallet_balance_paise',
    ];

    protected $casts = [
        'skills_json' => 'array',
        'languages_json' => 'array',
        'portfolio_items' => 'array',
        'is_verified_pro' => 'boolean',
        'hourly_rate' => 'integer',
        'rating' => 'float',
        'completed_projects' => 'integer',
        'pickup_address' => 'json',
        'return_address' => 'json',
        'social_links' => 'json',
        'approved_at' => 'datetime',
        'slug_reserved_at' => 'datetime',
        'slug_released_at' => 'datetime',
        'vacation_mode' => 'boolean',
        'can_use_kinetic_scroll' => 'boolean',
        'website_published_at' => 'datetime',
        'onboarding_step' => 'integer',
        'response_time_minutes' => 'integer',
        'years_experience' => 'integer',
        'public_contact_preferences' => 'array',
        'external_links' => 'array',
        'website_cache_version' => 'integer',
        'operating_sectors' => 'array',
        'verified_at' => 'datetime',
        'last_admin_action_at' => 'datetime',
        'shipping_wallet_balance_paise' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(VendorSetting::class);
    }

    public function storefrontConfig(): HasOne
    {
        return $this->hasOne(VendorStorefrontConfig::class);
    }

    public function storefrontRevisions(): HasMany
    {
        return $this->hasMany(VendorStorefrontRevision::class)->latest();
    }

    public function shippingWalletTopups(): HasMany
    {
        return $this->hasMany(VendorShippingWalletTopup::class)->latest();
    }

    public function shippingWalletTransactions(): HasMany
    {
        return $this->hasMany(VendorShippingWalletTransaction::class)->latest();
    }

    public function hasKineticScrollAccess(): bool
    {
        if ((bool) ($this->can_use_kinetic_scroll ?? false)) {
            return true;
        }
        return app(\App\Services\Monetization\EntitlementService::class)
            ->hasFeature($this, $this->getCanonicalSectorKey(), 'allow_kinetic_scroll', false);
    }

    public function getStorefrontConfig(bool $preview = false): array
    {
        $presetService = app(\App\Services\Storefront\StorefrontPresetService::class);
        $configRecord = $this->storefrontConfig;
        if ($configRecord) {
            $effective = $configRecord->getEffectiveConfig($preview);
            if (!empty($effective)) {
                $rawPreset = (string) ($effective['preset'] ?? 'velora');
                if ($presetService->normalizePresetKey($rawPreset) === 'kinetic' && !$this->hasKineticScrollAccess()) {
                    $effective['preset'] = 'velora';
                }
                if (!$this->hasKineticScrollAccess()) {
                    if (isset($effective['scroll_sequence']) && is_array($effective['scroll_sequence'])) {
                        $effective['scroll_sequence']['enabled'] = false;
                    }
                    if (!empty($effective['sections']) && is_array($effective['sections'])) {
                        $effective['sections'] = array_values(array_filter(
                            $effective['sections'],
                            fn ($sec) => ($sec['type'] ?? '') !== 'scroll_sequence'
                        ));
                    }
                }
                return $effective;
            }
        }

        return $presetService->getDefaultConfig(
            $presetService->normalizePresetKeyForVendor((string) ($configRecord?->preset_key ?? $this->layout_preset ?? 'atelier'), $this),
            $this
        );
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function shorts(): HasMany
    {
        return $this->hasMany(Short::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Product::class)->where('vertical', 'services')->where('status', 'active');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function isServiceProvider(): bool
    {
        return $this->products()->where('vertical', 'services')->exists();
    }

    public function shortBoosts(): HasMany
    {
        return $this->hasMany(ShortBoost::class);
    }

    public function shortFollowers(): HasMany
    {
        return $this->hasMany(ShortFollow::class, 'vendor_id');
    }

    /**
     * Check vendor vertical type.
     */
    public function isClothing(): bool
    {
        return empty($this->vendor_type) || in_array($this->vendor_type, ['clothing', 'footwear']);
    }

    public function isFood(): bool
    {
        return $this->vendor_type === 'food' || in_array('food', (array) ($this->operating_sectors ?? []));
    }

    public function getIsOpenAttribute(): bool
    {
        if ($this->vacation_mode) {
            return false;
        }
        $settings = $this->settings;
        if ($settings && isset($settings->is_accepting_food_orders) && !$settings->is_accepting_food_orders) {
            return false;
        }

        $weekly = $settings?->weekly_hours_json;
        if (is_array($weekly) && !empty($weekly)) {
            $dayKey = strtolower(now()->format('D')); // mon, tue, wed...
            if (isset($weekly[$dayKey])) {
                $dayCfg = $weekly[$dayKey];
                if (isset($dayCfg['closed']) && filter_var($dayCfg['closed'], FILTER_VALIDATE_BOOLEAN)) {
                    return false;
                }
                $opening = $dayCfg['open'] ?? ($settings?->opening_time ?? '10:00');
                $closing = $dayCfg['close'] ?? ($settings?->closing_time ?? '23:00');
                $nowTime = now()->format('H:i');
                if ($closing < $opening) {
                    return $nowTime >= $opening || $nowTime <= $closing;
                }
                return $nowTime >= $opening && $nowTime <= $closing;
            }
        }

        $opening = $settings?->opening_time ?? '10:00';
        $closing = $settings?->closing_time ?? '23:00';
        $now = now()->format('H:i');
        if ($closing < $opening) {
            return $now >= $opening || $now <= $closing;
        }
        return $now >= $opening && $now <= $closing;
    }

    public function isWithinOperatingHours(): bool
    {
        $settings = $this->settings;
        $weekly = $settings?->weekly_hours_json;
        if (is_array($weekly) && !empty($weekly)) {
            $dayKey = strtolower(now()->format('D'));
            if (isset($weekly[$dayKey])) {
                $dayCfg = $weekly[$dayKey];
                if (!empty($dayCfg['closed'])) {
                    return false;
                }
                $opening = $dayCfg['open'] ?? ($settings?->opening_time ?? '10:00');
                $closing = $dayCfg['close'] ?? ($settings?->closing_time ?? '23:00');
                $now = now()->format('H:i');
                return $closing < $opening ? ($now >= $opening || $now <= $closing) : ($now >= $opening && $now <= $closing);
            }
        }
        $opening = $settings?->opening_time ?? '10:00';
        $closing = $settings?->closing_time ?? '23:00';
        $now = now()->format('H:i');
        return $closing < $opening ? ($now >= $opening || $now <= $closing) : ($now >= $opening && $now <= $closing);
    }

    public function isApprovedOrActive(): bool
    {
        return in_array($this->status, ['approved', 'active'], true);
    }

    public function isFssaiVerified(): bool
    {
        $settings = $this->settings;
        return (bool) ($settings?->fssai_verified) && !empty($settings?->fssai_license_number);
    }

    public function getServiceCitiesListAttribute(): array
    {
        $raw = $this->settings?->service_cities_json;
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded)));
            }
        }
        return [];
    }

    public function getServicePincodesListAttribute(): array
    {
        $raw = $this->settings?->serviceable_pincodes;
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded)));
            }
            return array_values(array_filter(array_map('trim', explode(',', $raw))));
        }
        return [];
    }

    public function foodMenuCategories(): HasMany
    {
        return $this->hasMany(FoodMenuCategory::class)->orderBy('sort_order')->orderBy('id');
    }

    public function restaurantBranches(): HasMany
    {
        return $this->hasMany(RestaurantBranch::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function kitchenStations(): HasMany
    {
        return $this->hasMany(KitchenStation::class)->orderBy('sort_order')->orderBy('id');
    }

    public function restaurantAreas(): HasMany
    {
        return $this->hasMany(RestaurantArea::class)->orderBy('sort_order')->orderBy('id');
    }

    public function restaurantTables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class)->orderBy('label');
    }

    public function tableSessions(): HasMany
    {
        return $this->hasMany(TableSession::class)->latest('id');
    }

    public function restaurantStaff(): HasMany
    {
        return $this->hasMany(RestaurantStaff::class)->orderBy('id');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)->orderBy('name');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(RestaurantReservation::class)->orderBy('reserved_for');
    }

    public function restaurantBills(): HasMany
    {
        return $this->hasMany(RestaurantBill::class)->latest('id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class)->latest('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function getFoodRatingAttribute(): ?float
    {
        $val = $this->settings?->food_avg_rating ?? $this->rating;
        return $val && (float) $val > 0 ? round((float) $val, 1) : null;
    }

    public function getFoodReviewCountValueAttribute(): int
    {
        return (int) ($this->settings?->food_review_count ?? 0);
    }

    public function getCuisineListAttribute(): array
    {
        if (empty($this->settings?->cuisine_types)) {
            return ['Multi-Cuisine'];
        }
        $c = $this->settings->cuisine_types;
        if (is_array($c)) return $c;
        $decoded = json_decode((string) $c, true);
        return is_array($decoded) ? $decoded : [$c];
    }

    public function isServices(): bool
    {
        return in_array($this->vendor_type, ['service', 'services', 'local_services', 'digital_services'])
            || in_array('services', (array) ($this->operating_sectors ?? []));
    }

    public function isUsed(): bool
    {
        return $this->vendor_type === 'used' || in_array('used', (array) ($this->operating_sectors ?? []));
    }

    public function isB2B(): bool
    {
        return in_array($this->vendor_type, ['b2b', 'machinery']);
    }

    public function isElectronics(): bool
    {
        return $this->vendor_type === 'electronics';
    }

    public function isAutomotive(): bool
    {
        return $this->vendor_type === 'automotive';
    }

    public function isBeauty(): bool
    {
        return $this->vendor_type === 'beauty';
    }

    public function isHomeLiving(): bool
    {
        return $this->vendor_type === 'home_living';
    }

    public function isGroceries(): bool
    {
        return $this->vendor_type === 'groceries';
    }

    public function isToysSports(): bool
    {
        return $this->vendor_type === 'toys_sports';
    }

    public function isDigitalGigs(): bool
    {
        return $this->vendor_type === 'digital_services';
    }

    public function isRealEstate(): bool
    {
        return $this->vendor_type === 'real_estate';
    }

    public function isGiftStore(): bool
    {
        return in_array($this->vendor_type, ['gift_store', 'gifts', 'custom_gifts'], true);
    }

    public function getSectorConfig(): array
    {
        $type = $this->vendor_type;
        if (empty($type) || $type === 'clothing') {
            $nameLower = strtolower(($this->shop_name ?? '') . ' ' . ($this->business_name ?? '') . ' ' . ($this->description ?? ''));
            if (str_contains($nameLower, 'marble') || str_contains($nameLower, 'granite') || str_contains($nameLower, 'stone') || str_contains($nameLower, 'slab')) {
                $type = 'marble';
            } elseif (str_contains($nameLower, 'machin') || str_contains($nameLower, 'equipment') || str_contains($nameLower, 'cnc') || str_contains($nameLower, 'industrial')) {
                $type = 'machinery';
            } elseif (str_contains($nameLower, 'kirana') || str_contains($nameLower, 'grocery') || str_contains($nameLower, 'supermarket') || str_contains($nameLower, 'mart') || str_contains($nameLower, 'provision')) {
                $type = 'kirana';
            } elseif (str_contains($nameLower, 'shoe') || str_contains($nameLower, 'footwear') || str_contains($nameLower, 'sneaker')) {
                $type = 'footwear';
            } elseif (str_contains($nameLower, 'restaurant') || str_contains($nameLower, 'kitchen') || str_contains($nameLower, 'food') || str_contains($nameLower, 'cafe') || str_contains($nameLower, 'bhojanalaya') || str_contains($nameLower, 'dhaba') || str_contains($nameLower, 'baker')) {
                $type = 'food';
            } elseif (str_contains($nameLower, 'electron') || str_contains($nameLower, 'mobile') || str_contains($nameLower, 'computer') || str_contains($nameLower, 'laptop')) {
                $type = 'electronics';
            }
        }
        $type = $type ?: 'clothing';

        $sectors = [
            'electronics' => [
                'key' => 'electronics',
                'label' => 'Electronics & IT',
                'icon' => '📱',
                'color' => 'from-blue-600 to-cyan-600',
                'badge_css' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                'catalog_name' => 'Devices & Electronics Catalog',
                'item_singular' => 'Device / IT Product',
                'add_btn' => 'Add Tech Product',
                'specs_label' => 'Technical Specs (RAM, Storage, Processor, Warranty)',
                'title_placeholder' => 'e.g. Apple iPhone 15 Pro 256GB Natural Titanium',
                'brand_placeholder' => 'e.g. Apple, Samsung, Sony, HP, Asus, Lenovo',
                'brand_label' => 'Brand / Manufacturer',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '29999.00',
                'unit_label' => 'Package Weight (Grams)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '18',
                'desc_placeholder' => 'Detailed technical overview, features, inside the box, warranty terms...',
                'default_specs' => [
                    ['key' => 'RAM & Storage', 'value' => '8GB RAM + 128GB Storage'],
                    ['key' => 'Processor', 'value' => 'Octa-Core High-Speed Chipset'],
                    ['key' => 'Warranty', 'value' => '1 Year Brand Manufacturer Warranty'],
                    ['key' => 'Condition', 'value' => 'Brand New (Sealed Pack)'],
                ],
            ],
            'automotive' => [
                'key' => 'automotive',
                'label' => 'Automotive & Spares',
                'icon' => '🚗',
                'color' => 'from-red-600 to-amber-600',
                'badge_css' => 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20',
                'catalog_name' => 'Auto Parts & Spares Catalog',
                'item_singular' => 'Auto Part / Accessory',
                'add_btn' => 'Add Spare Part',
                'specs_label' => 'Vehicle Compatibility & Fitment Specs',
                'title_placeholder' => 'e.g. Synthetic Engine Oil 5W-40 (4 Litres)',
                'brand_placeholder' => 'e.g. Bosch, Castrol, Motul, Brembo, MRF, CEAT',
                'brand_label' => 'Manufacturer / Brand',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '2499.00',
                'unit_label' => 'Weight / Pack Volume (Grams/ml)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '18',
                'desc_placeholder' => 'Vehicle compatibility list, installation instructions, performance certification...',
                'default_specs' => [
                    ['key' => 'Vehicle Compatibility', 'value' => 'Universal / Multi-Brand Compatible'],
                    ['key' => 'Fitment Position', 'value' => 'Engine / Front Axle'],
                    ['key' => 'Warranty', 'value' => '1 Year / 20,000 KM Replacement Warranty'],
                ],
            ],
            'clothing' => [
                'key' => 'clothing',
                'label' => 'Fashion & Apparel',
                'icon' => '👗',
                'color' => 'from-rose-500 to-pink-600',
                'badge_css' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                'catalog_name' => 'Fashion & Apparel Catalog',
                'item_singular' => 'Garment / Footwear',
                'add_btn' => 'Add Fashion Product',
                'specs_label' => 'Fabric, Fit, Sizes & Care Instructions',
                'title_placeholder' => 'e.g. Handloom Pure Banarasi Katan Silk Saree with Blouse',
                'brand_placeholder' => 'e.g. Zara, FabIndia, Manyavar, Raymond, UrbanCraft',
                'brand_label' => 'Brand / Designer Label',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '1499.00',
                'unit_label' => 'Package Weight (Grams)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '5',
                'desc_placeholder' => 'Fabric weave details, style advice, blouse piece details, wash care instructions...',
                'default_specs' => [
                    ['key' => 'Fabric Material', 'value' => '100% Pure Combed Cotton / Silk Blend'],
                    ['key' => 'Fit / Cut', 'value' => 'Regular / Relaxed Fit'],
                    ['key' => 'Pattern & Work', 'value' => 'Woven Zari / Solid Handcrafted'],
                    ['key' => 'Wash Care', 'value' => 'Dry clean only or Machine wash cold gentle'],
                ],
            ],
            'beauty' => [
                'key' => 'beauty',
                'label' => 'Beauty & Personal Care',
                'icon' => '💄',
                'color' => 'from-pink-500 to-rose-600',
                'badge_css' => 'bg-pink-500/10 text-pink-600 dark:text-pink-400 border-pink-500/20',
                'catalog_name' => 'Beauty & Wellness Catalog',
                'item_singular' => 'Beauty Product',
                'add_btn' => 'Add Beauty Item',
                'specs_label' => 'Skin Type, Ingredients & Volume',
                'title_placeholder' => 'e.g. 10% Niacinamide & Zinc Clarifying Face Serum 30ml',
                'brand_placeholder' => 'e.g. Minimalist, Plum, Mamaearth, Biotique, Forest Essentials',
                'brand_label' => 'Brand / Cosmetic House',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '599.00',
                'unit_label' => 'Net Volume / Weight (ml/g)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '18',
                'desc_placeholder' => 'Active ingredients, skin/hair suitability, dermatologically tested, how to apply...',
                'default_specs' => [
                    ['key' => 'Suitable Skin Type', 'value' => 'All Skin Types (Dermatologically Tested)'],
                    ['key' => 'Key Active Ingredients', 'value' => 'Pure Actives with Botanical Extracts'],
                    ['key' => 'Net Volume', 'value' => '30 ml / 50 g'],
                    ['key' => 'Shelf Life', 'value' => '24 Months from Manufacturing'],
                ],
            ],
            'home_living' => [
                'key' => 'home_living',
                'label' => 'Home & Living',
                'icon' => '🏠',
                'color' => 'from-amber-600 to-yellow-600',
                'badge_css' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                'catalog_name' => 'Furniture & Home Decor',
                'item_singular' => 'Furniture / Decor Item',
                'add_btn' => 'Add Home Product',
                'specs_label' => 'Wood / Material, Dimensions & Assembly',
                'title_placeholder' => 'e.g. Solid Sheesham Wood 6-Seater Dining Table Set',
                'brand_placeholder' => 'e.g. Urban Ladder, Pepperfry, Godrej Interio, Local Craft',
                'brand_label' => 'Brand / Wood Workshop',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '18500.00',
                'unit_label' => 'Item Weight (Kg)',
                'stock_label' => 'Available Units',
                'gst_default' => '18',
                'desc_placeholder' => 'Wood finish, dimensions, seating capacity, assembly instructions, warranty details...',
                'default_specs' => [
                    ['key' => 'Primary Material', 'value' => '100% Grade-A Seasoned Sheesham Wood'],
                    ['key' => 'Finish', 'value' => 'Natural Teak Walnut Matte Polish'],
                    ['key' => 'Assembly Required', 'value' => 'Free Expert Assembly Provided at Delivery'],
                    ['key' => 'Warranty', 'value' => '3 Years Termite & Structural Warranty'],
                ],
            ],
            'groceries' => [
                'key' => 'groceries',
                'label' => 'Groceries & FMCG',
                'icon' => '🛒',
                'color' => 'from-lime-600 to-emerald-600',
                'badge_css' => 'bg-lime-500/10 text-lime-600 dark:text-lime-400 border-lime-500/20',
                'catalog_name' => 'Staples & FMCG Inventory',
                'item_singular' => 'Grocery Item',
                'add_btn' => 'Add Grocery Item',
                'specs_label' => 'Net Weight, Shelf Life & Organic Cert',
                'title_placeholder' => 'e.g. Royal Aged Dum Basmati Rice (5kg Bag)',
                'brand_placeholder' => 'e.g. Fortune, India Gate, Aashirvaad, Tata Sampann, 24 Mantra',
                'brand_label' => 'Brand / Miller',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '650.00',
                'unit_label' => 'Net Quantity (Kg/Grams)',
                'stock_label' => 'Available Packets/Bags',
                'gst_default' => '5',
                'desc_placeholder' => 'Grain quality, harvest batch, FSSAI certified, storage instructions...',
                'default_specs' => [
                    ['key' => 'Net Weight', 'value' => '5 Kg Vacuum Sealed'],
                    ['key' => 'Food Preference', 'value' => '100% Vegetarian (FSSAI Approved)'],
                    ['key' => 'Shelf Life', 'value' => '12 Months from Packaging'],
                    ['key' => 'Country of Origin', 'value' => 'India'],
                ],
            ],
            'toys_sports' => [
                'key' => 'toys_sports',
                'label' => 'Toys, Books & Sports',
                'icon' => '🧸',
                'color' => 'from-cyan-600 to-teal-600',
                'badge_css' => 'bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 border-cyan-500/20',
                'catalog_name' => 'Toys, Sports & Books Catalog',
                'item_singular' => 'Book / Gear / Toy',
                'add_btn' => 'Add Item',
                'specs_label' => 'Age Group, Material & Weight',
                'title_placeholder' => 'e.g. Handcrafted English Willow Cricket Bat Grade 1+',
                'brand_placeholder' => 'e.g. SS, SG, Cosco, Lego, Nivia, Oxford',
                'brand_label' => 'Brand / Publisher',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '2499.00',
                'unit_label' => 'Weight (Grams)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '12',
                'desc_placeholder' => 'Specifications, age suitability, safety certifications, material quality...',
                'default_specs' => [
                    ['key' => 'Recommended Age Group', 'value' => '8 Years and Above / Professional'],
                    ['key' => 'Material Composition', 'value' => 'High-Grade Durable Non-Toxic Material'],
                    ['key' => 'Warranty', 'value' => '6 Months Manufacturer Guarantee'],
                ],
            ],
            'digital_services' => [
                'key' => 'digital_services',
                'label' => 'Digital Gigs & Freelance',
                'icon' => '💼',
                'color' => 'from-violet-600 to-indigo-600',
                'badge_css' => 'bg-violet-500/10 text-violet-600 dark:text-violet-400 border-violet-500/20',
                'catalog_name' => 'Digital Gigs & Deliverables',
                'item_singular' => 'Gig / Service Package',
                'add_btn' => 'Add Gig Package',
                'specs_label' => 'Turnaround Days, Deliverables & Revisions',
                'title_placeholder' => 'e.g. High-Converting Figma UI/UX Landing Page Design',
                'brand_placeholder' => 'e.g. PixelCraft Studio, Solo Creator Agency',
                'brand_label' => 'Agency / Freelancer Studio',
                'price_label' => 'Package Starting Rate (₹)',
                'price_placeholder' => '4999.00',
                'unit_label' => 'Turnaround Time (Days)',
                'stock_label' => 'Active Project Slots Available',
                'gst_default' => '18',
                'desc_placeholder' => 'Scope of work, milestone deliverables, source files included, revision terms...',
                'default_specs' => [
                    ['key' => 'Delivery Turnaround', 'value' => '3 - 5 Business Days'],
                    ['key' => 'Source Files Included', 'value' => 'Yes (Figma / Vector AI / Full GitHub Code)'],
                    ['key' => 'Revisions', 'value' => '3 Rounds of Revisions Included'],
                    ['key' => 'Commercial License', 'value' => '100% Full Ownership Transfer'],
                ],
            ],
            'real_estate' => [
                'key' => 'real_estate',
                'label' => 'Real Estate & Assets',
                'icon' => '🏡',
                'color' => 'from-emerald-700 to-teal-800',
                'badge_css' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                'catalog_name' => 'Property & Asset Listings',
                'item_singular' => 'Property / Apartment / Land',
                'add_btn' => 'Add Property Listing',
                'specs_label' => 'Carpet Area, BHK, Location & RERA Reg',
                'title_placeholder' => 'e.g. 3 BHK Luxury Gated High-Rise Apartment with Balcony',
                'brand_placeholder' => 'e.g. DLF, Godrej Properties, Prestige, Local Builder',
                'brand_label' => 'Builder / Developer / Project Name',
                'price_label' => 'Total Price / Expected Rent (₹)',
                'price_placeholder' => '8500000.00',
                'unit_label' => 'Carpet Area (Sq. Ft.)',
                'stock_label' => 'Available Units / Floors',
                'gst_default' => '5',
                'desc_placeholder' => 'Detailed property layout, society amenities, nearby metro/landmarks, RERA registration, possession timeline...',
                'default_specs' => [
                    ['key' => 'Carpet Area', 'value' => '1,650 Sq.Ft (Super Built-up 2,100 Sq.Ft)'],
                    ['key' => 'Configuration', 'value' => '3 BHK (3 Bedrooms + 3 Bathrooms + 2 Balconies)'],
                    ['key' => 'Furnishing Status', 'value' => 'Semi-Furnished with Modular Kitchen & Wardrobes'],
                    ['key' => 'Facing & Floor', 'value' => 'North-East Facing (Vastu Compliant) • 8th Floor of 14'],
                    ['key' => 'Possession Status', 'value' => 'Ready to Move In (OC & CC Received)'],
                    ['key' => 'RERA Registration No', 'value' => 'RAJ/RERA/P/2023/1089'],
                    ['key' => 'Reserved Parking', 'value' => '2 Covered Basement Car Parking Slots'],
                ],
            ],
            'machinery' => [
                'key' => 'machinery',
                'label' => 'Machinery & B2B RFQ',
                'icon' => '🛠️',
                'color' => 'from-purple-600 to-indigo-700',
                'badge_css' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
                'catalog_name' => 'Industrial Machinery & Materials',
                'item_singular' => 'Industrial Machine / Slabs',
                'add_btn' => 'Add Industrial Product',
                'specs_label' => 'Technical Capacity, Voltage & MOQ',
                'title_placeholder' => 'e.g. Automatic Marble & Granite Bridge Cutting Machine 15HP',
                'brand_placeholder' => 'e.g. K71 Heavy Machines, Kirloskar, Siemens, Makrana Tools',
                'brand_label' => 'Manufacturer / Foundry',
                'price_label' => 'Ex-Factory Price / MOQ Rate (₹)',
                'price_placeholder' => '485000.00',
                'unit_label' => 'Machine Weight (Kg / Tons)',
                'stock_label' => 'Available Units in Stock',
                'gst_default' => '18',
                'desc_placeholder' => 'Technical specifications, cutting speed, motor power, power consumption, installation support...',
                'default_specs' => [
                    ['key' => 'Motor Power', 'value' => '15 HP Main Spindle Motor (Pure Copper)'],
                    ['key' => 'Operating Voltage', 'value' => '415V Three Phase 50Hz (Industrial)'],
                    ['key' => 'Blade / Working Capacity', 'value' => '350mm - 600mm Blade (3200x2000mm Bed)'],
                    ['key' => 'Automation Grade', 'value' => 'Semi-Automatic with Microcomputer PLC Control'],
                    ['key' => 'Warranty Coverage', 'value' => '1 Year Comprehensive On-Site Warranty'],
                ],
            ],
            'food' => [
                'key' => 'food',
                'label' => 'Cloud Kitchen & Menu',
                'icon' => '🍽️',
                'color' => 'from-amber-500 to-orange-600',
                'badge_css' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400 border-orange-500/20',
                'catalog_name' => 'Digital Menu & Kitchen Dishes',
                'item_singular' => 'Dish / Meal',
                'add_btn' => 'Add Dish',
                'specs_label' => 'Portion Size, Dietary & Prep Time',
                'title_placeholder' => 'e.g. Royal Hyderabadi Dum Gosht Biryani (Handi)',
                'brand_placeholder' => 'e.g. Biryani Blues, Bawarchi Kitchen, The Oven Story',
                'brand_label' => 'Kitchen / Restaurant Brand',
                'price_label' => 'Dish Selling Price (₹)',
                'price_placeholder' => '380.00',
                'unit_label' => 'Portion Weight (Grams)',
                'stock_label' => 'Daily Kitchen Inventory Portions',
                'gst_default' => '5',
                'desc_placeholder' => 'Ingredients, culinary style, accompaniments included, allergen details...',
                'default_specs' => [
                    ['key' => 'Portion Size', 'value' => '1 - 2 Persons (650g Servings)'],
                    ['key' => 'Dietary Classification', 'value' => 'Pure Vegetarian / Halal Certified'],
                    ['key' => 'Spice Level', 'value' => 'Authentic Desi Medium Spicy'],
                    ['key' => 'Preparation Time', 'value' => '15 - 20 Minutes Freshly Cooked'],
                ],
            ],
            'services' => [
                'key' => 'services',
                'label' => 'Doorstep & Pro Services',
                'icon' => '🔧',
                'color' => 'from-blue-500 to-indigo-600',
                'badge_css' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                'catalog_name' => 'Service Packages & Bookings',
                'item_singular' => 'Service Package',
                'add_btn' => 'Add Service',
                'specs_label' => 'Service Duration, Tools & Radius',
                'title_placeholder' => 'e.g. Complete Deep Home Cleaning & Sanitization (2/3 BHK)',
                'brand_placeholder' => 'e.g. Urban Pro Care, CleanMaster Experts',
                'brand_label' => 'Service Brand / Provider',
                'price_label' => 'Service Fee / Visit Charge (₹)',
                'price_placeholder' => '1499.00',
                'unit_label' => 'Estimated Duration (Hours)',
                'stock_label' => 'Daily Booking Slots Capacity',
                'gst_default' => '18',
                'desc_placeholder' => 'What is included in the package, tools deployed, client requirements, service guarantee...',
                'default_specs' => [
                    ['key' => 'Service Duration', 'value' => '3 - 4 Hours (2 Verified Technicians)'],
                    ['key' => 'Delivery Mode', 'value' => 'Doorstep / Client Location with All Tools'],
                    ['key' => 'Equipment Used', 'value' => 'Industrial Single Disc Machine & Eco-Friendly Chemicals'],
                    ['key' => 'Service Guarantee', 'value' => '15 Days Free Revisit & Re-Work Guarantee'],
                ],
            ],
            'used' => [
                'key' => 'used',
                'label' => 'Pre-Owned & Refurbished',
                'icon' => '♻️',
                'color' => 'from-emerald-500 to-teal-600',
                'badge_css' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                'catalog_name' => 'Pre-Owned Inventory & Bids',
                'item_singular' => 'Pre-Owned Item',
                'add_btn' => 'Add Pre-Owned Item',
                'specs_label' => 'Item Condition, Warranty & Age',
                'title_placeholder' => 'e.g. iPhone 14 Pro Max 256GB Space Black (Mint 9/10)',
                'brand_placeholder' => 'e.g. Apple, OnePlus, Samsung, Sony, Dell',
                'brand_label' => 'Original Brand',
                'price_label' => 'Asking Price (₹)',
                'price_placeholder' => '72000.00',
                'unit_label' => 'Item Weight (Grams)',
                'stock_label' => 'Available Quantity',
                'gst_default' => '0',
                'desc_placeholder' => 'Condition description, usage duration, cosmetic defects if any, included accessories...',
                'default_specs' => [
                    ['key' => 'Cosmetic Condition', 'value' => 'Mint 9.5/10 (Spotless Screen & Body)'],
                    ['key' => 'Usage / Purchase Year', 'value' => '14 Months Used (Single Owner)'],
                    ['key' => 'Invoice & Box', 'value' => 'Original Bill & Box Included with Charging Cable'],
                    ['key' => 'Testing Status', 'value' => '100% Tested & Fully Functional (Clean IMEI)'],
                ],
            ],
            'footwear' => [
                'key' => 'footwear',
                'label' => 'Footwear & Shoes',
                'icon' => '👟',
                'color' => 'from-slate-700 to-zinc-900',
                'badge_css' => 'bg-slate-500/10 text-slate-800 dark:text-slate-200 border-slate-500/20',
                'catalog_name' => 'Footwear & Shoe Catalog',
                'item_singular' => 'Footwear Pair',
                'add_btn' => 'Add Shoes / Footwear',
                'specs_label' => 'Sole Material, Upper Material, Closure & Sizing',
                'title_placeholder' => 'e.g. Men Lightweight Breathable Running Shoes',
                'brand_placeholder' => 'e.g. Nike, Adidas, Puma, Sparx, Bata, Red Tape',
                'brand_label' => 'Brand / Manufacturer',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '1999.00',
                'unit_label' => 'Package Weight (Grams)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '12',
                'desc_placeholder' => 'Insole cushioning, grip type, upper fabric, water resistance, shoe care instructions...',
                'default_specs' => [
                    ['key' => 'Upper Material', 'value' => 'Breathable Mesh / Genuine Leather'],
                    ['key' => 'Sole Material', 'value' => 'Anti-Skid Air Cushioned EVA / Rubber'],
                    ['key' => 'Closure', 'value' => 'Lace-Up / Slip-On'],
                    ['key' => 'Toe Shape', 'value' => 'Round Toe Ergonomic Fit'],
                ],
            ],
            'marble' => [
                'key' => 'marble',
                'label' => 'Marble & Natural Stone RFQ',
                'icon' => '🏛️',
                'color' => 'from-stone-600 to-neutral-800',
                'badge_css' => 'bg-stone-500/10 text-stone-800 dark:text-stone-200 border-stone-500/20',
                'catalog_name' => 'Marble Slabs, Tiles & Stone Blocks',
                'item_singular' => 'Marble Slab / Block',
                'add_btn' => 'Add Marble Listing',
                'specs_label' => 'Thickness, Finish, Grade, Origin & Slab Dimensions',
                'title_placeholder' => 'e.g. Pure White Makrana Dungri Marble Slabs (18mm)',
                'brand_placeholder' => 'e.g. Makrana Quarries, Kishangarh Marbles, K71 Stone',
                'brand_label' => 'Quarry / Quarry Brand',
                'price_label' => 'Rate per Sq. Ft. / Ton (₹)',
                'price_placeholder' => '185.00',
                'unit_label' => 'Slab Thickness (mm)',
                'stock_label' => 'Available Stock (Sq. Ft.)',
                'gst_default' => '18',
                'desc_placeholder' => 'Slab dimensions, polish quality, figure patterns, quarry lot size, transport terms...',
                'orders_name' => 'Client Quotations & Enquiries',
                'default_specs' => [
                    ['key' => 'Thickness', 'value' => '16mm - 18mm Diamond Cut'],
                    ['key' => 'Surface Finish', 'value' => 'Mirror Polish / Honed / Leather Finish'],
                    ['key' => 'Color & Pattern', 'value' => 'Milky White with Natural Grey/Blue Veins'],
                    ['key' => 'Quarry Origin', 'value' => 'Makrana, Nagaur, Rajasthan'],
                    ['key' => 'MOQ (Minimum Order)', 'value' => '500 Sq. Ft. Commercial Dispatch'],
                ],
            ],
            'kirana' => [
                'key' => 'groceries',
                'label' => 'Kirana & Daily Grocery (D-Mart Style)',
                'icon' => '🛒',
                'color' => 'from-emerald-600 to-green-700',
                'badge_css' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/20',
                'catalog_name' => 'Kirana & FMCG Inventory',
                'item_singular' => 'Kirana / Grocery Item',
                'add_btn' => 'Add Grocery Item',
                'specs_label' => 'Quantity, Pack Units, FSSAI & Shelf Life',
                'title_placeholder' => 'e.g. Premium Sharbati Whole Wheat Atta 5kg Bag',
                'brand_placeholder' => 'e.g. Aashirvaad, Fortune, Tata, D-Mart Select, Amul',
                'brand_label' => 'Brand / Miller',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '240.00',
                'unit_label' => 'Pack Size (100g, 500g, 1kg, 5kg, pkt)',
                'stock_label' => 'Available Packets/Bags',
                'gst_default' => '5',
                'desc_placeholder' => 'Grain purity, packaging type, storage advice, FSSAI certified...',
                'orders_name' => 'Customer Grocery Orders & Pickups',
                'default_specs' => [
                    ['key' => 'Pack Sizes Available', 'value' => '100g, 250g, 500g, 1kg, 5kg'],
                    ['key' => 'Food Grade', 'value' => '100% Vegetarian (FSSAI Lic. Approved)'],
                    ['key' => 'Shelf Life', 'value' => '9 Months from Packing Date'],
                    ['key' => 'Storage', 'value' => 'Store in a cool, dry and hygienic container'],
                ],
            ],
            'feasto' => [
                'key' => 'feasto',
                'label' => 'Feasto Hyperlocal Quick-Commerce (Blinkit Speed)',
                'icon' => '⚡',
                'color' => 'from-emerald-600 to-green-700',
                'badge_css' => 'bg-emerald-500/10 text-[#0C831F] dark:text-emerald-400 border-emerald-500/20',
                'catalog_name' => '10-Minute Dark Store & Grocery SKUs',
                'item_singular' => 'Quick Commerce SKU',
                'add_btn' => 'Add Quick SKU',
                'specs_label' => 'Net Weight, Shelf Life, Packaging & Instant Stock',
                'title_placeholder' => 'e.g. Amul Taaza Homogenised Toned Milk 1L Tetrapack',
                'brand_placeholder' => 'e.g. Amul, Britannia, Haldiram, Nestle, Coca-Cola, Tata',
                'brand_label' => 'Brand / Manufacturer',
                'price_label' => 'Selling Price (₹)',
                'price_placeholder' => '74.00',
                'unit_label' => 'Pack Size / Volume (100g, 500g, 1L)',
                'stock_label' => 'Instant Shelf Stock (Units)',
                'gst_default' => '5',
                'desc_placeholder' => 'Instant grocery item, ingredients, storage temperature, expiry info...',
                'orders_name' => '10-Min Flash Orders & Fleet Dispatch Stream',
                'default_specs' => [
                    ['key' => 'Dispatch Speed', 'value' => '⚡ 10 Minutes Flash Dispatch'],
                    ['key' => 'Pack Quantity', 'value' => '1 Pack / Bottle / Box'],
                    ['key' => 'Food Grade', 'value' => '100% Vegetarian (FSSAI Lic. Approved)'],
                    ['key' => 'Storage Condition', 'value' => 'Store in cool and dry place'],
                ],
            ],
            'gift_store' => [
                'key' => 'gift_store',
                'label' => 'Custom Gifts & Personalization',
                'icon' => '🎁',
                'color' => 'from-purple-600 to-pink-600',
                'badge_css' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
                'catalog_name' => 'Custom Gifts & Keepsakes Catalog',
                'item_singular' => 'Personalized Gift',
                'add_btn' => 'Add Gift Product',
                'specs_label' => 'Gift Crafting & Personalization Details',
                'title_placeholder' => 'e.g. Personalized Engraved Wooden Keepsake Box',
                'brand_placeholder' => 'e.g. Artisan Studio, MemoryLane, Handcrafted',
                'brand_label' => 'Artisan / Studio Name',
                'price_label' => 'Base Price (₹)',
                'price_placeholder' => '899.00',
                'unit_label' => 'Product Weight (Grams)',
                'stock_label' => 'Available Stock Units',
                'gst_default' => '12',
                'desc_placeholder' => 'Describe your handcrafted gift, personalizable areas, material quality, packaging...',
                'orders_name' => 'Personalized Gift Orders & Production Queue',
                'default_specs' => [
                    ['key' => 'Personalization Method', 'value' => 'Laser Engraving / Precision Print'],
                    ['key' => 'Material Quality', 'value' => 'Premium Solid Beechwood / Ceramic'],
                    ['key' => 'Production Time', 'value' => '1–2 Business Days'],
                    ['key' => 'Gift Packaging', 'value' => 'Luxury Satin Ribbon Gift Box Included'],
                ],
            ],
        ];

        // Aliases
        if ($type === 'grocery' || $type === 'kirana') {
            $type = 'kirana';
        } elseif ($type === 'service') {
            $type = 'services';
        } elseif ($type === 'gifts' || $type === 'custom_gifts') {
            $type = 'gift_store';
        }

        $config = $sectors[$type] ?? $sectors['clothing'];
        $config['badge'] = $config['label'] ?? 'Merchant Store';
        $config['name'] = $config['name'] ?? ($config['label'] ?? 'Marketplace Store');
        $config['orders_name'] = match($config['key'] ?? '') {
            'food' => 'Kitchen Orders & Live Delivery Stream',
            'feasto' => '10-Min Flash Orders & Fleet Dispatch Stream',
            'groceries' => 'Customer Grocery Orders & Pickups',
            'gift_store' => 'Personalized Gift Orders & Production Queue',
            'services' => 'Service Appointments & Bookings',
            'real_estate' => 'Client Inquiries & Property Visits',
            'marble', 'machinery' => 'Quotation Requests & B2B Leads',
            'digital_services' => 'Project Briefs & Milestones',
            default => 'Customer Orders & Shipments',
        };

        return $config;
    }

    public function getVerticalKey(): string
    {
        $vType = $this->vendor_type;
        if (empty($vType)) {
            $nameLower = strtolower(($this->shop_name ?? '') . ' ' . ($this->business_name ?? ''));
            if (str_contains($nameLower, 'marble') || str_contains($nameLower, 'granite') || str_contains($nameLower, 'stone') || str_contains($nameLower, 'machin')) {
                return 'enquiry';
            }
        }
        if ($vType) {
            return match($vType) {
                'food' => 'food',
                'feasto' => 'feasto',
                'kirana', 'groceries', 'grocery' => 'marketplace',
                'service', 'services', 'local_services', 'digital_services' => 'services',
                'used' => 'used',
                'machinery', 'b2b', 'real_estate', 'marble' => 'enquiry',
                default => 'marketplace',
            };
        }
        if ($this->isRestaurant()) {
            return 'food';
        }
        return 'marketplace';
    }

    /**
     * Check if vendor is a physical marketplace seller eligible for automated courier parcel shipping.
     */
    public function isMarketplacePhysical(): bool
    {
        $nonPhysical = ['food', 'service', 'services', 'local_services', 'digital_services', 'used', 'machinery', 'b2b', 'real_estate', 'marble'];
        return !in_array($this->vendor_type, $nonPhysical) && $this->getVerticalKey() === 'marketplace';
    }

    /**
     * Check if vendor operates as a food restaurant or cloud kitchen.
     */
    public function isRestaurant(): bool
    {
        // Grocery and physical stores are strictly NOT restaurants
        if (in_array($this->vendor_type, ['kirana', 'groceries', 'grocery', 'clothing', 'footwear', 'electronics', 'marble', 'machinery', 'gift_store', 'gifts'])) {
            return false;
        }
        return $this->vendor_type === 'food' 
            || (bool) ($this->settings?->is_restaurant || $this->products()->where('vertical', 'food')->exists());
    }

    /**
     * Check if restaurant is certified Pure Vegetarian.
     */
    public function isPureVeg(): bool
    {
        return (bool) ($this->settings?->is_pure_veg ?? false);
    }

    /**
     * Active food menu items for this restaurant.
     */
    public function foodMenu(): HasMany
    {
        return $this->hasMany(Product::class)->where('vertical', 'food')->where('status', 'active');
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo)) {
            return null;
        }
        if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://')) {
            return $this->logo;
        }
        return asset('storage/' . ltrim($this->logo, '/'));
    }

    public function getBannerUrlAttribute(): ?string
    {
        if (empty($this->banner)) {
            return null;
        }
        if (str_starts_with($this->banner, 'http://') || str_starts_with($this->banner, 'https://')) {
            return $this->banner;
        }
        return asset('storage/' . ltrim($this->banner, '/'));
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->banner_url;
    }

    public function getCityAttribute($value): ?string
    {
        return $value ?: ($this->pickup_address['city'] ?? null);
    }

    public function getStorefrontUrlAttribute(): string
    {
        if (!config('marketplace.use_subdomains', true)) {
            return route('storefront.show', $this->slug);
        }

        $domain = config('marketplace.domain', 'marblemandi.org');
        $scheme = (app()->environment('production') || request()->secure()) ? 'https' : 'http';
        $requestHost = strtolower(request()->getHost());
        
        $isLocal = in_array($requestHost, ['localhost', '127.0.0.1', '::1']) || str_contains($requestHost, 'localhost') || filter_var($requestHost, FILTER_VALIDATE_IP);
        $port = request()->getPort();
        $portSuffix = ($port && !in_array($port, [80, 443])) ? ':' . $port : '';

        if ($isLocal && (str_contains($requestHost, 'localhost') || $requestHost === '127.0.0.1')) {
            return "{$scheme}://{$this->slug}.localhost{$portSuffix}";
        }

        return "{$scheme}://{$this->slug}.{$domain}{$portSuffix}";
    }

    public function storefrontUrl(array $params = [], string $fragment = ''): string
    {
        $base = rtrim($this->storefront_url, '/');
        $query = !empty($params) ? '?' . http_build_query($params) : '';
        $hash = $fragment !== '' ? '#' . ltrim($fragment, '#') : '';
        return $base . $query . $hash;
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function portfolioProjects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class)->orderByDesc('is_featured')->orderBy('sort_order')->latest();
    }

    public function publishedPortfolioProjects(): HasMany
    {
        return $this->portfolioProjects()->where('status', 'published');
    }

    public function subdomainHistories(): HasMany
    {
        return $this->hasMany(VendorSubdomainHistory::class)->latest();
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(ProjectProposal::class)->latest();
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(ProjectContract::class)->latest();
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class)->latest();
    }

    public function analyticsEvents(): HasMany
    {
        return $this->hasMany(StorefrontAnalyticsEvent::class);
    }

    public function isWebsitePublished(): bool
    {
        if (!in_array($this->status, ['approved', 'active'], true)) {
            return false;
        }
        if (($this->website_status ?? 'published') !== 'published') {
            return false;
        }
        $config = $this->relationLoaded('storefrontConfig') ? $this->storefrontConfig : $this->storefrontConfig()->first();
        if ($config && !$config->is_published) {
            return false;
        }
        return true;
    }

    public function bumpWebsiteCache(): void
    {
        $current = (int) ($this->website_cache_version ?? 1);
        \Illuminate\Support\Facades\Cache::forget("service_website_v1_{$this->id}_{$current}");
        $this->forceFill(['website_cache_version' => $current + 1])->saveQuietly();
        $this->unsetRelation('storefrontConfig');
    }

    public function recomputeServiceMetrics(): void
    {
        $ordersCompleted = $this->serviceOrders()->where('status', 'completed')->count();
        $contractsCompleted = $this->contracts()->where('status', 'completed')->count();
        $completedTotal = $ordersCompleted + $contractsCompleted;

        $productIds = $this->products()->withoutGlobalScopes()->where('vendor_id', $this->id)->pluck('id');
        $productReviewStats = \App\Models\Review::query()
            ->where('is_approved', true)
            ->where(function ($q) use ($productIds) {
                $q->where('vendor_id', $this->id);
                if ($productIds->isNotEmpty()) {
                    $q->orWhereIn('product_id', $productIds);
                }
            })
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(rating), 0) as total_rating')
            ->first();

        $contractReviewStats = $this->contracts()
            ->whereNotNull('buyer_rating')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(buyer_rating), 0) as total_rating')
            ->first();

        $totalReviews = (int) ($productReviewStats->cnt ?? 0) + (int) ($contractReviewStats->cnt ?? 0);
        $sumRating = (int) ($productReviewStats->total_rating ?? 0) + (int) ($contractReviewStats->total_rating ?? 0);

        $this->forceFill([
            'completed_projects' => $completedTotal,
            'rating' => $totalReviews > 0 ? round($sumRating / $totalReviews, 2) : 0.00,
        ])->saveQuietly();

        $this->bumpWebsiteCache();
    }

    public function getAverageRatingAttribute(): ?float
    {
        $rating = (float) ($this->rating ?? 0);
        return $rating > 0 ? round($rating, 1) : null;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class)->latest('id');
    }

    public function commissionRules(): HasMany
    {
        return $this->hasMany(CommissionRule::class)->latest('id');
    }

    public function orderCommissions(): HasMany
    {
        return $this->hasMany(OrderCommission::class)->latest('id');
    }

    public function subscriptionNotifications(): HasMany
    {
        return $this->hasMany(SubscriptionNotification::class)->latest('id');
    }

    public function renewalRequests(): HasMany
    {
        return $this->hasMany(SubscriptionRenewalRequest::class)->latest('id');
    }

    public function getCanonicalSectorKey(): string
    {
        return app(\App\Services\Monetization\SectorRegistryService::class)->resolveVendorPrimarySector($this);
    }

    public function isVerifiedMerchant(): bool
    {
        if (in_array($this->verification_status, ['rejected', 'suspended'], true)) {
            return false;
        }
        if ($this->verification_status === 'verified') {
            return true;
        }
        return in_array($this->status, ['approved', 'active'], true);
    }

    public function activeSubscriptionForSector(?string $sectorKey = null): ?VendorSubscription
    {
        return app(\App\Services\Monetization\EntitlementService::class)
            ->resolveEffectiveSubscription($this, $sectorKey ?? $this->getCanonicalSectorKey());
    }
}
