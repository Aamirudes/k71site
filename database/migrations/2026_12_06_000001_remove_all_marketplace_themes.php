<?php

use App\Services\Storefront\StorefrontPresetService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_10_PRESETS = [
        'velora',
        'noire',
        'aurel',
        'chroma',
        'orbit',
        'zenith',
        'solaris',
        'nexus',
        'elysium',
        'vogue',
        'kinetic',
    ];

    public function up(): void
    {
        // 1. Clear all marketplace theme catalogue rows, entitlements, drafts, requests & logs
        foreach (['vendor_theme_drafts', 'vendor_theme_entitlements', 'vendor_theme_requests', 'theme_audit_logs', 'storefront_themes'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }

        // Clear obsolete removed-theme blocklist settings
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'like', 'theme_marketplace%')->delete();
        }

        $presetService = app(StorefrontPresetService::class);

        // 2. Restore vendor_storefront_configs strictly back to default 10 presets (clear marketplace theme overrides)
        if (Schema::hasTable('vendor_storefront_configs')) {
            $hasDraftThemeId = Schema::hasColumn('vendor_storefront_configs', 'draft_theme_id');
            $hasPublishedThemeId = Schema::hasColumn('vendor_storefront_configs', 'published_theme_id');

            $configs = DB::table('vendor_storefront_configs')->get();
            foreach ($configs as $cfg) {
                $presetKey = strtolower(trim((string) ($cfg->preset_key ?? 'velora')));
                $resolvedPreset = in_array($presetKey, self::DEFAULT_10_PRESETS, true)
                    ? $presetKey
                    : $presetService->normalizePresetKey($presetKey);
                if (!in_array($resolvedPreset, self::DEFAULT_10_PRESETS, true)) {
                    $resolvedPreset = 'velora';
                }

                $updateData = [
                    'preset_key' => $resolvedPreset,
                ];
                if ($hasDraftThemeId) {
                    $updateData['draft_theme_id'] = null;
                }
                if ($hasPublishedThemeId) {
                    $updateData['published_theme_id'] = null;
                }

                foreach (['draft_config', 'published_config'] as $jsonCol) {
                    if (!empty($cfg->{$jsonCol})) {
                        $decoded = json_decode((string) $cfg->{$jsonCol}, true);
                        if (is_array($decoded)) {
                            unset($decoded['theme_id']);
                            $p = strtolower(trim((string) ($decoded['preset'] ?? $resolvedPreset)));
                            $decoded['preset'] = in_array($p, self::DEFAULT_10_PRESETS, true) ? $p : $resolvedPreset;
                            $updateData[$jsonCol] = json_encode($decoded);
                        }
                    }
                }

                DB::table('vendor_storefront_configs')->where('id', $cfg->id)->update($updateData);
            }
        }

        // 3. Ensure vendors.layout_preset is strictly one of the default 10 presets
        if (Schema::hasTable('vendors') && Schema::hasColumn('vendors', 'layout_preset')) {
            $vendors = DB::table('vendors')->select('id', 'layout_preset')->get();
            foreach ($vendors as $v) {
                $raw = strtolower(trim((string) ($v->layout_preset ?? '')));
                $norm = $raw !== '' ? $presetService->normalizePresetKey($raw) : 'velora';
                if (!in_array($norm, self::DEFAULT_10_PRESETS, true)) {
                    $norm = 'velora';
                }
                if ($v->layout_preset !== $norm) {
                    DB::table('vendors')->where('id', $v->id)->update(['layout_preset' => $norm]);
                }
            }
        }
    }

    public function down(): void
    {
        // Marketplace themes removed until future Theme Marketplace release
    }
};
