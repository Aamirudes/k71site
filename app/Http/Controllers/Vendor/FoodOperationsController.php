<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\RestaurantBill;
use App\Models\RestaurantTable;
use App\Services\Food\FoodBillingService;
use App\Services\Food\FoodInventoryService;
use App\Services\Food\FoodKitchenService;
use App\Services\Food\FoodMarketplaceService;
use App\Services\Food\FoodTableSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FoodOperationsController extends Controller
{
    public function __construct(
        private readonly FoodKitchenService $kitchenService,
        private readonly FoodBillingService $billingService,
        private readonly FoodTableSessionService $tableSessions,
        private readonly FoodInventoryService $inventoryService,
        private readonly FoodMarketplaceService $foodService
    ) {}

    public function ordersIndex(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $mode = (string) $request->query('mode', 'all');
        $status = (string) $request->query('status', 'active');
        $search = trim((string) $request->query('search', ''));
        $tableId = $request->query('table_id');

        $query = Order::with(['user', 'table', 'tableSession', 'items.kitchenStation', 'bills'])
            ->where('vendor_id', $vendor->id)
            ->where(function ($q) {
                $q->where('order_type', 'like', 'food_%')
                  ->orWhereNotNull('service_mode');
            });

        if ($status === 'new') {
            $query->where('status', 'pending');
        } elseif ($status === 'active') {
            $query->whereIn('status', ['pending', 'processing', 'ready_for_pickup', 'shipped', 'out_for_delivery']);
        } elseif ($status === 'ready') {
            $query->where('status', 'ready_for_pickup');
        } elseif ($status === 'completed') {
            $query->where('status', 'delivered');
        } elseif ($status === 'cancelled') {
            $query->where('status', 'cancelled');
        } elseif ($status === 'scheduled') {
            $query->where('is_scheduled', true);
        }

        if ($mode === 'dine_in') {
            $query->where(fn ($q) => $q->where('order_type', 'food_dine_in')->orWhere('service_mode', 'dine_in'));
        } elseif (in_array($mode, ['takeaway', 'pickup', 'delivery'], true)) {
            $query->where(fn ($q) => $q->where('service_mode', $mode)->orWhere('order_type', 'food_' . $mode));
        }

        if ($tableId) {
            $query->where('table_id', (int) $tableId);
        }

        if ($search !== '') {
            $query->where('order_number', 'like', '%' . $search . '%');
        }

        $orders = $query->latest('id')->paginate(20)->withQueryString();
        $tables = RestaurantTable::where('vendor_id', $vendor->id)->orderBy('label')->get();
        $dishes = Product::withoutGlobalScopes()
            ->where('vendor_id', $vendor->id)
            ->where('vertical', 'food')
            ->where('status', 'active')
            ->with('variants')
            ->orderBy('title')
            ->get();

        return view('vendor.food.orders', compact('vendor', 'orders', 'tables', 'dishes', 'mode', 'status', 'search', 'tableId'));
    }

    /**
     * Staff POS Quick Order creation (Walk-in, Takeaway, Counter, or Table Order).
     */
    public function createPosOrder(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $validated = $request->validate([
            'service_mode' => 'required|string|in:dine_in,takeaway,pickup,delivery',
            'table_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'allergy_notes' => 'nullable|string|max:500',
            'kitchen_notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:100',
        ]);

        $table = null;
        $session = null;
        if ($validated['service_mode'] === 'dine_in' && !empty($validated['table_id'])) {
            $table = RestaurantTable::where('vendor_id', $vendor->id)->findOrFail($validated['table_id']);
            $session = $this->tableSessions->getOrOpenSession($table, 1, $validated['customer_name'] ?? null, auth()->id());
        }

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $taxTotal = 0;
            $itemCount = 0;
            $itemsPayload = [];

            foreach ($validated['items'] as $row) {
                $dish = Product::withoutGlobalScopes()
                    ->where('vendor_id', $vendor->id)
                    ->where('vertical', 'food')
                    ->with(['variants', 'foodMenuCategory'])
                    ->findOrFail($row['product_id']);

                $variant = $dish->variants->first();
                $calc = $this->foodService->validateAndCalculateCustomizations($dish, $variant, []);
                $qty = (int) $row['quantity'];
                $lineTotal = $calc['unit_price_paise'] * $qty;
                $gstRate = (float) ($dish->gst_rate ?: ($vendor->settings?->food_tax_percent ?? 0));
                $lineTax = $gstRate > 0 ? (int) round($lineTotal - ($lineTotal / (1 + ($gstRate / 100)))) : 0;

                $subtotal += $lineTotal;
                $taxTotal += $lineTax;
                $itemCount += $qty;

                $itemsPayload[] = [
                    'product_id' => $dish->id,
                    'kitchen_station_id' => $dish->resolvedKitchenStationId(),
                    'variant_id' => $variant?->id,
                    'kds_status' => 'queued',
                    'quantity' => $qty,
                    'unit_price' => $calc['unit_price_paise'],
                    'addon_amount' => 0,
                    'total_price' => $lineTotal,
                    'tax_amount' => $lineTax,
                    'gst_rate' => $gstRate,
                    'snapshot' => ['title' => $dish->title, 'variant_sku' => $variant?->sku ?? 'Regular'],
                ];
            }

            $svcPct = $validated['service_mode'] === 'dine_in' ? (float) ($vendor->settings?->table_service_charge_percent ?? 0) : 0;
            $serviceCharge = $svcPct > 0 ? (int) round($subtotal * ($svcPct / 100)) : 0;
            $order = Order::create([
                'user_id' => auth()->id(),
                'vendor_id' => $vendor->id,
                'table_id' => $table?->id,
                'table_session_id' => $session?->id,
                'order_number' => 'POS-' . strtoupper(Str::random(8)),
                'order_type' => 'food_' . ($validated['service_mode'] === 'pickup' ? 'takeaway' : $validated['service_mode']),
                'service_mode' => $validated['service_mode'],
                'pickup_code' => in_array($validated['service_mode'], ['takeaway', 'pickup'], true) ? str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT) : null,
                'item_count' => $itemCount,
                'subtotal' => $subtotal,
                'shipping_amount' => 0,
                'packaging_amount' => 0,
                'service_charge_amount' => $serviceCharge,
                'tax_amount' => $taxTotal,
                'discount_amount' => 0,
                'total_amount' => $subtotal + $serviceCharge,
                'status' => 'processing',
                'food_fulfillment_stage' => 'preparing',
                'accepted_at' => now(),
                'preparing_at' => now(),
                'payment_method' => 'cash',
                'payment_status' => 'pending',
                'bill_status' => 'open',
                'allergy_notes' => $validated['allergy_notes'] ?? null,
                'kitchen_notes' => $validated['kitchen_notes'] ?? null,
                'address_snapshot' => [
                    'name' => $validated['customer_name'] ?? ($table ? 'Table ' . $table->label : 'Walk-In Guest'),
                    'phone' => $validated['customer_phone'] ?? '',
                    'service_mode' => $validated['service_mode'],
                ],
            ]);

            $order->items()->createMany($itemsPayload);
            $this->kitchenService->initializeKitchenTicket($order, auth()->id());
            $this->inventoryService->consumeForOrder($order, auth()->id());

            if ($session) {
                $this->tableSessions->transitionTableStatus($table, 'preparing', $session->id, auth()->id(), "POS Order #{$order->order_number}", true);
                $bill = $this->billingService->syncBillForSession($session, auth()->id());
            } else {
                $bill = $this->billingService->syncBillForOrder($order, auth()->id());
            }

            DB::commit();

            return $request->expectsJson()
                ? response()->json(['success' => true, 'order' => $order->fresh('items'), 'bill' => $bill], 201)
                : back()->with('success', "POS Order #{$order->order_number} created and dispatched to KDS.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }
    }

    public function billingIndex(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $bills = RestaurantBill::with(['tableSession.table', 'order', 'payments.recorder', 'refunds', 'receipts'])
            ->where('vendor_id', $vendor->id)
            ->latest('id')
            ->paginate(20);

        return view('vendor.food.billing', compact('vendor', 'bills'));
    }

    public function showBill(Request $request, RestaurantBill $bill): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $bill->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $bill->load(['tableSession.table', 'order.items', 'payments.recorder', 'refunds.refundedBy', 'receipts']);
        return view('vendor.food.bill_show', compact('vendor', 'bill'));
    }

    public function recordBillPayment(Request $request, RestaurantBill $bill)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $bill->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'amount_rupees' => 'nullable|numeric|min:0.01',
            'amount_paise' => 'nullable|integer|min:1',
            'payment_method' => 'required|string|in:cash,upi,card,bank_transfer,phonepe,pay_at_counter,pay_at_table',
            'guest_name' => 'nullable|string|max:80',
            'provider_reference' => 'nullable|string|max:120',
            'idempotency_key' => 'nullable|string|max:80',
            'tip_paise' => 'nullable|integer|min:0',
            'split_mode' => 'nullable|string|in:none,equal,by_item,custom',
            'close_session_on_settle' => 'nullable|boolean',
            'notes' => 'nullable|string|max:255',
        ]);

        if (array_key_exists('tip_paise', $validated) || !empty($validated['split_mode'])) {
            $bill = $this->billingService->updateTipAndSplit($bill, [
                'tip_paise' => $validated['tip_paise'] ?? $bill->tip_paise,
                'split_mode' => $validated['split_mode'] ?? $bill->split_mode,
            ], auth()->id());
        }

        $amountPaise = $validated['amount_paise'] ?? (int) round(((float) ($validated['amount_rupees'] ?? 0)) * 100);
        $payment = $this->billingService->recordPayment($bill, [
            'amount_paise' => $amountPaise,
            'payment_method' => $validated['payment_method'],
            'guest_name' => $validated['guest_name'] ?? null,
            'provider_reference' => $validated['provider_reference'] ?? null,
            'idempotency_key' => $validated['idempotency_key'] ?? null,
            'close_session_on_settle' => $request->boolean('close_session_on_settle', true),
            'notes' => $validated['notes'] ?? null,
            'status' => 'succeeded',
        ], auth()->id());

        return $request->expectsJson()
            ? response()->json(['success' => true, 'payment' => $payment, 'bill' => $bill->fresh(['payments'])])
            : back()->with('success', 'Payment recorded and bill updated.');
    }

    public function refundBillPayment(Request $request, RestaurantBill $bill)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $bill->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'amount_paise' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'bill_payment_id' => 'nullable|integer',
        ]);

        $refund = $this->billingService->issueRefund(
            $bill,
            (int) $validated['amount_paise'],
            $validated['reason'],
            auth()->id(),
            $validated['bill_payment_id'] ?? null
        );

        return $request->expectsJson()
            ? response()->json(['success' => true, 'refund' => $refund, 'bill' => $bill->fresh()])
            : back()->with('success', 'Refund issued and logged.');
    }

    public function issueReceipt(Request $request, RestaurantBill $bill)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $bill->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'channel' => 'required|string|in:print,download,email',
            'email' => 'nullable|email|max:160',
        ]);

        $receipt = $this->billingService->generateReceipt($bill, $validated['channel'], $validated['email'] ?? null, auth()->id());

        return $request->expectsJson()
            ? response()->json(['success' => $receipt->delivery_status !== 'failed', 'receipt' => $receipt])
            : back()->with($receipt->delivery_status === 'failed' ? 'error' : 'success', $receipt->delivery_error ?: "Receipt #{$receipt->receipt_number} generated.");
    }

    public function printKot(Request $request, Order $order): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $order->vendor_id !== (int) $vendor->id) {
            abort(403);
        }
        $order->load(['table', 'items.kitchenStation']);
        return view('vendor.food.kot_print', compact('vendor', 'order'));
    }

    /**
     * One-tap staff action ("Send to kitchen ->") moving a newly received food order directly into preparing/KDS.
     */
    public function fireToKitchen(Request $request, Order $order)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $order->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        if ($order->status === 'pending') {
            $order->update([
                'status' => 'processing',
                'food_fulfillment_stage' => 'preparing',
                'accepted_at' => $order->accepted_at ?? now(),
                'preparing_at' => $order->preparing_at ?? now(),
            ]);
        }

        $order->loadMissing('items');
        foreach ($order->items as $item) {
            if ($item->kds_status === 'queued') {
                $this->kitchenService->updateItemKdsStatus($item, 'preparing', auth()->id());
            }
        }

        return $request->expectsJson()
            ? response()->json(['success' => true, 'order' => $order->fresh('items')])
            : back()->with('success', "Order #{$order->order_number} fired to kitchen!");
    }
}
