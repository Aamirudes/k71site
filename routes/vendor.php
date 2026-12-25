<?php

use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\ProfileController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\CouponController;
use App\Http\Controllers\Vendor\SettingsController;

Route::middleware(['auth', 'vendor.own'])->prefix('vendor')->name('vendor.')->group(function () {
    // Routes that any vendor can access (even if pending or expired)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/subscription', [\App\Http\Controllers\Vendor\SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/request-renewal', [\App\Http\Controllers\Vendor\SubscriptionController::class, 'requestRenewal'])->name('subscription.request_renewal');
    Route::get('/profile', fn () => redirect()->route('vendor.design.index'))->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/preview-ajax', [ProfileController::class, 'previewAjax'])->name('profile.preview_ajax');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Storefront Theme Marketplace (61 Themes: 11 Classic + 50 New, Previews, WhatsApp Requests, Drafts & Explicit Publication)
    Route::prefix('themes')->name('themes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'index'])->name('index');
        Route::get('/cms/portfolio', [\App\Http\Controllers\Vendor\ThemeCmsController::class, 'portfolioIndex'])->name('cms.portfolio');
        Route::post('/cms/portfolio', [\App\Http\Controllers\Vendor\ThemeCmsController::class, 'portfolioStore'])->name('cms.portfolio.store');
        Route::delete('/cms/portfolio/{item}', [\App\Http\Controllers\Vendor\ThemeCmsController::class, 'portfolioDestroy'])->name('cms.portfolio.destroy');
        Route::get('/cms/business', [\App\Http\Controllers\Vendor\ThemeCmsController::class, 'businessIndex'])->name('cms.business');
        Route::post('/cms/business', [\App\Http\Controllers\Vendor\ThemeCmsController::class, 'businessStore'])->name('cms.business.store');
        Route::delete('/cms/business/{item}', [\App\Http\Controllers\Vendor\ThemeCmsController::class, 'businessDestroy'])->name('cms.business.destroy');
        Route::get('/{themeId}/preview', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'preview'])->name('preview');
        Route::get('/{themeId}/preview-frame', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'previewFrame'])->name('preview_frame');
        Route::post('/{themeId}/request', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'requestAccess'])->name('request');
        Route::post('/requests/{themeRequest}/cancel', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'cancelRequest'])->name('request.cancel');
        Route::get('/{themeId}/customize', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'customize'])->name('customize');
        Route::post('/{themeId}/autosave', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'autosaveDraft'])->name('draft.autosave');
        Route::post('/{themeId}/upload-media', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'uploadMedia'])->name('upload_media');
        Route::get('/{themeId}/revisions', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'revisions'])->name('revisions');
        Route::post('/{themeId}/revisions/{revision}/restore', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'restoreRevision'])->name('revisions.restore');
        Route::post('/{themeId}/draft', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'saveDraft'])->name('draft.save');
        Route::post('/{themeId}/reset', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'resetDraft'])->name('draft.reset');
        Route::post('/{themeId}/publish', [\App\Http\Controllers\Vendor\ThemeMarketplaceController::class, 'publish'])->name('publish');
    });

    // Store Design 2.0 Visual Storefront Builder & Presets
    Route::middleware(['sector.sub:primary'])->group(function () {
        Route::get('/design', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'index'])->name('design.index');
        Route::get('/design/editor', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'editor'])->name('design.editor');
        Route::get('/design/preview', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'preview'])->name('design.preview');
        Route::post('/design/activate', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'activatePreset'])->name('design.activate');
        Route::post('/design/quick-settings', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'saveQuickSettings'])->name('design.quick_settings');
        Route::post('/design/save', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'saveDraft'])->name('design.save');
        Route::post('/design/publish', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'publish'])->name('design.publish');
        Route::post('/design/preset', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'applyPreset'])->name('design.preset');
        Route::post('/design/reset', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'resetPreset'])->name('design.reset');
        Route::get('/design/revisions', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'revisions'])->name('design.revisions');
        Route::post('/design/restore', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'restoreRevision'])->name('design.restore');
        Route::post('/design/upload', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'uploadMedia'])->name('design.upload');
        Route::post('/design/scroll-frames/batch', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'uploadScrollFramesBatch'])->name('design.scroll_frames.batch');
        Route::post('/design/scroll-frames/video', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'uploadScrollVideo'])->name('design.scroll_frames.video');
        Route::delete('/design/scroll-frames', [\App\Http\Controllers\Vendor\StorefrontDesignController::class, 'clearScrollFrames'])->name('design.scroll_frames.clear');
    });

    // Provider Personal Website Hub (Identity, Privacy, Domain, Sections, Publish)
    Route::middleware(['sector.sub:services'])->group(function () {
        Route::get('/website', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'index'])->name('website.index');
        Route::post('/website/identity', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'updateIdentity'])->name('website.identity');
        Route::post('/website/sections', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'updateSections'])->name('website.sections');
        Route::post('/website/privacy', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'updateContactPrivacy'])->name('website.privacy');
        Route::post('/website/subdomain', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'updateSubdomain'])->name('website.subdomain');
        Route::post('/website/publish', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'togglePublish'])->name('website.publish');
        Route::post('/website/preset', [\App\Http\Controllers\Vendor\WebsiteHubController::class, 'switchPreset'])->name('website.preset');
    });

    // Routes that require an approved store
    Route::middleware(['vendor.approved'])->group(function () {
        Route::middleware(['sector.sub:product_item'])->group(function () {
            Route::get('/products/category-fields', [ProductController::class, 'getCategoryFields'])->name('products.category_fields');
            Route::get('/products/export', [ProductController::class, 'exportCsv'])->name('products.export');
            Route::post('/products/bulk-action', [ProductController::class, 'bulkAction'])->name('products.bulk_action');
            Route::resource('products', ProductController::class)->except(['show']);
            Route::patch('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle_status');
            Route::patch('/products/{product}/toggle-availability', [ProductController::class, 'toggleAvailability'])->name('products.toggle_availability');
            Route::post('/products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
        });

        // K71 Food Kitchen & Menu Builder
        Route::middleware(['sector.sub:food'])->group(function () {
            Route::get('/food/menu', [\App\Http\Controllers\Vendor\FoodMenuController::class, 'index'])->name('food.menu');
            Route::post('/food/categories', [\App\Http\Controllers\Vendor\FoodMenuController::class, 'storeCategory'])->name('food.categories.store');
            Route::put('/food/categories/{category}', [\App\Http\Controllers\Vendor\FoodMenuController::class, 'updateCategory'])->name('food.categories.update');
            Route::delete('/food/categories/{category}', [\App\Http\Controllers\Vendor\FoodMenuController::class, 'destroyCategory'])->name('food.categories.destroy');
            Route::post('/food/categories/reorder', [\App\Http\Controllers\Vendor\FoodMenuController::class, 'reorderCategories'])->name('food.categories.reorder');
            Route::post('/food/toggle-orders', [\App\Http\Controllers\Vendor\FoodMenuController::class, 'toggleAcceptingOrders'])->name('food.toggle_orders');
        });

        Route::middleware(['sector.sub:primary'])->group(function () {
            Route::resource('coupons', CouponController::class)->except(['show']);
        });
        
        Route::get('/orders/check-new', [\App\Http\Controllers\Vendor\OrderController::class, 'checkNewOrders'])->name('orders.check_new');
        Route::get('/orders/export', [\App\Http\Controllers\Vendor\OrderController::class, 'exportCsv'])->name('orders.export');
        Route::get('/orders', [\App\Http\Controllers\Vendor\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [\App\Http\Controllers\Vendor\OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/shipping-label', [\App\Http\Controllers\Vendor\OrderController::class, 'shippingLabel'])->name('orders.shipping_label');
        Route::post('/orders/{order}/ship-automated', [\App\Http\Controllers\Vendor\OrderController::class, 'shipAutomated'])->name('orders.ship_automated');
        Route::post('/shipping-wallet/topup', [\App\Http\Controllers\Vendor\OrderController::class, 'submitShippingWalletTopup'])->name('shipping_wallet.topup');
        Route::post('/orders/{order}/accept', [\App\Http\Controllers\Vendor\OrderController::class, 'acceptOrder'])->name('orders.accept');
        Route::post('/orders/{order}/reject', [\App\Http\Controllers\Vendor\OrderController::class, 'rejectOrder'])->name('orders.reject');
        Route::post('/orders/{order}/approve-payment', [\App\Http\Controllers\Vendor\OrderController::class, 'approvePaymentProof'])->name('orders.approve_payment');
        Route::post('/orders/{order}/reject-payment', [\App\Http\Controllers\Vendor\OrderController::class, 'rejectPaymentProof'])->name('orders.reject_payment');
        Route::get('/orders/{order}/nearby-partners', [\App\Http\Controllers\Vendor\OrderController::class, 'getNearbyDeliveryPartners'])->name('orders.nearby_partners');
        Route::post('/orders/{order}/assign-partner', [\App\Http\Controllers\Vendor\OrderController::class, 'assignDeliveryPartner'])->name('orders.assign_partner');
        Route::get('/delivery-partners', [\App\Http\Controllers\Vendor\OrderController::class, 'deliveryPartnersIndex'])->name('delivery_partners.index');
        Route::post('/orders/{order}/simulate-shipping', [\App\Http\Controllers\Vendor\OrderController::class, 'simulateShipping'])->name('orders.simulate_shipping');
        Route::post('/orders/{order}/simulate-settlement', [\App\Http\Controllers\Vendor\OrderController::class, 'simulateSettlement'])->name('orders.simulate_settlement');
        Route::get('/orders/{order}/status', fn(\App\Models\Order $order) => redirect()->route('vendor.orders.show', $order));
        Route::put('/orders/{order}/status', [\App\Http\Controllers\Vendor\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/bulk-status', [\App\Http\Controllers\Vendor\OrderController::class, 'bulkUpdateStatus'])->name('orders.bulk_status');
        Route::get('/orders/{order}/invoice', [\App\Http\Controllers\Vendor\OrderController::class, 'invoice'])->name('orders.invoice');

        // Vendor Shorts Studio
        Route::middleware(['sector.sub:primary'])->group(function () {
            Route::get('/shorts', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'index'])->name('shorts.index');
            Route::get('/shorts/studio', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'index'])->name('shorts.studio');
            Route::match(['get', 'post'], '/shorts/ajax', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'ajax'])->name('shorts.ajax');
            Route::post('/shorts/upload', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'upload'])->name('shorts.upload');
            Route::post('/shorts/save', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'save'])->name('shorts.save');
            Route::delete('/shorts/{short}', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'deleteShort'])->name('shorts.delete');
            Route::post('/shorts/boost', [\App\Http\Controllers\Vendor\ShortsStudioController::class, 'requestBoost'])->name('shorts.boost');
        });

        // Vendor Offers Management & Sold Status (Phase 6)
        Route::middleware(['sector.sub:used'])->group(function () {
            Route::get('/offers', [\App\Http\Controllers\OfferController::class, 'vendorIndex'])->name('offers.index');
            Route::put('/offers/{offer}/respond', [\App\Http\Controllers\OfferController::class, 'vendorRespond'])->name('offers.respond');
            Route::post('/products/{product}/mark-sold', [\App\Http\Controllers\OfferController::class, 'markSold'])->name('products.mark_sold');
        });

        // Vendor Bookings Management (Phase 7)
        Route::middleware(['sector.sub:services'])->group(function () {
            Route::get('/bookings', [\App\Http\Controllers\BookingController::class, 'vendorIndex'])->name('bookings.index');
            Route::put('/bookings/{booking}/status', [\App\Http\Controllers\BookingController::class, 'vendorUpdateStatus'])->name('bookings.status');
        });

        // Vendor Enquiries & Quotes (Phase 8)
        Route::middleware(['sector.sub:enquiry_or_primary'])->group(function () {
            Route::get('/enquiries', [\App\Http\Controllers\EnquiryController::class, 'vendorIndex'])->name('enquiries.index');
            Route::post('/enquiries/{enquiry}/quote', [\App\Http\Controllers\EnquiryController::class, 'vendorQuote'])->name('enquiries.quote');
            Route::post('/quotes/{quote}/withdraw', [\App\Http\Controllers\EnquiryController::class, 'withdrawQuote'])->name('quotes.withdraw');
        });

        // Vendor Messages & Direct Inquiries (Phase 9)
        Route::get('/messages', [\App\Http\Controllers\MessageController::class, 'vendorIndex'])->name('messages.index');
        Route::get('/messages/{conversation}', [\App\Http\Controllers\MessageController::class, 'vendorShow'])->name('messages.show');
        Route::post('/messages/{conversation}/reply', [\App\Http\Controllers\MessageController::class, 'vendorReply'])->name('messages.reply');

        // Vendor Review Replies & Reputation Hub
        Route::middleware(['sector.sub:primary'])->group(function () {
            Route::get('/reviews', [\App\Http\Controllers\Vendor\ReviewHubController::class, 'index'])->name('reviews.index');
            Route::post('/reviews/contract/{contract}/reply', [\App\Http\Controllers\Vendor\ReviewHubController::class, 'replyContractReview'])->name('reviews.contract_reply');
            Route::post('/reviews/{review}/reply', [\App\Http\Controllers\ReviewController::class, 'vendorReply'])->name('reviews.reply');
        });

        // Portfolio Case Studies CRUD, Projects, Contracts & Services Studio
        Route::middleware(['sector.sub:services'])->group(function () {
            Route::resource('portfolio', \App\Http\Controllers\Vendor\PortfolioController::class)->except(['show']);
            Route::patch('/portfolio/{portfolio}/toggle-status', [\App\Http\Controllers\Vendor\PortfolioController::class, 'toggleStatus'])->name('portfolio.toggle_status');
            Route::patch('/portfolio/{portfolio}/toggle-featured', [\App\Http\Controllers\Vendor\PortfolioController::class, 'toggleFeatured'])->name('portfolio.toggle_featured');

            Route::get('/projects', [\App\Http\Controllers\Vendor\ProjectHubController::class, 'projectsIndex'])->name('projects.index');
            Route::get('/contracts', [\App\Http\Controllers\Vendor\ProjectHubController::class, 'contractsIndex'])->name('contracts.index');

            Route::get('/services', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'index'])->name('services.index');
            Route::get('/services/create', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'create'])->name('services.create');
            Route::post('/services', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'store'])->name('services.store');
            Route::get('/services/{product}/edit', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'edit'])->name('services.edit');
            Route::put('/services/{product}', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'update'])->name('services.update');
            Route::patch('/services/{product}/toggle-status', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'toggleStatus'])->name('services.toggle_status');
            Route::patch('/services/{product}/toggle-website', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'toggleWebsiteVisibility'])->name('services.toggle_website');
            Route::post('/services/{product}/duplicate', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'duplicate'])->name('services.duplicate');
            Route::delete('/services/{product}', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'destroy'])->name('services.destroy');
            Route::get('/service-orders', [\App\Http\Controllers\Vendor\ServiceStudioController::class, 'orders'])->name('service_orders.index');
        });

        Route::middleware(['sector.sub:primary'])->group(function () {
            Route::get('/analytics', [\App\Http\Controllers\Vendor\AnalyticsController::class, 'index'])->name('analytics.index');
        });
    });
});

