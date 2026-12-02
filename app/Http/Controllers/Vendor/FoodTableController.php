<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\RestaurantArea;
use App\Models\RestaurantTable;
use App\Models\ServiceRequest;
use App\Models\TableSession;
use App\Services\Food\FoodBillingService;
use App\Services\Food\FoodTableSessionService;
use App\Services\Monetization\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class FoodTableController extends Controller
{
    public function __construct(
        private readonly FoodTableSessionService $tableSessions,
        private readonly FoodBillingService $billingService
    ) {}

    public function index(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor') ?? auth()->user()->resolveRestaurantVendor();

        $areas = RestaurantArea::with([
            'tables' => fn ($q) => $q->with([
                'activeSession.orders.items',
                'activeSession.activeBill',
                'serviceRequests' => fn ($sq) => $sq->whereIn('status', ['pending', 'acknowledged', 'in_progress']),
            ])->orderBy('label'),
        ])->where('vendor_id', $vendor->id)->orderBy('sort_order')->get();

        $unassignedTables = RestaurantTable::with([
            'activeSession.orders.items',
            'activeSession.activeBill',
            'serviceRequests' => fn ($sq) => $sq->whereIn('status', ['pending', 'acknowledged', 'in_progress']),
        ])->where('vendor_id', $vendor->id)->whereNull('area_id')->orderBy('label')->get();

        $serviceRequests = ServiceRequest::with(['table.area', 'handler'])
            ->where('vendor_id', $vendor->id)
            ->whereIn('status', ['pending', 'acknowledged', 'in_progress'])
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->get();

        $allTables = RestaurantTable::where('vendor_id', $vendor->id)->orderBy('label')->get();

        $todayOrdersQuery = \App\Models\Order::where('vendor_id', $vendor->id)
            ->where(fn ($q) => $q->where('order_type', 'like', 'food_%')->orWhereNotNull('service_mode'))
            ->where('created_at', '>=', now()->startOfDay())
            ->whereNotIn('status', ['cancelled', 'rejected']);

        $overviewStats = [
            'total_tables' => $allTables->count(),
            'occupied_tables' => $allTables->filter(fn ($t) => $t->status !== 'available' && $t->status !== 'disabled')->count(),
            'today_orders' => (clone $todayOrdersQuery)->count(),
            'today_sales_paise' => (int) (clone $todayOrdersQuery)->sum('total_amount'),
            'pending_requests' => $serviceRequests->count(),
            'open_bills' => \App\Models\RestaurantBill::where('vendor_id', $vendor->id)
                ->whereIn('status', ['open', 'partially_paid'])
                ->count(),
        ];

        return view('vendor.food.tables', compact('vendor', 'areas', 'unassignedTables', 'serviceRequests', 'allTables', 'overviewStats'));
    }

    public function liveMap(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor') ?? auth()->user()->resolveRestaurantVendor();
        $tables = RestaurantTable::with([
            'area:id,name',
            'activeSession.orders.items',
            'activeSession.activeBill',
            'serviceRequests' => fn ($sq) => $sq->whereIn('status', ['pending', 'acknowledged', 'in_progress']),
        ])->where('vendor_id', $vendor->id)->orderBy('label')->get();

        $serviceRequests = ServiceRequest::with(['table.area'])
            ->where('vendor_id', $vendor->id)
            ->whereIn('status', ['pending', 'acknowledged', 'in_progress'])
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->get();

        $todayOrdersQuery = \App\Models\Order::where('vendor_id', $vendor->id)
            ->where(fn ($q) => $q->where('order_type', 'like', 'food_%')->orWhereNotNull('service_mode'))
            ->where('created_at', '>=', now()->startOfDay())
            ->whereNotIn('status', ['cancelled', 'rejected']);

        return response()->json([
            'success' => true,
            'server_time' => now()->toIso8601String(),
            'overview' => [
                'total_tables' => $tables->count(),
                'occupied_tables' => $tables->filter(fn ($t) => !in_array($t->status, ['available', 'disabled'], true))->count(),
                'today_orders' => (clone $todayOrdersQuery)->count(),
                'today_sales_paise' => (int) (clone $todayOrdersQuery)->sum('total_amount'),
                'pending_requests' => $serviceRequests->count(),
                'open_bills' => \App\Models\RestaurantBill::where('vendor_id', $vendor->id)
                    ->whereIn('status', ['open', 'partially_paid'])
                    ->count(),
            ],
            'tables' => $tables,
            'service_requests' => $serviceRequests,
        ]);
    }

    public function storeArea(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'floor_label' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $area = RestaurantArea::create([
            'vendor_id' => $vendor->id,
            'name' => trim($validated['name']),
            'floor_label' => !empty($validated['floor_label']) ? trim($validated['floor_label']) : null,
            'sort_order' => $validated['sort_order'] ?? ((int) RestaurantArea::where('vendor_id', $vendor->id)->max('sort_order') + 1),
            'is_active' => true,
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'area' => $area], 201)
            : back()->with('success', "Dining area '{$area->name}' created.");
    }

    public function storeTable(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $entitlements = app(EntitlementService::class);
        if ($entitlements->isStrictEnforcementEnabled()) {
            $maxTables = $entitlements->getNumericLimit($vendor, 'food', 'max_qr_tables');
            if ($maxTables !== null && RestaurantTable::where('vendor_id', $vendor->id)->count() >= $maxTables) {
                $msg = "Your K71 Food plan allows up to {$maxTables} QR tables. Upgrade to add more.";
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }
        }

        $validated = $request->validate([
            'label' => 'required|string|max:40',
            'area_id' => 'nullable|integer',
            'seating_capacity' => 'required|integer|min:1|max:50',
            'shape' => 'nullable|string|in:square,round,rect',
            'pos_x' => 'nullable|integer|min:0|max:2000',
            'pos_y' => 'nullable|integer|min:0|max:2000',
            'access_code' => 'nullable|string|min:4|max:20',
        ]);

        if (!empty($validated['area_id'])) {
            RestaurantArea::where('vendor_id', $vendor->id)->findOrFail($validated['area_id']);
        }

        if (RestaurantTable::where('vendor_id', $vendor->id)->where('label', trim($validated['label']))->exists()) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'A table with that label already exists.'], 422)
                : back()->withErrors(['label' => 'A table with that label already exists.']);
        }

        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'area_id' => $validated['area_id'] ?? null,
            'label' => trim($validated['label']),
            'seating_capacity' => (int) $validated['seating_capacity'],
            'status' => 'available',
            'shape' => $validated['shape'] ?? 'square',
            'pos_x' => (int) ($validated['pos_x'] ?? 0),
            'pos_y' => (int) ($validated['pos_y'] ?? 0),
            'access_code_hash' => !empty($validated['access_code']) ? Hash::make(trim($validated['access_code'])) : null,
            'is_active' => true,
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'table' => $table, 'scan_url' => $table->scan_url], 201)
            : back()->with('success', "Table '{$table->label}' created with QR credential.");
    }

    public function updateTable(Request $request, RestaurantTable $table)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $table->vendor_id !== (int) $vendor->id) {
            abort(403, 'Unauthorized table.');
        }

        $validated = $request->validate([
            'label' => 'nullable|string|max:40',
            'area_id' => 'nullable|integer',
            'seating_capacity' => 'nullable|integer|min:1|max:50',
            'status' => 'nullable|string|in:' . implode(',', RestaurantTable::STATUSES),
            'shape' => 'nullable|string|in:square,round,rect',
            'pos_x' => 'nullable|integer|min:0|max:2000',
            'pos_y' => 'nullable|integer|min:0|max:2000',
            'is_active' => 'nullable|boolean',
            'access_code' => 'nullable|string|min:4|max:20',
            'clear_access_code' => 'nullable|boolean',
        ]);

        if (!empty($validated['area_id'])) {
            RestaurantArea::where('vendor_id', $vendor->id)->findOrFail($validated['area_id']);
        }

        $updates = array_filter([
            'label' => isset($validated['label']) ? trim($validated['label']) : null,
            'area_id' => array_key_exists('area_id', $validated) ? $validated['area_id'] : null,
            'seating_capacity' => $validated['seating_capacity'] ?? null,
            'shape' => $validated['shape'] ?? null,
            'pos_x' => $validated['pos_x'] ?? null,
            'pos_y' => $validated['pos_y'] ?? null,
        ], fn ($v) => $v !== null);

        if (array_key_exists('is_active', $validated)) {
            $updates['is_active'] = (bool) $validated['is_active'];
        }
        if ($request->boolean('clear_access_code')) {
            $updates['access_code_hash'] = null;
        } elseif (!empty($validated['access_code'])) {
            $updates['access_code_hash'] = Hash::make(trim($validated['access_code']));
        }

        if (!empty($updates)) {
            $table->update($updates);
        }

        if (!empty($validated['status']) && $validated['status'] !== $table->status) {
            $this->tableSessions->transitionTableStatus($table, $validated['status'], $table->activeSession?->id, auth()->id(), 'Updated by staff', true);
        }

        return $request->expectsJson()
            ? response()->json(['success' => true, 'table' => $table->fresh()])
            : back()->with('success', "Table '{$table->label}' updated.");
    }

    public function regenerateQr(Request $request, RestaurantTable $table)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $table->vendor_id !== (int) $vendor->id) {
            abort(403, 'Unauthorized table.');
        }

        $updated = $this->tableSessions->regenerateQrToken($table, auth()->id());

        return $request->expectsJson()
            ? response()->json(['success' => true, 'table' => $updated, 'scan_url' => $updated->scan_url])
            : back()->with('success', "QR code regenerated for {$table->label}. Old QR code has been revoked.");
    }

    public function printQrSheet(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $tables = RestaurantTable::with('area')
            ->where('vendor_id', $vendor->id)
            ->orderBy('label')
            ->get();

        return view('vendor.food.qr_sheet', compact('vendor', 'tables'));
    }

    public function openSession(Request $request, RestaurantTable $table)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $table->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'guest_count' => 'nullable|integer|min:1|max:30',
            'host_guest_name' => 'nullable|string|max:100',
        ]);

        $session = $this->tableSessions->getOrOpenSession(
            $table,
            (int) ($validated['guest_count'] ?? 1),
            $validated['host_guest_name'] ?? null,
            auth()->id()
        );

        return $request->expectsJson()
            ? response()->json(['success' => true, 'session' => $session])
            : back()->with('success', "Table {$table->label} session opened.");
    }

    public function closeSession(Request $request, TableSession $session)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $session->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $force = $request->boolean('force');
        if ($force && !auth()->user()->hasRestaurantPermission('issue_refund', $vendor)) {
            abort(403, 'Authorized manager/cashier required to force-close an unsettled table session.');
        }

        $closed = $this->tableSessions->closeSession($session, auth()->id(), true, $force);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'session' => $closed])
            : back()->with('success', 'Dining session closed and table marked for cleaning.');
    }

    public function reassignSession(Request $request, TableSession $session)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $session->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'target_table_id' => 'required|integer|exists:restaurant_tables,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $targetTable = RestaurantTable::where('vendor_id', $vendor->id)->findOrFail($validated['target_table_id']);
        $updated = $this->tableSessions->reassignTable($session, $targetTable, auth()->id(), $validated['reason'] ?? null);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'session' => $updated])
            : back()->with('success', "Guests reassigned to {$targetTable->label}.");
    }

    public function updateServiceRequest(Request $request, ServiceRequest $serviceRequest)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $serviceRequest->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|string|in:acknowledged,in_progress,resolved,cancelled',
        ]);

        $payload = [
            'status' => $validated['status'],
            'handled_by_user_id' => auth()->id(),
        ];
        if (in_array($validated['status'], ['acknowledged', 'in_progress'], true) && !$serviceRequest->acknowledged_at) {
            $payload['acknowledged_at'] = now();
        }
        if ($validated['status'] === 'resolved') {
            $payload['acknowledged_at'] = $serviceRequest->acknowledged_at ?: now();
            $payload['resolved_at'] = now();
        }

        $serviceRequest->update($payload);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'service_request' => $serviceRequest->fresh()])
            : back()->with('success', "Service request updated to {$validated['status']}.");
    }
}
