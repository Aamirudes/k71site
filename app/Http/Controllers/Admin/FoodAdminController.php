<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CommissionRule;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\RestaurantTable;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FoodAdminController extends Controller
{
    public function index(Request $request): View
    {
        $restaurants = Vendor::with(['user', 'settings', 'subscriptions' => fn ($q) => $q->where('sector_key', 'food')->latest('id')])
            ->withCount(['restaurantTables', 'restaurantStaff' => fn ($q) => $q->where('is_active', true)])
            ->where(function ($q) {
                $q->where('vendor_type', 'food')
                  ->orWhereJsonContains('operating_sectors', 'food')
                  ->orWhereHas('settings', fn ($sq) => $sq->where('is_restaurant', true));
            })
            ->latest('id')
            ->paginate(20);

        $foodPlans = SubscriptionPlan::where('sector_key', 'food')->orderBy('sort_order')->get();
        $foodCommissionRules = CommissionRule::where('sector_key', 'food')->latest('id')->get();
        $recentFoodOrders = Order::with('vendor')
            ->where(fn ($q) => $q->where('order_type', 'like', 'food_%')->orWhereNotNull('service_mode'))
            ->latest('id')
            ->take(15)
            ->get();

        $totalFoodCommissionPaise = (int) OrderCommission::where('sector_key', 'food')->sum('calculated_commission_paise');
        $foodOsSettings = Setting::getGroup('food_os');

        return view('admin.food.index', compact(
            'restaurants',
            'foodPlans',
            'foodCommissionRules',
            'recentFoodOrders',
            'totalFoodCommissionPaise',
            'foodOsSettings'
        ));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'enable_qr_dine_in' => 'nullable|boolean',
            'enable_table_games' => 'nullable|boolean',
            'enable_scheduled_orders' => 'nullable|boolean',
            'max_service_charge_percent' => 'nullable|numeric|min:0|max:25',
            'default_food_tax_percent' => 'nullable|numeric|min:0|max:28',
            'default_commission_percent' => 'nullable|numeric|min:0|max:40',
        ]);

        foreach ([
            'enable_qr_dine_in' => $request->boolean('enable_qr_dine_in', true) ? '1' : '0',
            'enable_table_games' => $request->boolean('enable_table_games', true) ? '1' : '0',
            'enable_scheduled_orders' => $request->boolean('enable_scheduled_orders', true) ? '1' : '0',
            'max_service_charge_percent' => (string) ($validated['max_service_charge_percent'] ?? 15),
            'default_food_tax_percent' => (string) ($validated['default_food_tax_percent'] ?? 5),
            'default_commission_percent' => (string) ($validated['default_commission_percent'] ?? 5),
        ] as $k => $v) {
            Setting::set($k, $v, 'food_os');
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'auditable_type' => Setting::class,
            'auditable_id' => 0,
            'sector_key' => 'food',
            'action' => 'admin_food_os_settings_updated',
            'new_values' => $validated,
        ]);

        return back()->with('success', 'K71 Food OS platform settings saved.');
    }
}
