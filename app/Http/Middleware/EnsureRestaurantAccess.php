<?php

namespace App\Http\Middleware;

use App\Services\Monetization\EntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRestaurantAccess
{
    public function handle(Request $request, Closure $next, ?string $permission = null, ?string $requiredFeature = null): Response
    {
        if (!auth()->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Authentication required.'], 401);
            }
            return redirect()->route('login');
        }

        $user = auth()->user();
        $vendor = $user->resolveRestaurantVendor();

        if (!$vendor) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'No restaurant workspace associated with this account.'], 403);
            }
            return redirect()->route('vendor.register');
        }

        $currentVendor = $request->attributes->get('current_vendor');
        if ($currentVendor && (int) $currentVendor->id !== (int) $vendor->id) {
            abort(403, 'Unauthorized tenant access.');
        }

        // Check if restaurant owner or active staff has required RBAC permission
        if ($permission !== null && $permission !== '' && !$user->hasRestaurantPermission($permission, $vendor)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => "Permission '{$permission}' is required for this action."], 403);
            }
            abort(403, "You do not have permission ({$permission}) to perform this restaurant operation.");
        }

        // Server-side monetization plan & expiry enforcement for food sector
        $entitlements = app(EntitlementService::class);
        if ($entitlements->isStrictEnforcementEnabled() && $vendor->isVerifiedMerchant()) {
            $lockState = $entitlements->resolveSectorLockState($vendor, 'food');
            if ($lockState['locked']) {
                $reason = $lockState['reason'] ?? 'Your K71 Food plan has expired or is inactive.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'locked' => true, 'message' => $reason], 403);
                }
                if ((int) $vendor->user_id === (int) $user->id) {
                    return response()->view('vendor.partials.expired-sector-lock', [
                        'vendor' => $vendor,
                        'lockState' => $lockState,
                        'renewalRequests' => collect(),
                    ], 403);
                }
                abort(403, $reason);
            }

            if ($requiredFeature !== null && $requiredFeature !== '' && !$entitlements->hasFeature($vendor, 'food', $requiredFeature, true)) {
                $msg = "Your current K71 Food subscription plan does not include '{$requiredFeature}'. Please upgrade your plan.";
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'feature_locked' => true, 'message' => $msg], 403);
                }
                abort(403, $msg);
            }
        }

        $request->attributes->set('restaurant_vendor', $vendor);
        $request->attributes->set('vendor_context', true);
        app()->instance('current_restaurant_vendor', $vendor);

        return $next($request);
    }
}
