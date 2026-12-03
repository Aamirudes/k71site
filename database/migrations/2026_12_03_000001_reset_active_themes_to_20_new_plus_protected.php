<?php

use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('storefront_themes')) {
            return;
        }

        // 1. Preserve recoverable DB snapshot on disk before modifying theme records
        try {
            $backupDir = storage_path('app/backups');
            if (!is_dir($backupDir)) {
                @mkdir($backupDir, 0775, true);
            }
            $backupFile = $backupDir . '/migration_reset_snapshot.json';
            if (!is_file($backupFile)) {
                $payload = [
                    'captured_at' => date('c'),
                    'storefront_themes' => DB::table('storefront_themes')->get()->toArray(),
                    'vendor_storefront_configs' => Schema::hasTable('vendor_storefront_configs') ? DB::table('vendor_storefront_configs')->get()->toArray() : [],
                    'vendor_theme_entitlements' => Schema::hasTable('vendor_theme_entitlements') ? DB::table('vendor_theme_entitlements')->get()->toArray() : [],
                ];
                @file_put_contents($backupFile, json_encode($payload, JSON_PRETTY_PRINT));
            }
        } catch (\Throwable $e) {
            // Non-blocking backup best-effort in ephemeral test dbs
        }

        $activeIds = array_keys(app(ThemeMarketplaceRegistry::class)->getNewThemes());
        $protectedIds = ThemeMarketplaceRegistry::PROTECTED_THEMES;
        $keepIds = array_values(array_unique(array_merge($activeIds, $protectedIds)));

        // 2. Safely migrate vendor assignments & configs referencing retired themes (NEVER touching earth-and-grain)
        if (Schema::hasTable('vendors')) {
            $hasLayoutPreset = Schema::hasColumn('vendors', 'layout_preset');
            $hasPubTheme = Schema::hasColumn('vendors', 'published_theme_id');
            $cols = ['id'];
            if ($hasLayoutPreset) {
                $cols[] = 'layout_preset';
            }
            if ($hasPubTheme) {
                $cols[] = 'published_theme_id';
            }
            if (count($cols) > 1) {
                $vendors = DB::table('vendors')->select($cols)->get();
                foreach ($vendors as $v) {
                    $updates = [];
                    if ($hasLayoutPreset) {
                        $lp = strtolower(trim((string) ($v->layout_preset ?? '')));
                        if ($lp !== '' && !in_array($lp, $keepIds, true)) {
                            $updates['layout_preset'] = ThemeMarketplaceRegistry::mapRetiredThemeId($lp);
                        }
                    }
                    if ($hasPubTheme) {
                        $pt = strtolower(trim((string) ($v->published_theme_id ?? '')));
                        if ($pt !== '' && !in_array($pt, $keepIds, true)) {
                            $updates['published_theme_id'] = ThemeMarketplaceRegistry::mapRetiredThemeId($pt);
                        }
                    }
                    if (!empty($updates)) {
                        DB::table('vendors')->where('id', $v->id)->update($updates);
                    }
                }
            }
        }

        if (Schema::hasTable('vendor_storefront_configs')) {
            $hasPk = Schema::hasColumn('vendor_storefront_configs', 'preset_key');
            $hasPubTid = Schema::hasColumn('vendor_storefront_configs', 'published_theme_id');
            $hasDraftTid = Schema::hasColumn('vendor_storefront_configs', 'draft_theme_id');
            $configs = DB::table('vendor_storefront_configs')->get();
            foreach ($configs as $cfg) {
                $updates = [];
                if ($hasPk) {
                    $pk = strtolower(trim((string) ($cfg->preset_key ?? '')));
                    if ($pk !== '' && !in_array($pk, $keepIds, true)) {
                        $updates['preset_key'] = ThemeMarketplaceRegistry::mapRetiredThemeId($pk);
                    }
                }
                if ($hasPubTid) {
                    $pubTid = strtolower(trim((string) ($cfg->published_theme_id ?? '')));
                    if ($pubTid !== '' && !in_array($pubTid, $keepIds, true)) {
                        $updates['published_theme_id'] = ThemeMarketplaceRegistry::mapRetiredThemeId($pubTid);
                    }
                }
                if ($hasDraftTid) {
                    $draftTid = strtolower(trim((string) ($cfg->draft_theme_id ?? '')));
                    if ($draftTid !== '' && !in_array($draftTid, $keepIds, true)) {
                        $updates['draft_theme_id'] = ThemeMarketplaceRegistry::mapRetiredThemeId($draftTid);
                    }
                }
                if (!empty($updates)) {
                    DB::table('vendor_storefront_configs')->where('id', $cfg->id)->update($updates);
                }
            }
        }

        // 3. Migrate vendor entitlements idempotently onto mapped new themes without losing access (or touching earth-and-grain)
        if (Schema::hasTable('vendor_theme_entitlements')) {
            $retiredEnts = DB::table('vendor_theme_entitlements')
                ->whereNotIn('theme_id', $keepIds)
                ->get();
            foreach ($retiredEnts as $ent) {
                $mappedId = ThemeMarketplaceRegistry::mapRetiredThemeId((string) $ent->theme_id);
                $exists = DB::table('vendor_theme_entitlements')
                    ->where('vendor_id', $ent->vendor_id)
                    ->where('theme_id', $mappedId)
                    ->exists();
                if (!$exists) {
                    DB::table('vendor_theme_entitlements')->insert([
                        'vendor_id' => $ent->vendor_id,
                        'theme_id' => $mappedId,
                        'status' => $ent->status,
                        'request_id' => $ent->request_id,
                        'granted_by' => $ent->granted_by,
                        'granted_at' => $ent->granted_at,
                        'revoked_by' => $ent->revoked_by,
                        'revoked_at' => $ent->revoked_at,
                        'revocation_reason' => $ent->revocation_reason,
                        'notes' => trim(($ent->notes ?? '') . ' [Migrated from retired ' . $ent->theme_id . ']'),
                        'created_at' => $ent->created_at ?? now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('vendor_theme_entitlements')->where('id', $ent->id)->delete();
            }
        }

        // 4. Retire old non-protected catalogue entries cleanly and sync the 20 new themes + Earth & Grain
        DB::table('storefront_themes')->whereNotIn('theme_id', $keepIds)->delete();

        app(ThemeMarketplaceService::class)->syncThemesToDatabase();
    }

    public function down(): void
    {
        // Recoverable via storage/app/backups/migration_reset_snapshot.json and pre-reset git commit
    }
};
