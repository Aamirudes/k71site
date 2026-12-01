<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\KitchenStation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Food\FoodKitchenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FoodKdsController extends Controller
{
    public function __construct(private readonly FoodKitchenService $kitchenService)
    {}

    public function index(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $this->kitchenService->ensureDefaultStation($vendor);

        $stations = KitchenStation::where('vendor_id', $vendor->id)->orderBy('sort_order')->get();
        $activeStationId = $request->query('station_id');

        $tickets = $this->loadTickets($vendor->id, $activeStationId ? (int) $activeStationId : null);

        return view('vendor.food.kds', compact('vendor', 'stations', 'activeStationId', 'tickets'));
    }

    public function feed(Request $request): JsonResponse
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $stationId = $request->query('station_id') ? (int) $request->query('station_id') : null;
        $tickets = $this->loadTickets($vendor->id, $stationId);
        $stations = KitchenStation::where('vendor_id', $vendor->id)->orderBy('sort_order')->get();

        return response()->json([
            'success' => true,
            'server_time' => now()->toIso8601String(),
            'stations' => $stations,
            'tickets' => $tickets,
        ]);
    }

    private function loadTickets(int $vendorId, ?int $stationId = null)
    {
        return Order::with([
            'table',
            'items' => function ($q) use ($stationId) {
                if ($stationId) {
                    $q->where('kitchen_station_id', $stationId);
                }
                $q->with('kitchenStation');
            },
            'kitchenEvents' => fn ($q) => $q->latest('id')->take(8),
        ])
            ->where('vendor_id', $vendorId)
            ->where(function ($q) {
                $q->where('order_type', 'like', 'food_%')
                  ->orWhere('service_mode', '!=', null);
            })
            ->whereIn('status', ['pending', 'processing', 'ready_for_pickup'])
            ->when($stationId, fn ($q) => $q->whereHas('items', fn ($iq) => $iq->where('kitchen_station_id', $stationId)))
            ->orderByRaw("CASE priority WHEN 'rush' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->get();
    }

    public function storeStation(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'code' => 'nullable|string|max:30',
            'color_hex' => 'nullable|string|max:20',
        ]);

        $station = KitchenStation::create([
            'vendor_id' => $vendor->id,
            'name' => trim($validated['name']),
            'code' => !empty($validated['code']) ? strtoupper(trim($validated['code'])) : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['name']), 0, 6)),
            'color_hex' => $validated['color_hex'] ?? '#F59E0B',
            'sort_order' => (int) KitchenStation::where('vendor_id', $vendor->id)->max('sort_order') + 1,
            'is_active' => true,
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'station' => $station], 201)
            : back()->with('success', "Kitchen station '{$station->name}' added.");
    }

    public function updateItemStatus(Request $request, OrderItem $item)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $item->loadMissing('order');
        if (!$item->order || (int) $item->order->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'kds_status' => 'required|string|in:queued,preparing,ready,served,cancelled',
            'allow_partial_ready' => 'nullable|boolean',
        ]);

        $allowPartial = $request->boolean('allow_partial_ready')
            && auth()->user()->hasRestaurantPermission('manage_orders', $vendor);

        $order = $this->kitchenService->updateItemKdsStatus(
            $item,
            $validated['kds_status'],
            auth()->id(),
            $allowPartial
        );

        return $request->expectsJson()
            ? response()->json(['success' => true, 'order' => $order])
            : back()->with('success', 'Kitchen ticket item updated.');
    }

    public function cancelItem(Request $request, OrderItem $item)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $item->loadMissing('order');
        if (!$item->order || (int) $item->order->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $order = $this->kitchenService->cancelItemInKitchen($item, auth()->id(), $validated['reason']);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'order' => $order])
            : back()->with('success', 'Item cancelled in kitchen with audit log.');
    }

    public function togglePriority(Request $request, Order $order)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $order->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $next = $order->priority === 'rush' ? 'normal' : 'rush';
        $order->update(['priority' => $next]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'priority' => $next])
            : back()->with('success', "Order priority set to {$next}.");
    }

    public function acknowledgeAllergy(Request $request, Order $order)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $order->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $updated = $this->kitchenService->acknowledgeAllergy($order, auth()->id());

        return $request->expectsJson()
            ? response()->json(['success' => true, 'order' => $updated])
            : back()->with('success', 'Allergy warning acknowledged by kitchen.');
    }
}
