<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use App\Models\BillRefund;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RestaurantBill;
use App\Models\ServiceRequest;
use App\Models\TableSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FoodAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $range = $request->query('range', '7d');

        [$start, $end] = $this->resolveDateRange($range, $request->query('start_date'), $request->query('end_date'));

        $metrics = $this->computeMetrics($vendor->id, $start, $end);

        return view('vendor.food.analytics', compact('vendor', 'range', 'start', 'end', 'metrics'));
    }

    public function exportCsv(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $range = $request->query('range', '30d');
        [$start, $end] = $this->resolveDateRange($range, $request->query('start_date'), $request->query('end_date'));

        $orders = Order::where('vendor_id', $vendor->id)
            ->where(fn ($q) => $q->where('order_type', 'like', 'food_%')->orWhereNotNull('service_mode'))
            ->whereBetween('created_at', [$start, $end])
            ->latest('id')
            ->get();

        $filename = 'k71-food-analytics-' . $vendor->slug . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Order Number', 'Date', 'Mode', 'Status', 'Payment Status', 'Subtotal (INR)', 'Discount (INR)', 'Tax (INR)', 'Service Charge (INR)', 'Tip (INR)', 'Total (INR)']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->order_number,
                    optional($o->created_at)->format('Y-m-d H:i:s'),
                    $o->service_mode ?? $o->order_type,
                    $o->status,
                    $o->payment_status,
                    number_format($o->subtotal / 100, 2, '.', ''),
                    number_format($o->discount_amount / 100, 2, '.', ''),
                    number_format($o->tax_amount / 100, 2, '.', ''),
                    number_format($o->service_charge_amount / 100, 2, '.', ''),
                    number_format($o->tip_amount / 100, 2, '.', ''),
                    number_format($o->total_amount / 100, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function resolveDateRange(string $range, ?string $startIn, ?string $endIn): array
    {
        if ($range === 'today') {
            return [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()];
        }
        if ($range === '30d') {
            return [Carbon::today()->subDays(29)->startOfDay(), Carbon::now()->endOfDay()];
        }
        if ($range === 'custom' && $startIn && $endIn) {
            try {
                $s = Carbon::parse($startIn)->startOfDay();
                $e = Carbon::parse($endIn)->endOfDay();
                return $s->gt($e) ? [$e, $s] : [$s, $e];
            } catch (\Throwable $e) {}
        }
        return [Carbon::today()->subDays(6)->startOfDay(), Carbon::now()->endOfDay()];
    }

    private function computeMetrics(int $vendorId, Carbon $start, Carbon $end): array
    {
        $orders = Order::where('vendor_id', $vendorId)
            ->where(fn ($q) => $q->where('order_type', 'like', 'food_%')->orWhereNotNull('service_mode'))
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $todayOrdersCount = Order::where('vendor_id', $vendorId)
            ->where(fn ($q) => $q->where('order_type', 'like', 'food_%')->orWhereNotNull('service_mode'))
            ->whereBetween('created_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])
            ->count();

        $nonCancelled = $orders->whereNotIn('status', ['cancelled', 'rejected']);
        $paidOrders = $nonCancelled->where('payment_status', 'paid');
        $unpaidOrders = $nonCancelled->where('payment_status', '!=', 'paid');
        $cancelledCount = $orders->whereIn('status', ['cancelled', 'rejected'])->count();

        // Strictly distinguish collected payments vs unpaid/outstanding balances!
        $billsInPeriod = RestaurantBill::where('vendor_id', $vendorId)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', '!=', 'void')
            ->get();

        $collectedPaymentsPaise = (int) BillPayment::where('vendor_id', $vendorId)
            ->where('status', 'succeeded')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount_paise');

        // Include non-bill direct paid orders (e.g. online delivery paid without POS bill row)
        $directPaidWithoutBill = (int) $paidOrders->filter(fn ($o) => !$billsInPeriod->contains('order_id', $o->id) && empty($o->table_session_id))
            ->sum('total_amount');
        $totalCollectedPaise = $collectedPaymentsPaise + $directPaidWithoutBill;

        $outstandingBalancePaise = (int) $billsInPeriod->sum(fn ($b) => $b->remaining_paise)
            + (int) $unpaidOrders->filter(fn ($o) => !$billsInPeriod->contains('order_id', $o->id) && empty($o->table_session_id))->sum('total_amount');

        $grossOrderValuePaise = (int) $nonCancelled->sum('subtotal');
        $discountsPaise = (int) $nonCancelled->sum('discount_amount');
        $taxesPaise = (int) $nonCancelled->sum('tax_amount');
        $tipsPaise = (int) $billsInPeriod->sum('tip_paise') + (int) $nonCancelled->filter(fn ($o) => !$billsInPeriod->contains('table_session_id', $o->table_session_id))->sum('tip_amount');
        $refundsPaise = (int) BillRefund::where('vendor_id', $vendorId)->whereBetween('created_at', [$start, $end])->sum('amount_paise');
        $commissionPaise = (int) OrderCommission::where('vendor_id', $vendorId)
            ->where('sector_key', 'food')
            ->whereBetween('created_at', [$start, $end])
            ->sum('calculated_commission_paise');

        $netSettlementPaise = max(0, $totalCollectedPaise - $refundsPaise - $commissionPaise);
        $aovPaise = $nonCancelled->count() > 0 ? (int) round($grossOrderValuePaise / $nonCancelled->count()) : 0;

        // Average prep time (minutes between accepted_at/created_at and ready_at)
        $prepDurations = $nonCancelled->filter(fn ($o) => $o->ready_at !== null)->map(function ($o) {
            $base = $o->accepted_at ?? $o->created_at;
            return max(1, $base->diffInMinutes($o->ready_at));
        });
        $avgPrepMinutes = $prepDurations->isNotEmpty() ? round($prepDurations->avg(), 1) : null;

        // Table turnover & average dining session length
        $closedSessions = TableSession::where('vendor_id', $vendorId)
            ->where('status', 'closed')
            ->whereBetween('opened_at', [$start, $end])
            ->get();
        $avgSessionMinutes = $closedSessions->isNotEmpty() ? round($closedSessions->avg('elapsed_minutes'), 1) : null;

        // Service request response time (seconds)
        $ackRequests = ServiceRequest::where('vendor_id', $vendorId)
            ->whereNotNull('acknowledged_at')
            ->whereBetween('created_at', [$start, $end])
            ->get();
        $avgResponseSeconds = $ackRequests->isNotEmpty()
            ? round($ackRequests->map(fn ($r) => max(0, $r->created_at->diffInSeconds($r->acknowledged_at)))->avg(), 0)
            : null;

        // Popular dishes & slow-moving dishes from actual order items
        $orderIds = $nonCancelled->pluck('id')->all();
        $itemCounts = !empty($orderIds)
            ? OrderItem::whereIn('order_id', $orderIds)
                ->where('kds_status', '!=', 'cancelled')
                ->selectRaw('product_id, SUM(quantity) as qty_sold, SUM(total_price) as revenue_paise')
                ->groupBy('product_id')
                ->orderByDesc('qty_sold')
                ->get()
                ->keyBy('product_id')
            : collect();

        $allDishes = Product::withoutGlobalScopes()
            ->where('vendor_id', $vendorId)
            ->where('vertical', 'food')
            ->get(['id', 'title', 'base_price']);

        $popularDishes = $allDishes->map(function ($d) use ($itemCounts) {
            $stat = $itemCounts->get($d->id);
            return ['title' => $d->title, 'qty' => (int) ($stat->qty_sold ?? 0), 'revenue_paise' => (int) ($stat->revenue_paise ?? 0)];
        })->filter(fn ($r) => $r['qty'] > 0)->sortByDesc('qty')->take(5)->values();

        $slowMovingDishes = $allDishes->map(function ($d) use ($itemCounts) {
            $stat = $itemCounts->get($d->id);
            return ['title' => $d->title, 'qty' => (int) ($stat->qty_sold ?? 0)];
        })->sortBy('qty')->take(5)->values();

        // Sales by order mode
        $byMode = $nonCancelled->groupBy(fn ($o) => $o->service_mode ?? $o->order_type ?? 'food_delivery')
            ->map(fn ($grp) => ['count' => $grp->count(), 'gross_paise' => (int) $grp->sum('total_amount')]);

        // Payment method breakdown from actual BillPayments
        $byMethod = BillPayment::where('vendor_id', $vendorId)
            ->where('status', 'succeeded')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('payment_method, COUNT(*) as cnt, SUM(amount_paise) as total_paise')
            ->groupBy('payment_method')
            ->get();

        return [
            'today_orders' => $todayOrdersCount,
            'total_orders' => $orders->count(),
            'cancellation_rate' => $orders->count() > 0 ? round(($cancelledCount / $orders->count()) * 100, 1) : 0.0,
            'gross_order_value_paise' => $grossOrderValuePaise,
            'collected_payments_paise' => $totalCollectedPaise,
            'outstanding_balance_paise' => $outstandingBalancePaise,
            'discounts_paise' => $discountsPaise,
            'taxes_paise' => $taxesPaise,
            'tips_paise' => $tipsPaise,
            'refunds_paise' => $refundsPaise,
            'commission_paise' => $commissionPaise,
            'net_settlement_paise' => $netSettlementPaise,
            'avg_order_value_paise' => $aovPaise,
            'avg_prep_minutes' => $avgPrepMinutes,
            'table_sessions_closed' => $closedSessions->count(),
            'avg_session_minutes' => $avgSessionMinutes,
            'avg_service_response_seconds' => $avgResponseSeconds,
            'popular_dishes' => $popularDishes,
            'slow_moving_dishes' => $slowMovingDishes,
            'by_mode' => $byMode,
            'by_payment_method' => $byMethod,
        ];
    }
}
