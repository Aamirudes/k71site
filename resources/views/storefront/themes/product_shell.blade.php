<x-layouts.public
    :title="$seoTitle ?? ($product->title . ' · ' . ($vendor?->shop_name ?? 'Store'))"
    :canonicalUrl="$canonicalUrl ?? url()->current()"
    :metaDescription="$seoDescription ?? ''"
    :ogImage="$ogImage ?? null"
    :schemaJson="$schemaJson ?? null"
    :fullWidth="true"
    :hideMainHeader="true"
    :hideFooter="true"
>
    @include($themeProductView, [
        'vendor' => $vendor,
        'config' => $config,
        'product' => $product,
        'vendorProducts' => $vendorProducts ?? collect(),
        'relatedProducts' => $relatedProducts ?? collect(),
        'recentlyViewedProducts' => $recentlyViewedProducts ?? collect(),
    ])

    @include('storefront.sections.cart_popup')
</x-layouts.public>
