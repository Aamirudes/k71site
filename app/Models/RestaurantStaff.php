<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantStaff extends Model
{
    protected $table = 'restaurant_staff';

    public const ROLES = [
        'owner' => 'Owner',
        'manager' => 'Manager',
        'cashier' => 'Cashier',
        'waiter' => 'Waiter / Floor Staff',
        'kitchen_manager' => 'Kitchen Manager',
        'kitchen_staff' => 'Kitchen Staff',
        'delivery_staff' => 'Delivery Staff',
        'accountant' => 'Accountant / Reporting',
    ];

    public const ALL_PERMISSIONS = [
        'view_dashboard',
        'manage_menu',
        'manage_tables',
        'manage_orders',
        'kds_operate',
        'waiter_serve',
        'pos_billing',
        'issue_refund',
        'manage_inventory',
        'manage_reservations',
        'view_financials',
        'export_reports',
        'manage_staff',
        'manage_settings',
        'manage_delivery',
    ];

    public const ROLE_PERMISSIONS = [
        'owner' => self::ALL_PERMISSIONS,
        'manager' => [
            'view_dashboard', 'manage_menu', 'manage_tables', 'manage_orders',
            'kds_operate', 'waiter_serve', 'pos_billing', 'issue_refund',
            'manage_inventory', 'manage_reservations', 'view_financials',
            'export_reports', 'manage_delivery', 'manage_settings',
        ],
        'cashier' => [
            'view_dashboard', 'manage_orders', 'pos_billing', 'waiter_serve', 'manage_tables',
        ],
        'waiter' => [
            'view_dashboard', 'manage_tables', 'manage_orders', 'waiter_serve', 'manage_reservations',
        ],
        'kitchen_manager' => [
            'view_dashboard', 'kds_operate', 'manage_orders', 'manage_menu', 'manage_inventory',
        ],
        'kitchen_staff' => [
            'kds_operate',
        ],
        'delivery_staff' => [
            'manage_orders', 'manage_delivery',
        ],
        'accountant' => [
            'view_dashboard', 'view_financials', 'export_reports',
        ],
    ];

    protected $fillable = [
        'vendor_id',
        'user_id',
        'role',
        'permissions_json',
        'is_active',
        'invited_by_user_id',
        'deactivated_at',
    ];

    protected $casts = [
        'permissions_json' => 'array',
        'is_active' => 'boolean',
        'deactivated_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function effectivePermissions(): array
    {
        if (!$this->is_active) {
            return [];
        }
        $base = self::ROLE_PERMISSIONS[$this->role] ?? [];
        if (is_array($this->permissions_json) && !empty($this->permissions_json)) {
            // Merge explicit allowed keys or exact list
            return array_values(array_unique(array_merge($base, $this->permissions_json)));
        }
        return $base;
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->role === 'owner') {
            return true;
        }
        return in_array($permission, $this->effectivePermissions(), true);
    }
}
