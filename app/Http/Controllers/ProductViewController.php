<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Catalog\RecommendationService;
use App\Services\Monetization\VisibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductViewController extends Controller
{
    public function show($slug)
    {
        $product = Product::with(['vendor.settings', 'vendor.storefrontConfig', 'images', 'variants', 'category', 'reviews.user', 'modifiers', 'gigPackages'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        return $this->renderProductResponse(request(), $product);
    }

    public function renderProductResponse(Request $request, Product $product)
    {

        $visibility = app(VisibilityService::class);
        $isOwnerOrAdmin = auth()->check() && (auth()->user()->vendor?->id === $product->vendor_id || auth()->user()->hasRole('admin'));
        if (!$isOwnerOrAdmin && !$visibility->isProductPubliclyVisible($product)) {
            abort(404);
        }

        // Strict vertical isolation: Redirect services, gigs, used, and food listings to their dedicated experiences
        if ($product->vertical === 'services' || in_array($product->listing_type, ['gig', 'service', 'booking'])) {
            return redirect()->route('services.show', $product->slug);
        }

        if ($product->vertical === 'used' || $product->listing_type === 'classified') {
            return redirect()->route('used.show', $product->slug);
        }

        if ($product->vertical === 'food' && $product->vendor) {
            return redirect()->route('food.restaurant', $product->vendor->slug);
        }

        // High-CTR SEO Data (Google SERP optimized)
        $priceRupees = number_format($product->base_price / 100, 0);
        $vendorShopName = $product->vendor?->shop_name ?? config('marketplace.name', 'K71');
        $brandName = $product->brand ?: $vendorShopName;
        $appName = config('marketplace.name', 'K71');
        $defaultSeoTitle = "Buy {$product->title} Online at ₹{$priceRupees} | {$brandName} - {$appName}";
        $seoTitle = $product->seo_title ?: $defaultSeoTitle;

        $defaultSeoDesc = "Shop authentic {$product->title} by {$brandName} on {$appName} at ₹{$priceRupees}. Verified quality, 100% genuine seller, pan-India express doorstep delivery.";
        $seoDescription = $product->seo_description ?: ($product->short_description ?: $defaultSeoDesc);
        $ogImage = $product->og_image ?? ($product->images->first()->path ?? null);

        // Canonical URL
        $canonicalUrl = route('product.show', $product->slug);

        // Images for Schema
        $imageUrls = $product->images->map(fn($img) => str_starts_with($img->path, 'http') ? $img->path : asset('storage/' . $img->path))->values()->all();
        if (empty($imageUrls)) {
            $imageUrls = [asset('images/product-placeholder.svg')];
        }

        // Inventory & Logistics
        $vendorSettings = $product->vendor?->settings;
        $processingDays = $vendorSettings ? (int) ($vendorSettings->processing_days ?: 2) : 2;
        $returnDays = $product->return_window_days !== null ? (int) $product->return_window_days : ($vendorSettings ? (int) ($vendorSettings->return_window_days ?: 7) : 7);
        $isReturnable = $product->is_returnable ?? ($returnDays > 0);
        $totalStock = $product->variants->isNotEmpty() ? $product->variants->sum('stock') : $product->total_stock;
        $inStock = $totalStock > 0;
        $price = number_format($product->base_price / 100, 2, '.', '');

        // 1. Schema.org Product & Offer Graph for Google Rich Snippets
        $productSchema = [
            '@type' => 'Product',
            'name' => $product->title,
            'image' => $imageUrls,
            'description' => $seoDescription,
            'sku' => $product->sku ?: 'SKU-' . $product->id,
            'brand' => [
                '@type' => 'Brand',
                'name' => $brandName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonicalUrl,
                'priceCurrency' => 'INR',
                'price' => $price,
                'priceValidUntil' => now()->addYear()->format('Y-m-d'),
                'itemCondition' => 'https://schema.org/NewCondition',
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => $vendorShopName,
                    'url' => $product->vendor?->storefront_url ?? url('/'),
                ],
                'shippingDetails' => [
                    '@type' => 'OfferShippingDetails',
                    'shippingRate' => [
                        '@type' => 'MonetaryAmount',
                        'value' => '0',
                        'currency' => 'INR',
                    ],
                    'shippingDestination' => [
                        '@type' => 'DefinedRegion',
                        'addressCountry' => 'IN',
                    ],
                    'deliveryTime' => [
                        '@type' => 'ShippingDeliveryTime',
                        'transitTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 2,
                            'maxValue' => max(4, $processingDays + 3),
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'applicableCountry' => 'IN',
                    'returnPolicyCategory' => $isReturnable 
                        ? 'https://schema.org/MerchantReturnFiniteReturnWindow' 
                        : 'https://schema.org/MerchantReturnNotPermitted',
                    'merchantReturnDays' => $isReturnable ? $returnDays : 0,
                    'returnMethod' => 'https://schema.org/ReturnByMail',
                    'returnFees' => 'https://schema.org/FreeReturn',
                ],
            ],
        ];

        // 2. Schema.org BreadcrumbList for SERP navigation trail
        $breadcrumbSchema = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $product->category ? $product->category->name : 'Catalog',
                    'item' => $product->category ? route('category.show', $product->category->slug) : route('catalog.index'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $product->title,
                    'item' => $canonicalUrl,
                ],
            ],
        ];

        $schemaJson = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $productSchema,
                $breadcrumbSchema,
            ],
        ];

        // More products from same vendor (strictly exclude used/classifieds + respect visibility)
        $vendorProductsQuery = Product::with(['vendor', 'images'])
            ->where('vendor_id', $product->vendor_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->excludeUsed();
        $visibility->scopeVisibleProducts($vendorProductsQuery);
        $vendorProducts = $vendorProductsQuery->take(4)->get();

        // Track privacy-safe recently viewed history & genuine recommendations
        $recommendations = app(RecommendationService::class);
        $recommendations->trackRecentlyViewed($product);
        $relatedProducts = $recommendations->getRelatedProducts($product, 4);
        $boughtTogetherProducts = $recommendations->getFrequentlyBoughtTogether($product, 4);
        $recentlyViewedProducts = $recommendations->getRecentlyViewed((int) $product->id, 4);

        $vendor = $product->vendor;
        if ($vendor && !$vendor->relationLoaded('storefrontConfig')) {
            $vendor->load('storefrontConfig');
        }

        // Dispatch per-theme dedicated Product Detail Page for Marketplace themes (including owner preview sessions)
        if ($vendor) {
            $registry = app(\App\Services\Storefront\ThemeMarketplaceRegistry::class);
            $marketplaceService = app(\App\Services\Storefront\ThemeMarketplaceService::class);
            $activeThemeId = $marketplaceService->resolvePublicThemeId($vendor);
            $config = $vendor->getStorefrontConfig(false);

            $canPreview = auth()->check() && (auth()->user()->vendor?->id === $vendor->id || auth()->user()->hasRole('admin'));
            $requestedPreview = strtolower(trim((string) ($request->input('preview_theme') ?: session('k71_preview_theme_' . $vendor->id, ''))));
            if ($canPreview && $requestedPreview !== '' && $registry->isNewTheme($requestedPreview)) {
                $activeThemeId = $requestedPreview;
                $draft = \App\Models\VendorThemeDraft::where('vendor_id', $vendor->id)->where('theme_id', $activeThemeId)->first();
                $config = $registry->resolveEffectiveConfig($activeThemeId, $draft?->config_data, $vendor);
            }

            if ($registry->isNewTheme($activeThemeId) && view()->exists("storefront.themes.{$activeThemeId}.product")) {
                return view('storefront.themes.product_shell', [
                    'themeId' => $activeThemeId,
                    'themeProductView' => "storefront.themes.{$activeThemeId}.product",
                    'vendor' => $vendor,
                    'config' => $config,
                    'product' => $product,
                    'seoTitle' => $seoTitle,
                    'seoDescription' => $seoDescription,
                    'ogImage' => $ogImage,
                    'canonicalUrl' => $canonicalUrl,
                    'schemaJson' => $schemaJson,
                    'vendorProducts' => $vendorProducts,
                    'relatedProducts' => $relatedProducts,
                    'recentlyViewedProducts' => $recentlyViewedProducts,
                ]);
            }
        }

        return view('catalog.show', compact(
            'product', 
            'seoTitle', 
            'seoDescription', 
            'ogImage', 
            'canonicalUrl',
            'schemaJson',
            'vendorProducts',
            'relatedProducts',
            'boughtTogetherProducts',
            'recentlyViewedProducts'
        ));
    }
}
