<x-layouts.vendor title="Edit Product">
    @php
        $vendorType = $vendorType ?? ($vendor?->vendor_type ?? 'clothing');
        $isGiftStore = ($vendor?->isGiftStore() || in_array($vendorType, ['gift_store', 'gifts']));
        $sec = $sectorConfig ?? ($vendor ? $vendor->getSectorConfig() : []);
        $resolvedVerticalType = old('vertical_type', $product->category?->vertical_type ?? match ($targetVertical) {
            'marketplace' => 'fashion_matrix',
            'food' => 'food_portion',
            'services' => 'service_booking',
            'used' => 'classified_asset',
            default => 'standard_retail',
        });

        $rawTags = old('tags', $product->tags);
        if (is_array($rawTags)) {
            $formattedTags = implode(', ', array_filter($rawTags, fn ($t) => is_string($t) || is_numeric($t)));
        } else {
            $decodedTags = is_string($rawTags) ? json_decode($rawTags, true) : null;
            $formattedTags = is_array($decodedTags)
                ? implode(', ', array_filter($decodedTags, fn ($t) => is_string($t) || is_numeric($t)))
                : (string) ($rawTags ?? '');
        }

        $existingList = collect($existingVariants ?? [])->values();
        $isSingleDefaultVariant = $existingList->count() === 1
            && (($existingList->first()['sku'] ?? null) === 'Default')
            && (($existingList->first()['attributes_hash']['type'] ?? null) === 'Standard')
            && empty($existingList->first()['color'])
            && empty($existingList->first()['size']);
        $matrixSourceVariants = $isSingleDefaultVariant ? collect([]) : $existingList;

        $initialFashionRows = is_array(old('variants'))
            ? collect(old('variants'))->values()->map(fn ($v) => [
                'color' => $v['color'] ?? 'Default',
                'color_hex' => $v['color_hex'] ?? '#000000',
                'size' => $v['size'] ?? 'Standard',
                'sku' => $v['sku'] ?? '',
                'price' => $v['price'] ?? '',
                'stock' => $v['stock'] ?? 10,
                'image_url' => $v['image_url'] ?? '',
            ])->all()
            : $matrixSourceVariants->map(fn ($v) => [
                'color' => $v['color'] ?? ($v['attributes_hash']['color'] ?? 'Default'),
                'color_hex' => $v['color_hex'] ?? ($v['attributes_hash']['color_hex'] ?? '#000000'),
                'size' => $v['size'] ?? ($v['attributes_hash']['size'] ?? 'Standard'),
                'sku' => $v['sku'] ?? '',
                'price' => $v['price'] ?? '',
                'stock' => $v['stock'] ?? 10,
                'image_url' => $v['image_url'] ?? '',
            ])->all();

        $initialFoodPortions = is_array(old('food_portions'))
            ? array_values(old('food_portions'))
            : ($matrixSourceVariants->count() > 0
                ? $matrixSourceVariants->map(fn ($v) => [
                    'name' => $v['size'] ?? $v['name'] ?? 'Portion',
                    'price' => $v['price'] ?? '',
                    'stock' => $v['stock'] ?? 50,
                ])->all()
                : [
                    ['name' => '1 Plate (Standard)', 'price' => '', 'stock' => 50],
                    ['name' => '2 Plates (Family Pack)', 'price' => '', 'stock' => 30],
                ]);

        $initialFoodModifiers = is_array(old('modifiers'))
            ? array_values(old('modifiers'))
            : array_values((array) ($existingModifiers ?? []));

        if (is_array(old('option_groups'))) {
            $initialFoodOptionGroups = collect(old('option_groups'))->values()->map(function ($g) {
                return [
                    'name' => $g['name'] ?? '',
                    'selection_type' => ($g['selection_type'] ?? 'multi') === 'single' ? 'single' : 'multi',
                    'is_required' => !empty($g['is_required']),
                    'min_selections' => (int) ($g['min_selections'] ?? (!empty($g['is_required']) ? 1 : 0)),
                    'max_selections' => ($g['max_selections'] ?? '') !== '' ? (int) $g['max_selections'] : null,
                    'options' => collect($g['options'] ?? [])->values()->map(fn ($o) => [
                        'modifier_name' => $o['modifier_name'] ?? '',
                        'price_delta' => (float) ($o['price_delta'] ?? 0),
                        'is_available' => array_key_exists('is_available', $o) ? (bool) $o['is_available'] : true,
                        'is_default' => !empty($o['is_default']),
                    ])->all(),
                ];
            })->all();
        } elseif (!empty($existingOptionGroups)) {
            $initialFoodOptionGroups = array_values($existingOptionGroups);
        } elseif (!empty($existingModifiers)) {
            $initialFoodOptionGroups = collect($existingModifiers)
                ->groupBy(fn ($m) => !empty($m['group_name']) ? $m['group_name'] : 'Add-ons')
                ->map(function ($items, $groupName) {
                    $anyReq = $items->contains(fn ($m) => !empty($m['is_required']));
                    return [
                        'name' => (string) $groupName,
                        'selection_type' => 'multi',
                        'is_required' => $anyReq,
                        'min_selections' => $anyReq ? 1 : 0,
                        'max_selections' => null,
                        'options' => $items->values()->map(fn ($m) => [
                            'modifier_name' => $m['modifier_name'] ?? '',
                            'price_delta' => (float) ($m['price_delta'] ?? 0),
                            'is_available' => array_key_exists('is_available', $m) ? (bool) $m['is_available'] : true,
                            'is_default' => !empty($m['is_default']),
                        ])->all(),
                    ];
                })->values()->all();
        } else {
            $initialFoodOptionGroups = [];
        }

        $initRemoveVideo = (bool) old('remove_video', false);
        $initVertical = old('vertical', $product->vertical ?: 'marketplace');
        $initListingType = old('listing_type', $product->listing_type ?: 'purchase');
        $initCustomFields = old('custom_fields', $product->custom_fields ?: (object)[]);
        $initEnableRfq = $resolvedVerticalType === 'b2b_machinery'
            ? (in_array($initListingType, ['enquiry', 'quote_only']) || (bool) old('enable_rfq'))
            : false;
        $initIsNegotiable = (bool) old('is_negotiable', $product->is_negotiable);
    @endphp
    <form id="editProductForm" action="{{ route('vendor.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="relative" x-data="variantEngine()" @submit.prevent="submitEditForm($event)" @edit-images-state.window="isImageProcessing = $event.detail.processing">
        @csrf
        @method('PUT')

        <!-- Sticky Save Bar -->
        <div class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-gray-200 px-4 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-3 mb-6 sm:mb-8 shadow-sm -mx-4 sm:-mx-6 lg:-mx-8">
            <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
                <a href="{{ route('vendor.products.index') }}" class="w-8 h-8 shrink-0 flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <h1 class="text-base sm:text-2xl font-bold text-gray-900 tracking-tight truncate">Edit Product: {{ $product->title }}</h1>
            </div>
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button" 
                        onclick="if(confirm('Are you sure you want to delete this product? This will remove it from your live store.')) { document.getElementById('deleteProductForm').submit(); }"
                        class="px-3 sm:px-4 py-2 sm:py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs sm:text-sm font-bold rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer"
                        title="Delete this product">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span class="hidden sm:inline">Delete</span>
                </button>
                <a href="{{ route('vendor.products.index') }}" class="text-xs sm:text-sm font-medium text-gray-600 hover:text-gray-900 px-2 sm:px-4 py-2">Discard</a>
                <button type="submit" :disabled="isSubmitting || isImageProcessing" class="px-4 sm:px-6 py-2 sm:py-2.5 bg-brand-text text-white text-xs sm:text-sm font-bold rounded-xl shadow hover:bg-black disabled:opacity-60 transition-colors flex items-center gap-1.5 sm:gap-2 active:scale-95 cursor-pointer">
                    <svg x-show="!isSubmitting && !isImageProcessing" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <svg x-show="isSubmitting || isImageProcessing" x-cloak class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <span x-text="isImageProcessing ? 'Optimizing Photos...' : (isSubmitting ? 'Updating...' : 'Update Product')"></span>
                </button>
            </div>
        </div>

        <div id="editErrorBanner" class="max-w-6xl mx-auto">
            @if ($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-xs uppercase tracking-wider text-rose-700 mb-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Please fix the following errors:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs space-y-1 font-medium">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-show="clientError" x-cloak class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 shadow-sm flex items-start justify-between gap-3">
                <div class="flex items-center gap-2 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span x-text="clientError"></span>
                </div>
                <button type="button" @click="clientError = ''" class="text-rose-600 hover:text-rose-800 text-xs font-bold cursor-pointer">✕</button>
            </div>
        </div>

        <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-8 pb-24">
            
            <!-- LEFT COLUMN: Heavy Content -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- 0. K71 Marketplace Vertical & Listing Workflow -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8 space-y-6">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 border border-rose-200/60 flex items-center justify-center font-black text-sm">
                                0
                            </div>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">K71 Vertical & Listing Workflow</h2>
                                <p class="text-xs text-gray-500">Pick which vertical experience this listing belongs to and its transaction mode.</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-full border border-rose-200 uppercase tracking-wider">Locked Store Type</span>
                    </div>

                    <!-- Step 0.1: Locked Store Vertical -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-black uppercase tracking-wider text-stone-700">
                                Store Business Type <span class="text-stone-400 font-normal">(Locked to Store Profile)</span>
                            </label>
                            <span class="text-[10px] text-brand-sage font-bold">100% Isolated Experience</span>
                        </div>
                        <input type="hidden" name="vertical" value="{{ $targetVertical }}">

                        @php
                            $vBadges = [
                                'gift_store' => ['icon' => '🎁', 'name' => 'Personalized Gifts & Keepsakes Studio', 'badge' => 'Custom Gifts', 'desc' => 'Laser engraving, bespoke typography, photo uploads, wax-sealed greeting cards, and luxury gift wrapping.'],
                                'food' => ['icon' => '🍽️', 'name' => 'Cloud Kitchen & Digital Menu', 'badge' => 'Food & Dining', 'desc' => 'Dish menus, kitchen orders, tamper-proof packaging, pure veg/non-veg, and fast local dispatch.'],
                                'feasto' => ['icon' => '⚡', 'name' => 'Feasto Instant Grocery & Daily Needs', 'badge' => 'Express Mart', 'desc' => 'Rapid 15-minute neighborhood grocery, dairy, snacks, and household essentials.'],
                                'services' => ['icon' => '🛠️', 'name' => 'Doorstep Services & Repairs', 'badge' => 'Home & Commercial', 'desc' => 'Doorstep appointments, hourly & BHK service tiers, verified technicians, and satisfaction guarantees.'],
                                'used' => ['icon' => '♻️', 'name' => 'Pre-Owned & Certified Refurbished', 'badge' => 'Second-Hand / P2P', 'desc' => 'Condition grading, inspection checklist, original accessories, and buyer testing warranty.'],
                                'b2b' => ['icon' => '🧱', 'name' => 'Marble, Machinery & B2B Trade', 'badge' => 'B2B / RFQ', 'desc' => 'Bulk tiered quotes, factory specifications, MOQ pricing, and direct enquiry workflows.'],
                                'enquiry' => ['icon' => '📋', 'name' => 'Custom Enquiry & Quote Showcase', 'badge' => 'Enquiry / Quote', 'desc' => 'Custom project specifications and direct buyer quote requests.'],
                                'marketplace' => ['icon' => '🛍️', 'name' => 'Retail, Apparel & Multi-Category Store', 'badge' => 'Curated Retail', 'desc' => 'Variant matrices, structured specifications, media galleries, and nationwide delivery.'],
                            ];
                            $currV = $isGiftStore ? $vBadges['gift_store'] : ($vBadges[$targetVertical] ?? $vBadges['marketplace']);
                        @endphp

                        <div class="p-4 rounded-xl border-2 border-stone-800 bg-stone-900 text-white flex items-center justify-between gap-4 shadow-sm">
                            <div class="flex items-center gap-3.5">
                                <span class="text-3xl">{{ $currV['icon'] }}</span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-white tracking-tight">{{ $currV['name'] }}</h4>
                                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-white/20 text-white">{{ $currV['badge'] }}</span>
                                    </div>
                                    <p class="text-xs text-stone-300 mt-0.5">{{ $currV['desc'] }}</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-400 bg-emerald-950/80 px-2.5 py-1 rounded-full border border-emerald-500/30 shrink-0">
                                Active Storefront
                            </span>
                        </div>
                    </div>

                    <!-- Step 0.2: Listing Type Selector -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-black uppercase tracking-wider text-stone-700">
                                Permitted Transaction / Listing Type <span class="text-red-500">*</span>
                            </label>
                            <span class="text-[10px] text-stone-500">Enforced strictly on cart & checkout</span>
                        </div>
                        <input type="hidden" name="listing_type" :value="listingType">
                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                            <template x-for="(ltInfo, ltKey) in listingTypesList" :key="ltKey">
                                <template x-if="!@js($isGiftStore) || ltKey === 'standard_retail' || ltKey === 'standard'">
                                    <button type="button" @click="listingType = ltKey"
                                            :class="listingType === ltKey ? 'bg-rose-600 text-white shadow-sm ring-2 ring-rose-600/20 font-bold' : 'bg-stone-50 hover:bg-stone-100 text-stone-700 border border-stone-200'"
                                            class="p-2.5 rounded-xl text-left transition-all cursor-pointer w-full">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <span class="text-xs font-bold" x-text="ltInfo.title"></span>
                                            <span class="text-[8px] uppercase font-black px-1.5 py-0.5 rounded"
                                                  :class="listingType === ltKey ? 'bg-white/20 text-white' : 'bg-stone-200 text-stone-600'" x-text="ltInfo.badge"></span>
                                        </div>
                                        <div class="text-[9px] opacity-80 leading-tight" x-text="ltInfo.description"></div>
                                    </button>
                                </template>
                            </template>
                        </div>
                    </div>

                    <!-- Step 0.3: Dynamic Category Fields for Vertical -->
                    <div x-show="currentFields.length > 0" class="pt-2 border-t border-gray-100">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-sm">⚙️</span>
                            <h3 class="text-xs font-black uppercase tracking-wider text-stone-800">
                                <span class="capitalize" x-text="vertical"></span> Specifications & Category Attributes
                            </h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-stone-50/70 p-4 rounded-xl border border-stone-200/60">
                            <template x-for="f in currentFields" :key="f.name">
                                <div :class="f.field_type === 'textarea' ? 'sm:col-span-2' : ''">
                                    <label class="block text-xs font-bold text-stone-700 mb-1">
                                        <span x-text="f.label"></span>
                                        <span x-show="f.is_required" class="text-red-500">*</span>
                                    </label>
                                    
                                    <!-- Select Field -->
                                    <template x-if="f.field_type === 'select'">
                                        <select :name="'custom_fields[' + f.name + ']'"
                                                x-model="customFields[f.name]"
                                                :required="f.is_required"
                                                class="block w-full rounded-xl border-gray-200 shadow-xs focus:border-brand-sage focus:ring-brand-sage text-xs py-2 px-3 font-medium bg-white">
                                            <option value="">-- Select option --</option>
                                            <template x-for="opt in (typeof f.options === 'string' ? JSON.parse(f.options) : f.options)" :key="opt">
                                                <option :value="opt" x-text="opt" :selected="customFields[f.name] == opt"></option>
                                            </template>
                                        </select>
                                    </template>

                                    <!-- Text Field -->
                                    <template x-if="f.field_type === 'text'">
                                        <input type="text"
                                               :name="'custom_fields[' + f.name + ']'"
                                               x-model="customFields[f.name]"
                                               :placeholder="f.placeholder || ''"
                                               :required="f.is_required"
                                               class="block w-full rounded-xl border-gray-200 shadow-xs focus:border-brand-sage focus:ring-brand-sage text-xs py-2 px-3 font-medium bg-white">
                                    </template>

                                    <!-- Number Field -->
                                    <template x-if="f.field_type === 'number'">
                                        <input type="number"
                                               :name="'custom_fields[' + f.name + ']'"
                                               x-model="customFields[f.name]"
                                               :placeholder="f.placeholder || ''"
                                               :required="f.is_required"
                                               class="block w-full rounded-xl border-gray-200 shadow-xs focus:border-brand-sage focus:ring-brand-sage text-xs py-2 px-3 font-medium bg-white">
                                    </template>

                                    <!-- Textarea Field -->
                                    <template x-if="f.field_type === 'textarea'">
                                        <textarea :name="'custom_fields[' + f.name + ']'"
                                                  x-model="customFields[f.name]"
                                                  :placeholder="f.placeholder || ''"
                                                  :required="f.is_required"
                                                  rows="2"
                                                  class="block w-full rounded-xl border-gray-200 shadow-xs focus:border-brand-sage focus:ring-brand-sage text-xs py-2 px-3 font-medium bg-white"></textarea>
                                    </template>

                                    <p x-show="f.help_text" class="text-[10px] text-stone-500 mt-1" x-text="f.help_text"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 1. Basic Information -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
                    <div class="flex items-center gap-2 mb-6">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900">Basic Details</h2>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">{{ $sec['title_label'] ?? 'Product Title' }} *</label>
                            <input type="text" name="title" x-model="productTitle" value="{{ old('title', $product->title) }}" placeholder="{{ $sec['title_placeholder'] ?? 'e.g. Premium Item Title' }}" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage focus:ring-brand-sage sm:text-sm py-2.5 px-3">
                            @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-sm font-semibold text-gray-700">Description *</label>
                                <span class="text-xs text-gray-400">Include key selling points</span>
                            </div>
                            <textarea name="description" rows="6" placeholder="{{ $sec['desc_placeholder'] ?? 'Describe key features, specifications, and details...' }}" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage focus:ring-brand-sage sm:text-sm p-3">{{ old('description', $product->description) }}</textarea>
                            @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                @if(!$isGiftStore && $targetVertical === 'food')
                <!-- 1.5 Food Dish Menu Settings & Kitchen Availability -->
                <div class="bg-white rounded-2xl shadow-sm border border-orange-200/80 p-6 sm:p-8 space-y-5">
                    <input type="hidden" name="food_settings_present" value="1">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-orange-100">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-orange-50 flex items-center justify-center text-orange-600 text-base">
                                🍽️
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Dish Menu Settings &amp; Availability</h2>
                                <p class="text-xs text-gray-500">Menu category placement, dietary tag, prep time, and serving schedule.</p>
                            </div>
                        </div>
                        <a href="{{ route('vendor.food.menu') }}" class="text-xs font-bold text-orange-600 hover:text-orange-700">Manage Menu Sections →</a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">Menu Section</label>
                            @php $curMenuCat = old('food_menu_category_id', $product->food_menu_category_id); @endphp
                            <select name="food_menu_category_id" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm py-2.5 px-3">
                                <option value="">-- Uncategorized Dish --</option>
                                @foreach(($foodMenuCategories ?? collect()) as $fmc)
                                    <option value="{{ $fmc->id }}" {{ (string) $curMenuCat === (string) $fmc->id ? 'selected' : '' }}>{{ $fmc->name }}</option>
                                @endforeach
                            </select>
                            @error('food_menu_category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">Dietary Classification</label>
                            @php $curDietary = old('dietary_label', $product->dietary_label ?: 'veg'); @endphp
                            <select name="dietary_label" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm py-2.5 px-3">
                                <option value="veg" {{ $curDietary === 'veg' ? 'selected' : '' }}>🟩 Vegetarian</option>
                                <option value="non_veg" {{ $curDietary === 'non_veg' ? 'selected' : '' }}>🔺 Non-Vegetarian</option>
                                <option value="egg" {{ $curDietary === 'egg' ? 'selected' : '' }}>🥚 Contains Egg</option>
                                <option value="vegan" {{ $curDietary === 'vegan' ? 'selected' : '' }}>🌱 Vegan</option>
                                <option value="jain" {{ $curDietary === 'jain' ? 'selected' : '' }}>🪷 Jain (No Onion/Garlic)</option>
                                <option value="pure_veg" {{ $curDietary === 'pure_veg' ? 'selected' : '' }}>🟩 Pure Veg</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">Prep Time (Minutes)</label>
                            <input type="number" name="prep_time_mins" min="1" max="240" value="{{ old('prep_time_mins', $product->prep_time_mins ?? 20) }}" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">Menu Display Order</label>
                            <input type="number" name="menu_sort_order" min="0" max="99999" value="{{ old('menu_sort_order', $product->menu_sort_order ?? 0) }}" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">Available From (Optional)</label>
                            <input type="time" name="available_from" value="{{ old('available_from', $product->available_from) }}" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-mono py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">Available Until (Optional)</label>
                            <input type="time" name="available_until" value="{{ old('available_until', $product->available_until) }}" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-mono py-2.5 px-3">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">KDS Kitchen Station</label>
                            @php $curStationId = old('kitchen_station_id', $product->kitchen_station_id); @endphp
                            <select name="kitchen_station_id" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm py-2.5 px-3">
                                <option value="">Use Category / Default Station</option>
                                @foreach($vendor->kitchenStations()->orderBy('sort_order')->get() as $st)
                                    <option value="{{ $st->id }}" {{ (string)$curStationId === (string)$st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-100 space-y-2.5">
                        @php $curAllergens = old('_token') ? (array) old('allergens', []) : ($product->allergens_list ?? []); @endphp
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">Allergens Disclosure</label>
                        <div class="flex flex-wrap gap-3 text-xs text-gray-800">
                            @foreach(['milk' => 'Milk/Dairy', 'peanuts' => 'Peanuts', 'tree_nuts' => 'Tree Nuts', 'gluten' => 'Gluten', 'soy' => 'Soy', 'eggs' => 'Eggs', 'fish' => 'Fish', 'shellfish' => 'Shellfish', 'sesame' => 'Sesame'] as $aKey => $aLabel)
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="allergens[]" value="{{ $aKey }}" {{ in_array($aKey, $curAllergens) ? 'checked' : '' }} class="rounded text-orange-600">
                                    <span>{{ $aLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="cross_contact_warning" value="{{ old('cross_contact_warning', $product->cross_contact_warning) }}" placeholder="Optional cross-contact warning" class="block w-full rounded-xl border-gray-200 shadow-sm text-xs py-2 px-3">
                    </div>

                    <div class="pt-3 border-t border-gray-100">
                        <input type="hidden" name="is_dish_available" value="0">
                        @php $isDishAvail = old('_token') ? (bool) old('is_dish_available') : ($product->is_dish_available !== false); @endphp
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="is_dish_available" value="1" {{ $isDishAvail ? 'checked' : '' }} class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500">
                            <span class="text-xs font-bold text-gray-800">Dish is currently Available for customers to order (uncheck to mark Sold Out)</span>
                        </label>
                    </div>
                </div>
                @endif

                <!-- 2. Vertical-Tailored Attributes & Specifications -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
                    <div class="flex items-center gap-2 mb-6">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600">
                            @if(!$isGiftStore && $targetVertical === 'food')
                                <span class="text-base">🍽️</span>
                            @elseif($targetVertical === 'services')
                                <span class="text-base">🛠️</span>
                            @elseif($targetVertical === 'used')
                                <span class="text-base">♻️</span>
                            @else
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                            @endif
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    Culinary Profile, Dietary & Ingredients
                                @elseif($targetVertical === 'services')
                                    Service Scope, Tools & Client Prerequisites
                                @elseif($targetVertical === 'used')
                                    Cosmetic Condition, Testing & Inclusions
                                @else
                                    Fabric, Craft & Accordion Details
                                @endif
                            </h2>
                            <p class="text-xs text-gray-500">
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    Ingredients, dietary profile, and freshness guidance for customers.
                                @elseif($targetVertical === 'services')
                                    Tools, technician qualifications, and preparation advice.
                                @elseif($targetVertical === 'used')
                                    Condition grading, testing checklist, and accessories included.
                                @else
                                    These details display directly in the customer product page accordions.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    Key Ingredients & Dietary Profile
                                @elseif($targetVertical === 'services')
                                    Tools & Equipment Deployed
                                @elseif($targetVertical === 'used')
                                    Cosmetic Grade & Condition
                                @else
                                    Fabric / Textile Material
                                @endif
                            </label>
                            <input type="text" id="edit_material" name="material" value="{{ old('material', $product->material) }}" 
                                   placeholder="@if($targetVertical === 'food') e.g. Aged Basmati Rice, Desi Ghee, Saffron, Star Anise @elseif($targetVertical === 'services') e.g. Insulated Hand Tools, Digital Multi-Meter, Drill @elseif($targetVertical === 'used') e.g. Pristine Mint 9/10, Minor Bezel Scratches @else e.g. Pure Chanderi Silk, Handloom Cotton, Georgette @endif" 
                                   class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage focus:ring-brand-sage sm:text-sm py-2.5 px-3">
                            <p class="text-[11px] text-gray-400 mt-1">Displays in product specification accordions.</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span class="text-[10px] uppercase font-bold text-gray-400 block w-full">Quick Pick:</span>
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    @foreach(['Pure Desi Ghee', 'Farm Fresh Paneer', 'Aged Basmati Rice', 'Saffron Aroma', 'Low Oil / Healthy', 'Zero Preservatives'] as $fp)
                                        <button type="button" onclick="document.getElementById('edit_material').value = '{{ $fp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $fp }}</button>
                                    @endforeach
                                @elseif($targetVertical === 'services')
                                    @foreach(['Insulated Hand Tools', 'Rotary Scrubbing Machine', 'Safe Eco-Friendly Chemicals', 'Precision Multi-Meter'] as $fp)
                                        <button type="button" onclick="document.getElementById('edit_material').value = '{{ $fp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $fp }}</button>
                                    @endforeach
                                @elseif($targetVertical === 'used')
                                    @foreach(['Pristine / Like New', 'Minor Signs of Use', 'Tested Grade A', 'Original Box Included'] as $fp)
                                        <button type="button" onclick="document.getElementById('edit_material').value = '{{ $fp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $fp }}</button>
                                    @endforeach
                                @else
                                    @foreach(['Pure Cotton', 'Chanderi Silk', 'Banarasi Silk', 'Georgette', 'Rayon', 'Linen', 'Denim', 'Mulmul'] as $fp)
                                        <button type="button" onclick="document.getElementById('edit_material').value = '{{ $fp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $fp }}</button>
                                    @endforeach
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    Storage, Shelf Life & Serving Advice
                                @elseif($targetVertical === 'services')
                                    Client Prerequisites & Advice
                                @elseif($targetVertical === 'used')
                                    Testing & Warranty Advice
                                @else
                                    Wash Care & Maintenance
                                @endif
                            </label>
                            <input type="text" id="edit_care" name="care_instructions" value="{{ old('care_instructions', $product->care_instructions) }}" 
                                   placeholder="@if($targetVertical === 'food') e.g. Best served hot upon arrival. Consume within 4 hours. @elseif($targetVertical === 'services') e.g. Ensure technician has access to power and main switch. @elseif($targetVertical === 'used') e.g. 3-day return testing window. Clean serial number verified. @else e.g. Dry clean recommended. Store in muslin cloth. @endif" 
                                   class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage focus:ring-brand-sage sm:text-sm py-2.5 px-3">
                            <p class="text-[11px] text-gray-400 mt-1">Customer guidance and recommendations.</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span class="text-[10px] uppercase font-bold text-gray-400 block w-full">Quick Pick:</span>
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    @foreach(['Best served hot', 'Consume within 4 hours', 'Keep refrigerated', 'Microwave safe bowl', 'Tamper evident seal'] as $cp)
                                        <button type="button" onclick="document.getElementById('edit_care').value = '{{ $cp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $cp }}</button>
                                    @endforeach
                                @elseif($targetVertical === 'services')
                                    @foreach(['Clear work area before arrival', 'Mains power access required', 'Spares charged at actuals', '30-day labor warranty'] as $cp)
                                        <button type="button" onclick="document.getElementById('edit_care').value = '{{ $cp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $cp }}</button>
                                    @endforeach
                                @elseif($targetVertical === 'used')
                                    @foreach(['32-point inspection passed', '3-day testing warranty', 'Clean IMEI & iCloud reset', 'Original charger included'] as $cp)
                                        <button type="button" onclick="document.getElementById('edit_care').value = '{{ $cp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $cp }}</button>
                                    @endforeach
                                @else
                                    @foreach(['Dry clean recommended', 'Machine wash cold', 'Gentle hand wash', 'Store in muslin cloth'] as $cp)
                                        <button type="button" onclick="document.getElementById('edit_care').value = '{{ $cp }}'" class="text-[11px] px-2 py-0.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">{{ $cp }}</button>
                                    @endforeach
                                @endif
                            </div>
                        </div>

                        @if($targetVertical === 'marketplace')
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Gender / Silhouette</label>
                            <select name="gender" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage focus:ring-brand-sage sm:text-sm py-2.5 px-3">
                                <option value="women" {{ old('gender', $product->gender) === 'women' ? 'selected' : '' }}>Women</option>
                                <option value="men" {{ old('gender', $product->gender) === 'men' ? 'selected' : '' }}>Men</option>
                                <option value="unisex" {{ old('gender', $product->gender) === 'unisex' ? 'selected' : '' }}>Unisex</option>
                                <option value="kids" {{ old('gender', $product->gender) === 'kids' ? 'selected' : '' }}>Kids</option>
                            </select>
                        </div>
                        @endif

                        <div class="{{ $targetVertical === 'marketplace' ? '' : 'sm:col-span-2' }}">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">
                                {{ $sec['brand_label'] ?? 'Brand / Manufacturer' }}
                            </label>
                            <input type="text" name="brand" value="{{ old('brand', $product->brand) }}" 
                                   placeholder="{{ $sec['brand_placeholder'] ?? 'e.g. Brand, Builder, or Studio' }}" 
                                   class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage focus:ring-brand-sage sm:text-sm py-2.5 px-3">
                        </div>
                    </div>
                </div>

                @php
                    $initialImages = $product->images->sortBy('sort_order')->values()->map(function($img) {
                        return [
                            'id' => $img->id,
                            'isExisting' => true,
                            'url' => asset('storage/' . $img->path),
                            'name' => basename($img->path),
                        ];
                    });
                @endphp

                <!-- 2. Interactive Media Gallery -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8" x-data="editMediaGalleryEngine({{ json_encode($initialImages) }})">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-50 flex items-center justify-center text-purple-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Media Gallery</h2>
                                <p class="text-xs text-gray-500">First photo will be your <strong>Primary Storefront & Catalog Cover</strong>.</p>
                            </div>
                        </div>
                        <template x-if="items.length > 0">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 border border-purple-100">
                                <span x-text="items.length"></span> Photos Active
                            </span>
                        </template>
                    </div>

                    <!-- Hidden Real File Input for New Uploads -->
                    <input id="images-input" name="images[]" type="file" multiple class="sr-only" accept="image/*,.avif,.webp,.png,.jpg,.jpeg,.gif"
                           @change="handleFiles($event.target.files)">

                    <!-- Tracking Deleted Existing Images -->
                    <template x-for="delId in deletedIds" :key="delId">
                        <input type="hidden" name="deleted_image_ids[]" :value="delId">
                    </template>

                    <!-- Tracking Overall Reordered Sequence -->
                    <template x-for="(item, idx) in items" :key="item.id">
                        <input type="hidden" name="overall_image_order[]" :value="item.isExisting ? ('existing:' + item.id) : ('new:' + item.newIndex)">
                    </template>

                    <!-- Drag & Drop Zone (shown when empty) -->
                    <div x-show="items.length === 0"
                         @dragover.prevent="isDragging = true"
                         @dragleave.prevent="isDragging = false"
                         @drop.prevent="isDragging = false; handleFiles($event.dataTransfer.files)"
                         :class="isDragging ? 'border-brand-sage bg-emerald-50/40' : 'border-gray-300 bg-gray-50/50'"
                         class="mt-1 flex justify-center px-6 pt-8 pb-10 border-2 border-dashed rounded-xl hover:border-brand-sage transition-all">
                        <div class="space-y-3 text-center">
                            <div class="w-14 h-14 mx-auto rounded-full bg-purple-50 text-purple-600 flex items-center justify-center">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </div>
                            <div class="flex text-sm text-gray-600 justify-center">
                                <label for="images-input" class="relative cursor-pointer bg-brand-text text-white rounded-xl font-bold text-xs px-4 py-2 shadow-xs hover:bg-black transition-transform active:scale-95">
                                    <span>Browse Photos</span>
                                </label>
                            </div>
                            <p class="text-xs text-gray-500 font-medium">Drag &amp; drop product photos or click Browse (JPG, PNG, WEBP, AVIF &amp; GIF — large photos are auto-optimized)</p>
                            <div x-show="isProcessingImages" x-cloak class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold">
                                <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span>Optimizing selected photos...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Interactive Photos Preview & Reordering Grid -->
                    <div x-show="items.length > 0" class="space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5 pt-2">
                            <template x-for="(item, idx) in items" :key="item.id">
                                <div class="relative group rounded-xl overflow-hidden border-2 transition-all duration-200 bg-stone-100 flex flex-col"
                                     :class="idx === 0 ? 'border-amber-500 ring-2 ring-amber-400/30 shadow-md' : 'border-gray-200 hover:border-gray-400 shadow-2xs'">
                                    
                                    <!-- Image Preview Thumbnail -->
                                    <div class="relative aspect-[3/4] w-full bg-stone-50 overflow-hidden">
                                        <img :src="item.url" :alt="item.name" class="w-full h-full object-cover">
                                        
                                        <!-- Order Badge -->
                                        <div class="absolute top-2 left-2 z-10 flex items-center gap-1">
                                            <template x-if="idx === 0">
                                                <span class="inline-flex items-center gap-1 bg-amber-500 text-white text-[10px] font-black px-2 py-0.5 rounded-md shadow-sm uppercase tracking-wider">
                                                    ★ Cover
                                                </span>
                                            </template>
                                            <template x-if="idx > 0">
                                                <span class="inline-flex items-center bg-black/70 backdrop-blur-sm text-white text-[10px] font-bold px-2 py-0.5 rounded-md" x-text="'#' + (idx + 1)"></span>
                                            </template>
                                            <template x-if="!item.isExisting">
                                                <span class="inline-flex items-center bg-emerald-600 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-md">NEW</span>
                                            </template>
                                        </div>

                                        <!-- Remove Button -->
                                        <button type="button" 
                                                @click="remove(idx)"
                                                class="absolute top-2 right-2 w-7 h-7 rounded-full bg-white/90 text-rose-600 hover:bg-rose-600 hover:text-white flex items-center justify-center transition-colors shadow-sm z-10 cursor-pointer"
                                                title="Remove Photo">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>

                                    <!-- Bottom Action Controls: Reorder & Make Cover -->
                                    <div class="p-2 bg-white flex items-center justify-between gap-1 border-t border-gray-100 text-xs">
                                        <template x-if="idx > 0">
                                            <button type="button" 
                                                    @click="makeCover(idx)" 
                                                    class="text-[11px] font-bold text-amber-700 hover:text-amber-900 bg-amber-50 hover:bg-amber-100 px-2 py-1 rounded-md transition-colors truncate"
                                                    title="Set as First Photo">
                                                Set Cover
                                            </button>
                                        </template>
                                        <template x-if="idx === 0">
                                            <span class="text-[10px] font-bold text-amber-600 uppercase tracking-wider pl-1">Primary</span>
                                        </template>

                                        <div class="flex items-center gap-1 ml-auto">
                                            <button type="button" 
                                                    @click="moveLeft(idx)" 
                                                    :disabled="idx === 0"
                                                    :class="idx === 0 ? 'opacity-25 cursor-not-allowed' : 'hover:bg-gray-100 text-gray-700'"
                                                    class="p-1 rounded-md transition-colors"
                                                    title="Move Left">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                            </button>
                                            <button type="button" 
                                                    @click="moveRight(idx)" 
                                                    :disabled="idx === items.length - 1"
                                                    :class="idx === items.length - 1 ? 'opacity-25 cursor-not-allowed' : 'hover:bg-gray-100 text-gray-700'"
                                                    class="p-1 rounded-md transition-colors"
                                                    title="Move Right">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Add More Photos Bar & Helper Note -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-gray-100">
                            <label for="images-input" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold cursor-pointer transition-colors w-fit">
                                <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                <span>+ Add More Photos</span>
                            </label>
                            <p class="text-[11px] text-gray-500">
                                💡 <strong>Tip:</strong> Use the arrows or <strong>Set Cover</strong> to control the photo order. The cover image appears first on your storefront and searches.
                            </p>
                        </div>

                        <div x-show="isProcessingImages" x-cloak class="mt-2 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold">
                            <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span>Optimizing new photos before upload...</span>
                        </div>
                    </div>

                    @error('images') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                    @error('images.*') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                </div>

                <!-- 2b. Product Video (Optional) -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8 space-y-4" x-data="{ videoUrl: @js(old('video_url', $product->video_url ?? '')), videoPreviewUrl: @js($product->video_player_url ?? ''), removeVideo: {{ $initRemoveVideo ? 'true' : 'false' }} }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-gray-100 gap-2">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Product Video <span class="text-xs font-normal text-gray-500">(Optional)</span></h2>
                                <p class="text-xs text-gray-500">Show your product in real-time motion to boost customer trust.</p>
                            </div>
                        </div>
                        <span class="text-xs text-gray-400 font-medium">MP4, WEBM up to 50MB</span>
                    </div>

                    <input type="hidden" name="remove_video" :value="removeVideo ? '1' : '0'">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                Upload New Video File
                            </label>
                            <input 
                                type="file" 
                                name="video" 
                                accept="video/mp4,video/webm,video/ogg,video/quicktime"
                                @change="removeVideo = false; if ($event.target.files[0]) videoPreviewUrl = URL.createObjectURL($event.target.files[0]);"
                                class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer"
                            >
                            <p class="text-[11px] text-gray-400 mt-1">Replacing will remove the previous video.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                Or Video URL
                            </label>
                            <input 
                                type="url" 
                                name="video_url" 
                                x-model="videoUrl"
                                @input="removeVideo = false"
                                placeholder="https://youtube.com/watch?v=... or direct MP4 link" 
                                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-gray-900 text-xs focus:ring-2 focus:ring-rose-500 shadow-inner"
                            >
                            <p class="text-[11px] text-gray-400 mt-1">Direct video link or YouTube embed link.</p>
                            @error('video_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    @error('video') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                    <div x-show="videoPreviewUrl && !removeVideo" class="mt-3 rounded-2xl overflow-hidden border border-rose-200/50 bg-black max-w-md">
                        <video :src="videoPreviewUrl" controls class="w-full max-h-56 object-contain"></video>
                        <div class="p-2.5 bg-gray-900 flex items-center justify-between text-xs text-white">
                            <span class="truncate">Active Video Preview</span>
                            <button type="button" @click="removeVideo = true; videoPreviewUrl = ''; videoUrl = '';" class="text-rose-400 hover:text-rose-300 font-bold cursor-pointer">Remove Video</button>
                        </div>
                    </div>
                </div>

                <!-- 3. Universal Dynamic Variant & Attribute Engine -->
                @include('vendor.products.partials.dynamic_variant_engine')

                @php
                    $giftCfg = $product->getGiftCustomizationConfig();
                    $isGiftCustomizable = $product->isGiftCustomizable();
                @endphp
                <!-- Gift Store Personalization Configuration Card -->
                <div class="bg-white rounded-2xl shadow-sm border border-purple-100 p-6 sm:p-8 space-y-4" x-data="{
                    isCustomizable: @js($isGiftCustomizable),
                    allowCustomText: @js(!empty($giftCfg['allow_custom_text'])),
                    allowFontSelection: @js(!empty($giftCfg['allow_font_selection'])),
                    allowColorSelection: @js(!empty($giftCfg['allow_color_selection'])),
                    allowPhotoUpload: @js(!empty($giftCfg['allow_photo_upload'])),
                    allowGiftWrap: @js(!empty($giftCfg['allow_gift_wrap'])),
                    allowGreetingCard: @js(!empty($giftCfg['allow_greeting_card']))
                }">
                    <div class="flex items-center justify-between pb-4 border-b border-purple-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-xl shadow-xs">
                                🎁
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Custom Gift Personalization &amp; Engraving</h3>
                                <p class="text-xs text-gray-500">Enable custom text, font selection, photo uploads, gift wrap, and greeting cards for this item</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="gift_customization[is_customizable]" value="1" x-model="isCustomizable" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>

                    <div x-show="isCustomizable" class="space-y-4 pt-2">
                        <!-- Custom Text -->
                        <div class="p-4 bg-purple-50/50 rounded-xl border border-purple-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">1. Personalized Text / Name Engraving:</span>
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="gift_customization[allow_custom_text]" value="1" x-model="allowCustomText" class="rounded text-purple-600">
                                    <span>Allow Text</span>
                                </label>
                            </div>
                            <div x-show="allowCustomText" class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                <div class="sm:col-span-2 space-y-1">
                                    <label class="text-[11px] font-semibold text-slate-600">Prompt / Field Label:</label>
                                    <input type="text" name="gift_customization[text_prompt]" value="{{ old('gift_customization.text_prompt', $giftCfg['text_prompt'] ?? 'Enter Recipient Name or Custom Message') }}" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-white font-medium">
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-slate-600">Max Characters:</label>
                                    <input type="number" name="gift_customization[text_char_limit]" value="{{ old('gift_customization.text_char_limit', $giftCfg['text_char_limit'] ?? 40) }}" min="5" max="200" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-white font-mono">
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-slate-600">Extra Fee (₹, 0 for free):</label>
                                    <input type="number" step="0.01" name="gift_customization[text_extra_price]" value="{{ old('gift_customization.text_extra_price', ($giftCfg['text_price_paise'] ?? 0) / 100) }}" min="0" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-white font-bold">
                                </div>
                                <div class="sm:col-span-2 flex items-center gap-2 pt-1">
                                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="gift_customization[is_text_required]" value="1" {{ !empty($giftCfg['is_text_required']) ? 'checked' : '' }} class="rounded text-purple-600">
                                        <span>Mandatory (customer cannot checkout without entering text)</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Font Selection -->
                        <div class="p-4 bg-purple-50/50 rounded-xl border border-purple-100 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">2. Font &amp; Script Selection:</span>
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="gift_customization[allow_font_selection]" value="1" x-model="allowFontSelection" class="rounded text-purple-600">
                                    <span>Allow Font Choice</span>
                                </label>
                            </div>
                            <div x-show="allowFontSelection" class="pt-1">
                                @php
                                    $curFonts = is_array($giftCfg['available_fonts'] ?? null) ? implode(', ', $giftCfg['available_fonts']) : ($giftCfg['available_fonts'] ?? 'Classic Serif, Modern Script, Bold Minimal, Vintage Engraving');
                                @endphp
                                <input type="text" name="gift_customization[available_fonts]" value="{{ old('gift_customization.available_fonts', $curFonts) }}" placeholder="Comma-separated fonts" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-white">
                                <p class="text-[10px] text-slate-400 mt-1">Preset curated engraving scripts rendered on the customer PDP.</p>
                            </div>
                        </div>

                        <!-- Photo Upload -->
                        <div class="p-4 bg-purple-50/50 rounded-xl border border-purple-100 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">3. Customer Photo Upload (Mugs, Frames, Canvas):</span>
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="gift_customization[allow_photo_upload]" value="1" x-model="allowPhotoUpload" class="rounded text-purple-600">
                                    <span>Enable Photo Upload</span>
                                </label>
                            </div>
                            <div x-show="allowPhotoUpload" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-slate-600">Photo Upload Prompt:</label>
                                    <input type="text" name="gift_customization[photo_prompt]" value="{{ old('gift_customization.photo_prompt', $giftCfg['photo_prompt'] ?? 'Upload High-Resolution Photo for Custom Print') }}" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-white font-medium">
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-slate-600">Extra Photo Printing Fee (₹):</label>
                                    <input type="number" step="0.01" name="gift_customization[photo_extra_price]" value="{{ old('gift_customization.photo_extra_price', ($giftCfg['photo_price_paise'] ?? 0) / 100) }}" min="0" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-white font-bold">
                                </div>
                            </div>
                        </div>

                        <!-- Packaging, Greeting Cards & Production Lead Time -->
                        <div class="p-4 bg-purple-50/50 rounded-xl border border-purple-100 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="flex items-center gap-1.5 text-xs font-bold text-slate-800 cursor-pointer">
                                    <input type="checkbox" name="gift_customization[allow_gift_wrap]" value="1" x-model="allowGiftWrap" class="rounded text-purple-600">
                                    <span>🎀 Luxury Gift Wrap</span>
                                </label>
                                <div x-show="allowGiftWrap" class="flex items-center gap-1">
                                    <span class="text-xs text-slate-400">₹</span>
                                    <input type="number" step="0.01" name="gift_customization[gift_wrap_price]" value="{{ old('gift_customization.gift_wrap_price', ($giftCfg['gift_wrap_price_paise'] ?? 4900) / 100) }}" class="w-full px-2 py-1 text-xs rounded-lg border border-slate-200 font-bold bg-white">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="flex items-center gap-1.5 text-xs font-bold text-slate-800 cursor-pointer">
                                    <input type="checkbox" name="gift_customization[allow_greeting_card]" value="1" x-model="allowGreetingCard" class="rounded text-purple-600">
                                    <span>💌 Greeting Card</span>
                                </label>
                                <div x-show="allowGreetingCard" class="flex items-center gap-1">
                                    <span class="text-xs text-slate-400">₹</span>
                                    <input type="number" step="0.01" name="gift_customization[greeting_card_price]" value="{{ old('gift_customization.greeting_card_price', ($giftCfg['greeting_card_price_paise'] ?? 2900) / 100) }}" class="w-full px-2 py-1 text-xs rounded-lg border border-slate-200 font-bold bg-white">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-800 block">
                                    ⏳ Crafting Lead Time:
                                </label>
                                <div class="flex items-center gap-1">
                                    <input type="number" name="gift_customization[production_days]" value="{{ old('gift_customization.production_days', $giftCfg['production_days'] ?? 2) }}" min="1" max="30" class="w-full px-2 py-1 text-xs rounded-lg border border-slate-200 font-mono font-bold bg-white">
                                    <span class="text-xs text-slate-400">Days</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                @if($targetVertical === 'marketplace')
                <!-- 4. Garment Fit & Size Guide Builder -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-4">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-teal-50 flex items-center justify-center text-teal-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Garment Fit & Size Guide</h2>
                                <p class="text-xs text-gray-500">Customize the measurement table shown to customers for this specific product</p>
                            </div>
                        </div>
                        
                        <span class="text-xs font-bold px-3 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200" x-text="sizeGuide.type === 'none' ? 'No Size Guide' : 'Active: ' + sizeGuide.title"></span>
                    </div>

                    <input type="hidden" name="size_chart" :value="JSON.stringify(sizeGuide)">

                    <!-- Preset Template Buttons -->
                    <div class="mb-6">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Select Garment Category Preset:</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="applyPreset('shirt')" 
                                    :class="sizeGuide.type === 'shirt' ? 'bg-brand-sage text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                                <span>👔</span> Shirts, Kurtas & Tops
                            </button>
                            <button type="button" @click="applyPreset('jeans')" 
                                    :class="sizeGuide.type === 'jeans' ? 'bg-brand-sage text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                                <span>👖</span> Jeans & Bottoms
                            </button>
                            <button type="button" @click="applyPreset('kurti')" 
                                    :class="sizeGuide.type === 'kurti' ? 'bg-brand-sage text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                                <span>🥻</span> Kurtis & Ethnic Wear
                            </button>
                            <button type="button" @click="applyPreset('saree')" 
                                    :class="sizeGuide.type === 'saree' ? 'bg-brand-sage text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                                <span>🧵</span> Sarees & Drapes (Free Size)
                            </button>
                            <button type="button" @click="applyPreset('kids')" 
                                    :class="sizeGuide.type === 'kids' ? 'bg-brand-sage text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                                <span>👶</span> Kids Apparel
                            </button>
                            <button type="button" @click="applyPreset('none')" 
                                    :class="sizeGuide.type === 'none' ? 'bg-red-600 text-white shadow-xs' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                                <span>🚫</span> No Guide (Accessories)
                            </button>
                        </div>
                    </div>

                    <!-- Size Guide Live Editor -->
                    <div x-show="sizeGuide.type !== 'none'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Guide Modal Title</label>
                                <input type="text" x-model="sizeGuide.title" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage text-xs py-2 px-3 font-semibold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Fit & Silhouette Advice Tip</label>
                                <input type="text" x-model="sizeGuide.tip" placeholder="e.g. Regular fit. If between sizes, choose one size up." class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-brand-sage text-xs py-2 px-3">
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Size Chart Matrix:</span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="addColumn()" class="text-xs font-bold text-brand-sage hover:underline flex items-center gap-1">
                                    + Add Measurement Column
                                </button>
                                <span class="text-gray-300">|</span>
                                <button type="button" @click="addRow()" class="text-xs font-bold text-brand-sage hover:underline flex items-center gap-1">
                                    + Add Size Row
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-2xs">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-stone-50">
                                    <tr>
                                        <template x-for="(col, colIdx) in sizeGuide.columns" :key="colIdx">
                                             <th class="px-3 py-2 text-left font-bold text-gray-700 relative group">
                                                <div class="flex items-center justify-between gap-1">
                                                    <input type="text" 
                                                           :value="col" 
                                                           @change="renameColumn(colIdx, $event.target.value)" 
                                                           class="bg-transparent font-bold text-gray-800 border-0 focus:ring-1 focus:ring-brand-sage p-1 rounded text-xs w-24 sm:w-28">
                                                    <button type="button" 
                                                            @click="removeColumn(colIdx)" 
                                                            x-show="sizeGuide.columns.length > 1" 
                                                            class="text-gray-400 hover:text-red-500 text-xs font-bold opacity-0 group-hover:opacity-100 transition-opacity" 
                                                            title="Delete Column">✕</button>
                                                </div>
                                            </th>
                                        </template>
                                        <th class="px-3 py-2 text-right font-bold text-gray-400 w-12">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <template x-for="(row, rowIdx) in sizeGuide.rows" :key="rowIdx">
                                        <tr class="hover:bg-stone-50/50">
                                            <template x-for="(col, colIdx) in sizeGuide.columns" :key="colIdx">
                                                <td class="px-3 py-1.5 whitespace-nowrap">
                                                    <input type="text" 
                                                           x-model="row[col]" 
                                                           :class="colIdx === 0 ? 'font-bold text-gray-900 bg-stone-50/50' : 'text-gray-700'"
                                                           class="w-full text-xs rounded-lg border-gray-200 py-1 px-2 focus:border-brand-sage focus:ring-1 focus:ring-brand-sage">
                                                </td>
                                            </template>
                                            <td class="px-3 py-1.5 text-right whitespace-nowrap">
                                                <button type="button" @click="removeRow(rowIdx)" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete Row">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <p class="text-[11px] text-gray-400 flex items-center gap-1">
                            <span>💡</span> Click on any column header or row cell to edit measurements directly.
                        </p>
                    </div>

                    <div x-show="sizeGuide.type === 'none'" class="p-6 bg-stone-50 rounded-xl text-center border border-dashed border-stone-200">
                        <p class="text-xs text-gray-500 font-semibold">No size guide button will be displayed on the product page (ideal for accessories, jewelry, fragrances, etc.).</p>
                    </div>
                </div>
                @else
                <input type="hidden" name="size_chart" value="">
                @endif

            </div>

            <!-- RIGHT COLUMN: Settings & Logistics -->
            <div class="space-y-6">
                
                <!-- Publishing & Org -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4 border-b border-gray-100 pb-2">Publishing</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
                            @php $curStatus = old('status', $product->status ?? 'active'); @endphp
                            <select name="status" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm font-medium">
                                <option value="active" {{ $curStatus === 'active' ? 'selected' : '' }}>Active (Visible)</option>
                                <option value="draft" {{ $curStatus === 'draft' ? 'selected' : '' }}>Draft (Hidden)</option>
                                <option value="archived" {{ $curStatus === 'archived' ? 'selected' : '' }}>Archived</option>
                            </select>
                            @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Category *</label>
                            <select name="category_id" x-model="categoryId" required class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                                <option value="">Select Category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->parent ? $category->parent->name . ' > ' : '' }}{{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Search Tags</label>
                            <input type="text" name="tags" placeholder="summer, casual, party (comma separated)" value="{{ $formattedTags }}" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                            @error('tags') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Pricing & Tax -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4 border-b border-gray-100 pb-2">Pricing & Tax</h3>
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">{{ $sec['price_label'] ?? 'Base Selling Price' }} (₹) *</label>
                                <input type="number" step="0.01" min="0" name="base_price" x-model="basePrice" required class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm font-bold text-green-600">
                                @error('base_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">MRP (₹)</label>
                                <input type="number" step="0.01" min="0" name="compare_at_price" value="{{ old('compare_at_price', $product->compare_at_price ? $product->compare_at_price / 100 : '') }}" placeholder="Crossed out" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm text-gray-500 line-through">
                                @error('compare_at_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">{{ $sec['stock_label'] ?? 'Base Available Quantity' }} *</label>
                            <input type="number" min="0" name="total_stock" value="{{ old('total_stock', $product->total_stock ?? 0) }}" required class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                            @error('total_stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4 pt-2">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">GST Rate *</label>
                                @php $curGst = (string) old('gst_rate', (int) ($product->gst_rate ?? 5)); @endphp
                                <select name="gst_rate" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                                    <option value="0" {{ $curGst === '0' ? 'selected' : '' }}>0%</option>
                                    <option value="5" {{ $curGst === '5' ? 'selected' : '' }}>5% (Apparel / Essentials)</option>
                                    <option value="12" {{ $curGst === '12' ? 'selected' : '' }}>12%</option>
                                    <option value="18" {{ $curGst === '18' ? 'selected' : '' }}>18%</option>
                                    <option value="28" {{ $curGst === '28' ? 'selected' : '' }}>28%</option>
                                </select>
                                @error('gst_rate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">HSN Code</label>
                                <input type="text" name="hsn_code" maxlength="8" placeholder="e.g. 6109" value="{{ old('hsn_code', $product->hsn_code) }}" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                                @error('hsn_code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Logistics & Shipping -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4 border-b border-gray-100 pb-2">
                        @if(!$isGiftStore && $targetVertical === 'food')
                            Packaging & Fresh Dispatch
                        @elseif($targetVertical === 'services')
                            Service Logistics & Assurance
                        @elseif($targetVertical === 'used')
                            Packaging & Testing Guarantee
                        @else
                            Logistics & Shipping
                        @endif
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-gray-700">
                                    @if(!$isGiftStore && $targetVertical === 'food')
                                        Net Serving / Dish Weight
                                    @elseif($targetVertical === 'services')
                                        Tools / Materials Weight (Optional)
                                    @elseif($targetVertical === 'used')
                                        Packaged Device Weight
                                    @else
                                        Package Weight (Per Piece)
                                    @endif
                                </label>
                                <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">
                                    @if(!$isGiftStore && $targetVertical === 'food')
                                        Portion Size
                                    @elseif($targetVertical === 'services')
                                        Equipment
                                    @elseif($targetVertical === 'used')
                                        Insured Box
                                    @else
                                        Per garment
                                    @endif
                                </span>
                            </div>
                            <div class="relative">
                                <input type="number" name="weight_grams" placeholder="e.g. 250" value="{{ old('weight_grams', $product->weight_grams) }}" min="0" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm pr-14">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                    <span class="text-gray-400 text-xs font-bold">grams</span>
                                </div>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1">
                                @if(!$isGiftStore && $targetVertical === 'food')
                                    Approximate fresh portion weight (e.g. 500g). Delivered via direct local hot runner.
                                @elseif($targetVertical === 'services')
                                    Estimated weight of diagnostic tools or replacement spares carried by technician.
                                @elseif($targetVertical === 'used')
                                    Weight of boxed device or gadget for insured transit shipping.
                                @else
                                    Weight of single packaged garment piece (e.g. 250g). Used for courier manifests & shipping labels.
                                @endif
                            </p>
                        </div>
                        
                        @if(!$isGiftStore && $targetVertical === 'food')
                            <div class="p-3 bg-amber-50/70 border border-amber-200/60 rounded-xl text-xs space-y-1">
                                <div class="font-bold text-amber-900 flex items-center gap-1.5">
                                    <span>🛡️</span> Fresh Food Quality Guarantee
                                </div>
                                <p class="text-[11px] text-amber-800">
                                    Perishable food is freshly prepared upon order and is non-returnable once safely delivered under FSSAI hygiene guidelines.
                                </p>
                            </div>
                            <input type="hidden" name="is_returnable" value="0">
                            <input type="hidden" name="return_window_days" value="0">
                        @else
                            <div class="pt-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_returnable" value="1" {{ old('is_returnable', $product->is_returnable) ? 'checked' : '' }} class="rounded border-gray-300 text-brand-sage focus:ring-brand-sage w-4 h-4">
                                    <span class="text-sm font-bold text-gray-700">
                                        @if($targetVertical === 'services')
                                            Provide 48-Hour Service Re-work Assurance
                                        @elseif($targetVertical === 'used')
                                            Allow Buyer Testing Warranty Return
                                        @else
                                            Allow Returns for this product
                                        @endif
                                    </span>
                                </label>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">
                                    @if($targetVertical === 'services')
                                        Assurance Window (Days)
                                    @elseif($targetVertical === 'used')
                                        Testing Warranty Window (Days)
                                    @else
                                        Return Window (Days)
                                    @endif
                                </label>
                                <input type="number" name="return_window_days" value="{{ old('return_window_days', $product->return_window_days ?? 7) }}" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Country of Origin</label>
                            <input type="text" name="country_of_origin" value="{{ old('country_of_origin', $product->country_of_origin ?? 'India') }}" class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-brand-sage text-sm">
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Sticky Bottom Mobile Action Bar -->
        <div class="sticky bottom-4 z-40 bg-white/95 backdrop-blur-md p-4 rounded-2xl border border-gray-200 shadow-xl flex items-center justify-between gap-3 mt-6">
            <a href="{{ route('vendor.products.index') }}" class="text-xs sm:text-sm font-semibold text-gray-500 hover:text-gray-900 px-3 py-2">
                Discard
            </a>
            <button type="submit" :disabled="isSubmitting || isImageProcessing" class="px-6 py-3 bg-brand-text text-white text-xs sm:text-sm font-bold rounded-xl shadow-md hover:bg-black disabled:opacity-60 transition-colors flex items-center gap-2 active:scale-95 cursor-pointer">
                <svg x-show="!isSubmitting && !isImageProcessing" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <svg x-show="isSubmitting || isImageProcessing" x-cloak class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                <span x-text="isImageProcessing ? 'Optimizing Photos...' : (isSubmitting ? 'Updating...' : 'Update Product')"></span>
            </button>
        </div>
    </form>
    
    <form id="deleteProductForm" action="{{ route('vendor.products.destroy', $product) }}" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>
    
    <script>
        function variantEngine() {
            const initialSizeGuide = @json($product->size_chart ?? null);

            return {
                vertical: @json($initVertical),
                listingType: @json($initListingType),
                customFields: @json($initCustomFields),
                verticalsList: @json($verticals ?? []),
                listingTypesList: @json($listingTypes ?? []),
                allCategoryFields: @json($categoryFields ?? []),

                get currentFields() {
                    return this.allCategoryFields[this.vertical] || [];
                },

                updateVertical(v) {
                    this.vertical = v;
                    if (this.verticalsList[v] && this.verticalsList[v].default_listing) {
                        this.listingType = this.verticalsList[v].default_listing;
                    }
                },

                productTitle: @js(old('title', $product->title ?? '')),
                categoryId: @js((string) old('category_id', $product->category_id)),
                basePrice: @js((string) old('base_price', $product->base_price !== null ? $product->base_price / 100 : '')),
                options: [],
                variants: @json($matrixSourceVariants->values()->all()),
                bulkPrice: '',
                bulkStock: '',
                isSubmitting: false,
                isImageProcessing: false,
                clientError: '',

                verticalType: @json($resolvedVerticalType),
                isLoadingSchema: false,
                availableColors: [
                    { name: 'Jet Black', hex: '#111827' },
                    { name: 'Pure White', hex: '#FFFFFF' },
                    { name: 'Navy Blue', hex: '#1E3A8A' },
                    { name: 'Ruby Crimson', hex: '#DC2626' },
                    { name: 'Forest Green', hex: '#15803D' },
                    { name: 'Maroon / Wine', hex: '#831843' },
                    { name: 'Mustard Yellow', hex: '#CA8A04' },
                    { name: 'Soft Blush Pink', hex: '#F472B6' },
                    { name: 'Slate Gray', hex: '#64748B' },
                    { name: 'Earthy Olive', hex: '#65A30D' }
                ],
                selectedColors: [],
                customColorName: '',
                customColorHex: '#111827',
                availableSizesList: <?php 
                    $vType = $vendorType ?? ($vendor?->vendor_type ?? 'clothing');
                    $sizesList = match($vType) {
                        'footwear' => ['UK 5', 'UK 6', 'UK 7', 'UK 8', 'UK 9', 'UK 10', 'UK 11', 'UK 12'],
                        'kirana', 'groceries' => ['100 g', '250 g', '500 g', '1 kg', '2 kg', '5 kg', '10 kg', '1 Packet', '1 Bottle', '1 Piece'],
                        'electronics' => ['4GB / 64GB', '6GB / 128GB', '8GB / 128GB', '8GB / 256GB', '12GB / 256GB', '16GB / 512GB', '16GB / 1TB'],
                        default => ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', 'Free Size'],
                    };
                    echo json_encode($sizesList);
                ?>,
                selectedSizes: [],
                customSizeName: '',
                fashionMatrixRows: @json($initialFashionRows),
                foodPortions: @json($initialFoodPortions),
                foodOptionGroups: @json($initialFoodOptionGroups),
                foodModifiers: @json($initialFoodModifiers),
                gigPackages: Object.assign({
                    basic: { tier: 'basic', title: 'Starter Concept', description: 'Core starter deliverable with basic asset package and essential setup.', delivery_days: 3, revisions: 1, features: { source_file: false, commercial_rights: false, high_resolution: true }, price: '' },
                    standard: { tier: 'standard', title: 'Standard Commercial', description: 'Recommended comprehensive deliverable with source files and standard revisions.', delivery_days: 5, revisions: 3, features: { source_file: true, commercial_rights: true, high_resolution: true }, price: '' },
                    premium: { tier: 'premium', title: 'Complete VIP Enterprise', description: 'Turnkey enterprise package with unlimited revisions, priority support, and full source assets.', delivery_days: 7, revisions: 99, features: { source_file: true, commercial_rights: true, high_resolution: true }, price: '' }
                }, @json($existingGigPackages ?? [])),
                enableRfq: @json($initEnableRfq),
                specs: Object.assign({
                    motor_hp: '',
                    cutting_thickness: '',
                    voltage: '415V Three Phase',
                    rpm: '',
                    automation_grade: 'Automatic / CNC',
                    weight_kg: '',
                    condition: 'Like New (Mint 10/10 Condition)',
                    purchase_year: '2023',
                    usage: '',
                    warranty: 'Active Brand Warranty'
                }, @json($existingSpecs ?? [])),
                b2bTiers: (@json($existingB2bTiers ?? [])).length > 0
                    ? @json($existingB2bTiers ?? [])
                    : [
                        { min_qty: 1, max_qty: 5, unit_price: '' },
                        { min_qty: 6, max_qty: 25, unit_price: '' }
                    ],
                serviceConfig: Object.assign({
                    duration_minutes: '60',
                    daily_slot_capacity: 6,
                    inclusions: ['Complete on-site inspection & diagnostic check', 'Standard service execution & clean handover'],
                    exclusions: ['Replacement hardware or consumable spares billed at actuals']
                }, @json($existingServiceConfig ?? [])),
                isNegotiable: @json($initIsNegotiable),

                get verticalTypeLabel() {
                    const labels = {
                        fashion_matrix: 'Fashion Matrix (Color × Size)',
                        food_portion: 'Food & Portion Pricing',
                        digital_gig: '3-Tier Digital Gig Packages',
                        b2b_machinery: 'B2B Machinery & Tiered RFQ',
                        service_booking: 'On-Demand Service Booking',
                        classified_asset: 'Pre-Owned & Condition Rating',
                        standard_retail: 'Standard Catalog Inventory'
                    };
                    return labels[this.verticalType] || 'Standard Inventory';
                },

                get verticalTypeDescription() {
                    const descs = {
                        fashion_matrix: 'Cartesian multi-axis matrix with zero-reload color hot-swapping and child SKUs.',
                        food_portion: 'Mutually exclusive portion sizes with optional customize add-on modifiers.',
                        digital_gig: 'Milestone tier breakdown (Basic, Standard, Premium) with turnaround timers.',
                        b2b_machinery: 'Tiered volume discount slabs (MOQ) and direct enterprise RFQ inquiry modal.',
                        service_booking: 'Transparent work inclusions, exclusions, duration, and daily customer slots.',
                        classified_asset: 'Strict single-unit inventory disclosure with buyer counter-offer negotiation.',
                        standard_retail: 'Standard SKU, inventory quantity, and default retail attributes.'
                    };
                    return descs[this.verticalType] || 'Standard product inventory and catalog attributes.';
                },


                sizeGuide: (initialSizeGuide && initialSizeGuide.type) ? initialSizeGuide : (
                    {!! json_encode($targetVertical === 'marketplace' ? [
                        'type' => 'shirt',
                        'title' => 'Shirt, Kurta & Top Size Guide',
                        'tip' => 'Measure around the fullest part of your chest. Length is measured from the shoulder point downwards.',
                        'columns' => ['Size', 'Chest (in)', 'Length (in)', 'Shoulder (in)', 'Sleeve (in)'],
                        'rows' => [
                            ['Size' => 'S (38)', 'Chest (in)' => '38', 'Length (in)' => '28', 'Shoulder (in)' => '17.5', 'Sleeve (in)' => '24.5'],
                            ['Size' => 'M (40)', 'Chest (in)' => '40', 'Length (in)' => '29', 'Shoulder (in)' => '18.0', 'Sleeve (in)' => '25.0'],
                            ['Size' => 'L (42)', 'Chest (in)' => '42', 'Length (in)' => '30', 'Shoulder (in)' => '18.5', 'Sleeve (in)' => '25.5'],
                            ['Size' => 'XL (44)', 'Chest (in)' => '44', 'Length (in)' => '31', 'Shoulder (in)' => '19.0', 'Sleeve (in)' => '26.0'],
                            ['Size' => 'XXL (46)', 'Chest (in)' => '46', 'Length (in)' => '31.5', 'Shoulder (in)' => '19.5', 'Sleeve (in)' => '26.5']
                        ]
                    ] : [
                        'type' => 'none',
                        'title' => '',
                        'tip' => '',
                        'columns' => [],
                        'rows' => []
                    ]) !!}
                ),

                presets: {
                    shirt: {
                        type: 'shirt',
                        title: 'Shirt, Kurta & Top Size Guide',
                        tip: 'Measure around the fullest part of your chest. Length is measured from the shoulder point downwards.',
                        columns: ['Size', 'Chest (in)', 'Length (in)', 'Shoulder (in)', 'Sleeve (in)'],
                        rows: [
                            { 'Size': 'S (38)', 'Chest (in)': '38', 'Length (in)': '28', 'Shoulder (in)': '17.5', 'Sleeve (in)': '24.5' },
                            { 'Size': 'M (40)', 'Chest (in)': '40', 'Length (in)': '29', 'Shoulder (in)': '18.0', 'Sleeve (in)': '25.0' },
                            { 'Size': 'L (42)', 'Chest (in)': '42', 'Length (in)': '30', 'Shoulder (in)': '18.5', 'Sleeve (in)': '25.5' },
                            { 'Size': 'XL (44)', 'Chest (in)': '44', 'Length (in)': '31', 'Shoulder (in)': '19.0', 'Sleeve (in)': '26.0' },
                            { 'Size': 'XXL (46)', 'Chest (in)': '46', 'Length (in)': '31.5', 'Shoulder (in)': '19.5', 'Sleeve (in)': '26.5' }
                        ]
                    },
                    jeans: {
                        type: 'jeans',
                        title: 'Jeans, Trousers & Pants Fit Guide',
                        tip: 'Measure around your natural waistline where your waistband sits. Inseam is from crotch to bottom hem.',
                        columns: ['Size', 'Waist (in)', 'Hip (in)', 'Length (in)', 'Thigh (in)'],
                        rows: [
                            { 'Size': '28', 'Waist (in)': '28', 'Hip (in)': '36', 'Length (in)': '39', 'Thigh (in)': '21' },
                            { 'Size': '30', 'Waist (in)': '30', 'Hip (in)': '38', 'Length (in)': '40', 'Thigh (in)': '22' },
                            { 'Size': '32', 'Waist (in)': '32', 'Hip (in)': '40', 'Length (in)': '40.5', 'Thigh (in)': '23' },
                            { 'Size': '34', 'Waist (in)': '34', 'Hip (in)': '42', 'Length (in)': '41', 'Thigh (in)': '24' },
                            { 'Size': '36', 'Waist (in)': '36', 'Hip (in)': '44', 'Length (in)': '41.5', 'Thigh (in)': '25' }
                        ]
                    },
                    kurti: {
                        type: 'kurti',
                        title: 'Kurti, Anarkali & Ethnic Wear Size Guide',
                        tip: 'For straight kurtis, select by bust measurement. If you prefer a looser drape, pick one size larger.',
                        columns: ['Size', 'Bust (in)', 'Waist (in)', 'Hip (in)', 'Length (in)'],
                        rows: [
                            { 'Size': 'S (36)', 'Bust (in)': '36', 'Waist (in)': '32', 'Hip (in)': '38', 'Length (in)': '42' },
                            { 'Size': 'M (38)', 'Bust (in)': '38', 'Waist (in)': '34', 'Hip (in)': '40', 'Length (in)': '43' },
                            { 'Size': 'L (40)', 'Bust (in)': '40', 'Waist (in)': '36', 'Hip (in)': '42', 'Length (in)': '43.5' },
                            { 'Size': 'XL (42)', 'Bust (in)': '42', 'Waist (in)': '38', 'Hip (in)': '44', 'Length (in)': '44' },
                            { 'Size': 'XXL (44)', 'Bust (in)': '44', 'Waist (in)': '40', 'Hip (in)': '46', 'Length (in)': '44' }
                        ]
                    },
                    saree: {
                        type: 'saree',
                        title: 'Saree & Drape Specification Guide',
                        tip: 'Free Size accommodates all heights and silhouettes. Unstitched blouse fabric can be tailored as desired.',
                        columns: ['Component', 'Length / Dimension', 'Specification'],
                        rows: [
                            { 'Component': 'Saree Length', 'Length / Dimension': '5.50 Meters', 'Specification': 'Full traditional drape' },
                            { 'Component': 'Blouse Piece', 'Length / Dimension': '0.80 Meters', 'Specification': 'Unstitched matching fabric' },
                            { 'Component': 'Saree Width', 'Length / Dimension': '44 Inches (1.1m)', 'Specification': 'Standard border fall width' }
                        ]
                    },
                    kids: {
                        type: 'kids',
                        title: 'Kids Apparel Age & Fit Guide',
                        tip: 'Children grow quickly; if your child is between age brackets, we recommend sizing up.',
                        columns: ['Age / Size', 'Chest (in)', 'Waist (in)', 'Height (cm)'],
                        rows: [
                            { 'Age / Size': '2-3 Years', 'Chest (in)': '21', 'Waist (in)': '20', 'Height (cm)': '92-98' },
                            { 'Age / Size': '4-5 Years', 'Chest (in)': '23', 'Waist (in)': '21', 'Height (cm)': '104-110' },
                            { 'Age / Size': '6-7 Years', 'Chest (in)': '25', 'Waist (in)': '22', 'Height (cm)': '116-122' },
                            { 'Age / Size': '8-9 Years', 'Chest (in)': '27', 'Waist (in)': '23.5', 'Height (cm)': '128-134' }
                        ]
                    },
                    none: {
                        type: 'none',
                        title: '',
                        tip: '',
                        columns: [],
                        rows: []
                    }
                },

                applyPreset(type) {
                    if (type === 'none') {
                        this.sizeGuide = { type: 'none', title: '', tip: '', columns: [], rows: [] };
                        return;
                    }
                    const preset = this.presets[type];
                    if (preset) {
                        this.sizeGuide = JSON.parse(JSON.stringify(preset));
                    }
                },

                addRow() {
                    const newRow = {};
                    this.sizeGuide.columns.forEach((col, idx) => {
                        newRow[col] = idx === 0 ? 'Custom' : '';
                    });
                    this.sizeGuide.rows.push(newRow);
                },

                removeRow(idx) {
                    this.sizeGuide.rows.splice(idx, 1);
                },

                addColumn() {
                    const colName = prompt('Enter measurement column name (e.g. Shoulder, Inseam, Sleeve):');
                    if (colName && colName.trim()) {
                        const name = colName.trim();
                        if (!this.sizeGuide.columns.includes(name)) {
                            this.sizeGuide.columns.push(name);
                            this.sizeGuide.rows.forEach(r => {
                                r[name] = '';
                            });
                        }
                    }
                },

                renameColumn(colIdx, newName) {
                    if (!newName || !newName.trim()) return;
                    const oldName = this.sizeGuide.columns[colIdx];
                    this.sizeGuide.columns[colIdx] = newName.trim();
                    this.sizeGuide.rows.forEach(r => {
                        r[newName.trim()] = r[oldName] || '';
                        delete r[oldName];
                    });
                },

                removeColumn(colIdx) {
                    if (this.sizeGuide.columns.length <= 1) return;
                    const colName = this.sizeGuide.columns[colIdx];
                    this.sizeGuide.columns.splice(colIdx, 1);
                    this.sizeGuide.rows.forEach(r => {
                        delete r[colName];
                    });
                },
                
                addTemplate(type) {
                    if (type === 'food_portions') {
                        this.options.push({ name: 'Portion', valuesString: '500g Handi, 1kg Family Handi, 2.5kg Party Pot', values: ['500g Handi', '1kg Family Handi', '2.5kg Party Pot'] });
                    } else if (type === 'food_plates') {
                        this.options.push({ name: 'Serving', valuesString: 'Half Plate, Full Plate', values: ['Half Plate', 'Full Plate'] });
                    } else if (type === 'food_combos') {
                        this.options.push({ name: 'Meal Set', valuesString: 'A La Carte, Combo with Drink & Fries, Executive Deluxe Thali', values: ['A La Carte', 'Combo with Drink & Fries', 'Executive Deluxe Thali'] });
                    } else if (type === 'food_spice') {
                        this.options.push({ name: 'Spice Level', valuesString: 'Mild, Medium Spicy, Extra Hot Awadhi', values: ['Mild', 'Medium Spicy', 'Extra Hot Awadhi'] });
                    } else if (type === 'service_bhk') {
                        this.options.push({ name: 'Home Size', valuesString: '1 BHK, 2 BHK, 3 BHK, 4 BHK / Villa', values: ['1 BHK', '2 BHK', '3 BHK', '4 BHK / Villa'] });
                    } else if (type === 'service_tier') {
                        this.options.push({ name: 'Service Plan', valuesString: 'Standard Clean, Deep Intensive Clean, Premium Sanitization', values: ['Standard Clean', 'Deep Intensive Clean', 'Premium Sanitization'] });
                    } else if (type === 'storage_sizes') {
                        this.options.push({ name: 'Storage / Spec', valuesString: '128 GB, 256 GB, 512 GB, 1 TB', values: ['128 GB', '256 GB', '512 GB', '1 TB'] });
                    } else if (type === 'adult_sizes') {
                        this.options.push({ name: 'Size', valuesString: 'S, M, L, XL, XXL', values: ['S', 'M', 'L', 'XL', 'XXL'] });
                    } else if (type === 'kids_sizes') {
                        this.options.push({ name: 'Age', valuesString: '2-3Y, 4-5Y, 6-7Y, 8-9Y', values: ['2-3Y', '4-5Y', '6-7Y', '8-9Y'] });
                    } else if (type === 'colors') {
                        this.options.push({ name: 'Color', valuesString: 'Red, Blue, Black', values: ['Red', 'Blue', 'Black'] });
                    }
                    this.generateVariants();
                },

                addOption() {
                    if (this.options.length < 3) {
                        this.options.push({ name: '', valuesString: '', values: [] });
                    }
                },
                removeOption(index) {
                    this.options.splice(index, 1);
                    this.generateVariants();
                },
                updateValues(index) {
                    this.options[index].values = this.options[index].valuesString
                        .split(',')
                        .map(v => v.trim())
                        .filter(v => v.length > 0);
                },
                generateVariants() {
                    const validOptions = this.options.filter(o => o.name.trim() !== '' && o.values.length > 0);
                    if (validOptions.length === 0) {
                        this.variants = [];
                        return;
                    }
                    
                    // Generate cartesian product
                    const combinations = validOptions.reduce((acc, curr) => {
                        if (acc.length === 0) return curr.values.map(v => [v]);
                        const newAcc = [];
                        acc.forEach(a => {
                            curr.values.forEach(v => {
                                newAcc.push([...a, v]);
                            });
                        });
                        return newAcc;
                    }, []);
                    
                    this.variants = combinations.map((combo, idx) => {
                        const name = combo.join(' / ');
                        // Preserve existing variants if they match name
                        const existing = this.variants.find(v => v.name === name);
                        if (existing) return existing;
                        
                        return {
                            name: name,
                            price: '', 
                            stock: 10,
                            sku: ''
                        };
                    });
                },
                removeVariant(index) {
                    this.variants.splice(index, 1);
                },
                applyBulk() {
                    this.variants.forEach(v => {
                        if (this.bulkPrice) v.price = this.bulkPrice;
                        if (this.bulkStock) v.stock = this.bulkStock;
                    });
                },

                init() {
                    if (this.fashionMatrixRows.length > 0) {
                        const colors = [];
                        const sizes = [];
                        this.fashionMatrixRows.forEach(r => {
                            if (r.color && !colors.some(c => c.name === r.color)) {
                                colors.push({ name: r.color, hex: r.color_hex || '#111827' });
                            }
                            if (r.size && !sizes.includes(r.size)) {
                                sizes.push(r.size);
                            }
                        });
                        this.selectedColors = colors;
                        this.selectedSizes = sizes;
                        colors.forEach(c => {
                            if (!this.availableColors.some(ac => ac.name === c.name)) {
                                this.availableColors.push(c);
                            }
                        });
                        sizes.forEach(s => {
                            if (!this.availableSizesList.includes(s)) {
                                this.availableSizesList.push(s);
                            }
                        });
                    }

                    this.$watch('categoryId', val => {
                        if (val) this.fetchCategoryBlueprint(val);
                    });
                },

                async fetchCategoryBlueprint(catId) {
                    if (!catId) return;
                    this.isLoadingSchema = true;
                    try {
                        const res = await fetch(`/api/vendor/category-attributes?category_id=${catId}`);
                        if (res.ok) {
                            const data = await res.json();
                            if (data.vertical_type) {
                                this.verticalType = data.vertical_type;
                            }
                            if (data.vertical_type === 'digital_gig' && data.default_packages && (!this.gigPackages.basic.price || this.gigPackages.basic.price === '')) {
                                this.gigPackages = data.default_packages;
                            }
                            if (data.vertical_type === 'food_portion' && data.default_modifiers && this.foodOptionGroups.length === 0) {
                                this.foodOptionGroups = [{
                                    name: 'Add-ons',
                                    selection_type: 'multi',
                                    is_required: false,
                                    min_selections: 0,
                                    max_selections: null,
                                    options: (data.default_modifiers || []).map(m => ({
                                        modifier_name: m.modifier_name || m.name || '',
                                        price_delta: parseFloat(m.price_delta || 0),
                                        is_available: m.is_available !== false,
                                        is_default: !!m.is_default
                                    }))
                                }];
                            }
                        }
                    } catch (e) {
                        console.error('Error fetching category blueprint:', e);
                    } finally {
                        this.isLoadingSchema = false;
                    }
                },

                toggleColor(col) {
                    const idx = this.selectedColors.findIndex(c => c.name.toLowerCase() === col.name.toLowerCase());
                    if (idx > -1) {
                        this.selectedColors.splice(idx, 1);
                    } else {
                        this.selectedColors.push({ name: col.name, hex: col.hex });
                    }
                    this.generateFashionMatrix();
                },

                isColorSelected(name) {
                    return this.selectedColors.some(c => c.name.toLowerCase() === name.toLowerCase());
                },

                addCustomColor() {
                    if (!this.customColorName || !this.customColorName.trim()) return;
                    const name = this.customColorName.trim();
                    const hex = this.customColorHex || '#111827';
                    if (!this.availableColors.some(c => c.name.toLowerCase() === name.toLowerCase())) {
                        this.availableColors.push({ name, hex });
                    }
                    if (!this.isColorSelected(name)) {
                        this.selectedColors.push({ name, hex });
                    }
                    this.customColorName = '';
                    this.generateFashionMatrix();
                },

                toggleSize(sz) {
                    const idx = this.selectedSizes.indexOf(sz);
                    if (idx > -1) {
                        this.selectedSizes.splice(idx, 1);
                    } else {
                        this.selectedSizes.push(sz);
                    }
                    this.generateFashionMatrix();
                },

                addCustomSize() {
                    if (!this.customSizeName || !this.customSizeName.trim()) return;
                    const sz = this.customSizeName.trim();
                    if (!this.availableSizesList.includes(sz)) {
                        this.availableSizesList.push(sz);
                    }
                    if (!this.selectedSizes.includes(sz)) {
                        this.selectedSizes.push(sz);
                    }
                    this.customSizeName = '';
                    this.generateFashionMatrix();
                },

                generateFashionMatrix() {
                    if (this.selectedColors.length === 0 || this.selectedSizes.length === 0) {
                        this.fashionMatrixRows = [];
                        return;
                    }

                    const rows = [];
                    const prefix = (this.productTitle ? this.productTitle.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, '') : 'PRD') || 'PRD';

                    this.selectedColors.forEach(col => {
                        this.selectedSizes.forEach(sz => {
                            const cleanCol = col.name.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, '');
                            const cleanSz = sz.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
                            const sku = `${prefix}-${cleanCol}-${cleanSz}`;

                            const existing = this.fashionMatrixRows.find(r => r.color === col.name && r.size === sz);
                            rows.push(existing || {
                                color: col.name,
                                color_hex: col.hex,
                                size: sz,
                                sku: sku,
                                price: this.basePrice || '',
                                stock: 10,
                                image_url: ''
                            });
                        });
                    });

                    this.fashionMatrixRows = rows;
                },

                applyFashionBulk() {
                    this.fashionMatrixRows.forEach(r => {
                        if (this.bulkPrice) r.price = this.bulkPrice;
                        if (this.bulkStock !== '') r.stock = this.bulkStock;
                    });
                },

                removeFashionRow(idx) {
                    this.fashionMatrixRows.splice(idx, 1);
                },

                addFoodPortion() {
                    this.foodPortions.push({ name: '', price: '', stock: 50 });
                },

                removeFoodPortion(idx) {
                    if (this.foodPortions.length > 1) {
                        this.foodPortions.splice(idx, 1);
                    }
                },

                addFoodModifier() {
                    this.addQuickAddonOption('', '');
                },

                removeFoodModifier(idx) {
                    this.foodModifiers.splice(idx, 1);
                },

                addFoodOptionGroup(selectionType = 'multi') {
                    const isSingle = selectionType === 'single';
                    this.foodOptionGroups.push({
                        name: isSingle ? 'Choice of Preparation' : 'Add-ons',
                        selection_type: selectionType,
                        is_required: isSingle,
                        min_selections: isSingle ? 1 : 0,
                        max_selections: isSingle ? 1 : null,
                        options: [{ modifier_name: '', price_delta: 0, is_available: true, is_default: isSingle }]
                    });
                },

                removeFoodOptionGroup(gIdx) {
                    this.foodOptionGroups.splice(gIdx, 1);
                },

                addFoodOptionToGroup(gIdx, name = '', delta = 0) {
                    if (!this.foodOptionGroups[gIdx]) return;
                    this.foodOptionGroups[gIdx].options.push({
                        modifier_name: name,
                        price_delta: delta,
                        is_available: true,
                        is_default: false
                    });
                },

                removeFoodOptionFromGroup(gIdx, oIdx) {
                    if (!this.foodOptionGroups[gIdx]) return;
                    this.foodOptionGroups[gIdx].options.splice(oIdx, 1);
                },

                addQuickAddonOption(name, delta = 20) {
                    let group = this.foodOptionGroups.find(g => (g.name || '').toLowerCase() === 'add-ons');
                    if (!group) {
                        group = {
                            name: 'Add-ons',
                            selection_type: 'multi',
                            is_required: false,
                            min_selections: 0,
                            max_selections: null,
                            options: []
                        };
                        this.foodOptionGroups.push(group);
                    }
                    group.options.push({
                        modifier_name: name || '',
                        price_delta: delta,
                        is_available: true,
                        is_default: false
                    });
                },

                addB2bTier() {
                    const last = this.b2bTiers[this.b2bTiers.length - 1];
                    const min = last ? (parseInt(last.max_qty) || 1) + 1 : 1;
                    const max = min + 50;
                    this.b2bTiers.push({ min_qty: min, max_qty: max, unit_price: '' });
                },

                removeB2bTier(idx) {
                    if (this.b2bTiers.length > 1) {
                        this.b2bTiers.splice(idx, 1);
                    }
                },

                addInclusion() {
                    this.serviceConfig.inclusions.push('');
                },

                removeInclusion(idx) {
                    this.serviceConfig.inclusions.splice(idx, 1);
                },

                addExclusion() {
                    this.serviceConfig.exclusions.push('');
                },

                removeExclusion(idx) {
                    this.serviceConfig.exclusions.splice(idx, 1);
                },

                showClientError(msg) {
                    this.clientError = msg;
                    const banner = document.getElementById('editErrorBanner');
                    if (banner) {
                        banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                },

                async submitEditForm(e) {
                    if (this.isSubmitting) return;
                    const formEl = e?.target || document.getElementById('editProductForm');
                    this.clientError = '';

                    if (window.__k71EditMedia && typeof window.__k71EditMedia.waitAndSync === 'function') {
                        const mediaErr = await window.__k71EditMedia.waitAndSync();
                        if (mediaErr) {
                            this.showClientError(mediaErr);
                            return;
                        }
                    }

                    const titleVal = (this.productTitle || formEl?.querySelector('[name="title"]')?.value || '').trim();
                    if (!titleVal) {
                        this.showClientError('Please enter a Product Title.');
                        return;
                    }
                    if (!this.categoryId) {
                        this.showClientError('Please select a Category.');
                        return;
                    }

                    const descVal = (formEl?.querySelector('[name="description"]')?.value || '').trim();
                    if (!descVal) {
                        this.showClientError('Please enter a Product Description.');
                        return;
                    }

                    const priceNum = parseFloat(this.basePrice);
                    const allowZeroPrice = ['enquiry', 'quote_only', 'contact_seller'].includes(this.listingType) || this.verticalType === 'b2b_machinery';
                    if (this.basePrice === '' || isNaN(priceNum) || (!allowZeroPrice && priceNum <= 0) || (allowZeroPrice && priceNum < 0)) {
                        this.showClientError(allowZeroPrice ? 'Please enter a valid price (0 or greater).' : 'Please enter a valid Selling Price greater than ₹0.');
                        return;
                    }

                    const stockRaw = formEl?.querySelector('[name="total_stock"]')?.value ?? '';
                    const stockNum = parseInt(stockRaw, 10);
                    if (stockRaw === '' || isNaN(stockNum) || stockNum < 0) {
                        this.showClientError('Please enter a valid stock quantity (0 or greater).');
                        return;
                    }

                    const hsnVal = (formEl?.querySelector('[name="hsn_code"]')?.value || '').trim();
                    if (hsnVal.length > 8) {
                        this.showClientError('HSN / SAC code must be at most 8 characters.');
                        return;
                    }

                    const baseP = priceNum || 0;
                    if (Array.isArray(this.fashionMatrixRows) && this.fashionMatrixRows.length) {
                        this.fashionMatrixRows.forEach(r => {
                            if (r.price === '' || r.price === null || parseFloat(r.price) < 0 || (parseFloat(r.price) <= 10 && baseP > 50)) {
                                r.price = this.basePrice;
                            }
                        });
                    }
                    if (Array.isArray(this.foodPortions) && this.foodPortions.length) {
                        this.foodPortions.forEach(p => {
                            if (p.price === '' || p.price === null || parseFloat(p.price) < 0 || (parseFloat(p.price) <= 10 && baseP > 50)) {
                                p.price = this.basePrice;
                            }
                        });
                    }

                    this.isSubmitting = true;
                    this.$nextTick(() => {
                        if (window.__k71EditMedia && typeof window.__k71EditMedia.syncFiles === 'function') {
                            window.__k71EditMedia.syncFiles();
                        }
                        formEl.submit();
                    });
                }
            }
        }

        function editMediaGalleryEngine(initialImages = []) {
            return {
                items: (initialImages || []).map(img => ({
                    id: img.id,
                    isExisting: true,
                    url: img.url,
                    name: img.name || 'Photo'
                })),
                deletedIds: [],
                isDragging: false,
                isProcessingImages: false,
                pendingTasks: 0,
                _imagePromises: [],
                _lastError: '',

                init() {
                    this.syncFiles();
                    window.__k71EditMedia = {
                        syncFiles: () => this.syncFiles(),
                        waitAndSync: async () => {
                            if (this._imagePromises.length > 0) {
                                this.updateProcessingState();
                                await Promise.allSettled(this._imagePromises);
                                this._imagePromises = [];
                                this.updateProcessingState();
                            }
                            this.syncFiles();
                            const err = this._lastError;
                            this._lastError = '';
                            return err;
                        }
                    };
                },

                updateProcessingState() {
                    this.isProcessingImages = this.pendingTasks > 0;
                    window.dispatchEvent(new CustomEvent('edit-images-state', {
                        detail: { processing: this.isProcessingImages }
                    }));
                },

                isLikelyImage(file) {
                    if (!file) return false;
                    if (file.type && file.type.startsWith('image/')) return true;
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    return ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'heic', 'heif', 'bmp'].includes(ext);
                },

                async optimizeImageFile(file) {
                    const typeLower = (file.type || '').toLowerCase();
                    if (typeLower === 'image/gif' && file.size <= 14 * 1024 * 1024) {
                        return file;
                    }
                    const standardWebTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                    const needsCompression = file.size > 1.2 * 1024 * 1024 || !standardWebTypes.includes(typeLower);
                    if (!needsCompression) {
                        return file;
                    }

                    try {
                        let source = null;
                        let width = 0;
                        let height = 0;
                        let objectUrl = null;

                        if (typeof createImageBitmap === 'function') {
                            try {
                                source = await createImageBitmap(file);
                                width = source.width;
                                height = source.height;
                            } catch (err) {
                                source = null;
                            }
                        }

                        if (!source) {
                            objectUrl = URL.createObjectURL(file);
                            source = await new Promise((resolve, reject) => {
                                const img = new Image();
                                img.onload = () => resolve(img);
                                img.onerror = () => reject(new Error('Image decode failed'));
                                img.src = objectUrl;
                            });
                            width = source.naturalWidth || source.width;
                            height = source.naturalHeight || source.height;
                        }

                        const maxDim = 1800;
                        let targetW = width || 1200;
                        let targetH = height || 1200;
                        if (targetW > maxDim || targetH > maxDim) {
                            const ratio = Math.min(maxDim / targetW, maxDim / targetH);
                            targetW = Math.max(1, Math.round(targetW * ratio));
                            targetH = Math.max(1, Math.round(targetH * ratio));
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = targetW;
                        canvas.height = targetH;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, targetW, targetH);
                        ctx.drawImage(source, 0, 0, targetW, targetH);

                        if (source && typeof source.close === 'function') {
                            source.close();
                        }
                        if (objectUrl) {
                            URL.revokeObjectURL(objectUrl);
                        }

                        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.85));
                        if (blob) {
                            const baseName = (file.name || 'photo').replace(/\.[^.]+$/, '');
                            return new File([blob], baseName + '.jpg', {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                        }
                    } catch (e) {
                        // Fallback to original file if browser canvas cannot decode format
                    }

                    return file;
                },

                handleFiles(fileList) {
                    const list = Array.from(fileList || []);
                    if (list.length === 0) return;
                    this._lastError = '';

                    list.forEach((file) => {
                        if (!this.isLikelyImage(file)) {
                            this._lastError = `"${file.name}" is not a supported image file.`;
                            return;
                        }
                        if (file.size > 50 * 1024 * 1024) {
                            this._lastError = `"${file.name}" exceeds the 50MB raw image limit.`;
                            return;
                        }

                        const typeLower = (file.type || '').toLowerCase();
                        const standardWebTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                        const needsAsyncOptimize = (file.size > 1.2 * 1024 * 1024 || !standardWebTypes.includes(typeLower)) && !(typeLower === 'image/gif' && file.size <= 14 * 1024 * 1024);

                        if (!needsAsyncOptimize) {
                            this.items.push({
                                id: 'new_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9),
                                isExisting: false,
                                file: file,
                                url: URL.createObjectURL(file),
                                name: file.name
                            });
                            this.syncFiles();
                            return;
                        }

                        this.pendingTasks++;
                        this.updateProcessingState();
                        const p = this.optimizeImageFile(file).then((finalFile) => {
                            if (finalFile.size > 14.5 * 1024 * 1024) {
                                this._lastError = `"${file.name}" is still too large after optimization. Please select a smaller image.`;
                                return;
                            }
                            this.items.push({
                                id: 'new_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9),
                                isExisting: false,
                                file: finalFile,
                                url: URL.createObjectURL(finalFile),
                                name: finalFile.name
                            });
                            this.syncFiles();
                        }).finally(() => {
                            this.pendingTasks = Math.max(0, this.pendingTasks - 1);
                            this.updateProcessingState();
                        });

                        this._imagePromises.push(p);
                    });
                },

                remove(index) {
                    const item = this.items[index];
                    if (item.isExisting) {
                        this.deletedIds.push(item.id);
                    }
                    this.items.splice(index, 1);
                    this.syncFiles();
                },

                moveLeft(index) {
                    if (index <= 0) return;
                    const item = this.items.splice(index, 1)[0];
                    this.items.splice(index - 1, 0, item);
                    this.syncFiles();
                },

                moveRight(index) {
                    if (index >= this.items.length - 1) return;
                    const item = this.items.splice(index, 1)[0];
                    this.items.splice(index + 1, 0, item);
                    this.syncFiles();
                },

                makeCover(index) {
                    if (index === 0) return;
                    const item = this.items.splice(index, 1)[0];
                    this.items.unshift(item);
                    this.syncFiles();
                },

                syncFiles() {
                    try {
                        const dt = new DataTransfer();
                        let newCounter = 0;
                        this.items.forEach(item => {
                            if (!item.isExisting && item.file) {
                                item.newIndex = newCounter++;
                                dt.items.add(item.file);
                            }
                        });
                        const input = document.getElementById('images-input');
                        if (input) {
                            input.files = dt.files;
                        }
                    } catch (e) {
                        console.error('DataTransfer sync error', e);
                    }
                }
            }
        }
    </script>
</x-layouts.vendor>
