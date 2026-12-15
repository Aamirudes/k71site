<?php

namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\Vendor;
use App\Models\VendorShippingWalletTopup;
use App\Models\VendorShippingWalletTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ShippingWalletService
{
    public const DEFAULT_PLATFORM_UPI = '9251246505@fam';

    public static function ensureSchema(): void
    {
        if (Schema::hasTable('vendors') && !Schema::hasColumn('vendors', 'shipping_wallet_balance_paise')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->bigInteger('shipping_wallet_balance_paise')->default(0);
            });
        }

        if (!Schema::hasTable('vendor_shipping_wallet_topups')) {
            Schema::create('vendor_shipping_wallet_topups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedBigInteger('amount_paise');
                $table->unsignedBigInteger('required_rate_paise')->default(0);
                $table->string('utr_number', 60);
                $table->string('proof_screenshot', 500)->nullable();
                $table->string('upi_vpa_used', 120);
                $table->string('status', 30)->default('pending')->index();
                $table->string('admin_note', 500)->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vendor_shipping_wallet_transactions')) {
            Schema::create('vendor_shipping_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('topup_id')->nullable();
                $table->string('type', 20);
                $table->unsignedBigInteger('amount_paise');
                $table->bigInteger('balance_after_paise');
                $table->string('description', 300);
                $table->json('meta_json')->nullable();
                $table->timestamps();
            });
        }
    }

    public function getPlatformUpiId(): string
    {
        try {
            if (Schema::hasTable('settings')) {
                $val = DB::table('settings')->where('key', 'platform_shipping_upi_id')->value('value');
                $clean = trim((string) $val);
                if ($clean !== '') {
                    return $clean;
                }
            }
        } catch (\Throwable $e) {
            // Fallback safely
        }

        return self::DEFAULT_PLATFORM_UPI;
    }

    public function setPlatformUpiId(string $upiId): void
    {
        $clean = trim($upiId);
        if ($clean === '' || !Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'platform_shipping_upi_id'],
            [
                'group' => 'shipping',
                'value' => $clean,
                'type' => 'string',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function buildUpiPaymentLinks(int $amountPaise, string $reference, ?string $upiId = null): array
    {
        $vpa = trim((string) ($upiId ?: $this->getPlatformUpiId()));
        $amountRupees = number_format(max(100, $amountPaise) / 100, 2, '.', '');
        $payeeName = 'K71 Shipping Wallet';
        $cleanRef = preg_replace('/[^A-Za-z0-9_-]/', '', $reference) ?: 'K71SHIP';
        $note = 'Shipping Pickup Wallet ' . $cleanRef;

        $params = http_build_query([
            'pa' => $vpa,
            'pn' => $payeeName,
            'am' => $amountRupees,
            'cu' => 'INR',
            'tn' => $note,
            'tr' => $cleanRef,
        ]);

        $upiUrl = "upi://pay?{$params}";

        return [
            'vpa' => $vpa,
            'amount_rupees' => $amountRupees,
            'upi' => $upiUrl,
            'gpay' => "tez://upi/pay?{$params}",
            'phonepe' => "phonepe://pay?{$params}",
            'paytm' => "paytmmp://pay?{$params}",
            'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=10&data=' . urlencode($upiUrl),
        ];
    }

    /**
     * Resolve the original shipping provider rate (without K71 markup) in paise.
     */
    public function resolveOriginalProviderRatePaise(array $ratesData, ?int $preferredCourierId = null): array
    {
        $couriers = $ratesData['available_couriers'] ?? [];
        $selected = null;

        if ($preferredCourierId) {
            foreach ($couriers as $c) {
                if ((int) ($c['courier_company_id'] ?? 0) === $preferredCourierId) {
                    $selected = $c;
                    break;
                }
            }
        }

        if (!$selected && !empty($ratesData['recommended']) && is_array($ratesData['recommended'])) {
            $selected = $ratesData['recommended'];
        }

        if (!$selected && !empty($couriers)) {
            usort($couriers, fn ($a, $b) => ((float) ($a['rate'] ?? 99999)) <=> ((float) ($b['rate'] ?? 99999)));
            $selected = $couriers[0];
        }

        $rawRate = (float) ($selected['rate'] ?? 42.00);
        if ($rawRate <= 0) {
            $rawRate = 42.00;
        }

        return [
            'rate_paise' => (int) round($rawRate * 100),
            'rate_rupees' => round($rawRate, 2),
            'courier_company_id' => $selected['courier_company_id'] ?? ($preferredCourierId ?: 101),
            'courier_name' => (string) ($selected['courier_name'] ?? 'Shiprocket Surface Courier'),
            'estimated_delivery_days' => (int) ($selected['estimated_delivery_days'] ?? 3),
        ];
    }

    public function debitForPickup(Vendor $vendor, Order $order, int $ratePaise, array $meta = []): VendorShippingWalletTransaction
    {
        self::ensureSchema();
        $chargePaise = max(0, $ratePaise);

        return DB::transaction(function () use ($vendor, $order, $chargePaise, $meta) {
            $lockedVendor = Vendor::whereKey($vendor->id)->lockForUpdate()->firstOrFail();
            $currentBalance = (int) ($lockedVendor->shipping_wallet_balance_paise ?? 0);

            if ($currentBalance < $chargePaise) {
                $shortfallRupees = number_format(($chargePaise - $currentBalance) / 100, 2);
                $rateRupees = number_format($chargePaise / 100, 2);
                throw new \RuntimeException("Insufficient shipping wallet balance (₹{$rateRupees} required, shortfall ₹{$shortfallRupees}). Please pay via UPI and wait for Admin verification.");
            }

            $newBalance = $currentBalance - $chargePaise;
            $lockedVendor->update(['shipping_wallet_balance_paise' => $newBalance]);

            $courierLabel = $meta['courier_name'] ?? 'Shipping Provider';

            return VendorShippingWalletTransaction::create([
                'vendor_id' => $lockedVendor->id,
                'order_id' => $order->id,
                'type' => 'debit',
                'amount_paise' => $chargePaise,
                'balance_after_paise' => $newBalance,
                'description' => "Confirm Pickup deduction ({$courierLabel}) for Order #{$order->order_number}",
                'meta_json' => $meta,
            ]);
        });
    }

    public function refundFailedPickup(Vendor $vendor, Order $order, int $ratePaise, string $reason = 'Courier booking failed'): ?VendorShippingWalletTransaction
    {
        $refundPaise = max(0, $ratePaise);
        if ($refundPaise <= 0) {
            return null;
        }

        self::ensureSchema();

        return DB::transaction(function () use ($vendor, $order, $refundPaise, $reason) {
            $lockedVendor = Vendor::whereKey($vendor->id)->lockForUpdate()->firstOrFail();
            $currentBalance = (int) ($lockedVendor->shipping_wallet_balance_paise ?? 0);
            $newBalance = $currentBalance + $refundPaise;
            $lockedVendor->update(['shipping_wallet_balance_paise' => $newBalance]);

            return VendorShippingWalletTransaction::create([
                'vendor_id' => $lockedVendor->id,
                'order_id' => $order->id,
                'type' => 'credit',
                'amount_paise' => $refundPaise,
                'balance_after_paise' => $newBalance,
                'description' => "Automatic refund for failed pickup Order #{$order->order_number}: {$reason}",
                'meta_json' => ['reason' => $reason],
            ]);
        });
    }

    public function verifyAndCreditTopup(VendorShippingWalletTopup $topup, int $adminUserId, ?string $adminNote = null): VendorShippingWalletTopup
    {
        self::ensureSchema();

        return DB::transaction(function () use ($topup, $adminUserId, $adminNote) {
            $locked = VendorShippingWalletTopup::whereKey($topup->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return $locked;
            }

            $lockedVendor = Vendor::whereKey($locked->vendor_id)->lockForUpdate()->firstOrFail();
            $currentBalance = (int) ($lockedVendor->shipping_wallet_balance_paise ?? 0);
            $creditPaise = (int) $locked->amount_paise;
            $newBalance = $currentBalance + $creditPaise;

            $lockedVendor->update(['shipping_wallet_balance_paise' => $newBalance]);

            $locked->update([
                'status' => 'verified',
                'admin_note' => $adminNote ? trim($adminNote) : ($locked->admin_note ?: 'Verified & credited by Master Admin'),
                'verified_by' => $adminUserId,
                'verified_at' => now(),
            ]);

            VendorShippingWalletTransaction::create([
                'vendor_id' => $lockedVendor->id,
                'order_id' => $locked->order_id,
                'topup_id' => $locked->id,
                'type' => 'credit',
                'amount_paise' => $creditPaise,
                'balance_after_paise' => $newBalance,
                'description' => "Verified UPI Wallet Top-up (UTR: {$locked->utr_number})",
                'meta_json' => [
                    'utr_number' => $locked->utr_number,
                    'verified_by' => $adminUserId,
                ],
            ]);

            return $locked->fresh();
        });
    }

    public function rejectTopup(VendorShippingWalletTopup $topup, int $adminUserId, ?string $reason = null): VendorShippingWalletTopup
    {
        self::ensureSchema();

        return DB::transaction(function () use ($topup, $adminUserId, $reason) {
            $locked = VendorShippingWalletTopup::whereKey($topup->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return $locked;
            }

            $locked->update([
                'status' => 'rejected',
                'admin_note' => $reason ? trim($reason) : 'Payment proof could not be matched in UPI statement.',
                'verified_by' => $adminUserId,
                'verified_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
