<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RestaurantStaff;
use App\Models\Role;
use App\Models\User;
use App\Services\Monetization\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FoodStaffController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $staffMembers = RestaurantStaff::with('user')
            ->where('vendor_id', $vendor->id)
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->get();

        $roles = RestaurantStaff::ROLES;
        $rolePermissions = RestaurantStaff::ROLE_PERMISSIONS;

        return view('vendor.food.staff', compact('vendor', 'staffMembers', 'roles', 'rolePermissions'));
    }

    public function store(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $entitlements = app(EntitlementService::class);
        if ($entitlements->isStrictEnforcementEnabled()) {
            $limit = $entitlements->getNumericLimit($vendor, 'food', 'max_staff_accounts');
            $activeCount = RestaurantStaff::where('vendor_id', $vendor->id)->where('is_active', true)->count();
            if ($limit !== null && $activeCount >= $limit) {
                $msg = "Your K71 Food plan allows up to {$limit} active staff accounts.";
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:160',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|string|in:' . implode(',', array_keys(RestaurantStaff::ROLES)),
            'password' => 'nullable|string|min:6',
            'permissions' => 'nullable|array',
        ]);

        if ($validated['role'] === 'owner' && (int) $vendor->user_id !== (int) auth()->id()) {
            abort(403, 'Only the primary restaurant owner can assign owner role.');
        }

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user) {
            $parts = explode(' ', trim($validated['name']), 2);
            $uname = 'stf_' . Str::lower(Str::random(10));
            $user = User::create([
                'first_name' => trim($parts[0] ?? '') ?: 'Staff',
                'last_name' => trim($parts[1] ?? ''),
                'username' => $uname,
                'email' => $email,
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make(!empty($validated['password']) ? $validated['password'] : Str::random(16)),
                'email_verified_at' => now(),
                'is_blocked' => false,
            ]);
            $customerRole = Role::firstOrCreate(['name' => 'customer'], ['display_name' => 'Customer']);
            $user->roles()->syncWithoutDetaching([$customerRole->id]);
        }

        $customPerms = !empty($validated['permissions'])
            ? array_values(array_intersect($validated['permissions'], RestaurantStaff::ALL_PERMISSIONS))
            : null;

        $staff = RestaurantStaff::updateOrCreate(
            ['vendor_id' => $vendor->id, 'user_id' => $user->id],
            [
                'role' => $validated['role'],
                'permissions_json' => $customPerms,
                'is_active' => true,
                'invited_by_user_id' => auth()->id(),
                'deactivated_at' => null,
            ]
        );

        AuditLog::create([
            'user_id' => auth()->id(),
            'vendor_id' => $vendor->id,
            'sector_key' => 'food',
            'auditable_type' => RestaurantStaff::class,
            'auditable_id' => $staff->id,
            'action' => 'restaurant_staff_assigned',
            'new_values' => ['staff_user_id' => $user->id, 'role' => $staff->role],
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'staff' => $staff->load('user')], 201)
            : back()->with('success', "Staff member {$user->name} added as " . (RestaurantStaff::ROLES[$staff->role] ?? $staff->role) . '.');
    }

    public function toggleActive(Request $request, RestaurantStaff $staff)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $staff->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $newActive = !$staff->is_active;
        $staff->update([
            'is_active' => $newActive,
            'deactivated_at' => $newActive ? null : now(),
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'vendor_id' => $vendor->id,
            'sector_key' => 'food',
            'auditable_type' => RestaurantStaff::class,
            'auditable_id' => $staff->id,
            'action' => $newActive ? 'restaurant_staff_activated' : 'restaurant_staff_deactivated',
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'staff' => $staff->fresh()])
            : back()->with('success', $newActive ? 'Staff account reactivated.' : 'Staff account deactivated.');
    }
}
