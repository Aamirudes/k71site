<?php

namespace App\Services\Food;

use App\Models\AuditLog;
use App\Models\BillPayment;
use App\Models\BillRefund;
use App\Models\Order;
use App\Models\RestaurantBill;
use App\Models\RestaurantReceipt;
use App\Models\TableSession;
use App\Services\Monetization\CommissionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class FoodBillingService
{
    public function __construct(
        private readonly FoodTableSessionService $tableSessions
    ) {}

    /**
     * Generate or refresh the consolidated bill for an entire dine-in table session (spanning multiple orders).
     */
    public function syncBillForSession(TableSession $session, ?int $actorUserId = null): RestaurantBill
    {
        return DB::transaction(function () use ($session, $actorUserId) {
            $lockedSession = TableSession::whereKey($session->id)->lockForUpdate()->with(['vendor.settings', 'orders.items'])->firstOrFail();
            $vendor = $lockedSession->vendor;
            $settings = $vendor?->settings;

            $orders = $lockedSession->orders->whereNotIn('status', ['cancelled', 'rejected'])->values();

            $subtotal = (int) $orders->sum('subtotal');
            $discount = (int) $orders->sum('discount_amount');
            $tax = (int) $orders->sum('tax_amount');

            // Apply configured dine-in service charge % cleanly if not already included
            $svcPct = (float) ($settings?->table_service_charge_percent ?? 0);
            $netFoodBase = max(0, $subtotal - $discount);
            $serviceCharge = $svcPct > 0 ? (int) round($netFoodBase * ($svcPct / 100)) : (int) $orders->sum('service_charge_amount');

            // Apply dine-in extra tax only if order item taxes were 0 and vendor configured dine_in_tax_percent
            $dineInTaxPct = $settings?->dine_in_tax_percent;
            if ($tax === 0 && $dineInTaxPct !== null && (float) $dineInTaxPct > 0) {
                $tax = (int) round($netFoodBase * (((float) $dineInTaxPct) / 100));
            }

            $bill = RestaurantBill::where('table_session_id', $lockedSession->id)
                ->where('status', '!=', 'void')
                ->lockForUpdate()
                ->first();

            $tipPaise = (int) ($bill?->tip_paise ?? $orders->sum('tip_amount'));
            $totalPaise = $netFoodBase + $serviceCharge + $tipPaise;

            // Note: If menu prices are tax-exclusive, add $tax if configured, otherwise keep transparent breakdown
            if ($settings?->dine_in_tax_percent !== null && (float) $settings->dine_in_tax_percent > 0 && (int) $orders->sum('tax_amount') === 0) {
                $totalPaise += $tax;
            }

            $snapshotItems = [];
            foreach ($orders as $ord) {
                foreach ($ord->items->where('kds_status', '!=', 'cancelled') as $it) {
                    $snapshotItems[] = [
                        'order_item_id' => $it->id,
                        'order_number' => $ord->order_number,
                        'title' => $it->snapshot['title'] ?? 'Item',
                        'variant' => $it->snapshot['variant_sku'] ?? null,
                        'quantity' => $it->quantity,
                        'unit_price_paise' => $it->unit_price,
                        'total_price_paise' => $it->total_price,
                    ];
                }
            }

            if ($bill) {
                $paid = (int) $bill->paid_paise;
                $newStatus = $paid >= $totalPaise && $totalPaise > 0 ? 'paid' : ($paid > 0 ? 'partially_paid' : 'open');
                $bill->update([
                    'subtotal_paise' => $subtotal,
                    'discount_paise' => $discount,
                    'tax_paise' => $tax,
                    'service_charge_paise' => $serviceCharge,
                    'tip_paise' => $tipPaise,
                    'total_paise' => $totalPaise,
                    'status' => $newStatus,
                    'snapshot_json' => ['items' => $snapshotItems, 'order_ids' => $orders->pluck('id')->all()],
                ]);
            } else {
                $bill = RestaurantBill::create([
                    'vendor_id' => $lockedSession->vendor_id,
                    'table_session_id' => $lockedSession->id,
                    'status' => 'open',
                    'subtotal_paise' => $subtotal,
                    'discount_paise' => $discount,
                    'tax_paise' => $tax,
                    'service_charge_paise' => $serviceCharge,
                    'tip_paise' => $tipPaise,
                    'total_paise' => $totalPaise,
                    'paid_paise' => 0,
                    'snapshot_json' => ['items' => $snapshotItems, 'order_ids' => $orders->pluck('id')->all()],
                    'created_by_user_id' => $actorUserId,
                ]);
            }

            return $bill->fresh(['payments', 'refunds', 'receipts']);
        });
    }

    /**
     * Generate or fetch a bill for a single Order (takeaway / delivery / counter POS).
     */
    public function syncBillForOrder(Order $order, ?int $actorUserId = null): RestaurantBill
    {
        if ($order->table_session_id) {
            return $this->syncBillForSession($order->tableSession, $actorUserId);
        }

        return DB::transaction(function () use ($order, $actorUserId) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('items')->firstOrFail();

            $bill = RestaurantBill::where('order_id', $lockedOrder->id)
                ->where('status', '!=', 'void')
                ->lockForUpdate()
                ->first();

            $itemsSnap = $lockedOrder->items->where('kds_status', '!=', 'cancelled')->map(fn ($it) => [
                'order_item_id' => $it->id,
                'order_number' => $lockedOrder->order_number,
                'title' => $it->snapshot['title'] ?? 'Item',
                'variant' => $it->snapshot['variant_sku'] ?? null,
                'quantity' => $it->quantity,
                'unit_price_paise' => $it->unit_price,
                'total_price_paise' => $it->total_price,
            ])->values()->all();

            if ($bill) {
                $total = (int) $lockedOrder->total_amount + (int) $bill->tip_paise - (int) $lockedOrder->tip_amount;
                $bill->update([
                    'subtotal_paise' => (int) $lockedOrder->subtotal,
                    'discount_paise' => (int) $lockedOrder->discount_amount,
                    'tax_paise' => (int) $lockedOrder->tax_amount,
                    'service_charge_paise' => (int) $lockedOrder->service_charge_amount,
                    'total_paise' => max(0, $total),
                    'snapshot_json' => ['items' => $itemsSnap, 'order_ids' => [$lockedOrder->id]],
                ]);
                return $bill->fresh(['payments']);
            }

            $alreadyPaid = $lockedOrder->payment_status === 'paid' ? (int) $lockedOrder->total_amount : 0;

            return RestaurantBill::create([
                'vendor_id' => $lockedOrder->vendor_id,
                'order_id' => $lockedOrder->id,
                'status' => $alreadyPaid >= (int) $lockedOrder->total_amount ? 'paid' : 'open',
                'subtotal_paise' => (int) $lockedOrder->subtotal,
                'discount_paise' => (int) $lockedOrder->discount_amount,
                'tax_paise' => (int) $lockedOrder->tax_amount,
                'service_charge_paise' => (int) $lockedOrder->service_charge_amount,
                'tip_paise' => (int) $lockedOrder->tip_amount,
                'total_paise' => (int) $lockedOrder->total_amount,
                'paid_paise' => $alreadyPaid,
                'settled_at' => $alreadyPaid >= (int) $lockedOrder->total_amount ? now() : null,
                'snapshot_json' => ['items' => $itemsSnap, 'order_ids' => [$lockedOrder->id]],
                'created_by_user_id' => $actorUserId,
            ]);
        });
    }

    /**
     * Configure optional tip (separate from food revenue & tax) and optional split strategy.
     */
    public function updateTipAndSplit(RestaurantBill $bill, array $data, ?int $actorUserId = null): RestaurantBill
    {
        return DB::transaction(function () use ($bill, $data, $actorUserId) {
            $locked = RestaurantBill::whereKey($bill->id)->lockForUpdate()->with('vendor.settings')->firstOrFail();

            if ($locked->status === 'paid' || $locked->status === 'void') {
                throw ValidationException::withMessages(['bill' => ['Cannot modify tip or split mode on a settled or void bill.']]);
            }

            $tipPaise = array_key_exists('tip_paise', $data)
                ? max(0, (int) $data['tip_paise'])
                : (int) $locked->tip_paise;

            $tipDiff = $tipPaise - (int) $locked->tip_paise;
            $newTotal = max(0, (int) $locked->total_paise + $tipDiff);

            $splitMode = $data['split_mode'] ?? $locked->split_mode ?? 'none';
            $splitConfig = $data['split_config'] ?? $locked->split_config_json;

            // Compute exact equal shares with remainder handling if split_mode === 'equal'
            if ($splitMode === 'equal' && !empty($splitConfig['ways'])) {
                $ways = max(2, min(20, (int) $splitConfig['ways']));
                $remaining = max(0, $newTotal - (int) $locked->paid_paise);
                $baseShare = intdiv($remaining, $ways);
                $remainder = $remaining - ($baseShare * $ways);
                $shares = [];
                for ($i = 1; $i <= $ways; $i++) {
                    $shares[] = [
                        'share' => $i,
                        'amount_paise' => $baseShare + ($i === 1 ? $remainder : 0),
                    ];
                }
                $splitConfig['shares'] = $shares;
            }

            $policy = $locked->vendor?->settings?->tip_distribution_policy ?? 'pool_all';
            $tipAlloc = $tipPaise > 0 ? [
                'policy' => $policy,
                'tip_paise' => $tipPaise,
                'updated_by' => $actorUserId,
                'updated_at' => now()->toIso8601String(),
            ] : null;

            $locked->update([
                'tip_paise' => $tipPaise,
                'total_paise' => $newTotal,
                'split_mode' => $splitMode,
                'split_config_json' => $splitConfig,
                'tip_allocation_json' => $tipAlloc,
            ]);

            if ($locked->order_id) {
                Order::where('id', $locked->order_id)->update(['tip_amount' => $tipPaise]);
            }

            return $locked->fresh(['payments']);
        });
    }

    /**
     * Concurrency-safe payment allocation. Prevents duplicate payments, race over-payments, or settling without full balance.
     */
    public function recordPayment(RestaurantBill $bill, array $data, ?int $actorUserId = null): BillPayment
    {
        $amountPaise = (int) ($data['amount_paise'] ?? 0);
        if ($amountPaise <= 0) {
            throw ValidationException::withMessages(['amount_paise' => ['Payment amount must be greater than zero.']]);
        }

        $method = (string) ($data['payment_method'] ?? 'cash');
        if (!in_array($method, ['cash', 'upi', 'card', 'bank_transfer', 'phonepe', 'pay_at_counter', 'pay_at_table'], true)) {
            throw ValidationException::withMessages(['payment_method' => ['Unsupported payment method.']]);
        }

        $idempKey = !empty($data['idempotency_key']) ? substr((string) $data['idempotency_key'], 0, 80) : null;

        return DB::transaction(function () use ($bill, $data, $amountPaise, $method, $idempKey, $actorUserId) {
            $lockedBill = RestaurantBill::whereKey($bill->id)->lockForUpdate()->with(['tableSession.table'])->firstOrFail();

            if ($idempKey) {
                $existing = BillPayment::where('bill_id', $lockedBill->id)
                    ->where('idempotency_key', $idempKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            if ($lockedBill->status === 'void') {
                throw ValidationException::withMessages(['bill' => ['This bill is void and cannot accept payments.']]);
            }

            $remaining = $lockedBill->remaining_paise;
            if ($remaining <= 0 || $lockedBill->status === 'paid') {
                throw ValidationException::withMessages(['amount_paise' => ['This bill is already fully paid.']]);
            }

            if ($amountPaise > $remaining) {
                $remFormatted = '₹' . number_format($remaining / 100, 2);
                throw ValidationException::withMessages([
                    'amount_paise' => ["Payment amount exceeds remaining outstanding balance ({$remFormatted}). Concurrent overpayment blocked."],
                ]);
            }

            $targetStatus = $data['status'] ?? 'succeeded';
            if (!in_array($targetStatus, ['succeeded', 'pending', 'failed', 'cancelled'], true)) {
                $targetStatus = 'succeeded';
            }

            $payment = BillPayment::create([
                'bill_id' => $lockedBill->id,
                'vendor_id' => $lockedBill->vendor_id,
                'guest_name' => !empty($data['guest_name']) ? substr(trim((string) $data['guest_name']), 0, 80) : null,
                'payment_method' => $method,
                'amount_paise' => $amountPaise,
                'tip_paise' => max(0, (int) ($data['tip_paise'] ?? 0)),
                'status' => $targetStatus,
                'provider_reference' => !empty($data['provider_reference']) ? substr(trim((string) $data['provider_reference']), 0, 120) : null,
                'idempotency_key' => $idempKey,
                'allocated_items_json' => $data['allocated_items'] ?? null,
                'recorded_by_user_id' => $actorUserId,
                'paid_at' => $targetStatus === 'succeeded' ? now() : null,
                'notes' => !empty($data['notes']) ? substr(trim((string) $data['notes']), 0, 255) : null,
            ]);

            if ($targetStatus === 'succeeded') {
                $newPaid = (int) $lockedBill->paid_paise + $amountPaise;
                $isFullyPaid = $newPaid >= (int) $lockedBill->total_paise;
                $newBillStatus = $isFullyPaid ? 'paid' : 'partially_paid';

                $lockedBill->update([
                    'paid_paise' => $newPaid,
                    'status' => $newBillStatus,
                    'settled_at' => $isFullyPaid ? now() : null,
                ]);

                // Propagate bill_status & payment_status to linked order(s) accurately
                $orderIds = [];
                if ($lockedBill->table_session_id) {
                    $orderIds = Order::where('table_session_id', $lockedBill->table_session_id)
                        ->whereNotIn('status', ['cancelled', 'rejected'])
                        ->pluck('id')
                        ->all();
                } elseif ($lockedBill->order_id) {
                    $orderIds = [$lockedBill->order_id];
                }

                if (!empty($orderIds)) {
                    Order::whereIn('id', $orderIds)->update([
                        'bill_status' => $isFullyPaid ? 'paid' : 'partially_paid',
                        'payment_status' => $isFullyPaid ? 'paid' : 'partial',
                    ]);

                    if ($isFullyPaid) {
                        $commissionSvc = app(CommissionService::class);
                        foreach (Order::whereIn('id', $orderIds)->get() as $ord) {
                            $commissionSvc->recordOrderCommission($ord);
                        }
                    }
                }

                // Update table status accordingly
                if ($lockedBill->tableSession?->table) {
                    $tbl = $lockedBill->tableSession->table;
                    if (!$isFullyPaid) {
                        $this->tableSessions->transitionTableStatus($tbl, 'payment_pending', $lockedBill->table_session_id, $actorUserId, 'Partial bill payment recorded', true);
                    } elseif (!empty($data['close_session_on_settle'])) {
                        $this->tableSessions->closeSession($lockedBill->tableSession, $actorUserId, true);
                    }
                }
            }

            return $payment;
        });
    }

    public function issueRefund(RestaurantBill $bill, int $amountPaise, string $reason, int $actorUserId, ?int $paymentId = null): BillRefund
    {
        if ($amountPaise <= 0) {
            throw ValidationException::withMessages(['amount_paise' => ['Refund amount must be positive.']]);
        }

        return DB::transaction(function () use ($bill, $amountPaise, $reason, $actorUserId, $paymentId) {
            $lockedBill = RestaurantBill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            $refundable = max(0, (int) $lockedBill->paid_paise - (int) $lockedBill->refunded_paise);

            if ($amountPaise > $refundable) {
                throw ValidationException::withMessages(['amount_paise' => ['Refund exceeds net paid amount on this bill.']]);
            }

            $refund = BillRefund::create([
                'bill_id' => $lockedBill->id,
                'bill_payment_id' => $paymentId,
                'vendor_id' => $lockedBill->vendor_id,
                'amount_paise' => $amountPaise,
                'reason' => $reason,
                'status' => 'completed',
                'refunded_by_user_id' => $actorUserId,
            ]);

            $newRefunded = (int) $lockedBill->refunded_paise + $amountPaise;
            $lockedBill->update(['refunded_paise' => $newRefunded]);

            if ($paymentId) {
                BillPayment::where('id', $paymentId)->where('bill_id', $lockedBill->id)->update(['status' => 'refunded']);
            }

            if ($newRefunded >= (int) $lockedBill->paid_paise) {
                $orderIds = $lockedBill->table_session_id
                    ? Order::where('table_session_id', $lockedBill->table_session_id)->pluck('id')->all()
                    : ($lockedBill->order_id ? [$lockedBill->order_id] : []);

                if (!empty($orderIds)) {
                    Order::whereIn('id', $orderIds)->update(['payment_status' => 'refunded']);
                    $comm = app(CommissionService::class);
                    foreach (Order::whereIn('id', $orderIds)->get() as $ord) {
                        $comm->reverseOrderCommission($ord, $reason, $actorUserId);
                    }
                }
            }

            AuditLog::create([
                'user_id' => $actorUserId,
                'vendor_id' => $lockedBill->vendor_id,
                'sector_key' => 'food',
                'auditable_type' => RestaurantBill::class,
                'auditable_id' => $lockedBill->id,
                'action' => 'restaurant_bill_refund_issued',
                'reason' => $reason,
                'new_values' => ['refund_amount_paise' => $amountPaise, 'total_refunded_paise' => $newRefunded],
            ]);

            return $refund;
        });
    }

    /**
     * Generate receipt and optionally deliver via email with honest error/config reporting.
     */
    public function generateReceipt(RestaurantBill $bill, string $channel = 'print', ?string $recipientEmail = null, ?int $actorUserId = null): RestaurantReceipt
    {
        $bill->loadMissing(['vendor', 'payments', 'tableSession.table', 'order']);
        $vendor = $bill->vendor;

        $payload = [
            'bill_number' => $bill->bill_number,
            'restaurant_name' => $vendor?->shop_name,
            'restaurant_address' => collect([$vendor?->address, $vendor?->city, $vendor?->state])->filter()->implode(', '),
            'fssai' => $vendor?->settings?->fssai_license_number,
            'table_label' => $bill->tableSession?->table?->label,
            'items' => $bill->snapshot_json['items'] ?? [],
            'subtotal_paise' => $bill->subtotal_paise,
            'discount_paise' => $bill->discount_paise,
            'tax_paise' => $bill->tax_paise,
            'service_charge_paise' => $bill->service_charge_paise,
            'tip_paise' => $bill->tip_paise,
            'total_paise' => $bill->total_paise,
            'paid_paise' => $bill->paid_paise,
            'remaining_paise' => $bill->remaining_paise,
            'payments' => $bill->payments->where('status', 'succeeded')->map(fn ($p) => [
                'guest' => $p->guest_name,
                'method' => $p->payment_method,
                'amount_paise' => $p->amount_paise,
                'paid_at' => optional($p->paid_at)->toIso8601String(),
            ])->values()->all(),
        ];

        $deliveryStatus = 'generated';
        $deliveryError = null;
        $sentAt = null;

        if ($channel === 'email') {
            if (empty($recipientEmail)) {
                $deliveryStatus = 'failed';
                $deliveryError = 'Recipient email address is required to email receipt.';
            } else {
                try {
                    $mailer = config('mail.default');
                    if (empty($mailer)) {
                        throw new \RuntimeException('No mail transport is configured.');
                    }
                    $lines = [
                        "{$vendor?->shop_name} — Digital Receipt",
                        "Bill: {$bill->bill_number}",
                        "Subtotal: ₹" . number_format($bill->subtotal_paise / 100, 2),
                        "Discount: -₹" . number_format($bill->discount_paise / 100, 2),
                        "Tax: ₹" . number_format($bill->tax_paise / 100, 2),
                        "Service Charge: ₹" . number_format($bill->service_charge_paise / 100, 2),
                        "Tip: ₹" . number_format($bill->tip_paise / 100, 2),
                        "Total: ₹" . number_format($bill->total_paise / 100, 2),
                        "Paid: ₹" . number_format($bill->paid_paise / 100, 2),
                        "Balance: ₹" . number_format($bill->remaining_paise / 100, 2),
                    ];
                    Mail::raw(implode("\n", $lines), function ($m) use ($recipientEmail, $vendor, $bill) {
                        $m->to($recipientEmail)->subject("Receipt {$bill->bill_number} — {$vendor?->shop_name}");
                    });
                    $deliveryStatus = 'sent';
                    $sentAt = now();
                } catch (\Throwable $e) {
                    $deliveryStatus = 'failed';
                    $deliveryError = 'Email delivery failed: ' . $e->getMessage();
                }
            }
        }

        return RestaurantReceipt::create([
            'bill_id' => $bill->id,
            'order_id' => $bill->order_id,
            'vendor_id' => $bill->vendor_id,
            'recipient_email' => $recipientEmail,
            'delivery_channel' => $channel,
            'delivery_status' => $deliveryStatus,
            'delivery_error' => $deliveryError,
            'sent_at' => $sentAt,
            'sent_by_user_id' => $actorUserId,
            'payload_json' => $payload,
        ]);
    }
}
