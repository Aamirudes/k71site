<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\PaymentClaim;
use App\Models\Shipment;
use App\Notifications\OrderStatusUpdated;
use App\Services\Food\FoodMarketplaceService;
use App\Services\NotificationCenterService;
use App\Services\PayoutService;
use App\Services\SettlementService;
use App\Services\Shipping\ShiprocketService;
use App\Services\Shipping\ShippingWalletService;
use App\Models\VendorShippingWalletTopup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    protected function buildFilteredOrdersQuery($vendor, string $status, string $search)
    {
        $query = Order::with(['user', 'vendor', 'items.product.images', 'items.variant', 'paymentClaim', 'deliveryAssignment.deliveryPartner'])
            ->where('vendor_id', $vendor->id);

        if ($status === 'pending_payment') {
            $query->where(function($q) {
                $q->whereHas('paymentClaim', function($cq) {
                    $cq->whereIn('status', ['submitted', 'pending']);
                })->orWhere(function($oq) {
                    $oq->where('payment_method', 'upi')->whereIn('payment_status', ['processing', 'pending']);
                });
            });
        } elseif ($status === 'to_pack') {
            $query->whereIn('status', ['pending', 'processing']);
        } elseif ($status === 'shipped') {
            $query->where('status', 'shipped');
        } elseif ($status === 'delivered') {
            $query->where('status', 'delivered');
        } elseif ($status === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('tracking_number', 'LIKE', "%{$search}%")
                  ->orWhere('courier_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'LIKE', "%{$search}%")
                         ->orWhere('last_name', 'LIKE', "%{$search}%")
                         ->orWhere('username', 'LIKE', "%{$search}%")
                         ->orWhere('email', 'LIKE', "%{$search}%")
                         ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor) abort(403);

        \App\Services\StockManagerService::releaseExpiredOrders(45);
        app(\App\Services\SettlementService::class)->autoClearDueOrders();

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        // Counts for pipeline filter tabs
        $counts = [
            'all' => Order::where('vendor_id', $vendor->id)->count(),
            'pending_payment' => Order::where('vendor_id', $vendor->id)
                ->where(function($q) {
                    $q->whereHas('paymentClaim', function($cq) {
                        $cq->whereIn('status', ['submitted', 'pending']);
                    })->orWhere(function($oq) {
                        $oq->where('payment_method', 'upi')->whereIn('payment_status', ['processing', 'pending']);
                    });
                })->count(),
            'to_pack' => Order::where('vendor_id', $vendor->id)->whereIn('status', ['pending', 'processing'])->count(),
            'shipped' => Order::where('vendor_id', $vendor->id)->where('status', 'shipped')->count(),
            'delivered' => Order::where('vendor_id', $vendor->id)->where('status', 'delivered')->count(),
            'cancelled' => Order::where('vendor_id', $vendor->id)->where('status', 'cancelled')->count(),
        ];

        $orders = $this->buildFilteredOrdersQuery($vendor, $status, $search)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        ShippingWalletService::ensureSchema();
        $walletBalancePaise = (int) ($vendor->fresh()?->shipping_wallet_balance_paise ?? $vendor->shipping_wallet_balance_paise ?? 0);
        $pendingTopupsCount = VendorShippingWalletTopup::where('vendor_id', $vendor->id)->where('status', 'pending')->count();
            
        return view('vendor.orders.index', compact('orders', 'counts', 'status', 'search', 'walletBalancePaise', 'pendingTopupsCount'));
    }

    public function exportCsv(Request $request)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor) abort(403);

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $orders = $this->buildFilteredOrdersQuery($vendor, $status, $search)->latest()->get();
        $filename = 'k71-orders-' . $vendor->slug . '-' . now()->format('Y-m-d') . '.csv';

        $sanitizeCsv = static function ($value): string {
            $str = str_replace(["\r", "\n"], ' ', (string) $value);
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t"], true)) {
                return "'" . $str;
            }
            return $str;
        };

        return response()->streamDownload(function () use ($orders, $sanitizeCsv) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Order Number', 'Order Date', 'Customer Name', 'Customer Email', 'Customer Phone',
                'Status', 'Order Type', 'Payment Method', 'Payment Status',
                'Items', 'Subtotal (INR)', 'Shipping (INR)', 'Discount (INR)', 'Total (INR)',
                'Courier', 'Tracking Number',
            ]);

            foreach ($orders as $order) {
                $snap = is_array($order->address_snapshot) ? $order->address_snapshot : [];
                $buyerName = trim((string) ($order->user?->name ?: ($snap['name'] ?? 'Guest Customer')));
                $buyerPhone = $snap['phone'] ?? $order->user?->phone ?? '';
                fputcsv($out, [
                    $sanitizeCsv($order->order_number),
                    optional($order->created_at)->format('Y-m-d H:i:s'),
                    $sanitizeCsv($buyerName),
                    $sanitizeCsv($order->user?->email ?? ''),
                    $sanitizeCsv($buyerPhone),
                    $sanitizeCsv($order->status),
                    $sanitizeCsv($order->order_type ?? 'standard'),
                    $sanitizeCsv($order->payment_method),
                    $sanitizeCsv($order->payment_status),
                    (int) $order->item_count,
                    number_format(((int) $order->subtotal) / 100, 2, '.', ''),
                    number_format(((int) $order->shipping_amount) / 100, 2, '.', ''),
                    number_format(((int) $order->discount_amount) / 100, 2, '.', ''),
                    number_format(((int) $order->total_amount) / 100, 2, '.', ''),
                    $sanitizeCsv($order->courier_name ?? ''),
                    $sanitizeCsv($order->tracking_number ?? ''),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show(Order $order, ShiprocketService $shiprocket, ShippingWalletService $walletService)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        ShippingWalletService::ensureSchema();

        try {
            app(\App\Services\SettlementService::class)->autoClearDueOrders();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Settlement autoClearDueOrders error: ' . $e->getMessage());
        }

        $order->refresh();
        $vendor->refresh();
        $order->load(['user', 'vendor.settings', 'items.product.images', 'items.variant.product', 'paymentClaim', 'shipment', 'statusLogs', 'deliveryAssignment.deliveryPartner']);

        // Calculate package weight safely
        $totalWeightGrams = 0;
        foreach ($order->items as $item) {
            $w = $item->variant?->product?->weight_grams ?? $item->product?->weight_grams ?? 450;
            $totalWeightGrams += ($w * ($item->quantity ?? 1));
        }
        $weightKg = round(max(0.25, $totalWeightGrams / 1000), 2);

        // Fetch real-time available couriers & rates via Shiprocket (Bypassed for Food Orders per Decision D13)
        $ratesData = ['available_couriers' => [], 'recommended' => null];
        if (!$order->isFoodOrder()) {
            try {
                $rawAddr = $vendor->pickup_address;
                $pickupAddr = is_array($rawAddr) ? $rawAddr : (json_decode($rawAddr ?? '[]', true) ?: []);
                $pickupPincode = $pickupAddr['pincode'] ?? $pickupAddr['pin_code'] ?? '305801';

                $rawCustAddr = $order->address_snapshot;
                $custAddr = is_array($rawCustAddr) ? $rawCustAddr : (json_decode($rawCustAddr ?? '[]', true) ?: []);
                $deliveryPincode = $custAddr['pincode'] ?? $custAddr['pin_code'] ?? '400050';

                $res = $shiprocket->checkRates($pickupPincode, $deliveryPincode, $weightKg, $order->payment_method === 'cod');
                if (is_array($res) && isset($res['available_couriers']) && is_array($res['available_couriers'])) {
                    $ratesData = $res;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::info('Shiprocket checkRates fallback: ' . $e->getMessage());
            }
        }

        $shippingMode = config('shipping.mode', 'live');
        $walletBalancePaise = (int) ($vendor->shipping_wallet_balance_paise ?? 0);
        $platformUpiId = $walletService->getPlatformUpiId();
        $defaultProviderQuote = $walletService->resolveOriginalProviderRatePaise($ratesData, null);
        $pendingTopups = $vendor->shippingWalletTopups()->latest()->take(5)->get();

        return view('vendor.orders.show', compact(
            'order',
            'weightKg',
            'ratesData',
            'shippingMode',
            'walletBalancePaise',
            'platformUpiId',
            'defaultProviderQuote',
            'pendingTopups'
        ));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled,ready_for_pickup',
            'courier_name' => 'nullable|string|max:100',
            'tracking_number' => 'nullable|string|max:100',
            'tracking_url' => 'nullable|url|max:500',
            'cancel_reason' => 'nullable|string|max:500',
            'payment_status' => 'nullable|in:processing,paid,failed',
            'rejection_reason' => 'nullable|string|max:500',
            'kitchen_notes' => 'nullable|string|max:500',
            'estimated_delivery_time' => 'nullable|date',
        ]);

        $oldStatus = $order->status;
        $newStatus = $validated['status'];

        if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
            return back()->with('error', 'Cancelled orders cannot be reopened once cancelled and inventory is restored.');
        }

        if ($oldStatus === 'delivered' && $newStatus !== 'delivered') {
            return back()->with('error', 'Delivered orders cannot be moved back to an earlier fulfillment status.');
        }

        // Guard: Prevent skipping fulfillment steps for standard retail orders
        if (!$order->isFoodOrder() && $order->order_type !== 'takeaway' && $order->order_type !== 'food_takeaway') {
            if ($oldStatus === 'pending' && $newStatus === 'delivered') {
                return back()->with('error', 'Orders must be processed or dispatched before marking as delivered.');
            }
        }

        if ($order->isFoodOrder()) {
            $foodService = app(FoodMarketplaceService::class);
            if (!$foodService->canTransitionFoodOrderStatus($oldStatus, $newStatus)) {
                return back()->with('error', "Invalid status transition from '{$oldStatus}' to '{$newStatus}' for a food order.");
            }
        }

        // Guard: Cannot ship or deliver non-COD order if payment is not verified as 'paid'
        if (in_array($newStatus, ['shipped', 'delivered', 'ready_for_pickup'])) {
            $effectivePaymentStatus = $request->input('payment_status', $order->payment_status);
            if ($order->payment_method !== 'cod' && $effectivePaymentStatus !== 'paid') {
                return back()->with('error', "Cannot mark order as {$newStatus}: Payment status is '{$effectivePaymentStatus}'. For online/UPI orders, you must verify payment as 'Paid' before dispatch. (Only Cash on Delivery orders can be dispatched before payment).");
            }
        }

        // Auto-generate live tracking link if courier and AWB are provided but URL is omitted
        $awb = trim($validated['tracking_number'] ?? '');
        $courier = strtolower(trim($validated['courier_name'] ?? ''));
        $trackingUrl = $validated['tracking_url'] ?? null;

        if ($awb && empty($trackingUrl)) {
            if (str_contains($courier, 'delhivery')) {
                $trackingUrl = "https://www.delhivery.com/track/package/{$awb}";
            } elseif (str_contains($courier, 'blue') || str_contains($courier, 'dart')) {
                $trackingUrl = "https://www.bluedart.com/tracking?trackNumber={$awb}";
            } elseif (str_contains($courier, 'dtdc')) {
                $trackingUrl = "https://www.dtdc.in/tracking/shipment-tracking.asp?awb={$awb}";
            } elseif (str_contains($courier, 'post') || str_contains($courier, 'speed')) {
                $trackingUrl = "https://www.indiapost.gov.in/_layouts/15/dpt.cept.tracking/trackconsignment.aspx?consignmentNumber={$awb}";
            } elseif (str_contains($courier, 'shadowfax')) {
                $trackingUrl = "https://tracker.shadowfax.in/#/track?awb={$awb}";
            } elseif (str_contains($courier, 'xpressbees')) {
                $trackingUrl = "https://www.xpressbees.com/track?tracking_id={$awb}";
            } elseif (str_contains($courier, 'ekart')) {
                $trackingUrl = "https://ekartlogistics.com/shipmenttrack/{$awb}";
            }
        }

        DB::beginTransaction();
        try {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $order->status;

            if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                DB::rollBack();
                return back()->with('error', 'Cancelled orders cannot be reopened once cancelled and inventory is restored.');
            }

            if ($oldStatus === 'delivered' && $newStatus !== 'delivered') {
                DB::rollBack();
                return back()->with('error', 'Delivered orders cannot be moved back to an earlier fulfillment status.');
            }

            $updateData = [
                'status' => $newStatus,
                'courier_name' => $validated['courier_name'] ?? $order->courier_name,
                'tracking_number' => $validated['tracking_number'] ?? $order->tracking_number,
                'tracking_url' => $trackingUrl ?? $order->tracking_url,
            ];

            if ($request->filled('kitchen_notes')) {
                $updateData['kitchen_notes'] = $validated['kitchen_notes'];
            }
            if ($request->filled('estimated_delivery_time')) {
                $updateData['estimated_delivery_time'] = $validated['estimated_delivery_time'];
            }

            // Timestamps based on status
            if ($newStatus === 'processing') {
                if (!$order->packed_at) $updateData['packed_at'] = now();
                if ($order->isFoodOrder()) {
                    $updateData['accepted_at'] = $order->accepted_at ?: now();
                    $updateData['preparing_at'] = $order->preparing_at ?: now();
                    $updateData['food_fulfillment_stage'] = 'preparing';
                }
            } elseif ($newStatus === 'ready_for_pickup') {
                if (!$order->packed_at) $updateData['packed_at'] = now();
                if ($order->isFoodOrder()) {
                    $updateData['accepted_at'] = $order->accepted_at ?: now();
                    $updateData['preparing_at'] = $order->preparing_at ?: now();
                    $updateData['ready_at'] = $order->ready_at ?: now();
                    $updateData['food_fulfillment_stage'] = 'ready';
                }
            } elseif ($newStatus === 'shipped') {
                if (!$order->shipped_at) $updateData['shipped_at'] = now();
                if ($order->isFoodOrder()) {
                    $updateData['out_for_delivery_at'] = $order->out_for_delivery_at ?: now();
                    $updateData['food_fulfillment_stage'] = 'out_for_delivery';
                }
            } elseif ($newStatus === 'delivered') {
                if (!$order->delivered_at) $updateData['delivered_at'] = now();
                if ($order->isFoodOrder()) {
                    $updateData['food_fulfillment_stage'] = 'delivered';
                }
            } elseif ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                $updateData['cancelled_at'] = now();
                $updateData['cancelled_by'] = 'vendor';
                $updateData['cancel_reason'] = $request->input('cancel_reason', 'Cancelled by vendor');
                if ($order->isFoodOrder()) {
                    $updateData['food_fulfillment_stage'] = 'cancelled';
                }
                if ($order->payment_status === 'paid') {
                    $updateData['payment_status'] = 'refund_pending';
                }
                if ($order->vendor_payout_status === 'paid') {
                    $updateData['vendor_payout_status'] = 'reversal_pending';
                }

                // Restore stock to inventory (both variants and total_stock)
                \App\Services\StockManagerService::restoreOrderStock($order);

                // Release coupon usage back cleanly
                \App\Services\StockManagerService::releaseOrderCouponUsage($order);

                // Reverse recorded commission idempotently if order had an active commission charge
                app(\App\Services\Monetization\CommissionService::class)->reverseOrderCommission($order, 'Order cancelled by vendor', auth()->id());
            }

            // Payment status updates
            if ($request->filled('payment_status')) {
                $updateData['payment_status'] = $request->payment_status;
                if ($order->paymentClaim) {
                    $claimStatus = match ($request->payment_status) {
                        'paid' => 'verified',
                        'failed' => 'rejected',
                        default => 'submitted',
                    };
                    $order->paymentClaim->update([
                        'status' => $claimStatus,
                        'verified_by' => auth()->id(),
                        'verified_at' => now(),
                        'rejection_reason' => $request->payment_status === 'failed' 
                            ? $request->input('rejection_reason', 'Unverified UTR or payment not received') 
                            : null,
                    ]);
                }
            }

            $order->update($updateData);

            if ($order->payment_status === 'paid' && $newStatus !== 'cancelled') {
                app(\App\Services\Monetization\CommissionService::class)->recordOrderCommission($order);
            }

            // Log status transition
            if ($oldStatus !== $newStatus) {
                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'actor_type' => 'vendor',
                    'actor_id' => auth()->id(),
                    'note' => $newStatus === 'cancelled' ? $order->cancel_reason : "Status updated to {$newStatus}",
                    'ip_address' => $request->ip(),
                ]);
            }

            DB::commit();

            // Notify user
            try {
                $order->user?->notify(new OrderStatusUpdated($order));
            } catch (\Throwable $e) {}

            if ($oldStatus !== $newStatus && $order->user_id) {
                app(NotificationCenterService::class)->notifyUser(
                    (int) $order->user_id,
                    '📦',
                    "Order #{$order->order_number} Updated",
                    'Your order status is now ' . ucfirst(str_replace('_', ' ', $newStatus)) . '.',
                    route('orders.show', $order),
                    'order_status'
                );
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Order status updated successfully.',
                    'order' => $order->fresh(),
                ]);
            }

            return back()->with('success', 'Order status updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Failed to update order: ' . $e->getMessage()], 422);
            }
            return back()->with('error', 'Failed to update order: ' . $e->getMessage());
        }
    }

    public function invoice(Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to invoice.');
        }

        $order->load(['user', 'items.product', 'vendor']);
        return view('orders.invoice', compact('order'));
    }

    public function shippingLabel(Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to shipping label.');
        }

        $order->load(['user', 'items.product', 'items.variant', 'vendor']);
        return view('vendor.orders.shipping-label', compact('order', 'vendor'));
    }

    public function shipAutomated(Request $request, Order $order, ShiprocketService $shiprocket, ShippingWalletService $walletService)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        ShippingWalletService::ensureSchema();

        // Guard: Cannot ship online/UPI orders if payment is not verified as 'paid'
        if ($order->payment_method !== 'cod' && $order->payment_status !== 'paid') {
            return back()->with('error', "Cannot dispatch order: Payment status is '{$order->payment_status}'. Please verify payment as 'Paid' before booking courier. (Only Cash on Delivery orders can be dispatched before payment).");
        }

        $courierId = $request->input('courier_company_id');
        $customPackage = [
            'weight' => $request->filled('package_weight') ? (float) $request->input('package_weight') : null,
            'length' => $request->filled('package_length') ? (int) $request->input('package_length') : 22,
            'breadth' => $request->filled('package_breadth') ? (int) $request->input('package_breadth') : 18,
            'height' => $request->filled('package_height') ? (int) $request->input('package_height') : 8,
        ];

        // Calculate actual original shipping provider tariff to deduct from vendor's wallet
        $totalWeightGrams = 0;
        foreach ($order->items as $item) {
            $w = $item->variant?->product?->weight_grams ?? $item->product?->weight_grams ?? 450;
            $totalWeightGrams += ($w * ($item->quantity ?? 1));
        }
        $weightKg = !empty($customPackage['weight'])
            ? max(0.1, (float) $customPackage['weight'])
            : round(max(0.25, $totalWeightGrams / 1000), 2);

        $rawAddr = $vendor->pickup_address;
        $pickupAddr = is_array($rawAddr) ? $rawAddr : (json_decode($rawAddr ?? '[]', true) ?: []);
        $pickupPincode = $pickupAddr['pincode'] ?? $pickupAddr['pin_code'] ?? config('shipping.fallback_pickup.pincode', '305801');

        $rawCustAddr = $order->address_snapshot;
        $custAddr = is_array($rawCustAddr) ? $rawCustAddr : (json_decode($rawCustAddr ?? '[]', true) ?: []);
        $deliveryPincode = $custAddr['pincode'] ?? $custAddr['pin_code'] ?? '400050';

        $ratesData = $shiprocket->checkRates($pickupPincode, $deliveryPincode, $weightKg, $order->payment_method === 'cod');
        $quote = $walletService->resolveOriginalProviderRatePaise($ratesData, $courierId ? (int) $courierId : null);
        $providerRatePaise = (int) $quote['rate_paise'];

        $vendor->refresh();
        $walletBalance = (int) ($vendor->shipping_wallet_balance_paise ?? 0);
        if ($walletBalance < $providerRatePaise) {
            $shortfallRupees = number_format(($providerRatePaise - $walletBalance) / 100, 2);
            $rateRupees = number_format($providerRatePaise / 100, 2);
            return back()
                ->with('needs_shipping_topup', true)
                ->with('required_rate_paise', $providerRatePaise)
                ->with('error', "Shipping Wallet needs ₹{$rateRupees} (shortfall ₹{$shortfallRupees}). Complete the 1-Click UPI payment & proof below so Admin can verify your pickup balance.");
        }

        // Atomically deduct exact shipping provider tariff BEFORE triggering Shiprocket pickup
        try {
            $walletService->debitForPickup($vendor, $order, $providerRatePaise, [
                'courier_company_id' => $quote['courier_company_id'],
                'courier_name' => $quote['courier_name'],
                'weight_kg' => $weightKg,
            ]);
        } catch (\Throwable $e) {
            return back()
                ->with('needs_shipping_topup', true)
                ->with('required_rate_paise', $providerRatePaise)
                ->with('error', $e->getMessage());
        }

        try {
            $shipment = $shiprocket->createAndBookShipment($order, $courierId ? (int) $courierId : null, $customPackage);

            // Log status transition
            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => $order->status,
                'to_status' => 'shipped',
                'actor_type' => 'vendor',
                'actor_id' => auth()->id(),
                'note' => "Confirm Pickup booked via {$shipment->courier_name}. Deducted ₹" . number_format($providerRatePaise / 100, 2) . " from Shipping Wallet. AWB: {$shipment->awb_code}.",
                'ip_address' => $request->ip(),
            ]);

            // Notify customer
            try {
                $order->user?->notify(new OrderStatusUpdated($order));
            } catch (\Throwable $e) {}

            return back()->with('success', "🚀 Pickup Confirmed! ₹" . number_format($providerRatePaise / 100, 2) . " deducted automatically from your Shipping Wallet. Courier: {$shipment->courier_name} | AWB: {$shipment->awb_code}.");
        } catch (\Throwable $e) {
            $walletService->refundFailedPickup($vendor, $order, $providerRatePaise, $e->getMessage());
            return back()->with('error', "Shipment booking failed (₹" . number_format($providerRatePaise / 100, 2) . " refunded to your wallet): " . $e->getMessage());
        }
    }

    /**
     * Vendor submits manual UPI payment proof (UTR + optional screenshot) to add Shipping Wallet balance.
     */
    public function submitShippingWalletTopup(Request $request, ShippingWalletService $walletService)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            abort(403, 'Unauthorized.');
        }

        ShippingWalletService::ensureSchema();

        $validated = $request->validate([
            'amount_rupees' => ['required', 'numeric', 'min:1', 'max:100000'],
            'utr_number' => ['required', 'string', 'min:6', 'max:60'],
            'order_id' => ['nullable', 'integer'],
            'required_rate_paise' => ['nullable', 'integer', 'min:0'],
            'proof_screenshot' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]);

        $orderId = null;
        if (!empty($validated['order_id'])) {
            $ownedOrder = Order::where('vendor_id', $vendor->id)->find((int) $validated['order_id']);
            if ($ownedOrder) {
                $orderId = $ownedOrder->id;
            }
        }

        $proofPath = null;
        if ($request->hasFile('proof_screenshot')) {
            $proofPath = $request->file('proof_screenshot')->store('shipping-wallet/' . $vendor->id, 'public');
            k71_sync_public_storage($proofPath);
        }

        $amountPaise = (int) round(((float) $validated['amount_rupees']) * 100);
        $utr = strtoupper(trim($validated['utr_number']));
        $vpa = $walletService->getPlatformUpiId();

        VendorShippingWalletTopup::create([
            'vendor_id' => $vendor->id,
            'user_id' => auth()->id(),
            'order_id' => $orderId,
            'amount_paise' => $amountPaise,
            'required_rate_paise' => (int) ($validated['required_rate_paise'] ?? 0),
            'utr_number' => $utr,
            'proof_screenshot' => $proofPath,
            'upi_vpa_used' => $vpa,
            'status' => 'pending',
        ]);

        return back()->with('success', "✓ UPI Proof (UTR: {$utr}) submitted for ₹" . number_format($amountPaise / 100, 2) . "! Once verified by Master Admin, your Shipping Wallet balance will update automatically so you can Confirm Pickup.");
    }

    public function simulateShipping(Request $request, Order $order, ShiprocketService $shiprocket)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        $targetState = $request->input('target_status', 'in_transit');
        $shipment = $shiprocket->simulateState($order, $targetState);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => $order->status,
            'to_status' => ($targetState === 'delivered' ? 'delivered' : 'shipped'),
            'actor_type' => 'vendor',
            'actor_id' => auth()->id(),
            'note' => "Simulated courier state transition to: {$targetState}",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "⚡ Simulated courier status updated to: {$targetState} (AWB: {$shipment->awb_code})");
    }

    /**
     * Vendor accepts the order once bank settlement is cleared.
     * Instantly triggers 95% net payout to the vendor's UPI ID.
     */
    public function acceptOrder(Request $request, Order $order, PayoutService $payoutService)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        // For COD orders: no online gateway settlement is required before accepting to pack
        if ($order->payment_method === 'cod') {
            DB::beginTransaction();
            try {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (in_array($lockedOrder->status, ['cancelled', 'delivered', 'shipped', 'out_for_delivery'], true)) {
                    DB::rollBack();
                    return back()->with('error', "Order #{$lockedOrder->order_number} is already {$lockedOrder->status} and cannot be accepted.");
                }

                $oldStatus = $lockedOrder->status;
                $acceptPayload = [
                    'status' => 'processing',
                    'packed_at' => $lockedOrder->packed_at ?: now(),
                    'vendor_accepted_at' => now(),
                ];
                if ($lockedOrder->isFoodOrder()) {
                    $acceptPayload['accepted_at'] = $lockedOrder->accepted_at ?: now();
                    $acceptPayload['preparing_at'] = $lockedOrder->preparing_at ?: now();
                    $acceptPayload['food_fulfillment_stage'] = 'preparing';
                }
                $lockedOrder->update($acceptPayload);

                OrderStatusLog::create([
                    'order_id' => $lockedOrder->id,
                    'from_status' => $oldStatus,
                    'to_status' => 'processing',
                    'actor_type' => 'vendor',
                    'actor_id' => auth()->id(),
                    'note' => "COD Order accepted by vendor. Ready for courier packing and doorstep delivery.",
                    'ip_address' => $request->ip(),
                ]);

                DB::commit();
                $order = $lockedOrder->fresh(['user']);

                // Notify customer
                try {
                    $order->user?->notify(new OrderStatusUpdated($order));
                } catch (\Throwable $e) {}

                if ($order->user_id) {
                    app(NotificationCenterService::class)->notifyUser(
                        (int) $order->user_id,
                        '✅',
                        "Order #{$order->order_number} Accepted",
                        "{$vendor->shop_name} has accepted your COD order and started preparing it.",
                        route('orders.show', $order),
                        'order_status'
                    );
                }

                return back()->with('success', "🎉 COD Order Accepted! Please pack the garment for courier pickup. Cash will be collected upon delivery.");
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', "Failed to accept COD order: " . $e->getMessage());
            }
        }

        $settings = $vendor->settings;
        if (!$settings || empty(trim($settings->upi_id ?? ''))) {
            return back()->with('error', "Please configure your UPI ID under Operations & Payments settings before accepting orders.");
        }

        DB::beginTransaction();
        try {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedOrder->status, ['cancelled', 'delivered', 'shipped', 'out_for_delivery'], true)) {
                DB::rollBack();
                return back()->with('error', "Order #{$lockedOrder->order_number} is already {$lockedOrder->status} and cannot be accepted.");
            }

            // Guard 1: Cannot accept until bank settlement is cleared
            if ($lockedOrder->settlement_status !== 'cleared') {
                DB::rollBack();
                $unlockTime = $lockedOrder->settlement_expected_at ? $lockedOrder->settlement_expected_at->format('M d, Y h:i A') : 'the next banking day';
                return back()->with('error', "Cannot accept order yet: Customer payment settlement is still clearing with PhonePe. Funds will unlock on {$unlockTime}.");
            }

            // Guard 2: Prevent duplicate acceptance / payouts
            if ($lockedOrder->vendor_payout_status === 'paid') {
                DB::rollBack();
                return back()->with('info', "Order is already accepted and payout was previously transferred.");
            }

            // Disburse instant payout to vendor's UPI ID
            $payoutResult = $payoutService->disburseVendorPayout($lockedOrder);

            $oldStatus = $lockedOrder->status;
            $acceptOnlinePayload = [
                'status' => 'processing',
                'packed_at' => $lockedOrder->packed_at ?: now(),
                'vendor_accepted_at' => now(),
            ];
            if ($lockedOrder->isFoodOrder()) {
                $acceptOnlinePayload['accepted_at'] = $lockedOrder->accepted_at ?: now();
                $acceptOnlinePayload['preparing_at'] = $lockedOrder->preparing_at ?: now();
                $acceptOnlinePayload['food_fulfillment_stage'] = 'preparing';
            }
            $lockedOrder->update($acceptOnlinePayload);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $oldStatus,
                'to_status' => 'processing',
                'actor_type' => 'vendor',
                'actor_id' => auth()->id(),
                'note' => "Order accepted by vendor. Instant payout of ₹" . number_format($payoutResult['amount'] / 100, 2) . " disbursed to {$payoutResult['vpa']} (Bank UTR: {$payoutResult['utr']}). Ready for courier packing.",
                'ip_address' => $request->ip(),
            ]);

            DB::commit();
            $order = $lockedOrder->fresh(['user']);

            // Notify customer
            try {
                $order->user?->notify(new OrderStatusUpdated($order));
            } catch (\Throwable $e) {}

            // Notify Admin with Vendor UPI and exact payout amount
            try {
                $adminEmail = config('mail.admin_email', 'crab.hashir@gmail.com');
                \Illuminate\Support\Facades\Notification::route('mail', $adminEmail)
                    ->notify(new \App\Notifications\AdminPayoutDueNotification($order, $payoutResult));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Failed to send admin payout alert: " . $e->getMessage());
            }

            return back()->with('success', "🎉 Order Accepted! ₹" . number_format($payoutResult['amount'] / 100, 2) . " has been recorded for payout to your UPI ({$payoutResult['vpa']}). Please pack the garment.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', "Payout disbursement failed: " . $e->getMessage());
        }
    }

    /**
     * Vendor rejects the order (e.g. out of stock / defect).
     * Restores stock and marks customer refund initiated without sending any money to vendor.
     */
    public function rejectOrder(Request $request, Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        // Guard: Cannot reject if payout has already been sent
        if ($order->vendor_payout_status === 'paid') {
            return back()->with('error', "Cannot reject order: Payout has already been transferred to your account.");
        }

        $reason = trim($request->input('cancel_reason', 'Item out of stock or defect found in inventory'));

        DB::beginTransaction();
        try {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with(['items.variant', 'items.product'])->firstOrFail();
            if ($lockedOrder->vendor_payout_status === 'paid') {
                DB::rollBack();
                return back()->with('error', "Cannot reject order: Payout has already been transferred to your account.");
            }
            if (in_array($lockedOrder->status, ['cancelled', 'delivered'], true)) {
                DB::rollBack();
                return back()->with('error', "Order #{$lockedOrder->order_number} is already {$lockedOrder->status}.");
            }

            $oldStatus = $lockedOrder->status;
            $rejectPayload = [
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => 'vendor',
                'cancel_reason' => $reason,
                'vendor_rejected_at' => now(),
                'vendor_rejection_reason' => $reason,
                'vendor_payout_status' => 'refunded',
            ];
            if ($lockedOrder->isFoodOrder()) {
                $rejectPayload['food_fulfillment_stage'] = 'cancelled';
            }
            if ($lockedOrder->payment_status === 'paid') {
                $rejectPayload['payment_status'] = 'refund_pending';
            }

            $lockedOrder->update($rejectPayload);

            // Restore inventory stock & release coupon/commission cleanly
            \App\Services\StockManagerService::restoreOrderStock($lockedOrder);
            \App\Services\StockManagerService::releaseOrderCouponUsage($lockedOrder);
            app(\App\Services\Monetization\CommissionService::class)->reverseOrderCommission($lockedOrder, "Order rejected by vendor: {$reason}", auth()->id());

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $oldStatus,
                'to_status' => 'cancelled',
                'actor_type' => 'vendor',
                'actor_id' => auth()->id(),
                'note' => "Order rejected by vendor before payout: {$reason}. Customer refund initiated.",
                'ip_address' => $request->ip(),
            ]);

            DB::commit();
            $order = $lockedOrder->fresh(['user']);

            // Notify customer
            try {
                $order->user?->notify(new OrderStatusUpdated($order));
            } catch (\Throwable $e) {}

            if ($order->user_id) {
                app(NotificationCenterService::class)->notifyUser(
                    (int) $order->user_id,
                    '❌',
                    "Order #{$order->order_number} Cancelled",
                    "{$vendor->shop_name} could not fulfill this order: {$reason}",
                    route('orders.show', $order),
                    'order_cancelled'
                );
            }

            return back()->with('success', "Order #{$order->order_number} has been rejected. Stock restored to inventory and customer refund initiated.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', "Rejection failed: " . $e->getMessage());
        }
    }

    /**
     * Testing Simulator: Instantly simulate bank settlement clearance
     */
    public function simulateSettlement(Request $request, Order $order, SettlementService $settlementService)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        $settlementService->markSettled($order, null, 'vendor_simulator');

        return back()->with('success', "⚡ Bank Settlement Simulation Complete! Funds credited to K71 Platform Settlement Account. Order is now UNLOCKED for Acceptance & Instant Payout!");
    }

    /**
     * Real-time polling endpoint for incoming orders with loud audio chime
     */
    public function checkNewOrders(Request $request)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $lastOrderId = (int) $request->query('last_order_id', 0);
        $pendingOrders = Order::where('vendor_id', $vendor->id)
            ->whereIn('status', ['pending', 'processing'])
            ->with(['items.product', 'user'])
            ->latest('id')
            ->get();

        $newOrders = $lastOrderId > 0 
            ? $pendingOrders->where('id', '>', $lastOrderId)->values()
            : collect();

        $latestOrder = Order::where('vendor_id', $vendor->id)->latest('id')->first();

        return response()->json([
            'pending_count' => $pendingOrders->count(),
            'has_new' => $newOrders->isNotEmpty(),
            'new_orders' => $newOrders->map(fn($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'total' => '₹' . number_format(($o->total_amount ?? 0) / 100, 2),
                'items_count' => $o->items->count(),
                'customer' => $o->user?->name ?? 'Guest Buyer',
                'created_at' => $o->created_at?->diffForHumans() ?? 'Just now',
                'url' => route('vendor.orders.show', $o->id),
            ]),
            'latest_order_id' => $latestOrder?->id ?? 0,
        ]);
    }

    /**
     * Vendor approve customer payment proof (UTR / Screenshot)
     */
    public function approvePaymentProof(Request $request, Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        DB::beginTransaction();
        try {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('paymentClaim')->firstOrFail();

            if ($lockedOrder->status === 'cancelled' || $lockedOrder->payment_status === 'refund_pending') {
                DB::rollBack();
                return back()->with('error', "Order #{$lockedOrder->order_number} is cancelled or flagged for refund and cannot be marked paid.");
            }

            if ($lockedOrder->payment_status === 'paid') {
                DB::rollBack();
                return back()->with('info', "Order #{$lockedOrder->order_number} is already marked as Paid.");
            }

            if ($lockedOrder->paymentClaim) {
                $lockedOrder->paymentClaim->update([
                    'status' => 'approved',
                    'verified_at' => now(),
                ]);
            }

            $oldStatus = $lockedOrder->status;
            $newStatus = $oldStatus === 'pending' ? 'processing' : $oldStatus;

            $lockedOrder->update([
                'payment_status' => 'paid',
                'status' => $newStatus,
            ]);

            app(\App\Services\Monetization\CommissionService::class)->recordOrderCommission($lockedOrder);

            \App\Models\OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'actor_type' => 'vendor',
                'actor_id' => auth()->id(),
                'note' => "Payment verified and approved by vendor. Bank UTR/Proof confirmed.",
                'ip_address' => $request->ip(),
            ]);

            DB::commit();
            return back()->with('success', "Payment approved successfully! Order #{$lockedOrder->order_number} is now marked as Paid.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', "Failed to approve payment: " . $e->getMessage());
        }
    }

    /**
     * Vendor reject customer payment proof (UTR / Screenshot)
     */
    public function rejectPaymentProof(Request $request, Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to order.');
        }

        $reason = trim((string) $request->input('reason', $request->input('rejection_reason', 'Transaction ID / UTR not found in bank statement')))
            ?: 'Transaction ID / UTR not found in bank statement';

        DB::beginTransaction();
        try {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('paymentClaim')->firstOrFail();

            if ($lockedOrder->payment_status === 'paid' || $lockedOrder->payment_status === 'refund_pending' || in_array($lockedOrder->status, ['cancelled', 'shipped', 'out_for_delivery', 'delivered'], true)) {
                DB::rollBack();
                return back()->with('error', "Payment proof cannot be rejected after Order #{$lockedOrder->order_number} is {$lockedOrder->payment_status}/{$lockedOrder->status}.");
            }

            if ($lockedOrder->paymentClaim) {
                $lockedOrder->paymentClaim->update([
                    'status' => 'rejected',
                    'rejection_reason' => $reason,
                ]);
            }

            $lockedOrder->update([
                'payment_status' => 'failed',
            ]);

            \App\Models\OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $lockedOrder->status,
                'to_status' => $lockedOrder->status,
                'actor_type' => 'vendor',
                'actor_id' => auth()->id(),
                'note' => "Payment proof rejected by vendor: {$reason}",
                'ip_address' => $request->ip(),
            ]);

            DB::commit();
            return back()->with('success', "Payment proof rejected for Order #{$lockedOrder->order_number}.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', "Failed to reject payment: " . $e->getMessage());
        }
    }

    /**
     * Get nearby delivery partners for fast dispatch (Blinkit speed)
     */
    public function getNearbyDeliveryPartners(Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $vLat = null;
        $vLng = null;
        if (is_array($vendor->pickup_address) && !empty($vendor->pickup_address['lat']) && !empty($vendor->pickup_address['lng'])) {
            $vLat = (float) $vendor->pickup_address['lat'];
            $vLng = (float) $vendor->pickup_address['lng'];
        }

        $partners = \App\Models\DeliveryPartner::realFleet()->where('is_online', true)
            ->with(['activeAssignments' => function($q) {
                $q->with('order');
            }])
            ->get()
            ->map(function ($p) use ($vLat, $vLng) {
                $dist = $p->distanceTo($vLat, $vLng);
                $fare = $p->calculateDeliveryFee($dist);
                $isBusy = $p->activeAssignments->isNotEmpty();
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'phone' => $p->phone,
                    'vehicle_type' => ucfirst($p->vehicle_type ?? 'bike'),
                    'vehicle_number' => $p->vehicle_number ?: 'Plate not added',
                    'rating' => number_format((float) ($p->rating ?? 5.0), 1),
                    'total_deliveries' => (int) ($p->total_deliveries ?? 0),
                    'distance_km' => $dist,
                    'eta_minutes' => $dist !== null ? max(3, round($dist * 3.5)) : null,
                    'base_delivery_fee' => (float) ($p->base_delivery_fee ?? 30.00),
                    'per_km_rate' => (float) ($p->per_km_rate ?? 15.00),
                    'calculated_payout' => $fare,
                    'fare_formatted' => '₹' . number_format($fare, 2),
                    'is_busy' => $isBusy,
                    'status_label' => $isBusy ? 'On Active Delivery' : 'Available for Pickup',
                ];
            })
            ->sortBy(fn ($p) => $p['distance_km'] ?? 999999)
            ->values();

        return response()->json([
            'partners' => $partners,
            'vendor_location' => is_array($vendor->pickup_address) ? ($vendor->pickup_address['line_1'] ?? $vendor->shop_name) : $vendor->shop_name,
        ]);
    }

    /**
     * Confirm order and dispatch to chosen delivery partner
     */
    public function assignDeliveryPartner(Request $request, Order $order)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor || $order->vendor_id !== $vendor->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $partnerId = $request->input('delivery_partner_id');
        $partner = \App\Models\DeliveryPartner::realFleet()->with('user')->findOrFail($partnerId);
        if (!$partner->is_online || $partner->user?->is_blocked) {
            return response()->json(['success' => false, 'message' => 'This delivery partner is currently offline or unavailable.'], 422);
        }

        $vLat = null;
        $vLng = null;
        if (is_array($vendor->pickup_address) && !empty($vendor->pickup_address['lat']) && !empty($vendor->pickup_address['lng'])) {
            $vLat = (float) $vendor->pickup_address['lat'];
            $vLng = (float) $vendor->pickup_address['lng'];
        }

        $dist = $partner->distanceTo($vLat, $vLng);
        $fare = $partner->calculateDeliveryFee($dist);

        try {
            DB::transaction(function () use ($order, $vendor, $partner, $dist, $fare, $request) {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if (in_array($lockedOrder->status, ['cancelled', 'delivered'], true)) {
                    throw new \RuntimeException("Cannot assign a delivery partner to a {$lockedOrder->status} order.");
                }

                $inTransit = \App\Models\DeliveryAssignment::where('order_id', $lockedOrder->id)
                    ->whereIn('status', ['accepted', 'picked_up'])
                    ->lockForUpdate()
                    ->exists();
                if ($inTransit) {
                    throw new \RuntimeException('A delivery partner has already accepted or picked up this order.');
                }

                // Close any earlier unaccepted offer cleanly before assigning new partner
                \App\Models\DeliveryAssignment::where('order_id', $lockedOrder->id)
                    ->where('status', 'assigned')
                    ->update(['status' => 'cancelled']);

                \App\Models\DeliveryAssignment::create([
                    'order_id' => $lockedOrder->id,
                    'delivery_partner_id' => $partner->id,
                    'vendor_id' => $vendor->id,
                    'status' => 'assigned',
                    'pickup_distance_km' => $dist,
                    'payout_amount' => $fare,
                    'assigned_at' => now(),
                ]);

                $oldStatus = $lockedOrder->status;
                $targetStatus = in_array($oldStatus, ['ready_for_pickup', 'shipped', 'out_for_delivery'], true)
                    ? $oldStatus
                    : 'processing';
                if ($targetStatus !== $oldStatus) {
                    $lockedOrder->update([
                        'status' => $targetStatus,
                    ]);
                }

                $distText = $dist !== null ? "{$dist} km away • " : '';
                \App\Models\OrderStatusLog::create([
                    'order_id' => $lockedOrder->id,
                    'from_status' => $oldStatus,
                    'to_status' => $targetStatus,
                    'actor_type' => 'vendor',
                    'actor_id' => auth()->id(),
                    'note' => "Assigned to Fast Delivery Partner {$partner->name} ({$distText}₹{$fare} delivery fare). Pickup alert ring dispatched.",
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        if ($partner->user_id) {
            app(NotificationCenterService::class)->notifyUser(
                (int) $partner->user_id,
                '🛵',
                "New Delivery Assignment — #{$order->order_number}",
                "{$vendor->shop_name} assigned a delivery pickup (Payout ₹" . number_format($fare, 2) . ").",
                route('delivery.dashboard'),
                'delivery_assignment'
            );
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "Order dispatched to {$partner->name}! Alert ring sent to delivery partner.",
            'partner' => [
                'name' => $partner->name,
                'phone' => $partner->phone,
                'vehicle' => $partner->vehicle_number ?: 'Plate not added',
                'fare' => '₹' . number_format($fare, 2),
                'distance' => $dist !== null ? ($dist . ' km') : 'Distance pending',
            ]
        ]);
    }

    /**
     * Dedicated full-page Delivery Fleet and Delivery Boy Management for Food and Feasto vendors
     */
    public function deliveryPartnersIndex(Request $request)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor) abort(403);

        $vLat = null;
        $vLng = null;
        if (is_array($vendor->pickup_address) && !empty($vendor->pickup_address['lat']) && !empty($vendor->pickup_address['lng'])) {
            $vLat = (float) $vendor->pickup_address['lat'];
            $vLng = (float) $vendor->pickup_address['lng'];
        }

        $partners = \App\Models\DeliveryPartner::realFleet()->with(['assignments' => function($q) {
            $q->whereIn('status', ['assigned', 'accepted', 'picked_up'])->with('order');
        }])->get()->map(function($p) use ($vLat, $vLng) {
            $activeAssignment = $p->assignments->first(function($a) {
                return in_array($a->status, ['assigned', 'accepted', 'picked_up']);
            });
            $p->active_assignment = $activeAssignment;
            $p->is_busy = !is_null($activeAssignment);
            $p->distance_km = $p->distanceTo($vLat, $vLng);
            $p->eta_minutes = $p->distance_km !== null ? max(3, (int) round($p->distance_km * 3.5)) : null;
            return $p;
        })->sortBy(fn ($p) => [$p->is_online ? 0 : 1, $p->distance_km ?? 999999])->values();

        $activeOrdersNeedingDispatch = Order::where('vendor_id', $vendor->id)
            ->whereIn('status', ['pending', 'processing'])
            ->where(function($q) {
                $q->whereDoesntHave('deliveryAssignment')
                  ->orWhereHas('deliveryAssignment', function($aq) {
                      $aq->whereIn('status', ['cancelled', 'failed']);
                  });
            })
            ->latest()
            ->get();

        return view('vendor.delivery-partners.index', compact('vendor', 'partners', 'activeOrdersNeedingDispatch'));
    }

    /**
     * Bulk update order statuses for the authenticated vendor (e.g. bulk pack or mark shipped).
     */
    public function bulkUpdateStatus(Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            abort(403, 'Unauthorized vendor account.');
        }

        $validated = $request->validate([
            'order_ids' => 'required|array|min:1|max:50',
            'order_ids.*' => 'integer|exists:orders,id',
            'status' => 'required|string|in:processing,ready_for_pickup,shipped,delivered',
        ]);

        $newStatus = $validated['status'];
        $orderIds = $validated['order_ids'];

        $orders = Order::where('vendor_id', $vendor->id)
            ->whereIn('id', $orderIds)
            ->get();

        $updatedCount = 0;
        $skippedCount = 0;

        DB::beginTransaction();
        try {
            foreach ($orders as $order) {
                // Guard: cannot reopen cancelled or change delivered orders
                if ($order->status === 'cancelled' || $order->status === 'delivered') {
                    $skippedCount++;
                    continue;
                }

                $oldStatus = $order->status;
                if ($oldStatus === $newStatus) {
                    $skippedCount++;
                    continue;
                }

                $updateData = ['status' => $newStatus];
                if ($newStatus === 'processing' && !$order->packed_at) {
                    $updateData['packed_at'] = now();
                }

                $order->update($updateData);

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'actor_type' => 'vendor',
                    'actor_id' => auth()->id(),
                    'note' => "Bulk status updated to {$newStatus}",
                    'ip_address' => $request->ip(),
                ]);

                if ($order->user_id) {
                    app(NotificationCenterService::class)->notifyUser(
                        (int) $order->user_id,
                        '📦',
                        "Order #{$order->order_number} Updated",
                        'Your order status is now ' . ucfirst(str_replace('_', ' ', $newStatus)) . '.',
                        route('orders.show', $order),
                        'order_status'
                    );
                }

                $updatedCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $msg = 'Failed to bulk update orders: ' . $e->getMessage();
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $msg], 500) : back()->with('error', $msg);
        }

        $msg = "{$updatedCount} order(s) updated to " . ucfirst(str_replace('_', ' ', $newStatus)) . ($skippedCount > 0 ? " ({$skippedCount} skipped)." : ".");
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'status' => $newStatus,
            ]);
        }

        return back()->with('success', $msg);
    }
}

