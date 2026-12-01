<x-layouts.public title="Order {{ $order->order_number }}" :fullWidth="true">
    <div x-data="{ showCancelModal: false }">
        <!-- Grail Obsidian Order Dossier Hero -->
        <section class="grail-hero-band text-[#EFE9F2] border-b border-white/10">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10 sm:pt-9 sm:pb-12">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <a href="{{ route('orders.index') }}" class="text-xs font-bold text-[#ECD2F3] hover:text-white inline-flex items-center gap-1.5 mb-2.5 transition-colors uppercase tracking-[0.14em]">
                            ← Back to My Orders
                        </a>
                        <h1 class="grail-display text-[clamp(1.85rem,4vw,2.75rem)] font-bold text-white tracking-tight">Order {{ $order->order_number }}</h1>
                        <p class="text-sm text-white/65 mt-1">Placed on {{ $order->created_at->format('F d, Y · h:i A') }}</p>
                    </div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <a href="{{ route('orders.invoice', $order) }}" target="_blank" 
                           class="inline-flex items-center gap-2 rounded-full bg-white text-[#1A1018] hover:bg-[#ECD2F3] px-4 py-2.5 text-xs font-bold shadow-sm transition-colors">
                            <svg class="w-4 h-4 text-[#623562]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Download Invoice</span>
                        </a>

                        @php
                            $canCancel = $order->canCustomerCancel() && ($order->vendor?->settings?->allow_customer_cancellation ?? true);
                        @endphp
                        @if($canCancel)
                            <button type="button" @click="showCancelModal = true" class="px-4 py-2.5 rounded-full text-xs font-bold text-rose-300 hover:bg-rose-500/20 border border-rose-400/30 transition-colors cursor-pointer">
                                Cancel Order
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- Grail Stone Sheet -->
        <div class="grail-sheet -mt-4 sm:-mt-5 rounded-t-[28px] sm:rounded-t-[36px] min-h-screen">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-24">

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center gap-3 shadow-xs">
                <span class="text-emerald-600 font-bold">✓</span>
                <p class="font-medium text-sm">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center gap-3 shadow-xs">
                <span class="text-rose-600 font-bold">!</span>
                <p class="font-medium text-sm">{{ session('error') }}</p>
            </div>
        @endif

        @php
            $isOutForDelivery = ($order->shipment && $order->shipment->status === 'out_for_delivery') || ($order->status === 'out_for_delivery');
            $isDelivered = ($order->status === 'delivered') || ($order->shipment && $order->shipment->status === 'delivered');

            $statusStep = match($order->status) {
                'pending' => 1,
                'processing' => 2,
                'ready_for_pickup', 'shipped', 'out_for_delivery' => 3,
                'delivered' => 4,
                default => 0,
            };
            if ($isDelivered) {
                $statusStep = 4;
            }
        @endphp

        <!-- Main Card -->
        <div class="bg-white rounded-[28px] border border-black/8 shadow-[0_12px_36px_rgba(26,16,24,0.06)] overflow-hidden mb-6">
            <!-- Header Strip -->
            <div class="bg-[#FAF8F5] px-6 py-4 border-b border-black/6 flex items-center justify-between">
                <div class="flex items-center gap-2 text-xs">
                    <span class="text-[#7A6B78] font-medium">Sold by</span>
                    @if($order->vendor)
                        <a href="{{ $order->vendor->storefront_url }}" class="font-bold text-[#1A1018] hover:text-[#623562] underline decoration-dotted">
                            {{ $order->vendor->shop_name }}
                        </a>
                    @else
                        <span class="font-bold text-[#1A1018]">K71 Direct Store</span>
                    @endif
                </div>
                <div>
                    @if($isDelivered)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            ✓ Delivered
                        </span>
                    @elseif($isOutForDelivery)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 shadow-2xs">
                            <span class="relative flex h-2 w-2">
                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                              <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-600"></span>
                            </span>
                            🛵 Out for Delivery
                        </span>
                    @elseif($order->status === 'ready_for_pickup')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            {{ $order->isFoodTakeaway() ? '🥡 Ready for Pickup' : '🍳 Packed & Ready' }}
                        </span>
                    @elseif($order->status === 'shipped')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#F8EFFA] text-[#623562] border border-[#ECD2F3]">
                            Shipped · In Transit
                        </span>
                    @elseif($order->status === 'processing')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                            Processing · Packing
                        </span>
                    @elseif($order->status === 'pending')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            Pending Verification
                        </span>
                    @elseif($order->status === 'cancelled')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            ✕ Cancelled
                        </span>
                    @endif
                </div>
            </div>

            <!-- Stepper -->
            @if($order->status !== 'cancelled')
                @if($order->isFoodOrder())
                    <!-- Dedicated Food Culinary Live Stepper -->
                    <div class="px-6 sm:px-8 pt-6 pb-5 border-b border-orange-100 bg-gradient-to-b from-orange-50/40 to-white">
                        <!-- Food ETA / Status Banner -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 p-4 rounded-2xl bg-white border border-orange-200/80 shadow-xs">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-[#ea580c] text-white flex items-center justify-center text-lg font-bold shadow-md shadow-orange-500/20">
                                    {{ $isDelivered ? '🍽️' : ($isOutForDelivery ? '🛵' : ($order->status === 'ready_for_pickup' ? '🥡' : '🍳')) }}
                                </div>
                                <div>
                                    <h3 class="text-sm font-black text-stone-900">
                                        {{ $isDelivered ? ($order->isFoodTakeaway() ? 'Order Picked Up & Completed!' : 'Order Delivered!') : ($isOutForDelivery ? 'Out for Doorstep Delivery' : ($order->status === 'ready_for_pickup' ? ($order->isFoodTakeaway() ? 'Ready for Self Pickup!' : 'Packed & Ready for Dispatch') : ($order->status === 'processing' ? 'Kitchen is Cooking your Meal' : 'Order Placed & Confirmed'))) }}
                                    </h3>
                                    <p class="text-xs text-stone-500">
                                        @if($isDelivered)
                                            {{ $order->isFoodTakeaway() ? 'Picked up' : 'Delivered' }} {{ $order->delivered_at ? 'at ' . $order->delivered_at->format('h:i A') : '' }}. Enjoy your meal!
                                        @elseif($order->estimated_delivery_time)
                                            Estimated {{ $order->isFoodTakeaway() ? 'Pickup' : 'Delivery' }}: {{ $order->estimated_delivery_time->format('h:i A') }}
                                        @elseif($order->vendor?->settings?->avg_prep_time_mins)
                                            Kitchen preparation time: ~{{ (int) $order->vendor->settings->avg_prep_time_mins }} mins
                                        @else
                                            Freshly prepared to order at {{ $order->vendor?->shop_name ?? 'the kitchen' }}
                                        @endif
                                    </p>
                                    @if($order->isFoodTakeaway() && $order->pickup_code)
                                        <div class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-900">
                                            <span>Counter Pickup Code:</span>
                                            <span class="font-mono font-black tracking-widest text-sm select-all">{{ $order->pickup_code }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <form action="{{ route('food.reorder', $order->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-50 border border-[#ea580c] text-[#ea580c] hover:bg-[#ea580c] hover:text-white text-xs font-black transition active:scale-95 shadow-xs flex items-center gap-1.5 cursor-pointer">
                                        <span>🔄</span>
                                        <span>1-Click Reorder</span>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- 4-Stage Food Stepper -->
                        <div class="grid grid-cols-4 gap-2 relative">
                            <div class="absolute top-3.5 left-6 right-6 h-1 bg-stone-100 -z-0"></div>
                            <div class="absolute top-3.5 left-6 h-1 bg-[#ea580c] -z-0 transition-all duration-500" 
                                 style="width: {{ $isDelivered ? '92%' : (($isOutForDelivery || $order->status === 'ready_for_pickup' || $statusStep >= 3) ? '70%' : ($statusStep >= 2 ? '38%' : '5%')) }};"></div>

                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black shadow-xs {{ $statusStep >= 1 ? 'bg-[#ea580c] text-white ring-4 ring-orange-100' : 'bg-stone-100 text-stone-400' }}">✓</div>
                                <span class="text-[11px] font-bold text-stone-900 mt-2">Placed</span>
                            </div>
                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black shadow-xs {{ $statusStep >= 2 ? 'bg-[#ea580c] text-white ring-4 ring-orange-100' : 'bg-stone-100 text-stone-400' }}">{{ $statusStep >= 2 ? '✓' : '2' }}</div>
                                <span class="text-[11px] font-bold {{ $statusStep >= 2 ? 'text-stone-900' : 'text-stone-400' }} mt-2">Cooking</span>
                            </div>
                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black shadow-xs {{ $statusStep >= 3 ? ($isOutForDelivery ? 'bg-amber-500 text-white ring-4 ring-amber-100 animate-bounce' : 'bg-[#ea580c] text-white ring-4 ring-orange-100') : 'bg-stone-100 text-stone-400' }}">
                                    {{ $isOutForDelivery ? '🛵' : ($statusStep >= 3 ? '✓' : '3') }}
                                </div>
                                <span class="text-[11px] font-bold {{ $isOutForDelivery ? 'text-amber-800 font-black' : ($statusStep >= 3 ? 'text-stone-900' : 'text-stone-400') }} mt-2">
                                    {{ $order->isFoodTakeaway() ? 'Ready for Pickup' : 'Out for Delivery' }}
                                </span>
                            </div>
                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black shadow-xs {{ $statusStep >= 4 ? 'bg-emerald-600 text-white ring-4 ring-emerald-100' : 'bg-stone-100 text-stone-400' }}">{{ $statusStep >= 4 ? '✓' : '4' }}</div>
                                <span class="text-[11px] font-bold {{ $statusStep >= 4 ? 'text-emerald-700' : 'text-stone-400' }} mt-2">Delivered</span>
                            </div>
                        </div>

                        @if($order->kitchen_notes)
                            <div class="mt-5 p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-amber-900 flex items-center gap-2">
                                <span>📝</span>
                                <span><strong>Special Kitchen Request:</strong> {{ $order->kitchen_notes }}</span>
                            </div>
                        @endif

                        @if($order->allergy_notes)
                            <div class="mt-2 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900 flex items-center gap-2">
                                <span>⚠️</span>
                                <span><strong>Allergy Warning:</strong> {{ $order->allergy_notes }} @if($order->allergy_acknowledged_at)<em class="text-emerald-700 font-semibold">(Acknowledged by kitchen)</em>@endif</span>
                            </div>
                        @endif

                        @if($order->table)
                            <div class="mt-2 p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 flex items-center justify-between gap-2">
                                <span>🪑 <strong>Dine-In Table:</strong> {{ $order->table->label }}</span>
                                <a href="{{ route('food.table.scan', $order->table->qr_token) }}" class="font-bold underline">Open Table Hub →</a>
                            </div>
                        @endif

                        <div x-data="{ liveStage: @js($order->food_fulfillment_stage ?? $order->status) }"
                             x-init="setInterval(() => { fetch('{{ route('food.orders.live', $order->id) }}').then(r => r.ok ? r.json() : null).then(d => { if(d && d.success) liveStage = d.food_fulfillment_stage || d.status; }).catch(()=>{}); }, 10000)"
                             class="mt-3 text-[11px] font-semibold text-stone-500 flex items-center justify-between">
                            <span>Kitchen Stage: <strong class="uppercase text-stone-800" x-text="String(liveStage).replace('_', ' ')"></strong></span>
                            @if($order->is_scheduled && $order->scheduled_for)
                                <span>Scheduled For: <strong class="text-stone-800">{{ $order->scheduled_for->format('d M, h:i A') }}</strong></span>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="px-6 sm:px-8 pt-6 pb-4 border-b border-black/6 bg-white">
                        <div class="grid grid-cols-4 gap-2 relative">
                            <div class="absolute top-3.5 left-4 right-4 h-1 bg-[#F4F1EC] -z-0"></div>
                            <div class="absolute top-3.5 left-4 h-1 bg-[#1A1018] -z-0 transition-all duration-500" 
                                 style="width: {{ $isOutForDelivery ? '82%' : match((int)$statusStep) { 1 => '10%', 2 => '38%', 3 => '70%', 4 => '96%', default => '0%' } }};"></div>

                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shadow-2xs {{ $statusStep >= 1 ? 'bg-[#1A1018] text-[#ECD2F3] ring-4 ring-white' : 'bg-[#F4F1EC] text-[#7A6B78]' }}">✓</div>
                                <span class="text-[11px] font-bold text-[#1A1018] mt-1.5">Confirmed</span>
                            </div>
                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shadow-2xs {{ $statusStep >= 2 ? 'bg-[#1A1018] text-[#ECD2F3] ring-4 ring-white' : 'bg-[#F4F1EC] text-[#7A6B78]' }}">{{ $statusStep >= 2 ? '✓' : '2' }}</div>
                                <span class="text-[11px] font-bold {{ $statusStep >= 2 ? 'text-[#1A1018]' : 'text-[#7A6B78]' }} mt-1.5">Packing</span>
                            </div>
                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shadow-2xs {{ $statusStep >= 3 ? ($isOutForDelivery ? 'bg-amber-600 text-white ring-4 ring-amber-100' : 'bg-[#1A1018] text-[#ECD2F3] ring-4 ring-white') : 'bg-[#F4F1EC] text-[#7A6B78]' }}">
                                    {{ $isOutForDelivery ? '🛵' : ($statusStep >= 3 ? '✓' : '3') }}
                                </div>
                                <span class="text-[11px] font-bold {{ $isOutForDelivery ? 'text-amber-800' : ($statusStep >= 3 ? 'text-[#1A1018]' : 'text-[#7A6B78]') }} mt-1.5">
                                    {{ $isOutForDelivery ? 'Out for Delivery' : 'Shipped' }}
                                </span>
                            </div>
                            <div class="flex flex-col items-center text-center relative z-10">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shadow-2xs {{ $statusStep >= 4 ? 'bg-emerald-600 text-white ring-4 ring-white' : 'bg-[#F4F1EC] text-[#7A6B78]' }}">{{ $statusStep >= 4 ? '✓' : '4' }}</div>
                                <span class="text-[11px] font-bold {{ $statusStep >= 4 ? 'text-emerald-700' : 'text-[#7A6B78]' }} mt-1.5">Delivered</span>
                            </div>
                        </div>
                    </div>
                @endif
            @endif

            <!-- Items -->
            <div class="p-6 sm:p-8 space-y-4">
                @foreach($order->items as $item)
                    <div class="flex items-center gap-4 sm:gap-5 pb-4 border-b border-black/6 last:border-b-0 last:pb-0">
                        <div class="w-18 h-22 sm:w-20 sm:h-24 bg-[#F4F1EC] rounded-2xl overflow-hidden shrink-0 border border-black/8 shadow-2xs">
                            @if($item->product)
                                <img src="{{ $item->product->primary_image_url }}" 
                                     alt="{{ $item->product->title ?? 'Product' }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null; this.src='{{ asset('images/product-placeholder.svg') }}';">
                            @else
                                <img src="{{ asset('images/product-placeholder.svg') }}" 
                                     alt="Product"
                                     class="w-full h-full object-cover">
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-sm sm:text-base text-[#1A1018] truncate">{{ $item->product?->title ?? $item->snapshot['title'] ?? 'Product' }}</h4>
                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <span class="bg-[#F4F1EC] text-[#1A1018] px-2.5 py-0.5 rounded-full text-xs font-medium">{{ $item->variant?->sku ?? $item->snapshot['variant_sku'] ?? 'Standard' }}</span>
                                <span class="text-xs text-[#7A6B78] font-medium">Qty: {{ $item->quantity }}</span>
                            </div>
                            @if(!empty($item->selected_modifiers_json))
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @foreach($item->selected_modifiers_json as $mod)
                                        <span class="text-[10px] text-amber-800 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 font-medium">
                                            + {{ $mod['name'] }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            @if(!empty($item->special_instructions))
                                <p class="mt-1.5 text-[11px] text-orange-900 bg-orange-50/80 border border-orange-200/70 rounded-lg px-2.5 py-1 inline-block">
                                    <strong>Note:</strong> {{ $item->special_instructions }}
                                </p>
                            @endif

                            @php
                                $customData = $item->customization_data ?? $item->meta_json['gift_customization'] ?? $item->snapshot['gift_customization'] ?? null;
                            @endphp
                            @if(!empty($customData) && is_array($customData))
                                <div class="mt-2 p-2.5 bg-purple-50/75 border border-purple-200/80 rounded-xl text-xs space-y-1">
                                    <div class="font-bold text-purple-900 flex items-center gap-1.5 text-[11px]">
                                        <span>🎁 Personalized Gift</span>
                                    </div>
                                    @if(!empty($customData['custom_text']))
                                        <div class="text-[#1A1018]">
                                            <span class="text-[#1A1018]/60">Custom Text:</span>
                                            <strong class="text-purple-950 font-serif">"{{ $customData['custom_text'] }}"</strong>
                                        </div>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-[#1A1018]/70">
                                        @if(!empty($customData['font']))
                                            <span>Style: <strong>{{ $customData['font'] }}</strong></span>
                                        @endif
                                        @if(!empty($customData['color']))
                                            <span>Color: <strong>{{ $customData['color'] }}</strong></span>
                                        @endif
                                        @if(!empty($customData['gift_wrap']))
                                            <span class="text-emerald-700 font-semibold">🎀 Gift Wrap</span>
                                        @endif
                                    </div>
                                    @if(!empty($customData['photo_url']))
                                        <div class="pt-0.5 flex items-center gap-2">
                                            <img src="{{ $customData['photo_url'] }}" alt="Personalized Photo" class="w-7 h-7 rounded object-cover border border-purple-200">
                                            <span class="text-[11px] text-purple-800">Your Photo Uploaded</span>
                                        </div>
                                    @endif
                                    @if(!empty($customData['greeting_card']))
                                        <div class="text-[11px] text-[#1A1018]/90">
                                            <span class="text-[#1A1018]/60">💌 Card Message:</span>
                                            <span class="italic">"{{ $customData['greeting_card_message'] ?? '' }}"</span>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm sm:text-base font-bold text-[#1A1018] tabular-nums">₹{{ number_format($item->total_price / 100, 2) }}</p>
                            @if($item->quantity > 1)
                                <p class="text-[11px] text-[#7A6B78] tabular-nums">₹{{ number_format($item->unit_price / 100, 2) }} each</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Tracking Strip -->
            @if($order->tracking_number || $order->tracking_url)
                <div class="mx-6 sm:mx-8 mb-6 p-4 rounded-2xl bg-[#F8EFFA]/70 border border-[#ECD2F3] flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                    <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                        <div class="w-9 h-9 rounded-xl bg-white border border-[#ECD2F3] flex items-center justify-center text-[#623562] shadow-2xs shrink-0 mt-0.5 sm:mt-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span class="text-xs font-bold text-[#1A1018] uppercase tracking-wider">Tracking Number (AWB):</span>
                                <span class="font-mono font-bold text-[#1A1018] text-sm ml-1 bg-white px-2.5 py-0.5 rounded-lg border border-black/10 select-all">{{ $order->tracking_number ?? 'In Transit' }}</span>
                                @if($isOutForDelivery)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200 whitespace-nowrap shadow-2xs">
                                        🛵 Out for Delivery
                                    </span>
                                @elseif($order->shipment && $order->shipment->status)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-[#1A1018] text-[#ECD2F3] whitespace-nowrap">
                                        {{ str_replace('_', ' ', $order->shipment->status) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @if($order->tracking_url)
                        <a href="{{ $order->tracking_url }}" target="_blank" class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-[#1A1018] hover:bg-black text-[#ECD2F3] rounded-xl text-xs font-bold transition-colors shadow-xs shrink-0 w-full sm:w-auto">
                            <span>Track Shipment ↗</span>
                        </a>
                    @endif
                </div>
            @endif

            <!-- 2-Column Details: Shipping & Financial Breakdown -->
            <div class="px-6 sm:px-8 py-5 border-t border-black/6 grid grid-cols-1 md:grid-cols-2 gap-4 bg-[#FAF8F5]">
                <!-- Address -->
                <div class="bg-white rounded-2xl border border-black/8 p-4">
                    <p class="text-xs uppercase tracking-wider font-bold text-[#7A6B78] mb-2">
                        {{ $order->isFoodTakeaway() ? 'Self Pickup Counter & Details' : 'Delivery Address' }}
                    </p>
                    @if($order->isFoodTakeaway())
                        <div class="text-xs text-[#7A6B78] space-y-1 leading-relaxed">
                            <p class="font-bold text-[#1A1018]">{{ $order->vendor?->shop_name ?? 'Restaurant Counter' }}</p>
                            @if($order->pickup_code)
                                <p>Pickup Code: <span class="font-mono font-bold text-[#1A1018] bg-[#FAF8F5] px-2 py-0.5 rounded border border-black/10">{{ $order->pickup_code }}</span></p>
                            @endif
                            @php $vPickup = is_array($order->vendor?->pickup_address) ? $order->vendor->pickup_address : []; @endphp
                            @if(!empty($vPickup['line_1']) || $order->vendor?->city)
                                <p>{{ $vPickup['line_1'] ?? '' }}{{ !empty($vPickup['city']) || $order->vendor?->city ? ', ' . ($vPickup['city'] ?? $order->vendor?->city) : '' }}</p>
                            @endif
                            @if(!empty($order->address_snapshot['phone']))
                                <p class="font-mono">Contact: {{ $order->address_snapshot['phone'] }}</p>
                            @endif
                        </div>
                    @elseif($order->address_snapshot)
                        <div class="text-xs text-[#7A6B78] space-y-0.5 leading-relaxed">
                            <p class="font-bold text-[#1A1018]">{{ $order->address_snapshot['line_1'] ?? '' }}</p>
                            <p>{{ $order->address_snapshot['city'] ?? '' }}, {{ $order->address_snapshot['state'] ?? '' }} - {{ $order->address_snapshot['pincode'] ?? '' }}</p>
                            @if(!empty($order->address_snapshot['phone']))
                                <p class="text-[#7A6B78] font-mono mt-1">Phone: {{ $order->address_snapshot['phone'] }}</p>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-gray-400 italic">No address provided</p>
                    @endif
                </div>

                <!-- Payment Details -->
                <div class="bg-white rounded-2xl border border-black/8 p-4">
                    <p class="text-xs uppercase tracking-wider font-bold text-[#7A6B78] mb-2">Payment Details</p>
                    <dl class="space-y-1.5 text-xs text-[#7A6B78]">
                        <div class="flex justify-between">
                            <dt>Subtotal</dt>
                            <dd class="font-medium text-[#1A1018] tabular-nums">₹{{ number_format($order->subtotal / 100, 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>{{ $order->isFoodOrder() ? 'Delivery Fee' : 'Shipping' }}</dt>
                            <dd class="font-medium text-[#1A1018] tabular-nums">₹{{ number_format($order->shipping_amount / 100, 2) }}</dd>
                        </div>
                        @if(($order->packaging_amount ?? 0) > 0)
                            <div class="flex justify-between">
                                <dt>Kitchen Packaging Fee</dt>
                                <dd class="font-medium text-[#1A1018] tabular-nums">₹{{ number_format($order->packaging_amount / 100, 2) }}</dd>
                            </div>
                        @endif
                        @if($order->discount_amount > 0)
                            <div class="flex justify-between text-emerald-700 font-semibold">
                                <dt>Discount</dt>
                                <dd class="tabular-nums">-₹{{ number_format($order->discount_amount / 100, 2) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between text-sm font-bold text-[#1A1018] border-t border-black/6 pt-2">
                            <dt>Total</dt>
                            <dd class="tabular-nums">₹{{ number_format($order->total_amount / 100, 2) }}</dd>
                        </div>
                    </dl>
                    <div class="mt-3 pt-2 border-t border-black/6 flex items-center justify-between text-xs">
                        <span class="text-[#7A6B78]">Method: {{ strtoupper($order->payment_method) }}</span>
                        @if($order->payment_status === 'pending' && $order->payment_method === 'phonepe' && $order->status !== 'cancelled')
                            <a href="{{ route('payment.phonepe.initiate', $order) }}" class="px-3 py-1 bg-[#1A1018] text-[#ECD2F3] rounded-lg text-xs font-bold hover:bg-black">
                                ⚡ Pay Now
                            </a>
                        @elseif($order->payment_method === 'upi' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                            <a href="{{ route('checkout.payment', $order) }}" class="px-3 py-1 bg-[#1A1018] text-[#ECD2F3] rounded-lg text-xs font-bold hover:bg-black">
                                📸 Submit Payment Proof
                            </a>
                        @else
                            <span class="font-bold {{ $order->payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ ucfirst($order->payment_status) }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if($order->isFoodOrder() && $isDelivered && auth()->check() && (int) auth()->id() === (int) $order->user_id)
            @php
                $existingFoodReview = $order->reviews->where('review_type', 'food_order')->first();
            @endphp
            <div class="bg-white rounded-[28px] border border-black/8 shadow-[0_12px_36px_rgba(26,16,24,0.06)] overflow-hidden mb-6">
                <div class="bg-orange-50/70 px-6 py-4 border-b border-orange-100 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-stone-900">Rate Your Meal from {{ $order->vendor?->shop_name ?? 'Kitchen' }}</h3>
                        <p class="text-xs text-stone-500 mt-0.5">Verified order review helps other diners discover great dishes.</p>
                    </div>
                    @if($existingFoodReview)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            ✓ Reviewed
                        </span>
                    @endif
                </div>

                <div class="p-6 sm:p-8">
                    @if($existingFoodReview)
                        <div class="space-y-3">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-black">
                                    ★ {{ number_format((float) $existingFoodReview->rating, 1) }}
                                </span>
                                @if($existingFoodReview->title)
                                    <h4 class="text-sm font-bold text-stone-900">{{ $existingFoodReview->title }}</h4>
                                @endif
                                <span class="text-xs text-stone-400 ml-auto">{{ $existingFoodReview->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-stone-700 leading-relaxed">{{ $existingFoodReview->body }}</p>

                            @if(!empty($existingFoodReview->images) && is_array($existingFoodReview->images))
                                <div class="flex flex-wrap gap-2.5 pt-1">
                                    @foreach($existingFoodReview->images as $img)
                                        <a href="{{ asset('storage/' . $img) }}" target="_blank" class="w-16 h-16 rounded-xl overflow-hidden border border-black/10 block">
                                            <img src="{{ asset('storage/' . $img) }}" alt="Meal photo" class="w-full h-full object-cover">
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            @if($existingFoodReview->vendor_reply)
                                <div class="mt-3 p-3.5 rounded-2xl bg-[#FAF8F5] border border-black/8">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#623562] mb-1">Kitchen Response</p>
                                    <p class="text-xs text-stone-700">{{ $existingFoodReview->vendor_reply }}</p>
                                </div>
                            @endif
                        </div>
                    @elseif(!($hasFoodOrderReview ?? false))
                        <form action="{{ route('food.orders.review', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div x-data="{ rating: {{ (int) old('rating', 5) }} }">
                                <label class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-2">Overall Rating</label>
                                <input type="hidden" name="rating" :value="rating">
                                <div class="flex items-center gap-2">
                                    @for($star = 1; $star <= 5; $star++)
                                        <button type="button"
                                                @click="rating = {{ $star }}"
                                                :class="rating >= {{ $star }} ? 'bg-[#ea580c] text-white border-[#ea580c]' : 'bg-stone-50 text-stone-400 border-stone-200 hover:border-stone-300'"
                                                class="px-3.5 py-2 rounded-xl border text-xs font-black transition cursor-pointer">
                                            ★ {{ $star }}
                                        </button>
                                    @endfor
                                </div>
                                @error('rating') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="food_review_title" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5">Headline (Optional)</label>
                                <input type="text" name="title" id="food_review_title" value="{{ old('title') }}" maxlength="200"
                                       placeholder="e.g. Piping hot biryani and generous portions"
                                       class="grail-input-light w-full rounded-xl px-3.5 py-2.5 text-sm">
                                @error('title') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="food_review_body" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5">Your Review <span class="text-rose-500">*</span></label>
                                <textarea name="body" id="food_review_body" rows="3" required maxlength="2000"
                                          placeholder="Tell others about taste, packaging, freshness, and portion sizes..."
                                          class="grail-input-light w-full rounded-xl px-3.5 py-2.5 text-sm">{{ old('body') }}</textarea>
                                @error('body') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="food_review_images" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5">Meal Photos (Optional, up to 4)</label>
                                <input type="file" name="images[]" id="food_review_images" accept="image/jpeg,image/png,image/webp,image/jpg" multiple
                                       class="block w-full text-xs text-stone-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-[#ea580c] hover:file:bg-orange-100 cursor-pointer">
                                @error('images') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                @error('images.*') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="pt-2">
                                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#ea580c] hover:bg-[#c2410c] text-white text-xs font-black shadow-sm transition cursor-pointer">
                                    Submit Verified Review
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <!-- Cancellation Modal -->
        @if($canCancel)
            <div x-show="showCancelModal" 
                 x-cloak 
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
                 @keydown.escape.window="showCancelModal = false">
                <div class="bg-[#FAFAF8] rounded-[28px] p-6 sm:p-8 max-w-md w-full shadow-2xl border border-black/10" @click.away="showCancelModal = false">
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl mb-4 font-bold border border-rose-100">
                        ✕
                    </div>
                    <h3 class="grail-display text-xl font-bold text-[#1A1018] mb-1.5">Cancel Order #{{ $order->order_number }}?</h3>
                    <p class="text-sm text-[#7A6B78] mb-6 leading-relaxed">Are you sure you want to cancel this order? The reserved inventory will be restored back to the store.</p>
                    
                    <form action="{{ route('orders.cancel', $order) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="reason" class="block text-xs font-bold uppercase tracking-wider text-[#7A6B78] mb-1.5">Reason for Cancellation</label>
                            <select name="reason" id="reason" class="grail-input-light w-full rounded-xl px-3.5 py-2.5 text-sm">
                                <option value="Changed my mind">Changed my mind / Found another item</option>
                                <option value="Ordered wrong size or product">Ordered wrong size / color / product</option>
                                <option value="Need to change shipping address">Need to change shipping address</option>
                                <option value="Delivery time is too long">Delivery time is too long</option>
                                <option value="Other">Other reason</option>
                            </select>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-black/8">
                            <button type="button" @click="showCancelModal = false" class="px-5 py-2.5 text-sm font-semibold text-[#1A1018] hover:bg-black/5 rounded-xl transition-colors cursor-pointer">
                                Keep Order
                            </button>
                            <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-colors shadow-md cursor-pointer">
                                Yes, Cancel Order
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

            </div>
        </div>
    </div>
</x-layouts.public>
