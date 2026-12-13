<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use App\Models\SizeChart;
use App\Models\Coupon;
use App\Models\Order;
use App\Scopes\VendorScope;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('helpers.php'))) {
            require_once app_path('helpers.php');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        date_default_timezone_set('Asia/Kolkata');

        // Serve Vite CSS/JS cleanly as root-relative URLs so ES modules load same-origin on all subdomains
        \Illuminate\Support\Facades\Vite::createAssetPathsUsing(
            fn (string $path, ?bool $secure = null) => '/' . ltrim($path, '/')
        );

        // Centralized brand detection shared with all views & layouts
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $sub = strtolower(explode('.', request()->getHost())[0] ?? '');
            $brand = match (true) {
                $sub === 'food' => 'food',
                $sub === 'services' => 'services',
                $sub === 'used' => 'used',
                in_array($sub, ['enquiry','b2b'], true) => 'b2b',
                in_array($sub, ['feasto', 'feato'], true) => 'feasto',
                $sub === 'shorts' => 'shorts',
                default => (function_exists('k71_current_brand') ? k71_current_brand() : 'main'),
            };
            $view->with('k71Brand', $brand);
            $view->with('currentBrand', $brand);
            $view->with('detectedBrand', $brand);
        });

        if (!$this->app->runningInConsole() && $this->app->bound('request')) {
            $host = request()->getHost();
            $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '']) 
                || str_contains($host, 'localhost') 
                || str_contains($host, '127.0.0.1')
                || str_starts_with($host, '192.168.')
                || str_starts_with($host, '10.')
                || str_starts_with($host, '172.');
            if (app()->environment('production') && !$isLocalHost && !str_starts_with(config('app.url'), 'http://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }
        Product::addGlobalScope(new VendorScope);
        SizeChart::addGlobalScope(new VendorScope);
        Coupon::addGlobalScope(new VendorScope);
        Order::addGlobalScope(new VendorScope);

        \Illuminate\Support\Facades\Gate::policy(\App\Models\PortfolioProject::class, \App\Policies\PortfolioProjectPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\ServiceProject::class, \App\Policies\ServiceProjectPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\ProjectProposal::class, \App\Policies\ProjectProposalPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\ProjectContract::class, \App\Policies\ProjectContractPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\ServiceOrder::class, \App\Policies\ServiceOrderPolicy::class);

        // Self-healing schema verification for products video columns
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('products') && !\Illuminate\Support\Facades\Schema::hasColumn('products', 'video_url')) {
                \Illuminate\Support\Facades\Schema::table('products', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('video_url', 500)->nullable();
                    $table->string('video_path', 500)->nullable();
                });
            }
        } catch (\Throwable $e) {
            // Silently ignore during migration or CLI bootstrap
        }

        // Self-healing chat engine schema & legacy chat sync
        try {
            \App\Http\Controllers\MessageController::ensureChatSchema();
        } catch (\Throwable $e) {}

        // Security: Rate Limiters
        \Illuminate\Support\Facades\RateLimiter::for('api', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('auth', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(6)->by($request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('checkout', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        // Session Login/Logout Audit Tracking (toggleable in Admin Panel)
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function (\Illuminate\Auth\Events\Login $event) {
            if ($event->user instanceof \App\Models\User) {
                app(\App\Services\Admin\UserSessionLogService::class)->recordLogin(
                    $event->user,
                    app()->bound('request') ? request() : null,
                    (bool) $event->remember
                );
            }
        });

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function (\Illuminate\Auth\Events\Logout $event) {
            app(\App\Services\Admin\UserSessionLogService::class)->recordLogout(
                $event->user instanceof \App\Models\User ? $event->user : null,
                app()->bound('request') ? request() : null
            );
        });
    }
}
