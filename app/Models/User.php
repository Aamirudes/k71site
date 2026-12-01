<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'email_verified_at',
        'phone',
        'phone_verified_at',
        'password',
        'avatar',
        'google_id',
        'two_factor_secret',
        'two_factor_enabled',
        'is_blocked',
        'blocked_reason',
        'last_login_at',
        'last_login_ip',
        'terms_accepted_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'is_blocked' => 'boolean',
        'password' => 'hashed',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function restaurantStaffMemberships(): HasMany
    {
        return $this->hasMany(RestaurantStaff::class)->where('is_active', true);
    }

    public function activeRestaurantMembership(?int $vendorId = null): ?RestaurantStaff
    {
        $query = $this->restaurantStaffMemberships()->with('vendor');
        if ($vendorId !== null) {
            $query->where('vendor_id', $vendorId);
        }
        return $query->first();
    }

    public function resolveRestaurantVendor(): ?Vendor
    {
        if ($this->vendor) {
            return $this->vendor;
        }
        return $this->activeRestaurantMembership()?->vendor;
    }

    public function hasRestaurantPermission(string $permission, ?Vendor $vendor = null): bool
    {
        $targetVendor = $vendor ?? $this->resolveRestaurantVendor();
        if (!$targetVendor) {
            return false;
        }
        if ((int) $targetVendor->user_id === (int) $this->id) {
            return true;
        }
        $membership = $this->activeRestaurantMembership($targetVendor->id);
        return $membership ? $membership->hasPermission($permission) : false;
    }

    public function usedSellerProfile(): HasOne
    {
        return $this->hasOne(UsedSellerProfile::class);
    }

    public function usedListings(): HasMany
    {
        return $this->hasMany(Product::class, 'user_id')->withoutGlobalScopes()->where('vertical', 'used');
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(UsedSavedSearch::class);
    }

    public function sentOffers(): HasMany
    {
        return $this->hasMany(Offer::class, 'user_id');
    }

    public function receivedOffers(): HasMany
    {
        return $this->hasMany(Offer::class, 'seller_id');
    }

    public function usedTransactionsAsBuyer(): HasMany
    {
        return $this->hasMany(UsedTransaction::class, 'buyer_id');
    }

    public function usedTransactionsAsSeller(): HasMany
    {
        return $this->hasMany(UsedTransaction::class, 'seller_id');
    }

    public function usedReviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewed_user_id')->where('is_approved', true);
    }

    public function deliveryPartner(): HasOne
    {
        return $this->hasOne(DeliveryPartner::class);
    }

    public function isDeliveryPartner(): bool
    {
        // Admins and Vendors are not fleet delivery partners
        if ($this->isAdmin() || $this->isVendor()) {
            return false;
        }
        return $this->hasRole('fleet') || DeliveryPartner::where('user_id', $this->id)->exists();
    }

    public function isFleet(): bool
    {
        return $this->isDeliveryPartner();
    }

    public function hasRole(string $role): bool
    {
        return $this->roles->contains('name', $role);
    }

    public function isVendor(): bool
    {
        return $this->hasRole('vendor') || !is_null($this->vendor);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin') || in_array($this->email, ['crab.hashir@gmail.com', 'hashir0867@gmail.com']);
    }

    public function getRoleAttribute(): string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }
        if ($this->isVendor()) {
            return 'vendor';
        }
        if ($this->isFleet()) {
            return 'fleet';
        }
        return 'customer';
    }

    public function getIsAdminAttribute(): bool
    {
        return $this->isAdmin();
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->latest();
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class, 'buyer_id');
    }

    public function getNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')) ?: ($this->username ?? 'User');
    }
}
