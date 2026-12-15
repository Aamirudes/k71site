<x-layouts.public
    :title="($vendor?->shop_name ?? 'Theme Preview') . ' · K71 Studio'"
    :fullWidth="true"
    :hideMainHeader="true"
    :hideFooter="true"
>
    @include($themeView, [
        'vendor' => $vendor,
        'config' => $config,
        'products' => $products ?? collect(),
        'forceDemo' => $forceDemo ?? true,
    ])

    @include('storefront.sections.cart_popup')
</x-layouts.public>
