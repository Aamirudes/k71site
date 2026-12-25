<?php

namespace App\Services\Storefront;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\StorefrontTheme;
use App\Models\ThemeAuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorStorefrontConfig;
use App\Models\VendorStorefrontRevision;
use App\Models\VendorThemeDraft;
use App\Models\VendorThemeEntitlement;
use App\Models\VendorThemeRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ThemeMarketplaceService
{
    public const SETTING_WHATSAPP_NUMBER = 'theme_marketplace_whatsapp_number';
    public const SETTING_REVOCATION_POLICY = 'theme_marketplace_revocation_policy';

    /**
     * Strict server-side legal state transitions for theme requests.
     */
    public const ALLOWED_TRANSITIONS = [
        VendorThemeRequest::STATUS_REQUESTED => [
            VendorThemeRequest::STATUS_PENDING_REVIEW,
            VendorThemeRequest::STATUS_PAYMENT_AWAITING,
            VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
            VendorThemeRequest::STATUS_DECLINED,
            VendorThemeRequest::STATUS_CANCELLED,
        ],
        VendorThemeRequest::STATUS_PENDING_REVIEW => [
            VendorThemeRequest::STATUS_PAYMENT_AWAITING,
            VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
            VendorThemeRequest::STATUS_DECLINED,
            VendorThemeRequest::STATUS_CANCELLED,
        ],
        VendorThemeRequest::STATUS_PAYMENT_AWAITING => [
            VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
            VendorThemeRequest::STATUS_DECLINED,
            VendorThemeRequest::STATUS_CANCELLED,
        ],
        VendorThemeRequest::STATUS_PAYMENT_CONFIRMED => [
            VendorThemeRequest::STATUS_ACCESS_GRANTED,
            VendorThemeRequest::STATUS_DECLINED,
        ],
        VendorThemeRequest::STATUS_ACCESS_GRANTED => [
            VendorThemeRequest::STATUS_ACCESS_REVOKED,
        ],
        VendorThemeRequest::STATUS_DECLINED => [],
        VendorThemeRequest::STATUS_CANCELLED => [],
        VendorThemeRequest::STATUS_ACCESS_REVOKED => [],
    ];

    public function __construct(
        protected ThemeMarketplaceRegistry $registry
    ) {}

    /**
     * Synchronize registered Theme Marketplace themes (e.g., Odaline, Aurora) idempotently into storefront_themes
     * while preserving Admin pricing/availability overrides and keeping default 10 vendor presets intact.
     */
    public function syncThemesToDatabase(): void
    {
        $this->registry->clearRemovedCache();
        $all = $this->registry->getAllThemes();
        $activeIds = array_keys($all);

        if (empty($activeIds)) {
            if (StorefrontTheme::count() > 0) {
                StorefrontTheme::query()->delete();
            }
            return;
        }

        $hasV3Cols = \Illuminate\Support\Facades\Schema::hasColumn('storefront_themes', 'source_type')
            && \Illuminate\Support\Facades\Schema::hasColumn('storefront_themes', 'main_category_slug');

        // Clean up any retired old NATIVE marketplace entries that are no longer registered
        // (NEVER delete imported html_source themes!)
        $deleteQuery = StorefrontTheme::whereNotIn('theme_id', $activeIds);
        if ($hasV3Cols) {
            $deleteQuery->where(function ($q) {
                $q->where('source_type', 'native')->orWhereNull('source_type');
            });
        }
        $deleteQuery->delete();

        $nativeCategoryMap = [
            'clothing' => ['ecommerce-stores', 'luxury-clothing'],
            'footwear' => ['ecommerce-stores', 'sneakers'],
            'food' => ['ecommerce-stores', 'packaged-food'],
            'automotive' => ['business-corporate', 'company-websites'],
            'electronics' => ['ecommerce-stores', 'consumer-electronics'],
            'gifts' => ['ecommerce-stores', 'customised-gifts'],
            'beauty' => ['ecommerce-stores', 'perfumes-fragrances'],
            'furniture' => ['ecommerce-stores', 'furniture'],
            'watches_jewelry' => ['ecommerce-stores', 'watches'],
        ];

        foreach ($all as $themeId => $def) {
            $existing = StorefrontTheme::where('theme_id', $themeId)->first();
            [$mainCatSlug, $subCatSlug] = $nativeCategoryMap[$def['category'] ?? 'clothing'] ?? ['ecommerce-stores', 'other-products'];
            $attrs = [
                'slug' => $def['slug'] ?? $themeId,
                'name' => $def['name'] ?? ucfirst($themeId),
                'category' => $def['category'] ?? 'clothing',
                'compatible_categories' => $def['compatible_categories'] ?? ['clothing'],
                'design_attributes' => $def['design_attributes'] ?? [],
                'tagline' => $def['tagline'] ?? '',
                'description' => $def['description'] ?? '',
                'version' => $def['version'] ?? '1.0.0',
                'is_legacy' => false,
                'implementation_status' => $def['implementation_status'] ?? 'ready',
                'qa_verified' => (bool) ($def['qa_verified'] ?? true),
                'preview_thumbnail' => $def['preview_thumbnail'] ?? null,
                'sort_order' => (int) ($def['sort_order'] ?? 1),
            ];
            if ($hasV3Cols) {
                $attrs['main_category_slug'] = $existing?->main_category_slug ?: $mainCatSlug;
                $attrs['subcategory_slug'] = $existing?->subcategory_slug ?: $subCatSlug;
                $attrs['source_type'] = 'native';
            }

            if (!$existing) {
                $attrs['theme_id'] = $themeId;
                $attrs['is_free'] = (bool) ($def['is_free'] ?? true);
                $attrs['is_visible_in_catalogue'] = true;
                $attrs['is_available_for_request'] = true;
                $attrs['is_featured'] = (bool) ($def['is_featured'] ?? false);
                $attrs['is_preview_enabled'] = true;
                $attrs['price_paise'] = (int) ($def['price_paise'] ?? 199900);
                $attrs['currency'] = 'INR';
                StorefrontTheme::create($attrs);
            } else {
                $existing->update($attrs);
            }
        }
    }

    /**
     * Ensure catalogue is synced at least once per lifecycle without unnecessary writes.
     * Compares actual theme_id sets (not just row counts) so newly added themes always sync.
     */
    public function ensureSynced(): void
    {
        $expectedIds = array_keys($this->registry->getAllThemes());
        sort($expectedIds);

        $query = StorefrontTheme::query();
        if (\Illuminate\Support\Facades\Schema::hasColumn('storefront_themes', 'source_type')) {
            $query->where(function ($q) {
                $q->where('source_type', 'native')->orWhereNull('source_type');
            });
        }
        $existingIds = $query
            ->pluck('theme_id')
            ->map(fn ($id) => strtolower(trim((string) $id)))
            ->sort()
            ->values()
            ->all();

        if ($existingIds !== $expectedIds) {
            $this->syncThemesToDatabase();
        }
    }

    /**
     * Permanently remove a theme from the entire site: database tables, vendor configs (safely falling back to velora),
     * registry blocklist (so it never re-syncs), and per-theme static CSS & preview thumbnail files on disk.
     */
    public function permanentlyRemoveTheme(StorefrontTheme $theme, ?User $admin = null): array
    {
        $themeId = strtolower(trim((string) $theme->theme_id));
        $themeName = (string) $theme->name;

        if ($themeId === 'earth-and-grain') {
            throw new \RuntimeException('Protected theme Earth & Grain is read-only and cannot be removed.');
        }

        $stats = [
            'theme_id' => $themeId,
            'theme_name' => $themeName,
            'vendors_fallback' => 0,
            'entitlements_deleted' => 0,
            'requests_deleted' => 0,
            'drafts_deleted' => 0,
            'files_deleted' => 0,
        ];

        DB::transaction(function () use ($theme, $themeId, &$stats) {
            // 1. Add to permanent blocklist so syncThemesToDatabase() never resurrects it
            $removed = Setting::get(ThemeMarketplaceRegistry::SETTING_REMOVED_THEMES, []);
            if (!is_array($removed)) {
                $removed = [];
            }
            if (!in_array($themeId, $removed, true)) {
                $removed[] = $themeId;
            }
            Setting::set(ThemeMarketplaceRegistry::SETTING_REMOVED_THEMES, array_values(array_unique($removed)), 'theme_marketplace', 'json');

            // 2. Safely fall back any live vendor storefront configs using this theme to 'velora'
            $configs = VendorStorefrontConfig::where('published_theme_id', $themeId)
                ->orWhere('preset_key', $themeId)
                ->get();

            foreach ($configs as $cfg) {
                $pub = is_array($cfg->published_config) ? $cfg->published_config : [];
                if (($pub['theme_id'] ?? null) === $themeId) {
                    $pub['theme_id'] = 'velora';
                }
                if (($pub['preset'] ?? null) === $themeId) {
                    $pub['preset'] = 'velora';
                }
                $cfg->update([
                    'published_theme_id' => ($cfg->published_theme_id === $themeId) ? 'velora' : $cfg->published_theme_id,
                    'preset_key' => ($cfg->preset_key === $themeId) ? 'velora' : $cfg->preset_key,
                    'published_config' => $pub,
                ]);
                $stats['vendors_fallback']++;
            }

            // Reset vendor layout_preset column if referencing the removed theme
            Vendor::where('layout_preset', $themeId)->update(['layout_preset' => 'velora']);

            // 3. Delete all related theme database rows completely
            $stats['drafts_deleted'] = VendorThemeDraft::where('theme_id', $themeId)->delete();
            $stats['entitlements_deleted'] = VendorThemeEntitlement::where('theme_id', $themeId)->delete();
            $stats['requests_deleted'] = VendorThemeRequest::where('theme_id', $themeId)->delete();
            ThemeAuditLog::where('theme_id', $themeId)->delete();

            // 4. Delete the catalogue theme record itself
            $theme->delete();
        });

        // Clear registry in-memory cache immediately
        $this->registry->clearRemovedCache();

        // 5. Remove physical theme-specific CSS and preview image files safely (strict slug validation)
        if (preg_match('/^[a-z0-9_-]+$/', $themeId)) {
            $candidateFiles = [
                public_path("css/themes/{$themeId}.css"),
                public_path("images/theme-previews/{$themeId}.jpg"),
                base_path("css/themes/{$themeId}.css"),
                base_path("images/theme-previews/{$themeId}.jpg"),
            ];
            foreach (array_unique($candidateFiles) as $filePath) {
                if (is_file($filePath) && @unlink($filePath)) {
                    $stats['files_deleted']++;
                }
            }
        }

        // Record platform-level audit trail (outside theme_audit_logs which was wiped for this theme)
        try {
            if (class_exists(AuditLog::class) && $admin) {
                AuditLog::create([
                    'user_id' => $admin->id,
                    'action' => 'theme.permanently_removed',
                    'auditable_type' => StorefrontTheme::class,
                    'auditable_id' => 0,
                    'old_values' => ['theme_id' => $themeId, 'name' => $themeName],
                    'new_values' => $stats,
                    'ip_address' => request()?->ip(),
                ]);
            }
        } catch (\Throwable $e) {
            // Non-blocking audit log fallback
        }

        return $stats;
    }

    /**
     * Official admin-configured WhatsApp number (never hardcoded in source code).
     */
    public function getAdminWhatsAppNumber(): ?string
    {
        $configured = trim((string) Setting::get(self::SETTING_WHATSAPP_NUMBER, ''));
        if ($configured !== '') {
            return $configured;
        }
        return null;
    }

    public function getRevocationPolicy(): string
    {
        $policy = (string) Setting::get(self::SETTING_REVOCATION_POLICY, 'fallback_to_velora');
        return in_array($policy, ['fallback_to_velora', 'keep_live_flagged'], true) ? $policy : 'fallback_to_velora';
    }

    /**
     * Authoritative server-side entitlement check for a vendor + theme.
     */
    public function isVendorEntitled(Vendor $vendor, string $themeId): bool
    {
        $cleanId = strtolower(trim($themeId));
        $dbTheme = StorefrontTheme::where('theme_id', $cleanId)->first();

        // Imported HTML source themes check DB availability & entitlement directly
        if ($dbTheme && $dbTheme->isHtmlSource()) {
            if ($dbTheme->is_disabled || !$dbTheme->isReady()) {
                return false;
            }
            if ($dbTheme->is_free) {
                return true;
            }
            return VendorThemeEntitlement::where('vendor_id', $vendor->id)
                ->where('theme_id', $cleanId)
                ->where('status', VendorThemeEntitlement::STATUS_GRANTED)
                ->exists();
        }

        if (!$this->registry->isValidThemeId($cleanId)) {
            return false;
        }

        // Original 10 standard legacy themes remain free/included for backward compatibility
        if ($this->registry->isLegacyTheme($cleanId)) {
            if ($cleanId === 'kinetic') {
                if ($vendor->hasKineticScrollAccess()) {
                    return true;
                }
                return VendorThemeEntitlement::where('vendor_id', $vendor->id)
                    ->where('theme_id', 'kinetic')
                    ->where('status', VendorThemeEntitlement::STATUS_GRANTED)
                    ->exists();
            }
            return true;
        }

        // Check DB catalogue record (if admin explicitly marked a theme free & ready)
        if ($dbTheme && $dbTheme->is_free && $dbTheme->isReady() && !$dbTheme->is_disabled) {
            return true;
        }

        // Paid new themes strictly require an explicit active 'granted' entitlement record
        return VendorThemeEntitlement::where('vendor_id', $vendor->id)
            ->where('theme_id', $cleanId)
            ->where('status', VendorThemeEntitlement::STATUS_GRANTED)
            ->exists();
    }

    /**
     * Resolve the active published theme ID for a public storefront.
     * Supports registered Marketplace themes (Odaline, Aurora) if active & entitled,
     * otherwise cleanly resolves to one of the 10 default storefront presets.
     */
    public function resolvePublicThemeId(Vendor $vendor): string
    {
        $configRecord = $vendor->relationLoaded('storefrontConfig')
            ? $vendor->storefrontConfig
            : $vendor->storefrontConfig()->first();

        $candidates = [
            $configRecord?->published_theme_id,
            $configRecord?->published_config['theme_id'] ?? null,
            $configRecord?->published_config['preset'] ?? null,
            $configRecord?->preset_key,
            $vendor->layout_preset,
        ];
        $candidate = 'velora';
        foreach ($candidates as $val) {
            $trimmed = strtolower(trim((string) $val));
            if ($trimmed !== '') {
                $candidate = $trimmed;
                break;
            }
        }

        $clean = $candidate;

        $dbCandidate = StorefrontTheme::where('theme_id', $clean)->first();
        if ($dbCandidate && $dbCandidate->isHtmlSource()) {
            if ($this->isVendorEntitled($vendor, $clean)) {
                return $clean;
            }
            return app(StorefrontPresetService::class)->normalizePresetKeyForVendor((string) ($vendor->layout_preset ?? 'velora'), $vendor);
        }

        if ($this->registry->isNewTheme($clean)) {
            $this->ensureSynced();
            if ($this->isVendorEntitled($vendor, $clean)) {
                return $clean;
            }
            return app(StorefrontPresetService::class)->normalizePresetKeyForVendor((string) ($vendor->layout_preset ?? 'velora'), $vendor);
        }

        return app(StorefrontPresetService::class)->normalizePresetKeyForVendor($clean, $vendor);
    }

    /**
     * Build a short-lived HMAC-signed preview URL so next-tab previews always render
     * on wildcard vendor subdomains even when session cookies differ across hosts.
     */
    public function buildSignedPreviewUrl(Vendor $vendor, string $themeId, int $ttlSeconds = 7200): string
    {
        $cleanId = strtolower(trim($themeId));
        $exp = (string) (time() + max(300, $ttlSeconds));
        $sig = hash_hmac('sha256', "{$vendor->id}|{$cleanId}|{$exp}", (string) config('app.key'));

        return $vendor->storefrontUrl([
            'preview' => 1,
            'preview_theme' => $cleanId,
            'preview_exp' => $exp,
            'preview_sig' => $sig,
        ]);
    }

    public function isValidPreviewSignature(Vendor $vendor, string $themeId, ?string $exp, ?string $sig): bool
    {
        $cleanId = strtolower(trim($themeId));
        if ($cleanId === '' || !$exp || !$sig || !ctype_digit($exp)) {
            return false;
        }
        if ((int) $exp < time()) {
            return false;
        }
        $expected = hash_hmac('sha256', "{$vendor->id}|{$cleanId}|{$exp}", (string) config('app.key'));
        return hash_equals($expected, $sig);
    }

    /**
     * Build URL-encoded WhatsApp coordination link for a theme request.
     * Never fabricates a phone number; returns null if admin has not configured one.
     */
    public function buildWhatsAppRequestUrl(VendorThemeRequest $request): ?string
    {
        $rawNumber = $this->getAdminWhatsAppNumber();
        if (!$rawNumber) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $rawNumber);
        if (strlen($digits) < 8) {
            return null;
        }

        $themeName = $request->theme?->name ?? $request->theme_id;
        $shopName = $request->vendor?->shop_name ?? ('Vendor #' . $request->vendor_id);
        $priceText = $request->formatted_price_snapshot;

        $msg = "Hello K71 Admin, I would like to coordinate payment for the storefront theme \"{$themeName}\" ({$priceText}).\n"
            . "Store: {$shopName}\n"
            . "Request Ref: {$request->reference_code}\n"
            . "Please share payment details so you can verify and grant theme access.";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
    }

    /**
     * Vendor creates a persistent access request for a paid theme with a price snapshot.
     * NEVER confirms payment or grants access.
     */
    public function createRequest(Vendor $vendor, string $themeId, ?string $vendorNote = null): VendorThemeRequest
    {
        $this->ensureSynced();
        $cleanId = strtolower(trim($themeId));

        $theme = StorefrontTheme::where('theme_id', $cleanId)->first();
        if (!$theme || (!$theme->isHtmlSource() && !$this->registry->isValidThemeId($cleanId))) {
            throw new \InvalidArgumentException('Selected theme does not exist.');
        }

        if (!$theme->isReady()) {
            throw new \DomainException('This theme is not yet ready for requests.');
        }

        if (!$theme->is_visible_in_catalogue || !$theme->is_available_for_request) {
            throw new \DomainException('This theme is currently unavailable for new requests.');
        }

        if ($this->isVendorEntitled($vendor, $cleanId)) {
            throw new \DomainException('Your store already has access to this theme.');
        }

        $existingPending = VendorThemeRequest::where('vendor_id', $vendor->id)
            ->where('theme_id', $cleanId)
            ->whereIn('status', VendorThemeRequest::ACTIVE_PENDING_STATUSES)
            ->first();

        if ($existingPending) {
            throw new \DomainException("You already have an active request ({$existingPending->reference_code}) for this theme.");
        }

        return DB::transaction(function () use ($vendor, $theme, $vendorNote) {
            $ref = 'THM-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
            $history = [[
                'status' => VendorThemeRequest::STATUS_REQUESTED,
                'payment_status' => VendorThemeRequest::PAYMENT_UNVERIFIED,
                'at' => now()->toIso8601String(),
                'actor' => 'vendor',
                'note' => 'Theme access requested via dashboard.',
            ]];

            $req = VendorThemeRequest::create([
                'reference_code' => $ref,
                'vendor_id' => $vendor->id,
                'theme_id' => $theme->theme_id,
                'price_snapshot_paise' => $theme->price_paise,
                'currency' => $theme->currency ?: 'INR',
                'status' => VendorThemeRequest::STATUS_REQUESTED,
                'payment_verification_status' => VendorThemeRequest::PAYMENT_UNVERIFIED,
                'vendor_note' => $vendorNote ? mb_substr(trim(strip_tags($vendorNote)), 0, 500) : null,
                'status_history' => $history,
            ]);

            $this->recordAudit(
                action: 'theme.request.created',
                actor: auth()->user(),
                actorRole: 'vendor',
                vendorId: $vendor->id,
                themeId: $theme->theme_id,
                requestId: $req->id,
                afterState: [
                    'reference_code' => $req->reference_code,
                    'status' => $req->status,
                    'price_snapshot_paise' => $req->price_snapshot_paise,
                ],
                notes: 'Vendor requested paid theme access (payment unverified).'
            );

            return $req;
        });
    }

    /**
     * Vendor cancels their own pending request (only before access is granted).
     */
    public function cancelVendorRequest(Vendor $vendor, VendorThemeRequest $req): VendorThemeRequest
    {
        if ((int) $req->vendor_id !== (int) $vendor->id) {
            throw new \DomainException('Unauthorized request access.');
        }

        if (!in_array($req->status, [
            VendorThemeRequest::STATUS_REQUESTED,
            VendorThemeRequest::STATUS_PENDING_REVIEW,
            VendorThemeRequest::STATUS_PAYMENT_AWAITING,
        ], true)) {
            throw new \DomainException('This request can no longer be cancelled.');
        }

        return DB::transaction(function () use ($req, $vendor) {
            $before = ['status' => $req->status];
            $history = is_array($req->status_history) ? $req->status_history : [];
            $history[] = [
                'status' => VendorThemeRequest::STATUS_CANCELLED,
                'payment_status' => $req->payment_verification_status,
                'at' => now()->toIso8601String(),
                'actor' => 'vendor',
                'note' => 'Cancelled by vendor.',
            ];

            $req->update([
                'status' => VendorThemeRequest::STATUS_CANCELLED,
                'status_history' => $history,
            ]);

            $this->recordAudit(
                action: 'theme.request.cancelled',
                actor: auth()->user(),
                actorRole: 'vendor',
                vendorId: $vendor->id,
                themeId: $req->theme_id,
                requestId: $req->id,
                beforeState: $before,
                afterState: ['status' => $req->status],
                notes: 'Vendor cancelled pending theme request.'
            );

            return $req->fresh();
        });
    }

    /**
     * Admin transitions request status (e.g. pending_review, payment_awaiting_confirmation).
     */
    public function transitionRequestStatus(VendorThemeRequest $req, string $targetStatus, User $admin, ?string $notes = null): VendorThemeRequest
    {
        $this->assertLegalTransition($req->status, $targetStatus);

        if ($targetStatus === VendorThemeRequest::STATUS_PAYMENT_CONFIRMED) {
            return $this->recordPaymentConfirmation($req, $admin, null, $notes);
        }
        if ($targetStatus === VendorThemeRequest::STATUS_ACCESS_GRANTED) {
            throw new \DomainException('Use the explicit Grant Entitlement action to authorize access.');
        }

        return DB::transaction(function () use ($req, $targetStatus, $admin, $notes) {
            $locked = VendorThemeRequest::lockForUpdate()->findOrFail($req->id);
            $this->assertLegalTransition($locked->status, $targetStatus);

            $before = [
                'status' => $locked->status,
                'payment_verification_status' => $locked->payment_verification_status,
            ];

            $paymentStatus = $locked->payment_verification_status;
            if ($targetStatus === VendorThemeRequest::STATUS_PAYMENT_AWAITING && $paymentStatus === VendorThemeRequest::PAYMENT_UNVERIFIED) {
                $paymentStatus = VendorThemeRequest::PAYMENT_AWAITING;
            }

            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $history[] = [
                'status' => $targetStatus,
                'payment_status' => $paymentStatus,
                'at' => now()->toIso8601String(),
                'actor' => 'admin:' . $admin->id,
                'note' => $notes ?: "Moved to {$targetStatus}.",
            ];

            $locked->update([
                'status' => $targetStatus,
                'payment_verification_status' => $paymentStatus,
                'admin_notes' => $notes ? mb_substr(trim(strip_tags($notes)), 0, 1000) : $locked->admin_notes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'status_history' => $history,
            ]);

            $this->recordAudit(
                action: 'theme.request.status_updated',
                actor: $admin,
                actorRole: 'admin',
                vendorId: $locked->vendor_id,
                themeId: $locked->theme_id,
                requestId: $locked->id,
                beforeState: $before,
                afterState: [
                    'status' => $locked->status,
                    'payment_verification_status' => $locked->payment_verification_status,
                ],
                notes: $notes
            );

            return $locked->fresh();
        });
    }

    /**
     * Admin manually confirms external WhatsApp-coordinated payment.
     * SEPARATE from granting entitlement.
     */
    public function recordPaymentConfirmation(
        VendorThemeRequest $req,
        User $admin,
        ?string $paymentReference = null,
        ?string $paymentNotes = null,
        bool $acknowledgePriceChange = false
    ): VendorThemeRequest {
        return DB::transaction(function () use ($req, $admin, $paymentReference, $paymentNotes, $acknowledgePriceChange) {
            $locked = VendorThemeRequest::with('theme')->lockForUpdate()->findOrFail($req->id);

            if ($locked->isPaymentConfirmed()) {
                throw new \DomainException('Payment is already confirmed for this request.');
            }

            $this->assertLegalTransition($locked->status, VendorThemeRequest::STATUS_PAYMENT_CONFIRMED);

            if ($locked->hasPriceChangedSinceRequest() && !$acknowledgePriceChange) {
                throw new \DomainException('Theme price changed since this request was created. Please review both prices and confirm acknowledgement before verifying payment.');
            }

            $before = [
                'status' => $locked->status,
                'payment_verification_status' => $locked->payment_verification_status,
            ];

            $cleanRef = $paymentReference ? mb_substr(trim(strip_tags($paymentReference)), 0, 120) : null;
            $cleanNotes = $paymentNotes ? mb_substr(trim(strip_tags($paymentNotes)), 0, 1000) : null;

            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $history[] = [
                'status' => VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
                'payment_status' => VendorThemeRequest::PAYMENT_CONFIRMED,
                'at' => now()->toIso8601String(),
                'actor' => 'admin:' . $admin->id,
                'note' => 'Manual payment verified by admin' . ($cleanRef ? " (Ref: {$cleanRef})" : '') . '.',
            ];

            $locked->update([
                'status' => VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
                'payment_verification_status' => VendorThemeRequest::PAYMENT_CONFIRMED,
                'payment_verified_by' => $admin->id,
                'payment_verified_at' => now(),
                'payment_reference' => $cleanRef,
                'payment_notes' => $cleanNotes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'status_history' => $history,
            ]);

            $this->recordAudit(
                action: 'theme.payment.confirmed',
                actor: $admin,
                actorRole: 'admin',
                vendorId: $locked->vendor_id,
                themeId: $locked->theme_id,
                requestId: $locked->id,
                beforeState: $before,
                afterState: [
                    'status' => $locked->status,
                    'payment_verification_status' => $locked->payment_verification_status,
                    'payment_reference' => $cleanRef,
                    'price_snapshot_paise' => $locked->price_snapshot_paise,
                ],
                notes: $cleanNotes
            );

            return $locked->fresh();
        });
    }

    /**
     * Admin explicitly grants entitlement for a vendor + theme.
     * NEVER silently publishes the vendor's storefront.
     */
    public function grantEntitlement(
        Vendor $vendor,
        string $themeId,
        User $admin,
        ?VendorThemeRequest $request = null,
        ?string $notes = null
    ): VendorThemeEntitlement {
        $cleanId = strtolower(trim($themeId));
        if (!$this->registry->isValidThemeId($cleanId)) {
            throw new \InvalidArgumentException('Invalid theme ID.');
        }

        return DB::transaction(function () use ($vendor, $cleanId, $admin, $request, $notes) {
            $lockedRequest = null;
            if ($request) {
                $lockedRequest = VendorThemeRequest::lockForUpdate()->findOrFail($request->id);
                if ((int) $lockedRequest->vendor_id !== (int) $vendor->id || $lockedRequest->theme_id !== $cleanId) {
                    throw new \DomainException('Request does not match the specified vendor and theme.');
                }
                if (!$lockedRequest->isPaymentConfirmed()) {
                    throw new \DomainException('Payment must be manually verified before granting access for this request.');
                }
                if ($lockedRequest->status === VendorThemeRequest::STATUS_DECLINED || $lockedRequest->status === VendorThemeRequest::STATUS_CANCELLED) {
                    throw new \DomainException('Cannot grant entitlement from a declined or cancelled request.');
                }
                if ($lockedRequest->status === VendorThemeRequest::STATUS_ACCESS_GRANTED) {
                    throw new \DomainException('Access has already been granted for this request.');
                }
            }

            $existing = VendorThemeEntitlement::lockForUpdate()
                ->where('vendor_id', $vendor->id)
                ->where('theme_id', $cleanId)
                ->first();

            if ($existing && $existing->isGranted()) {
                throw new \DomainException('This vendor already holds an active entitlement for this theme.');
            }

            $before = $existing ? ['status' => $existing->status] : null;
            $cleanNotes = $notes ? mb_substr(trim(strip_tags($notes)), 0, 1000) : null;

            $entitlement = VendorThemeEntitlement::updateOrCreate(
                ['vendor_id' => $vendor->id, 'theme_id' => $cleanId],
                [
                    'status' => VendorThemeEntitlement::STATUS_GRANTED,
                    'request_id' => $lockedRequest?->id,
                    'granted_by' => $admin->id,
                    'granted_at' => now(),
                    'revoked_by' => null,
                    'revoked_at' => null,
                    'revocation_reason' => null,
                    'notes' => $cleanNotes,
                ]
            );

            if ($lockedRequest) {
                $history = is_array($lockedRequest->status_history) ? $lockedRequest->status_history : [];
                $history[] = [
                    'status' => VendorThemeRequest::STATUS_ACCESS_GRANTED,
                    'payment_status' => $lockedRequest->payment_verification_status,
                    'at' => now()->toIso8601String(),
                    'actor' => 'admin:' . $admin->id,
                    'note' => 'Entitlement granted by administrator.',
                ];
                $lockedRequest->update([
                    'status' => VendorThemeRequest::STATUS_ACCESS_GRANTED,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'status_history' => $history,
                ]);
            }

            $this->recordAudit(
                action: 'theme.entitlement.granted',
                actor: $admin,
                actorRole: 'admin',
                vendorId: $vendor->id,
                themeId: $cleanId,
                requestId: $lockedRequest?->id,
                entitlementId: $entitlement->id,
                beforeState: $before,
                afterState: ['status' => VendorThemeEntitlement::STATUS_GRANTED],
                notes: $cleanNotes ?: 'Admin granted vendor theme entitlement.'
            );

            return $entitlement->fresh();
        });
    }

    /**
     * Admin declines a theme request. Declined requests NEVER create entitlement.
     */
    public function declineRequest(VendorThemeRequest $req, User $admin, ?string $reason = null): VendorThemeRequest
    {
        return DB::transaction(function () use ($req, $admin, $reason) {
            $locked = VendorThemeRequest::lockForUpdate()->findOrFail($req->id);
            $this->assertLegalTransition($locked->status, VendorThemeRequest::STATUS_DECLINED);

            $before = ['status' => $locked->status];
            $cleanReason = $reason ? mb_substr(trim(strip_tags($reason)), 0, 1000) : 'Declined by administrator.';
            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $history[] = [
                'status' => VendorThemeRequest::STATUS_DECLINED,
                'payment_status' => $locked->payment_verification_status,
                'at' => now()->toIso8601String(),
                'actor' => 'admin:' . $admin->id,
                'note' => $cleanReason,
            ];

            $locked->update([
                'status' => VendorThemeRequest::STATUS_DECLINED,
                'admin_notes' => $cleanReason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'status_history' => $history,
            ]);

            $this->recordAudit(
                action: 'theme.request.declined',
                actor: $admin,
                actorRole: 'admin',
                vendorId: $locked->vendor_id,
                themeId: $locked->theme_id,
                requestId: $locked->id,
                beforeState: $before,
                afterState: ['status' => VendorThemeRequest::STATUS_DECLINED],
                notes: $cleanReason
            );

            return $locked->fresh();
        });
    }

    /**
     * Admin revokes a vendor's entitlement.
     * NEVER deletes drafts, published config, or products.
     * Public rendering respects the configured revocation policy (`fallback_to_velora` or `keep_live_flagged`).
     */
    public function revokeEntitlement(VendorThemeEntitlement $entitlement, User $admin, ?string $reason = null): VendorThemeEntitlement
    {
        return DB::transaction(function () use ($entitlement, $admin, $reason) {
            $locked = VendorThemeEntitlement::lockForUpdate()->findOrFail($entitlement->id);
            if ($locked->isRevoked()) {
                throw new \DomainException('Entitlement is already revoked.');
            }

            $before = ['status' => $locked->status];
            $cleanReason = $reason ? mb_substr(trim(strip_tags($reason)), 0, 1000) : 'Access revoked by administrator.';

            $locked->update([
                'status' => VendorThemeEntitlement::STATUS_REVOKED,
                'revoked_by' => $admin->id,
                'revoked_at' => now(),
                'revocation_reason' => $cleanReason,
            ]);

            if ($locked->request_id) {
                $req = VendorThemeRequest::find($locked->request_id);
                if ($req && $req->status === VendorThemeRequest::STATUS_ACCESS_GRANTED) {
                    $history = is_array($req->status_history) ? $req->status_history : [];
                    $history[] = [
                        'status' => VendorThemeRequest::STATUS_ACCESS_REVOKED,
                        'payment_status' => $req->payment_verification_status,
                        'at' => now()->toIso8601String(),
                        'actor' => 'admin:' . $admin->id,
                        'note' => $cleanReason,
                    ];
                    $req->update([
                        'status' => VendorThemeRequest::STATUS_ACCESS_REVOKED,
                        'status_history' => $history,
                    ]);
                }
            }

            $vendor = Vendor::find($locked->vendor_id);
            $vendor?->bumpWebsiteCache();

            $this->recordAudit(
                action: 'theme.entitlement.revoked',
                actor: $admin,
                actorRole: 'admin',
                vendorId: $locked->vendor_id,
                themeId: $locked->theme_id,
                requestId: $locked->request_id,
                entitlementId: $locked->id,
                beforeState: $before,
                afterState: [
                    'status' => VendorThemeEntitlement::STATUS_REVOKED,
                    'revocation_policy' => $this->getRevocationPolicy(),
                ],
                notes: $cleanReason
            );

            return $locked->fresh();
        });
    }

    /**
     * Save vendor's customized draft for an entitled theme.
     * STRICTLY updates draft storage only; NEVER changes the live storefront.
     */
    public function saveDraft(Vendor $vendor, string $themeId, array $rawConfig): VendorThemeDraft
    {
        $cleanId = strtolower(trim($themeId));
        $dbTheme = StorefrontTheme::where('theme_id', $cleanId)->first();
        $isHtmlSource = $dbTheme && $dbTheme->isHtmlSource();

        if (!$isHtmlSource && !$this->registry->isValidThemeId($cleanId)) {
            throw new \InvalidArgumentException('Invalid theme selected.');
        }

        if (!$this->isVendorEntitled($vendor, $cleanId)) {
            throw new \DomainException('You do not have active access to customize this theme.');
        }

        if ($isHtmlSource) {
            $manifest = ['version' => $dbTheme->version ?: '1.0.0', 'name' => $dbTheme->name];
            $def = app(\App\Services\Storefront\Engine\ThemeDefinitionRepository::class)->getDefinition($dbTheme);
            $sanitized = app(\App\Services\Storefront\Engine\ThemeComponentRegistry::class)->sanitizeConfig($rawConfig, $def, $vendor);
            $sanitized['theme_id'] = $cleanId;
        } else {
            $manifest = $this->registry->getManifest($cleanId);
            $sanitized = $this->registry->sanitizeConfig($cleanId, $rawConfig, $vendor);
        }

        return DB::transaction(function () use ($vendor, $cleanId, $manifest, $sanitized) {
            $draft = VendorThemeDraft::updateOrCreate(
                ['vendor_id' => $vendor->id, 'theme_id' => $cleanId],
                [
                    'theme_version' => $manifest['version'] ?? '1.0.0',
                    'config_data' => $sanitized,
                ]
            );

            // Sync draft pointer on vendor_storefront_configs WITHOUT modifying published_theme_id or published_config
            $configRecord = VendorStorefrontConfig::where('vendor_id', $vendor->id)->first();
            if (!$configRecord) {
                $fallbackLive = app(StorefrontPresetService::class)->normalizePresetKeyForVendor((string) ($vendor->layout_preset ?: 'velora'), $vendor);
                $fallbackConfig = app(StorefrontPresetService::class)->getDefaultConfig($fallbackLive, $vendor);
                VendorStorefrontConfig::create([
                    'vendor_id' => $vendor->id,
                    'preset_key' => $fallbackLive,
                    'published_theme_id' => $fallbackLive,
                    'published_theme_version' => '2.0.0',
                    'published_config' => $fallbackConfig,
                    'draft_theme_id' => $cleanId,
                    'draft_config' => $sanitized,
                    'schema_version' => 3,
                    'is_published' => true,
                    'last_saved_at' => now(),
                ]);
            } else {
                $configRecord->update([
                    'draft_theme_id' => $cleanId,
                    'draft_config' => $sanitized,
                    'last_saved_at' => now(),
                ]);
            }

            $this->recordAudit(
                action: 'theme.draft.saved',
                actor: auth()->user(),
                actorRole: 'vendor',
                vendorId: $vendor->id,
                themeId: $cleanId,
                afterState: ['theme_id' => $cleanId, 'theme_version' => $draft->theme_version],
                notes: 'Vendor saved unpublished draft.'
            );

            return $draft;
        });
    }

    /**
     * Reset a vendor's draft for an entitled theme back to that theme's clean defaults.
     */
    public function resetDraft(Vendor $vendor, string $themeId): VendorThemeDraft
    {
        $dbTheme = StorefrontTheme::where('theme_id', strtolower(trim($themeId)))->first();
        if ($dbTheme && $dbTheme->isHtmlSource()) {
            $def = app(\App\Services\Storefront\Engine\ThemeDefinitionRepository::class)->getDefinition($dbTheme);
            return $this->saveDraft($vendor, $themeId, [
                'tokens' => array_merge($def['tokens'] ?? [], [
                    'brand_name' => $vendor->shop_name,
                    'logo_url' => $vendor->logo_path ? '/storage/' . ltrim($vendor->logo_path, '/') : '',
                ]),
                'sections' => $def['sections'] ?? [],
            ]);
        }
        $defaults = $this->registry->getDefaultConfig($themeId, $vendor);
        return $this->saveDraft($vendor, $themeId, $defaults);
    }

    /**
     * Explicit vendor publication action.
     * Validates: theme exists & ready, vendor is entitled, configuration is valid.
     * Updates published_theme_id + published_config atomically and invalidates cache.
     */
    public function publishTheme(Vendor $vendor, string $themeId): VendorStorefrontConfig
    {
        $this->ensureSynced();
        $cleanId = strtolower(trim($themeId));

        $dbTheme = StorefrontTheme::where('theme_id', $cleanId)->first();
        $isHtmlSource = $dbTheme && $dbTheme->isHtmlSource();

        if (!$isHtmlSource && !$this->registry->isValidThemeId($cleanId)) {
            throw new \InvalidArgumentException('Selected theme is invalid.');
        }

        if ($dbTheme && ($dbTheme->is_disabled || !$dbTheme->isReady())) {
            throw new \DomainException('This theme is not currently ready for live publication.');
        }

        if (!$this->isVendorEntitled($vendor, $cleanId)) {
            throw new \DomainException('Active entitlement is required before publishing this theme.');
        }

        $draftRow = VendorThemeDraft::where('vendor_id', $vendor->id)
            ->where('theme_id', $cleanId)
            ->first();

        if ($isHtmlSource) {
            $manifest = ['version' => $dbTheme->version ?: '1.0.0', 'name' => $dbTheme->name];
            $def = app(\App\Services\Storefront\Engine\ThemeDefinitionRepository::class)->getDefinition($dbTheme);
            $rawConfig = $draftRow?->config_data ?? [
                'tokens' => array_merge($def['tokens'] ?? [], [
                    'brand_name' => $vendor->shop_name,
                    'logo_url' => $vendor->logo_path ? '/storage/' . ltrim($vendor->logo_path, '/') : '',
                ]),
                'sections' => $def['sections'] ?? [],
            ];
            $sanitized = app(\App\Services\Storefront\Engine\ThemeComponentRegistry::class)->sanitizeConfig($rawConfig, $def, $vendor);
            $sanitized['theme_id'] = $cleanId;
        } else {
            $manifest = $this->registry->getManifest($cleanId);
            $rawConfig = $draftRow?->config_data ?? $this->registry->getDefaultConfig($cleanId, $vendor);
            $sanitized = $this->registry->sanitizeConfig($cleanId, $rawConfig, $vendor);
        }

        return DB::transaction(function () use ($vendor, $cleanId, $manifest, $sanitized) {
            $configRecord = VendorStorefrontConfig::lockForUpdate()
                ->where('vendor_id', $vendor->id)
                ->first();

            $beforeTheme = $configRecord?->published_theme_id ?: ($configRecord?->preset_key ?: $vendor->layout_preset);

            if (!$configRecord) {
                $configRecord = VendorStorefrontConfig::create([
                    'vendor_id' => $vendor->id,
                    'preset_key' => $cleanId,
                    'draft_theme_id' => $cleanId,
                    'published_theme_id' => $cleanId,
                    'published_theme_version' => $manifest['version'] ?? '1.0.0',
                    'schema_version' => 3,
                    'draft_config' => $sanitized,
                    'published_config' => $sanitized,
                    'is_published' => true,
                    'last_saved_at' => now(),
                    'last_published_at' => now(),
                ]);
            } else {
                $configRecord->update([
                    'preset_key' => $cleanId,
                    'draft_theme_id' => $cleanId,
                    'published_theme_id' => $cleanId,
                    'published_theme_version' => $manifest['version'] ?? '1.0.0',
                    'schema_version' => 3,
                    'draft_config' => $sanitized,
                    'published_config' => $sanitized,
                    'is_published' => true,
                    'last_saved_at' => now(),
                    'last_published_at' => now(),
                ]);
            }

            VendorStorefrontRevision::create([
                'vendor_id' => $vendor->id,
                'preset_key' => $cleanId,
                'config_data' => $sanitized,
                'summary' => 'Published theme: ' . ($manifest['name'] ?? $cleanId) . ' (v' . ($manifest['version'] ?? '1.0.0') . ')',
                'created_by' => auth()->id(),
            ]);

            $vendor->update(['layout_preset' => $cleanId]);
            $vendor->bumpWebsiteCache();

            $this->recordAudit(
                action: 'theme.published',
                actor: auth()->user(),
                actorRole: 'vendor',
                vendorId: $vendor->id,
                themeId: $cleanId,
                beforeState: ['published_theme_id' => $beforeTheme],
                afterState: [
                    'published_theme_id' => $cleanId,
                    'version' => $manifest['version'] ?? '1.0.0',
                ],
                notes: 'Vendor explicitly published entitled theme to live storefront.'
            );

            return $configRecord->fresh();
        });
    }

    /**
     * Get the vendor's draft config for a given theme (falling back to theme defaults without mutating anything).
     */
    public function getDraftConfigForTheme(Vendor $vendor, string $themeId): array
    {
        $draft = VendorThemeDraft::where('vendor_id', $vendor->id)
            ->where('theme_id', $themeId)
            ->first();

        return $this->registry->resolveEffectiveConfig($themeId, $draft?->config_data, $vendor);
    }

    /**
     * Get the vendor's published config for a given theme (never leaks drafts).
     */
    public function getPublishedConfigForTheme(Vendor $vendor, string $themeId): array
    {
        $configRecord = $vendor->relationLoaded('storefrontConfig')
            ? $vendor->storefrontConfig
            : $vendor->storefrontConfig()->first();

        $published = $configRecord?->published_config;
        if (is_array($published) && (($published['theme_id'] ?? $published['preset'] ?? null) === $themeId)) {
            return $this->registry->resolveEffectiveConfig($themeId, $published, $vendor);
        }

        return $this->registry->getDefaultConfig($themeId, $vendor);
    }

    /**
     * Admin updates a theme's catalogue metadata, price, visibility, availability, or QA status.
     */
    public function updateThemeCatalogue(StorefrontTheme $theme, array $data, User $admin): StorefrontTheme
    {
        $before = [
            'name' => $theme->name,
            'category' => $theme->category,
            'price_paise' => $theme->price_paise,
            'currency' => $theme->currency,
            'is_free' => $theme->is_free,
            'implementation_status' => $theme->implementation_status,
            'qa_verified' => $theme->qa_verified,
            'is_visible_in_catalogue' => $theme->is_visible_in_catalogue,
            'is_available_for_request' => $theme->is_available_for_request,
            'is_featured' => $theme->is_featured,
            'is_preview_enabled' => $theme->is_preview_enabled,
        ];

        $updates = [];
        if (isset($data['name']) && trim((string) $data['name']) !== '') {
            $updates['name'] = mb_substr(trim(strip_tags((string) $data['name'])), 0, 120);
        }
        if (isset($data['category']) && array_key_exists($data['category'], ThemeMarketplaceRegistry::CATEGORY_LABELS)) {
            $updates['category'] = $data['category'];
        }
        if (array_key_exists('description', $data)) {
            $updates['description'] = mb_substr(trim(strip_tags((string) $data['description'])), 0, 1000);
        }
        if (array_key_exists('price_rupees', $data)) {
            $raw = trim((string) $data['price_rupees']);
            $updates['price_paise'] = ($raw === '' || !is_numeric($raw)) ? null : max(0, (int) round(((float) $raw) * 100));
        }
        if (isset($data['currency']) && in_array(strtoupper((string) $data['currency']), ['INR', 'USD'], true)) {
            $updates['currency'] = strtoupper((string) $data['currency']);
        }
        if (array_key_exists('is_free', $data)) {
            $updates['is_free'] = (bool) $data['is_free'];
        }
        if (isset($data['implementation_status']) && in_array($data['implementation_status'], ['ready', 'qa_pending', 'draft', 'deprecated'], true)) {
            $updates['implementation_status'] = $data['implementation_status'];
        }
        if (array_key_exists('qa_verified', $data)) {
            $updates['qa_verified'] = (bool) $data['qa_verified'];
        }
        if (array_key_exists('is_visible_in_catalogue', $data)) {
            $updates['is_visible_in_catalogue'] = (bool) $data['is_visible_in_catalogue'];
        }
        if (array_key_exists('is_available_for_request', $data)) {
            $updates['is_available_for_request'] = (bool) $data['is_available_for_request'];
        }
        if (array_key_exists('is_featured', $data)) {
            $updates['is_featured'] = (bool) $data['is_featured'];
        }
        if (array_key_exists('is_preview_enabled', $data)) {
            $updates['is_preview_enabled'] = (bool) $data['is_preview_enabled'];
        }
        if (array_key_exists('compatible_categories', $data)) {
            $rawCats = is_array($data['compatible_categories'])
                ? $data['compatible_categories']
                : array_filter(array_map('trim', explode(',', (string) $data['compatible_categories'])));
            $updates['compatible_categories'] = array_values(array_map(fn ($c) => strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $c)), $rawCats));
        }

        // Prevent marking an unfinished theme as available for purchase/request
        $effectiveStatus = $updates['implementation_status'] ?? $theme->implementation_status;
        if ($effectiveStatus !== 'ready') {
            $updates['is_available_for_request'] = false;
        }

        $theme->update($updates);
        $theme->refresh();

        $after = [
            'name' => $theme->name,
            'category' => $theme->category,
            'price_paise' => $theme->price_paise,
            'currency' => $theme->currency,
            'is_free' => $theme->is_free,
            'implementation_status' => $theme->implementation_status,
            'qa_verified' => $theme->qa_verified,
            'is_visible_in_catalogue' => $theme->is_visible_in_catalogue,
            'is_available_for_request' => $theme->is_available_for_request,
            'is_featured' => $theme->is_featured,
            'is_preview_enabled' => $theme->is_preview_enabled,
        ];

        $this->recordAudit(
            action: 'theme.catalogue.updated',
            actor: $admin,
            actorRole: 'admin',
            themeId: $theme->theme_id,
            beforeState: $before,
            afterState: $after,
            notes: 'Administrator updated theme catalogue/pricing settings.'
        );

        return $theme;
    }

    /**
     * Admin updates global Theme Marketplace settings (WhatsApp number & revocation policy).
     */
    public function updateMarketplaceSettings(array $data, User $admin): void
    {
        $before = [
            'whatsapp_number' => $this->getAdminWhatsAppNumber(),
            'revocation_policy' => $this->getRevocationPolicy(),
        ];

        if (array_key_exists('whatsapp_number', $data)) {
            $cleanWa = preg_replace('/[^0-9+\-\s]/', '', trim((string) $data['whatsapp_number']));
            Setting::set(self::SETTING_WHATSAPP_NUMBER, $cleanWa ?: null, 'theme_marketplace', 'string');
        }

        if (isset($data['revocation_policy']) && in_array($data['revocation_policy'], ['fallback_to_velora', 'keep_live_flagged'], true)) {
            Setting::set(self::SETTING_REVOCATION_POLICY, $data['revocation_policy'], 'theme_marketplace', 'string');
        }

        $this->recordAudit(
            action: 'theme.settings.updated',
            actor: $admin,
            actorRole: 'admin',
            beforeState: $before,
            afterState: [
                'whatsapp_number' => $this->getAdminWhatsAppNumber(),
                'revocation_policy' => $this->getRevocationPolicy(),
            ],
            notes: 'Administrator updated Theme Marketplace global settings.'
        );
    }

    protected function assertLegalTransition(string $from, string $to): void
    {
        $allowed = self::ALLOWED_TRANSITIONS[$from] ?? [];
        if (!in_array($to, $allowed, true)) {
            throw new \DomainException("Illegal theme request transition from '{$from}' to '{$to}'.");
        }
    }

    protected function recordAudit(
        string $action,
        ?User $actor = null,
        ?string $actorRole = null,
        ?int $vendorId = null,
        ?string $themeId = null,
        ?int $requestId = null,
        ?int $entitlementId = null,
        ?array $beforeState = null,
        ?array $afterState = null,
        ?string $notes = null
    ): void {
        try {
            $ip = request()?->ip();
            ThemeAuditLog::create([
                'actor_user_id' => $actor?->id,
                'actor_role' => $actorRole ?: ($actor?->hasRole('admin') ? 'admin' : 'vendor'),
                'action' => $action,
                'vendor_id' => $vendorId,
                'theme_id' => $themeId,
                'request_id' => $requestId,
                'entitlement_id' => $entitlementId,
                'before_state' => $beforeState,
                'after_state' => $afterState,
                'notes' => $notes,
                'ip_address' => $ip,
            ]);

            // Mirror into K71 global AuditLog for unified governance
            AuditLog::create([
                'user_id' => $actor?->id,
                'vendor_id' => $vendorId,
                'action' => $action,
                'reason' => $notes,
                'old_values' => $beforeState,
                'new_values' => $afterState,
                'ip_address' => $ip,
                'user_agent' => request()?->userAgent() ? mb_substr((string) request()->userAgent(), 0, 250) : null,
            ]);
        } catch (\Throwable $e) {
            // Never interrupt core transaction on non-critical audit mirror
        }
    }
}
