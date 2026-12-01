<?php

namespace App\Services\Food;

use App\Models\KitchenStation;
use App\Models\KitchenTicketEvent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodKitchenService
{
    public function __construct(
        private readonly FoodTableSessionService $tableSessions
    ) {}

    public function ensureDefaultStation(Vendor $vendor): KitchenStation
    {
        $station = KitchenStation::where('vendor_id', $vendor->id)->orderBy('sort_order')->first();
        if ($station) {
            return $station;
        }

        return KitchenStation::create([
            'vendor_id' => $vendor->id,
            'name' => 'Main Kitchen',
            'code' => 'MAIN',
            'color_hex' => '#F59E0B',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    /**
     * Route each order item to its assigned station (or dish category station or Main Kitchen) and emit KDS ticket event.
     */
    public function initializeKitchenTicket(Order $order, ?int $actorUserId = null): void
    {
        $order->loadMissing(['vendor', 'items.product.foodMenuCategory']);
        $vendor = $order->vendor;
        if (!$vendor) {
            return;
        }

        $fallbackStation = $this->ensureDefaultStation($vendor);

        foreach ($order->items as $item) {
            $stationId = $item->kitchen_station_id
                ?? $item->product?->resolvedKitchenStationId()
                ?? $fallbackStation->id;

            $item->update([
                'kitchen_station_id' => $stationId,
                'kds_status' => 'queued',
            ]);
        }

        KitchenTicketEvent::create([
            'vendor_id' => $vendor->id,
            'order_id' => $order->id,
            'event_type' => 'created',
            'payload_json' => [
                'order_number' => $order->order_number,
                'service_mode' => $order->service_mode ?? $order->order_type,
                'table_id' => $order->table_id,
                'allergy_notes' => $order->allergy_notes,
                'item_count' => $order->item_count,
            ],
            'actor_user_id' => $actorUserId,
        ]);
    }

    /**
     * Advance an individual OrderItem on a kitchen station and propagate parent order readiness cleanly.
     */
    public function updateItemKdsStatus(OrderItem $item, string $targetStatus, int $actorUserId, bool $allowPartialOrderReady = false): Order
    {
        if (!in_array($targetStatus, ['queued', 'preparing', 'ready', 'served', 'cancelled'], true)) {
            throw ValidationException::withMessages(['kds_status' => ['Invalid kitchen item status.']]);
        }

        return DB::transaction(function () use ($item, $targetStatus, $actorUserId, $allowPartialOrderReady) {
            $lockedItem = OrderItem::whereKey($item->id)->lockForUpdate()->with(['order.items', 'order.table', 'order.vendor.settings'])->firstOrFail();
            $order = $lockedItem->order;

            if (in_array($order->status, ['cancelled', 'rejected', 'refunded'], true)) {
                throw ValidationException::withMessages(['order' => ['Cancelled or rejected orders cannot proceed through kitchen preparation.']]);
            }

            $oldItemStatus = $lockedItem->kds_status;
            $updates = ['kds_status' => $targetStatus];
            if ($targetStatus === 'preparing' && !$lockedItem->kds_started_at) {
                $updates['kds_started_at'] = now();
            } elseif ($targetStatus === 'ready') {
                $updates['kds_started_at'] = $lockedItem->kds_started_at ?: now();
                $updates['kds_ready_at'] = $lockedItem->kds_ready_at ?: now();
            } elseif ($targetStatus === 'served') {
                $updates['kds_ready_at'] = $lockedItem->kds_ready_at ?: now();
                $updates['kds_served_at'] = now();
            }

            $lockedItem->update($updates);

            KitchenTicketEvent::create([
                'vendor_id' => $order->vendor_id,
                'order_id' => $order->id,
                'order_item_id' => $lockedItem->id,
                'kitchen_station_id' => $lockedItem->kitchen_station_id,
                'event_type' => 'status_changed',
                'payload_json' => [
                    'title' => $lockedItem->snapshot['title'] ?? $lockedItem->product?->title,
                    'from' => $oldItemStatus,
                    'to' => $targetStatus,
                ],
                'actor_user_id' => $actorUserId,
            ]);

            // Reload all active items across stations to evaluate coordinated order readiness
            $order->load('items');
            $activeItems = $order->items->where('kds_status', '!=', 'cancelled');

            if ($activeItems->isEmpty()) {
                $this->syncOrderStage($order, 'cancelled', $actorUserId, 'All items cancelled in kitchen');
                return $order->fresh(['items', 'table']);
            }

            $coordinatedPrep = (bool) ($order->vendor?->settings?->kds_coordinated_prep ?? true);
            $allReadyOrServed = $activeItems->every(fn ($i) => in_array($i->kds_status, ['ready', 'served'], true));
            $allServed = $activeItems->every(fn ($i) => $i->kds_status === 'served');
            $anyPreparingOrReady = $activeItems->contains(fn ($i) => in_array($i->kds_status, ['preparing', 'ready', 'served'], true));

            if ($allServed) {
                $nextOrderStatus = $order->isFoodDineIn() ? 'delivered' : $order->status;
                if ($order->isFoodDineIn()) {
                    $order->update(['served_at' => $order->served_at ?: now()]);
                    $this->syncOrderStage($order, 'delivered', $actorUserId, 'All dishes served to table');
                }
            } elseif ($allReadyOrServed || (!$coordinatedPrep && $allowPartialOrderReady && $targetStatus === 'ready')) {
                $this->syncOrderStage($order, 'ready_for_pickup', $actorUserId, 'All kitchen stations ready');
            } elseif ($anyPreparingOrReady && $order->status === 'pending') {
                $this->syncOrderStage($order, 'processing', $actorUserId, 'Kitchen preparation started');
            }

            return $order->fresh(['items.kitchenStation', 'table']);
        });
    }

    public function syncOrderStage(Order $order, string $targetStatus, ?int $actorUserId = null, ?string $note = null): Order
    {
        $oldStatus = (string) $order->status;
        if ($oldStatus === $targetStatus) {
            return $order;
        }

        if (in_array($oldStatus, ['cancelled', 'rejected', 'refunded'], true)) {
            throw ValidationException::withMessages(['status' => ['Cannot update a cancelled or rejected order.']]);
        }

        $stage = match ($targetStatus) {
            'pending' => 'placed',
            'processing' => 'preparing',
            'ready_for_pickup' => 'ready',
            'shipped', 'out_for_delivery' => 'out_for_delivery',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
            default => $order->food_fulfillment_stage,
        };

        $payload = [
            'status' => $targetStatus,
            'food_fulfillment_stage' => $stage,
        ];

        if ($targetStatus === 'processing') {
            $payload['accepted_at'] = $order->accepted_at ?: now();
            $payload['preparing_at'] = $order->preparing_at ?: now();
            $payload['packed_at'] = $order->packed_at ?: now();
        } elseif ($targetStatus === 'ready_for_pickup') {
            $payload['accepted_at'] = $order->accepted_at ?: now();
            $payload['preparing_at'] = $order->preparing_at ?: now();
            $payload['ready_at'] = $order->ready_at ?: now();
        } elseif ($targetStatus === 'delivered') {
            $payload['delivered_at'] = $order->delivered_at ?: now();
            $payload['completed_at'] = $order->completed_at ?: now();
        }

        $order->update($payload);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => $oldStatus,
            'to_status' => $targetStatus,
            'actor_type' => $actorUserId ? 'staff' : 'system',
            'actor_id' => $actorUserId,
            'note' => $note ?: "Kitchen status updated to {$targetStatus}",
        ]);

        // Update linked table operational state WITHOUT closing an open dining session!
        if ($order->table_id && $order->tableSession && $order->tableSession->isOpen()) {
            $tableStatus = match ($targetStatus) {
                'pending' => 'order_placed',
                'processing' => 'preparing',
                'ready_for_pickup' => 'ready_to_serve',
                'delivered' => 'occupied', // Still seated/dining until bill settlement!
                default => null,
            };
            if ($tableStatus && $order->table) {
                $this->tableSessions->transitionTableStatus($order->table, $tableStatus, $order->table_session_id, $actorUserId, "Order #{$order->order_number} -> {$targetStatus}", true);
            }
        }

        return $order->fresh();
    }

    /**
     * Record kitchen modification (add/cancel item) while preserving history cleanly.
     */
    public function cancelItemInKitchen(OrderItem $item, int $actorUserId, string $reason = 'Cancelled by staff'): Order
    {
        return DB::transaction(function () use ($item, $actorUserId, $reason) {
            $lockedItem = OrderItem::whereKey($item->id)->lockForUpdate()->with('order.items')->firstOrFail();
            $order = $lockedItem->order;

            if ($lockedItem->kds_status === 'cancelled') {
                return $order;
            }

            $lockedItem->update([
                'kds_status' => 'cancelled',
                'modified_after_kitchen' => true,
                'modification_note' => $reason,
            ]);

            KitchenTicketEvent::create([
                'vendor_id' => $order->vendor_id,
                'order_id' => $order->id,
                'order_item_id' => $lockedItem->id,
                'kitchen_station_id' => $lockedItem->kitchen_station_id,
                'event_type' => 'item_cancelled',
                'payload_json' => [
                    'title' => $lockedItem->snapshot['title'] ?? 'Item',
                    'quantity' => $lockedItem->quantity,
                    'reason' => $reason,
                ],
                'actor_user_id' => $actorUserId,
            ]);

            // Recompute order totals excluding cancelled kitchen items
            $order->load('items');
            $activeItems = $order->items->where('kds_status', '!=', 'cancelled');
            $newSubtotal = (int) $activeItems->sum('total_price');
            $newTax = (int) $activeItems->sum('tax_amount');
            $newCount = (int) $activeItems->sum('quantity');
            $newTotal = max(0, $newSubtotal - (int) $order->discount_amount) + (int) $order->shipping_amount + (int) $order->packaging_amount + (int) $order->service_charge_amount + (int) $order->tip_amount;

            $order->update([
                'item_count' => $newCount,
                'subtotal' => $newSubtotal,
                'tax_amount' => $newTax,
                'total_amount' => $newTotal,
            ]);

            if ($activeItems->isEmpty()) {
                $order->update([
                    'status' => 'cancelled',
                    'food_fulfillment_stage' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancelled_by' => 'staff',
                    'cancel_reason' => $reason,
                ]);
            }

            return $order->fresh(['items', 'kitchenEvents']);
        });
    }

    public function acknowledgeAllergy(Order $order, int $actorUserId): Order
    {
        $order->update([
            'allergy_acknowledged_at' => now(),
            'allergy_acknowledged_by' => $actorUserId,
        ]);

        KitchenTicketEvent::create([
            'vendor_id' => $order->vendor_id,
            'order_id' => $order->id,
            'event_type' => 'allergy_acknowledged',
            'payload_json' => ['allergy_notes' => $order->allergy_notes],
            'actor_user_id' => $actorUserId,
        ]);

        return $order->fresh();
    }
}
