<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorShippingWalletTopup;
use App\Models\VendorShippingWalletTransaction;
use App\Services\NotificationCenterService;
use App\Services\Shipping\ShippingWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShippingWalletAdminController extends Controller
{
    public function index(Request $request, ShippingWalletService $walletService)
    {
        ShippingWalletService::ensureSchema();

        $status = (string) $request->query('status', 'pending');
        if (!in_array($status, ['pending', 'verified', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = VendorShippingWalletTopup::with(['vendor.user', 'order', 'verifier'])->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $topups = $query->paginate(20)->withQueryString();
        $recentTransactions = VendorShippingWalletTransaction::with(['vendor', 'order'])->latest()->take(12)->get();

        $stats = [
            'pending_count' => VendorShippingWalletTopup::where('status', 'pending')->count(),
            'pending_amount_paise' => (int) VendorShippingWalletTopup::where('status', 'pending')->sum('amount_paise'),
            'verified_total_paise' => (int) VendorShippingWalletTopup::where('status', 'verified')->sum('amount_paise'),
            'total_wallet_balance_paise' => (int) Vendor::sum('shipping_wallet_balance_paise'),
        ];

        $platformUpiId = $walletService->getPlatformUpiId();

        return view('admin.shipping-wallet.index', compact(
            'topups',
            'recentTransactions',
            'stats',
            'status',
            'platformUpiId'
        ));
    }

    public function updatePlatformUpi(Request $request, ShippingWalletService $walletService)
    {
        $validated = $request->validate([
            'platform_shipping_upi_id' => ['required', 'string', 'min:4', 'max:120'],
        ]);

        $walletService->setPlatformUpiId($validated['platform_shipping_upi_id']);

        return back()->with('success', 'Master Admin Shipping UPI ID updated to ' . trim($validated['platform_shipping_upi_id']) . '.');
    }

    public function verify(Request $request, VendorShippingWalletTopup $topup, ShippingWalletService $walletService)
    {
        if ($topup->status !== 'pending') {
            return back()->with('error', 'This top-up request has already been processed (' . $topup->status . ').');
        }

        $note = trim((string) $request->input('admin_note', ''));
        $updated = $walletService->verifyAndCreditTopup($topup, (int) Auth::id(), $note ?: null);

        $vendor = $updated->vendor;
        if ($vendor?->user_id) {
            try {
                app(NotificationCenterService::class)->notifyUser(
                    (int) $vendor->user_id,
                    '💸',
                    'Shipping Wallet Credited (+₹' . number_format($updated->amount_paise / 100, 2) . ')',
                    'Your UPI payment (UTR: ' . $updated->utr_number . ') has been verified. New Shipping Wallet balance: ₹' . number_format($vendor->shipping_wallet_balance_paise / 100, 2) . '. You can now Confirm Pickup on orders.',
                    $updated->order_id ? route('vendor.orders.show', $updated->order_id) : route('vendor.orders.index'),
                    'shipping_wallet'
                );
            } catch (\Throwable $e) {
                // Best-effort notification
            }
        }

        return back()->with('success', 'Verified! ₹' . number_format($updated->amount_paise / 100, 2) . ' credited to ' . ($vendor?->shop_name ?? 'Vendor') . ' shipping wallet.');
    }

    public function reject(Request $request, VendorShippingWalletTopup $topup, ShippingWalletService $walletService)
    {
        if ($topup->status !== 'pending') {
            return back()->with('error', 'This top-up request has already been processed.');
        }

        $reason = trim((string) $request->input('admin_note', 'Payment could not be matched with UTR / bank statement.'));
        $updated = $walletService->rejectTopup($topup, (int) Auth::id(), $reason);

        return back()->with('success', 'Marked top-up request #' . $updated->id . ' as rejected.');
    }
}
