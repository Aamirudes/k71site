<?php

namespace App\Services\Food;

use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodInventoryService
{
    /**
     * Consume linked ingredient stock when a food order is confirmed/placed (only if recipes exist).
     */
    public function consumeForOrder(Order $order, ?int $actorUserId = null): void
    {
        $order->loadMissing(['items.product.recipeIngredients.ingredient']);

        DB::transaction(function () use ($order, $actorUserId) {
            foreach ($order->items as $item) {
                $links = $item->product?->recipeIngredients ?? collect();
                if ($links->isEmpty()) {
                    continue;
                }
                foreach ($links as $link) {
                    $ing = Ingredient::whereKey($link->ingredient_id)->lockForUpdate()->first();
                    if (!$ing) {
                        continue;
                    }
                    $qtyUsed = round((float) $link->quantity_required * max(1, (int) $item->quantity), 3);
                    $newBalance = max(0.0, round((float) $ing->current_stock - $qtyUsed, 3));
                    $ing->update(['current_stock' => $newBalance]);

                    InventoryMovement::create([
                        'vendor_id' => $order->vendor_id,
                        'ingredient_id' => $ing->id,
                        'order_id' => $order->id,
                        'movement_type' => 'order_consumption',
                        'quantity_delta' => -$qtyUsed,
                        'balance_after' => $newBalance,
                        'note' => "Consumed by Order #{$order->order_number}",
                        'actor_user_id' => $actorUserId,
                    ]);
                }
            }
        });
    }

    public function adjustIngredientStock(
        Ingredient $ingredient,
        float $delta,
        string $movementType,
        ?int $actorUserId = null,
        ?string $note = null,
        ?int $unitCostPaise = null,
        bool $allowNegativeOverride = false
    ): Ingredient {
        return DB::transaction(function () use ($ingredient, $delta, $movementType, $actorUserId, $note, $unitCostPaise, $allowNegativeOverride) {
            $locked = Ingredient::whereKey($ingredient->id)->lockForUpdate()->firstOrFail();
            $nextBalance = round((float) $locked->current_stock + $delta, 3);

            if ($nextBalance < 0 && !$allowNegativeOverride) {
                throw ValidationException::withMessages([
                    'quantity' => ["Insufficient stock for {$locked->name}. Available: {$locked->current_stock} {$locked->unit}."],
                ]);
            }

            $locked->update([
                'current_stock' => $nextBalance,
                'cost_per_unit_paise' => $unitCostPaise ?? $locked->cost_per_unit_paise,
            ]);

            InventoryMovement::create([
                'vendor_id' => $locked->vendor_id,
                'ingredient_id' => $locked->id,
                'movement_type' => $movementType,
                'quantity_delta' => $delta,
                'balance_after' => $nextBalance,
                'unit_cost_paise' => $unitCostPaise,
                'note' => $note,
                'actor_user_id' => $actorUserId,
            ]);

            return $locked->fresh();
        });
    }
}
