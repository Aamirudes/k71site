<?php

use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanVersion;
use App\Models\VendorSubscription;
use App\Services\Monetization\SectorRegistryService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $sectors = app(SectorRegistryService::class);

        $inferTier = function (?string $tierKey, ?string $slug, ?string $code, ?string $name, bool $isCrossSector, array $existing): string {
            $tier = strtolower((string) $tierKey);
            if (in_array($tier, SectorRegistryService::TIER_KEYS, true)) {
                return $tier;
            }
            $haystack = strtolower(implode(' ', array_filter([$slug, $code, $name])));
            if ($isCrossSector || str_contains($haystack, 'elite') || str_contains($haystack, 'flagship') || str_contains($haystack, 'unlimited') || str_contains($haystack, 'enterprise')) {
                return 'elite';
            }
            if (str_contains($haystack, 'pro') || str_contains($haystack, 'growth')) {
                return 'professional';
            }
            if (!empty($existing['priority_discovery']) || !empty($existing['allow_kinetic_scroll'])) {
                return 'elite';
            }
            if (!empty($existing['allow_analytics']) || !empty($existing['allow_coupons'])) {
                return 'professional';
            }
            return 'starter';
        };

        // 1. Backfill missing Food OS keys on Food & Cross-Sector plans
        SubscriptionPlan::withTrashed()->get()->each(function (SubscriptionPlan $plan) use ($sectors, $inferTier) {
            $coversFood = $plan->is_cross_sector
                || in_array($plan->sector_key, ['food', 'feasto', 'all'], true)
                || (is_array($plan->applicable_sectors) && count(array_intersect($plan->applicable_sectors, ['food', 'feasto', 'all'])) > 0);

            if (!$coversFood) {
                return;
            }

            $features = is_array($plan->features) ? $plan->features : [];
            $tier = $inferTier($plan->tier_key, $plan->slug, $plan->code, $plan->name, (bool) $plan->is_cross_sector, $features);
            $defaults = $sectors->getFoodOsTierDefaults($tier);

            $changed = false;
            foreach ($defaults as $k => $v) {
                if (!array_key_exists($k, $features)) {
                    $features[$k] = $v;
                    $changed = true;
                }
            }

            if ($changed) {
                $plan->forceFill(['features' => $features])->saveQuietly();
            }

            SubscriptionPlanVersion::where('plan_id', $plan->id)->get()->each(function (SubscriptionPlanVersion $ver) use ($defaults) {
                $ent = is_array($ver->entitlements_json) ? $ver->entitlements_json : [];
                $verChanged = false;
                foreach ($defaults as $k => $v) {
                    if (!array_key_exists($k, $ent)) {
                        $ent[$k] = $v;
                        $verChanged = true;
                    }
                }
                if ($verChanged) {
                    $ver->forceFill(['entitlements_json' => $ent])->saveQuietly();
                }
            });
        });

        // 2. Backfill missing Food OS keys onto active / grace VendorSubscription snapshots
        VendorSubscription::with('plan')
            ->whereIn('status', [VendorSubscription::STATUS_ACTIVE, VendorSubscription::STATUS_GRACE_PERIOD])
            ->get()
            ->each(function (VendorSubscription $sub) use ($sectors, $inferTier) {
                if (!$sub->coversSector('food')) {
                    return;
                }
                $snapshot = is_array($sub->entitlements_snapshot) ? $sub->entitlements_snapshot : [];
                $plan = $sub->plan;
                $tier = $inferTier($plan?->tier_key, $plan?->slug, $plan?->code, $plan?->name, (bool) ($plan?->is_cross_sector ?? false), $snapshot);
                $defaults = $sectors->getFoodOsTierDefaults($tier);

                $changed = false;
                foreach ($defaults as $k => $v) {
                    if (!array_key_exists($k, $snapshot)) {
                        $snapshot[$k] = $v;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $sub->forceFill(['entitlements_snapshot' => $snapshot])->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        // Non-destructive backfill migration
    }
};
