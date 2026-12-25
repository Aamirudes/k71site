<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('theme_categories')) {
            Schema::create('theme_categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 60)->unique();
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->string('icon', 32)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('theme_subcategories')) {
            Schema::create('theme_subcategories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('theme_categories')->cascadeOnDelete();
                $table->string('slug', 80);
                $table->string('name', 120);
                $table->string('group_label', 80)->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['category_id', 'slug'], 'ts_cat_slug_unique');
                $table->index(['category_id', 'sort_order'], 'ts_cat_sort_idx');
            });
        }

        if (!Schema::hasTable('theme_source_imports')) {
            Schema::create('theme_source_imports', function (Blueprint $table) {
                $table->id();
                $table->string('source_filename', 180)->unique();
                $table->string('theme_id', 80)->nullable()->index();
                $table->string('sha256', 64)->index();
                $table->unsignedBigInteger('byte_size')->default(0);
                $table->string('page_title', 200)->nullable();
                $table->string('status', 30)->default('converted'); // converted, duplicate, needs_review, blocked
                $table->string('duplicate_of_filename', 255)->nullable();
                $table->string('assigned_main_category', 60)->nullable();
                $table->string('assigned_subcategory', 80)->nullable();
                $table->boolean('has_threejs')->default(false);
                $table->boolean('has_gsap')->default(false);
                $table->boolean('has_canvas')->default(false);
                $table->boolean('has_video')->default(false);
                $table->unsignedInteger('svg_count')->default(0);
                $table->unsignedInteger('base64_asset_count')->default(0);
                $table->boolean('has_dark_light_toggle')->default(false);
                $table->json('external_domains')->nullable();
                $table->json('relative_asset_refs')->nullable();
                $table->json('fonts_detected')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vendor_portfolio_items')) {
            Schema::create('vendor_portfolio_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('title', 160);
                $table->string('slug', 160);
                $table->string('category', 80)->nullable();
                $table->string('client_name', 120)->nullable();
                $table->string('year', 16)->nullable();
                $table->string('summary', 320)->nullable();
                $table->longText('body')->nullable();
                $table->string('cover_image', 500)->nullable();
                $table->json('gallery_images')->nullable();
                $table->string('video_url', 500)->nullable();
                $table->string('external_url', 500)->nullable();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_published')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['vendor_id', 'slug'], 'vpi_vendor_slug_unique');
                $table->index(['vendor_id', 'is_published', 'sort_order'], 'vpi_vendor_pub_sort_idx');
            });
        }

        if (!Schema::hasTable('vendor_business_items')) {
            Schema::create('vendor_business_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('type', 30)->default('service'); // service, team, testimonial, faq
                $table->string('title', 160);
                $table->string('subtitle', 160)->nullable();
                $table->text('description')->nullable();
                $table->string('image_url', 500)->nullable();
                $table->json('meta')->nullable();
                $table->boolean('is_published')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['vendor_id', 'type', 'is_published'], 'vbi_vendor_type_pub_idx');
            });
        }

        if (Schema::hasTable('storefront_themes')) {
            Schema::table('storefront_themes', function (Blueprint $table) {
                $cols = [
                    'main_category_slug' => fn () => $table->string('main_category_slug', 60)->nullable()->index()->after('category'),
                    'subcategory_slug' => fn () => $table->string('subcategory_slug', 80)->nullable()->index()->after('main_category_slug'),
                    'niche_tag' => fn () => $table->string('niche_tag', 80)->nullable()->after('subcategory_slug'),
                    'source_type' => fn () => $table->string('source_type', 30)->default('native')->index()->after('is_legacy'),
                    'source_filename' => fn () => $table->string('source_filename', 255)->nullable()->after('source_type'),
                    'source_sha256' => fn () => $table->string('source_sha256', 64)->nullable()->after('source_filename'),
                    'appearance' => fn () => $table->string('appearance', 20)->default('both')->after('source_sha256'),
                    'visual_style' => fn () => $table->string('visual_style', 60)->nullable()->after('appearance'),
                    'industry' => fn () => $table->string('industry', 80)->nullable()->after('visual_style'),
                    'capabilities' => fn () => $table->json('capabilities')->nullable()->after('design_attributes'),
                    'editor_schema' => fn () => $table->json('editor_schema')->nullable()->after('manifest_overrides'),
                    'dependencies_report' => fn () => $table->json('dependencies_report')->nullable()->after('editor_schema'),
                    'is_experimental' => fn () => $table->boolean('is_experimental')->default(false)->after('is_featured'),
                    'is_disabled' => fn () => $table->boolean('is_disabled')->default(false)->after('is_experimental'),
                ];
                foreach ($cols as $name => $add) {
                    if (!Schema::hasColumn('storefront_themes', $name)) {
                        $add();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('storefront_themes')) {
            Schema::table('storefront_themes', function (Blueprint $table) {
                foreach ([
                    'is_disabled', 'is_experimental', 'dependencies_report', 'editor_schema',
                    'capabilities', 'industry', 'visual_style', 'appearance', 'source_sha256',
                    'source_filename', 'source_type', 'niche_tag', 'subcategory_slug', 'main_category_slug',
                ] as $col) {
                    if (Schema::hasColumn('storefront_themes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('vendor_business_items');
        Schema::dropIfExists('vendor_portfolio_items');
        Schema::dropIfExists('theme_source_imports');
        Schema::dropIfExists('theme_subcategories');
        Schema::dropIfExists('theme_categories');
    }
};
