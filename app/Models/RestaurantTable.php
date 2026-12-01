<?php

namespace App\Models;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RestaurantTable extends Model
{
    public const STATUSES = [
        'available',
        'occupied',
        'order_placed',
        'preparing',
        'ready_to_serve',
        'awaiting_bill',
        'payment_pending',
        'cleaning',
        'reserved',
        'disabled',
    ];

    public const STATUS_LABELS = [
        'available' => 'Available',
        'occupied' => 'Occupied',
        'order_placed' => 'Order Placed',
        'preparing' => 'Preparing',
        'ready_to_serve' => 'Ready to Serve',
        'awaiting_bill' => 'Awaiting Bill',
        'payment_pending' => 'Payment Pending',
        'cleaning' => 'Cleaning',
        'reserved' => 'Reserved',
        'disabled' => 'Disabled',
    ];

    protected $fillable = [
        'vendor_id',
        'branch_id',
        'area_id',
        'label',
        'seating_capacity',
        'status',
        'qr_token',
        'qr_token_version',
        'qr_revoked_at',
        'access_code_hash',
        'pos_x',
        'pos_y',
        'shape',
        'is_active',
        'notes',
    ];

    protected $hidden = [
        'access_code_hash',
    ];

    protected $casts = [
        'seating_capacity' => 'integer',
        'qr_token_version' => 'integer',
        'qr_revoked_at' => 'datetime',
        'pos_x' => 'integer',
        'pos_y' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $table) {
            if (empty($table->qr_token)) {
                $table->qr_token = self::generateUniqueToken();
            }
        });
    }

    public static function generateUniqueToken(): string
    {
        do {
            $token = 'tbl_' . Str::random(36);
        } while (self::where('qr_token', $token)->exists());

        return $token;
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(RestaurantArea::class, 'area_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(RestaurantBranch::class, 'branch_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TableSession::class, 'table_id');
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(TableSession::class, 'table_id')
            ->whereIn('status', ['open', 'awaiting_bill'])
            ->latestOfMany('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(TableStatusLog::class, 'table_id')->latest('id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'table_id')->latest('id');
    }

    public function getScanUrlAttribute(): string
    {
        return route('food.table.scan', ['token' => $this->qr_token]);
    }

    public function hasAccessCode(): bool
    {
        return !empty($this->access_code_hash);
    }

    public function verifyAccessCode(string $plainCode): bool
    {
        if (empty($this->access_code_hash)) {
            return true;
        }
        return Hash::check(trim($plainCode), $this->access_code_hash);
    }

    public function renderQrSvg(int $scale = 5): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => $scale,
            'outputBase64' => false,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render($this->scan_url);
    }
}
