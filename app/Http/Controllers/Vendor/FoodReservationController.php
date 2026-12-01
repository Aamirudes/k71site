<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\RestaurantReservation;
use App\Models\RestaurantTable;
use App\Services\Food\FoodTableSessionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FoodReservationController extends Controller
{
    public function __construct(private readonly FoodTableSessionService $tableSessions)
    {}

    public function index(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $reservations = RestaurantReservation::with('table')
            ->where('vendor_id', $vendor->id)
            ->orderBy('reserved_for')
            ->paginate(25);
        $tables = RestaurantTable::where('vendor_id', $vendor->id)->where('is_active', true)->orderBy('label')->get();

        return view('vendor.food.reservations', compact('vendor', 'reservations', 'tables'));
    }

    public function store(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $validated = $request->validate([
            'table_id' => 'nullable|integer',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:25',
            'customer_email' => 'nullable|email|max:160',
            'party_size' => 'required|integer|min:1|max:40',
            'reserved_for' => 'required|date',
            'duration_minutes' => 'nullable|integer|min:30|max:360',
            'seating_preference' => 'nullable|string|max:60',
            'customer_notes' => 'nullable|string|max:500',
            'staff_notes' => 'nullable|string|max:500',
        ]);

        $start = Carbon::parse($validated['reserved_for']);
        $duration = (int) ($validated['duration_minutes'] ?? 90);
        $end = $start->copy()->addMinutes($duration);

        if (!empty($validated['table_id'])) {
            $table = RestaurantTable::where('vendor_id', $vendor->id)->findOrFail($validated['table_id']);
            // Overlap double-booking guard
            $candidates = RestaurantReservation::where('vendor_id', $vendor->id)
                ->where('table_id', $table->id)
                ->whereIn('status', ['pending', 'confirmed', 'seated'])
                ->get();

            foreach ($candidates as $cand) {
                $candStart = $cand->reserved_for;
                $candEnd = $candStart->copy()->addMinutes((int) ($cand->duration_minutes ?? 90));
                if ($start->lt($candEnd) && $end->gt($candStart)) {
                    throw ValidationException::withMessages([
                        'reserved_for' => ["Table {$table->label} is already reserved between {$candStart->format('H:i')} and {$candEnd->format('H:i')}."],
                    ]);
                }
            }
        }

        $reservation = RestaurantReservation::create([
            'vendor_id' => $vendor->id,
            'table_id' => $validated['table_id'] ?? null,
            'customer_name' => trim($validated['customer_name']),
            'customer_phone' => trim($validated['customer_phone']),
            'customer_email' => $validated['customer_email'] ?? null,
            'party_size' => (int) $validated['party_size'],
            'reserved_for' => $start,
            'duration_minutes' => $duration,
            'seating_preference' => $validated['seating_preference'] ?? null,
            'status' => 'confirmed',
            'customer_notes' => $validated['customer_notes'] ?? null,
            'staff_notes' => $validated['staff_notes'] ?? null,
            'confirmed_by_user_id' => auth()->id(),
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'reservation' => $reservation], 201)
            : back()->with('success', "Reservation #{$reservation->reservation_code} confirmed.");
    }

    public function updateStatus(Request $request, RestaurantReservation $reservation)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $reservation->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|string|in:pending,confirmed,seated,completed,cancelled,no_show',
            'table_id' => 'nullable|integer',
        ]);

        $reservation->update([
            'status' => $validated['status'],
            'table_id' => $validated['table_id'] ?? $reservation->table_id,
        ]);

        // If seated & table linked, open a live TableSession automatically!
        if ($validated['status'] === 'seated' && $reservation->table_id) {
            $table = RestaurantTable::where('vendor_id', $vendor->id)->find($reservation->table_id);
            if ($table) {
                $this->tableSessions->getOrOpenSession($table, $reservation->party_size, $reservation->customer_name, auth()->id());
            }
        }

        return $request->expectsJson()
            ? response()->json(['success' => true, 'reservation' => $reservation->fresh()])
            : back()->with('success', "Reservation status updated to {$validated['status']}.");
    }
}