// K71 Food Operating System — Role-Based Operations Portal (Accessible to Restaurant Owners & Permitted Staff)
Route::middleware(['auth'])->prefix('vendor/food')->name('vendor.food.')->group(function () {
    // Tables, Floor Plan, QR Ordering & Waiter Calls
    Route::middleware(['restaurant.access:manage_tables,allow_qr_ordering'])->group(function () {
        Route::get('/tables', [\App\Http\Controllers\Vendor\FoodTableController::class, 'index'])->name('tables');
        Route::get('/tables/live', [\App\Http\Controllers\Vendor\FoodTableController::class, 'liveMap'])->name('tables.live');
        Route::post('/areas', [\App\Http\Controllers\Vendor\FoodTableController::class, 'storeArea'])->name('areas.store');
        Route::post('/tables', [\App\Http\Controllers\Vendor\FoodTableController::class, 'storeTable'])->name('tables.store');
        Route::put('/tables/{table}', [\App\Http\Controllers\Vendor\FoodTableController::class, 'updateTable'])->name('tables.update');
        Route::post('/tables/{table}/regenerate-qr', [\App\Http\Controllers\Vendor\FoodTableController::class, 'regenerateQr'])->name('tables.regenerate_qr');
        Route::get('/tables/qr-sheet', [\App\Http\Controllers\Vendor\FoodTableController::class, 'printQrSheet'])->name('tables.qr_sheet');
        Route::post('/tables/{table}/open-session', [\App\Http\Controllers\Vendor\FoodTableController::class, 'openSession'])->name('tables.open_session');
        Route::post('/sessions/{session}/close', [\App\Http\Controllers\Vendor\FoodTableController::class, 'closeSession'])->name('sessions.close');
        Route::post('/sessions/{session}/reassign', [\App\Http\Controllers\Vendor\FoodTableController::class, 'reassignSession'])->name('sessions.reassign');
        Route::patch('/service-requests/{serviceRequest}', [\App\Http\Controllers\Vendor\FoodTableController::class, 'updateServiceRequest'])->name('service_requests.update');
    });

    // Multi-Station Kitchen Display System (KDS)
    Route::middleware(['restaurant.access:manage_kds,allow_kds'])->group(function () {
        Route::get('/kds', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'index'])->name('kds');
        Route::get('/kds/feed', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'feed'])->name('kds.feed');
        Route::post('/kds/stations', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'storeStation'])->name('kds.stations.store');
        Route::patch('/kds/items/{item}/status', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'updateItemStatus'])->name('kds.items.status');
        Route::post('/kds/items/{item}/cancel', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'cancelItem'])->name('kds.items.cancel');
        Route::post('/kds/orders/{order}/priority', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'togglePriority'])->name('kds.orders.priority');
        Route::post('/kds/orders/{order}/acknowledge-allergy', [\App\Http\Controllers\Vendor\FoodKdsController::class, 'acknowledgeAllergy'])->name('kds.orders.acknowledge_allergy');
    });

    // Unified Order Queue & POS Quick Order
    Route::middleware(['restaurant.access:manage_orders'])->group(function () {
        Route::get('/orders', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'ordersIndex'])->name('orders');
        Route::post('/pos/orders', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'createPosOrder'])->name('pos.orders.store');
        Route::post('/orders/{order}/fire-kitchen', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'fireToKitchen'])->name('orders.fire_kitchen');
        Route::get('/orders/{order}/kot', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'printKot'])->name('orders.kot');
    });

    // Transactional Billing, Split Payments & Digital Receipts
    Route::middleware(['restaurant.access:manage_billing'])->group(function () {
        Route::get('/billing', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'billingIndex'])->name('billing');
        Route::get('/billing/{bill}', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'showBill'])->name('billing.show');
        Route::post('/billing/{bill}/pay', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'recordBillPayment'])->name('billing.pay');
        Route::post('/billing/{bill}/receipt', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'issueReceipt'])->name('billing.receipt');
    });
    Route::post('/billing/{bill}/refund', [\App\Http\Controllers\Vendor\FoodOperationsController::class, 'refundBillPayment'])
        ->middleware(['restaurant.access:refund_payments'])
        ->name('billing.refund');

    // Restaurant Team & RBAC Management
    Route::middleware(['restaurant.access:manage_staff'])->group(function () {
        Route::get('/staff', [\App\Http\Controllers\Vendor\FoodStaffController::class, 'index'])->name('staff');
        Route::post('/staff', [\App\Http\Controllers\Vendor\FoodStaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{staff}/toggle', [\App\Http\Controllers\Vendor\FoodStaffController::class, 'toggleActive'])->name('staff.toggle');
    });

    // Ingredient Inventory & Recipe Costing
    Route::middleware(['restaurant.access:manage_inventory,allow_inventory'])->group(function () {
        Route::get('/inventory', [\App\Http\Controllers\Vendor\FoodInventoryController::class, 'index'])->name('inventory');
        Route::post('/inventory/ingredients', [\App\Http\Controllers\Vendor\FoodInventoryController::class, 'storeIngredient'])->name('inventory.ingredients.store');
        Route::post('/inventory/ingredients/{ingredient}/adjust', [\App\Http\Controllers\Vendor\FoodInventoryController::class, 'adjustStock'])->name('inventory.ingredients.adjust');
        Route::post('/inventory/products/{product}/recipe', [\App\Http\Controllers\Vendor\FoodInventoryController::class, 'attachRecipe'])->name('inventory.recipe.attach');
    });

    // Table Reservations
    Route::middleware(['restaurant.access:manage_reservations,allow_reservations'])->group(function () {
        Route::get('/reservations', [\App\Http\Controllers\Vendor\FoodReservationController::class, 'index'])->name('reservations');
        Route::post('/reservations', [\App\Http\Controllers\Vendor\FoodReservationController::class, 'store'])->name('reservations.store');
        Route::patch('/reservations/{reservation}/status', [\App\Http\Controllers\Vendor\FoodReservationController::class, 'updateStatus'])->name('reservations.status');
    });

    // Restaurant Analytics & CSV Exports
    Route::middleware(['restaurant.access:view_analytics'])->group(function () {
        Route::get('/analytics', [\App\Http\Controllers\Vendor\FoodAnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analytics/export', [\App\Http\Controllers\Vendor\FoodAnalyticsController::class, 'exportCsv'])->name('analytics.export');
    });
});
