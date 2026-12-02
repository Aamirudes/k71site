<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\FoodMenuCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\RestaurantBill;
use App\Models\RestaurantGameScore;
use App\Models\RestaurantGameSession;
use App\Models\RestaurantTable;
use App\Models\ServiceRequest;
use App\Services\Food\FoodBillingService;
use App\Services\Food\FoodInventoryService;
use App\Services\Food\FoodKitchenService;
use App\Services\Food\FoodMarketplaceService;
use App\Services\Food\FoodTableSessionService;
use App\Services\NotificationCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FoodDineInController extends Controller
{
    public const ALLERGEN_CATALOG = [
        'milk' => 'Milk & Dairy',
        'peanuts' => 'Peanuts',
        'tree_nuts' => 'Tree Nuts',
        'gluten' => 'Gluten / Wheat',
        'soy' => 'Soy',
        'eggs' => 'Eggs',
        'fish' => 'Fish',
        'shellfish' => 'Shellfish',
        'sesame' => 'Sesame',
    ];

    public function __construct(
        private readonly FoodMarketplaceService $foodService,
        private readonly FoodTableSessionService $tableSessions,
        private readonly FoodKitchenService $kitchenService,
        private readonly FoodBillingService $billingService,
        private readonly FoodInventoryService $inventoryService
    ) {}

    /**
     * Resolve table strictly by unguessable qr_token (never raw numeric ID).
     */
    private function resolveValidTable(string $token): RestaurantTable
    {
        $table = RestaurantTable::with(['vendor.settings', 'area', 'activeSession'])
            ->where('qr_token', $token)
            ->first();

        if (!$table || !$table->vendor || !$table->vendor->isApprovedOrActive()) {
            abort(404, 'Table QR code is invalid or expired.');
        }

        return $table;
    }

    private function hasTableAccessGranted(Request $request, RestaurantTable $table): bool
    {
        $needsPin = $table->hasAccessCode() || (bool) ($table->vendor?->settings?->require_table_access_code);
        if (!$needsPin || !$table->hasAccessCode()) {
            return true;
        }

        $granted = $request->session()->get("k71_table_pin_ok_{$table->id}");
        return is_array($granted)
            && ($granted['token'] ?? '') === $table->qr_token
            && (int) ($granted['version'] ?? 0) === (int) $table->qr_token_version;
    }

    /**
     * Public QR Scan Entry -> Opens Table Session + Renders Digital Dine-In Menu & Table Hub.
     */
    public function scan(Request $request, string $token): View|RedirectResponse
    {
        $table = $this->resolveValidTable($token);
        $restaurant = $table->vendor;
        $settings = $restaurant->settings;

        if (!$table->is_active || $table->status === 'disabled' || ($settings && !$settings->qr_ordering_enabled)) {
            return view('food.table_unavailable', compact('table', 'restaurant'));
        }

        if (!$this->hasTableAccessGranted($request, $table)) {
            return view('food.table_pin', compact('table', 'restaurant'));
        }

        $guestCount = max(1, min(30, (int) $request->query('guests', 1)));
        $guestName = $request->session()->get("k71_table_guest_{$table->id}");
        $session = $this->tableSessions->getOrOpenSession($table, $guestCount, $guestName);

        // Lock table context strictly to session keyed by vendor & qr_token_version (cannot be forged via URL query)
        $request->session()->put("k71_dine_in_context_{$restaurant->id}", [
            'table_id' => $table->id,
            'table_session_id' => $session->id,
            'qr_token' => $table->qr_token,
            'qr_token_version' => $table->qr_token_version,
        ]);

        $menuItems = Product::with(['images', 'category', 'foodMenuCategory', 'variants', 'optionGroups.modifiers', 'modifiers', 'kitchenStation'])
            ->where('vendor_id', $restaurant->id)
            ->where('vertical', 'food')
            ->where('status', 'active')
            ->orderBy('menu_sort_order')
            ->orderBy('id')
            ->get();

        $groupedMenu = $menuItems->groupBy(fn (Product $item) => $item->foodMenuCategory?->name ?? $item->category?->name ?? 'Menu');
        $menuCategories = FoodMenuCategory::where('vendor_id', $restaurant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $sessionOrders = Order::with(['items.kitchenStation'])
            ->where('table_session_id', $session->id)
            ->orderByDesc('id')
            ->get();

        $bill = $sessionOrders->whereNotIn('status', ['cancelled', 'rejected'])->isNotEmpty()
            ? $this->billingService->syncBillForSession($session)
            : $session->activeBill;

        $serviceRequests = ServiceRequest::where('table_session_id', $session->id)
            ->latest('id')
            ->take(10)
            ->get();

        $gameSession = ($settings?->table_games_enabled ?? false)
            ? RestaurantGameSession::with('scores')->where('table_session_id', $session->id)->where('status', 'active')->first()
            : null;

        $loyaltyPoints = ($settings?->loyalty_enabled && Auth::check())
            ? (int) \App\Models\LoyaltyTransaction::where('vendor_id', $restaurant->id)
                ->where('user_id', Auth::id())
                ->sum('points_delta')
            : 0;

        $tableReview = $sessionOrders->isNotEmpty()
            ? \App\Models\Review::whereIn('order_id', $sessionOrders->pluck('id'))
                ->whereNull('product_id')
                ->latest('id')
                ->first()
            : null;

        $allergenCatalog = self::ALLERGEN_CATALOG;
        $serviceRequestTypes = ServiceRequest::TYPES;

        return view('food.dine_in', compact(
            'table',
            'restaurant',
            'settings',
            'session',
            'groupedMenu',
            'menuCategories',
            'sessionOrders',
            'bill',
            'serviceRequests',
            'gameSession',
            'loyaltyPoints',
            'tableReview',
            'allergenCatalog',
            'serviceRequestTypes'
        ));
    }

    /**
     * Verify Table Access Code / PIN with strict rate-limiting.
     */
    public function verifyPin(Request $request, string $token): RedirectResponse
    {
        $table = $this->resolveValidTable($token);
        $rateKey = 'table-pin:' . $table->id . ':' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()->withErrors(['access_code' => "Too many incorrect attempts. Try again in {$seconds} seconds."]);
        }

        $validated = $request->validate([
            'access_code' => 'required|string|max:32',
            'guest_name' => 'nullable|string|max:80',
        ]);

        if (!$table->verifyAccessCode($validated['access_code'])) {
            RateLimiter::hit($rateKey, 120);
            return back()->withErrors(['access_code' => 'Invalid table access code. Please check with your waiter.']);
        }

        RateLimiter::clear($rateKey);
        $request->session()->put("k71_table_pin_ok_{$table->id}", [
            'token' => $table->qr_token,
            'version' => $table->qr_token_version,
        ]);

        if (!empty($validated['guest_name'])) {
            $request->session()->put("k71_table_guest_{$table->id}", trim($validated['guest_name']));
        }

        return redirect()->route('food.table.scan', ['token' => $table->qr_token]);
    }

    /**
     * Submit a Dine-In Order directly from the QR Table Menu (supports guests & authenticated users).
     */
    public function submitOrder(Request $request, string $token): JsonResponse|RedirectResponse
    {
        $table = $this->resolveValidTable($token);
        $restaurant = $table->vendor;
        $settings = $restaurant->settings;

        if (!$table->is_active || $table->status === 'disabled' || ($settings && !$settings->qr_ordering_enabled)) {
            $msg = 'QR ordering is currently disabled for this table.';
            return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        if (!$this->hasTableAccessGranted($request, $table)) {
            $msg = 'Table access verification required.';
            return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 403) : redirect()->route('food.table.scan', $token);
        }

        $opStatus = $this->foodService->getRestaurantOperationalStatus($restaurant);
        if (!$opStatus['accepting_orders']) {
            $msg = $opStatus['reason'] ?: 'This kitchen is currently paused.';
            return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.variant_id' => 'nullable|integer|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1|max:50',
            'items.*.selected_modifiers' => 'nullable|array',
            'items.*.selected_modifiers.*' => 'integer|exists:product_modifiers,id',
            'items.*.special_instructions' => 'nullable|string|max:500',
            'guest_name' => 'nullable|string|max:80',
            'guest_count' => 'nullable|integer|min:1|max:30',
            'allergy_notes' => 'nullable|string|max:500',
            'kitchen_notes' => 'nullable|string|max:500',
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        // Prevent duplicate accidental submission via idempotency
        if (!empty($validated['idempotency_key'])) {
            $cacheKey = 'k71_dinein_idemp_' . md5($table->qr_token . '_' . $validated['idempotency_key']);
            $existingId = Cache::get($cacheKey);
            if ($existingId && ($existing = Order::with('items')->find($existingId))) {
                return $request->expectsJson()
                    ? response()->json(['success' => true, 'order' => $existing, 'duplicate_prevented' => true])
                    : redirect()->route('food.table.scan', $token)->with('success', "Order #{$existing->order_number} already received.");
            }
        }

        $session = $this->tableSessions->getOrOpenSession(
            $table,
            (int) ($validated['guest_count'] ?? 1),
            $validated['guest_name'] ?? null,
            Auth::id()
        );

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $totalTax = 0;
            $itemCount = 0;
            $orderItemsPayload = [];
            $defaultTaxPct = (float) ($settings?->dine_in_tax_percent ?? $settings?->food_tax_percent ?? 0);

            foreach ($validated['items'] as $row) {
                $dish = Product::withoutGlobalScopes()
                    ->where('vendor_id', $restaurant->id)
                    ->where('vertical', 'food')
                    ->with(['variants', 'optionGroups.modifiers', 'modifiers', 'foodMenuCategory'])
                    ->find($row['product_id']);

                if (!$dish || !$this->foodService->isDishAvailableForOrder($dish)) {
                    throw new \RuntimeException("A selected dish is unavailable or sold out.");
                }

                $variant = !empty($row['variant_id'])
                    ? $dish->variants()->find($row['variant_id'])
                    : $dish->variants->first();

                $calc = $this->foodService->validateAndCalculateCustomizations(
                    $dish,
                    $variant,
                    $row['selected_modifiers'] ?? []
                );

                $qty = max(1, (int) $row['quantity']);
                $unitPrice = $calc['unit_price_paise'];
                $lineTotal = $unitPrice * $qty;
                $gstRate = (float) ($dish->gst_rate ?: $defaultTaxPct);
                $lineTax = $gstRate > 0 ? (int) round($lineTotal - ($lineTotal / (1 + ($gstRate / 100)))) : 0;

                $subtotal += $lineTotal;
                $totalTax += $lineTax;
                $itemCount += $qty;

                $variantLabel = $variant?->sku ?? 'Regular';
                if (!empty($calc['modifiers_snapshot'])) {
                    $modNames = array_column($calc['modifiers_snapshot'], 'name');
                    if (!empty($modNames)) {
                        $variantLabel .= ' + ' . implode(', ', $modNames);
                    }
                }

                $orderItemsPayload[] = [
                    'product_id' => $dish->id,
                    'kitchen_station_id' => $dish->resolvedKitchenStationId(),
                    'variant_id' => $variant?->id,
                    'selected_modifiers_json' => $calc['modifiers_snapshot'] ?: null,
                    'special_instructions' => !empty($row['special_instructions']) ? trim((string) $row['special_instructions']) : null,
                    'kds_status' => 'queued',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'addon_amount' => $calc['addon_paise'],
                    'total_price' => $lineTotal,
                    'tax_amount' => $lineTax,
                    'gst_rate' => $gstRate,
                    'hsn_code' => $dish->hsn_code ?? '9963',
                    'snapshot' => [
                        'title' => $dish->title,
                        'variant_sku' => $variantLabel,
                        'image' => $dish->images->first()?->path ?? null,
                        'allergens' => $dish->allergens_list,
                        'cross_contact_warning' => $dish->cross_contact_warning,
                    ],
                ];
            }

            $svcPct = (float) ($settings?->table_service_charge_percent ?? 0);
            $serviceCharge = $svcPct > 0 ? (int) round($subtotal * ($svcPct / 100)) : 0;
            $totalAmount = $subtotal + $serviceCharge;

            $orderUserId = Auth::id() ?: \App\Models\User::firstOrCreate(
                ['email' => 'qr-guest@k71.in'],
                [
                    'first_name' => 'Table',
                    'last_name' => 'Guest',
                    'username' => 'qr_table_guest',
                    'password' => bcrypt(Str::random(32)),
                    'email_verified_at' => now(),
                    'is_blocked' => false,
                ]
            )->id;

            $order = Order::create([
                'user_id' => $orderUserId,
                'vendor_id' => $restaurant->id,
                'branch_id' => $table->branch_id,
                'table_id' => $table->id,
                'table_session_id' => $session->id,
                'order_number' => 'DINE-' . strtoupper(Str::random(8)),
                'order_type' => 'food_dine_in',
                'service_mode' => 'dine_in',
                'item_count' => $itemCount,
                'subtotal' => $subtotal,
                'shipping_amount' => 0,
                'packaging_amount' => 0,
                'service_charge_amount' => $serviceCharge,
                'tip_amount' => 0,
                'tax_amount' => $totalTax,
                'discount_amount' => 0,
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'food_fulfillment_stage' => 'placed',
                'priority' => 'normal',
                'payment_method' => 'pay_at_table',
                'payment_status' => 'pending',
                'bill_status' => 'open',
                'kitchen_notes' => !empty($validated['kitchen_notes']) ? trim((string) $validated['kitchen_notes']) : null,
                'allergy_notes' => !empty($validated['allergy_notes']) ? trim((string) $validated['allergy_notes']) : null,
                'address_snapshot' => [
                    'name' => $validated['guest_name'] ?? $session->host_guest_name ?? ('Table ' . $table->label),
                    'table_label' => $table->label,
                    'session_code' => $session->session_code,
                    'service_mode' => 'dine_in',
                ],
            ]);

            $order->items()->createMany($orderItemsPayload);

            $this->kitchenService->initializeKitchenTicket($order, Auth::id());
            $this->inventoryService->consumeForOrder($order, Auth::id());
            $this->tableSessions->transitionTableStatus($table, 'order_placed', $session->id, Auth::id(), "Order #{$order->order_number} placed", true);
            $bill = $this->billingService->syncBillForSession($session, Auth::id());

            if (!empty($validated['idempotency_key'])) {
                Cache::put('k71_dinein_idemp_' . md5($table->qr_token . '_' . $validated['idempotency_key']), $order->id, now()->addMinutes(15));
            }

            DB::commit();

            $request->session()->put("guest_order_{$order->id}", true);

            try {
                if ($restaurant->user_id) {
                    app(NotificationCenterService::class)->notifyUser(
                        (int) $restaurant->user_id,
                        '🍽️',
                        "Table {$table->label} Order #{$order->order_number}",
                        "{$itemCount} dish(es) ordered via QR menu. ₹" . number_format($totalAmount / 100, 2),
                        route('vendor.food.kds'),
                        'food_dine_in',
                        'dinein_order_' . $order->id
                    );
                }
            } catch (\Throwable $ne) {}

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Order #{$order->order_number} sent to the kitchen!",
                    'order' => $order->fresh(['items.kitchenStation']),
                    'bill' => $bill,
                ], 201);
            }

            return redirect()->route('food.table.scan', $token)->with('success', "Order #{$order->order_number} sent to kitchen!");
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Customer calls waiter / requests water, cutlery, napkins, plates, or the bill.
     */
    public function submitServiceRequest(Request $request, string $token): JsonResponse|RedirectResponse
    {
        $table = $this->resolveValidTable($token);
        if (!$this->hasTableAccessGranted($request, $table)) {
            return response()->json(['success' => false, 'message' => 'Table PIN required.'], 403);
        }

        $validated = $request->validate([
            'request_type' => 'required|string|in:' . implode(',', array_keys(ServiceRequest::TYPES)),
            'custom_message' => 'nullable|string|max:255',
            'urgency' => 'nullable|string|in:normal,urgent',
            'guest_identifier' => 'nullable|string|max:80',
        ]);

        $session = $this->tableSessions->getOrOpenSession($table);

        // Cooldown spam check: prevent duplicate active same-type call within 45 seconds
        $recentDup = ServiceRequest::where('table_session_id', $session->id)
            ->where('request_type', $validated['request_type'])
            ->whereIn('status', ['pending', 'acknowledged'])
            ->where('created_at', '>=', now()->subSeconds(45))
            ->first();

        if ($recentDup) {
            $msg = 'Your request is already active. A team member will be right with you.';
            return $request->expectsJson()
                ? response()->json(['success' => true, 'cooldown_active' => true, 'request' => $recentDup, 'message' => $msg])
                : back()->with('success', $msg);
        }

        $svcReq = ServiceRequest::create([
            'vendor_id' => $table->vendor_id,
            'table_id' => $table->id,
            'table_session_id' => $session->id,
            'request_type' => $validated['request_type'],
            'custom_message' => !empty($validated['custom_message']) ? trim($validated['custom_message']) : null,
            'urgency' => $validated['urgency'] ?? 'normal',
            'status' => 'pending',
            'guest_identifier' => $validated['guest_identifier'] ?? null,
        ]);

        if ($validated['request_type'] === 'bill') {
            $session->update(['status' => 'awaiting_bill']);
            $this->tableSessions->transitionTableStatus($table, 'awaiting_bill', $session->id, null, 'Customer requested bill via QR menu', true);
            $this->billingService->syncBillForSession($session);
        }

        try {
            if ($table->vendor?->user_id) {
                app(NotificationCenterService::class)->notifyUser(
                    (int) $table->vendor->user_id,
                    '🔔',
                    "Table {$table->label}: {$svcReq->type_label}",
                    $svcReq->custom_message ?: "Customer at {$table->label} requested {$svcReq->type_label}.",
                    route('vendor.food.tables'),
                    'service_request'
                );
            }
        } catch (\Throwable $e) {}

        $msg = "{$svcReq->type_label} request sent to staff!";
        return $request->expectsJson()
            ? response()->json(['success' => true, 'request' => $svcReq, 'message' => $msg], 201)
            : back()->with('success', $msg);
    }

    /**
     * Live polling state for QR Dine-In Table Session.
     */
    public function liveStatus(Request $request, string $token): JsonResponse
    {
        $table = $this->resolveValidTable($token);
        if (!$this->hasTableAccessGranted($request, $table)) {
            return response()->json(['success' => false, 'message' => 'PIN verification required.'], 403);
        }

        $session = $table->activeSession;
        if (!$session) {
            return response()->json([
                'success' => true,
                'table' => ['id' => $table->id, 'label' => $table->label, 'status' => $table->status],
                'session' => null,
                'orders' => [],
                'service_requests' => [],
                'bill' => null,
            ]);
        }

        $orders = Order::with(['items.kitchenStation'])
            ->where('table_session_id', $session->id)
            ->orderByDesc('id')
            ->get();

        $bill = RestaurantBill::with(['payments', 'receipts'])
            ->where('table_session_id', $session->id)
            ->where('status', '!=', 'void')
            ->latest('id')
            ->first();

        $requests = ServiceRequest::where('table_session_id', $session->id)
            ->latest('id')
            ->take(10)
            ->get();

        return response()->json([
            'success' => true,
            'table' => ['id' => $table->id, 'label' => $table->label, 'status' => $table->status],
            'session' => $session,
            'orders' => $orders,
            'service_requests' => $requests,
            'bill' => $bill,
        ]);
    }

    /**
     * Customer updates optional tip / requests bill split share or pays a share.
     * Note: Pay-at-table/counter digital intents remain 'pending' unless verified; manual settlement is confirmed by staff.
     */
    public function settleOrSplit(Request $request, string $token): JsonResponse
    {
        $table = $this->resolveValidTable($token);
        if (!$this->hasTableAccessGranted($request, $table)) {
            return response()->json(['success' => false, 'message' => 'PIN verification required.'], 403);
        }

        $session = $table->activeSession;
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'No active dining session for this table.'], 422);
        }

        $bill = $this->billingService->syncBillForSession($session);

        $validated = $request->validate([
            'tip_paise' => 'nullable|integer|min:0|max:5000000',
            'split_mode' => 'nullable|string|in:none,equal,by_item,custom',
            'split_ways' => 'nullable|integer|min:2|max:20',
            'pay_amount_paise' => 'nullable|integer|min:1',
            'payment_method' => 'nullable|string|in:pay_at_table,pay_at_counter,upi,cash',
            'guest_name' => 'nullable|string|max:80',
            'provider_reference' => 'nullable|string|max:120',
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        if (array_key_exists('tip_paise', $validated) || !empty($validated['split_mode'])) {
            $bill = $this->billingService->updateTipAndSplit($bill, [
                'tip_paise' => $validated['tip_paise'] ?? $bill->tip_paise,
                'split_mode' => $validated['split_mode'] ?? $bill->split_mode,
                'split_config' => !empty($validated['split_ways']) ? ['ways' => (int) $validated['split_ways']] : $bill->split_config_json,
            ]);
        }

        $payment = null;
        if (!empty($validated['pay_amount_paise'])) {
            $method = $validated['payment_method'] ?? 'pay_at_table';
            // Customer browser submissions without a verified payment gateway callback are logged as 'pending' verification!
            $payment = $this->billingService->recordPayment($bill, [
                'amount_paise' => (int) $validated['pay_amount_paise'],
                'payment_method' => $method,
                'guest_name' => $validated['guest_name'] ?? 'Table Guest',
                'provider_reference' => $validated['provider_reference'] ?? null,
                'idempotency_key' => $validated['idempotency_key'] ?? null,
                'status' => 'pending',
                'notes' => 'Submitted by guest via QR bill screen (awaiting staff/gateway confirmation)',
            ]);

            $this->tableSessions->transitionTableStatus($table, 'payment_pending', $session->id, null, 'Customer submitted bill payment request', true);
        }

        return response()->json([
            'success' => true,
            'bill' => $bill->fresh(['payments', 'receipts']),
            'payment' => $payment,
            'remaining_paise' => $bill->fresh()->remaining_paise,
        ]);
    }

    /**
     * Customer requests digital or emailed receipt for their dine-in session or food order.
     */
    public function requestReceipt(Request $request, string $token): JsonResponse
    {
        $table = $this->resolveValidTable($token);
        if (!$this->hasTableAccessGranted($request, $table)) {
            return response()->json(['success' => false, 'message' => 'PIN verification required.'], 403);
        }

        $session = $table->activeSession;
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'No active dining session.'], 422);
        }

        $bill = $this->billingService->syncBillForSession($session);

        $validated = $request->validate([
            'channel' => 'required|string|in:print,download,email',
            'email' => 'nullable|email|max:160',
        ]);

        if (($table->vendor?->settings?->require_dine_in_email ?? false) && $validated['channel'] === 'email' && empty($validated['email'])) {
            return response()->json(['success' => false, 'message' => 'Email address is required for email receipt.'], 422);
        }

        $receipt = $this->billingService->generateReceipt(
            $bill,
            $validated['channel'],
            $validated['email'] ?? null,
            Auth::id()
        );

        return response()->json([
            'success' => $receipt->delivery_status !== 'failed',
            'receipt' => $receipt,
            'message' => $receipt->delivery_status === 'failed'
                ? ($receipt->delivery_error ?: 'Unable to send email receipt.')
                : ($validated['channel'] === 'email' ? "Receipt #{$receipt->receipt_number} emailed." : "Receipt #{$receipt->receipt_number} ready."),
        ]);
    }

    /**
     * Optional Table Trivia Game — strictly decoupled from ordering & billing.
     */
    public function submitGameAnswer(Request $request, string $token): JsonResponse
    {
        $table = $this->resolveValidTable($token);
        $settings = $table->vendor?->settings;
        if (!$settings || !$settings->table_games_enabled) {
            return response()->json(['success' => false, 'message' => 'Table games are disabled by this restaurant.'], 403);
        }

        $session = $this->tableSessions->getOrOpenSession($table);

        $validated = $request->validate([
            'guest_name' => 'required|string|max:50',
            'points_earned' => 'required|integer|min:0|max:100',
        ]);

        $gameSession = RestaurantGameSession::firstOrCreate(
            ['vendor_id' => $table->vendor_id, 'table_session_id' => $session->id, 'status' => 'active'],
            ['game_type' => 'trivia', 'questions_json' => []]
        );

        $scoreRow = RestaurantGameScore::firstOrCreate(
            ['game_session_id' => $gameSession->id, 'guest_name' => trim($validated['guest_name'])],
            ['score' => 0, 'answers_count' => 0]
        );

        $scoreRow->increment('score', (int) $validated['points_earned']);
        $scoreRow->increment('answers_count', 1);

        return response()->json([
            'success' => true,
            'scoreboard' => $gameSession->scores()->get(),
        ]);
    }

    /**
     * Quick 1-tap meal review from dine-in table after ordering.
     */
    public function submitTableReview(Request $request, string $token): JsonResponse
    {
        $table = $this->resolveValidTable($token);
        if (!$this->hasTableAccessGranted($request, $table)) {
            return response()->json(['success' => false, 'message' => 'Table PIN required.'], 403);
        }

        $session = $table->activeSession;
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'No active dining session found for this table.'], 422);
        }

        $order = Order::where('table_session_id', $session->id)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->latest('id')
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Place at least one order at this table before leaving a meal rating.'], 422);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'nullable|string|max:500',
        ]);

        $reviewerUserId = Auth::id() ?: $order->user_id;
        $existing = \App\Models\Review::where('order_id', $order->id)
            ->where('user_id', $reviewerUserId)
            ->whereNull('product_id')
            ->first();

        if ($existing) {
            $existing->update([
                'rating' => (int) $validated['rating'],
                'body' => $validated['body'] ?? $existing->body ?? 'Rated from QR dining table',
            ]);
            $review = $existing->fresh();
        } else {
            $review = \App\Models\Review::create([
                'vendor_id' => $table->vendor_id,
                'order_id' => $order->id,
                'user_id' => $reviewerUserId,
                'review_type' => 'food_restaurant',
                'rating' => (int) $validated['rating'],
                'title' => "Table {$table->label} Experience",
                'body' => $validated['body'] ?? 'Rated directly from dine-in table.',
                'is_verified_purchase' => $order->bill_status === 'paid' || $order->payment_status === 'paid',
                'is_approved' => true,
            ]);
        }

        if ($table->vendor) {
            $this->foodService->refreshRestaurantRatingCache($table->vendor);
        }

        return response()->json([
            'success' => true,
            'message' => 'Thank you! Your meal review has been posted.',
            'review' => $review,
        ]);
    }
}
