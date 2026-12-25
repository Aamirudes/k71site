<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\FoodDineInController;
use App\Http\Controllers\ProductViewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ShortsController;
use App\Http\Controllers\ShortsAjaxController;
use App\Http\Controllers\ShortsSpinController;
use App\Http\Controllers\Admin\ShortsAdminController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/vendor/login', fn() => redirect()->route('login'))->name('vendor.login');

// Dynamic Multi-Index XML Sitemaps for Googlebot
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-products.xml', [SitemapController::class, 'products'])->name('sitemap.products');
Route::get('/sitemap-categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-stores.xml', [SitemapController::class, 'stores'])->name('sitemap.stores');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-shorts.xml', [SitemapController::class, 'shorts'])->name('sitemap.shorts');

// Google Merchant Center Automated RSS 2.0 Product Feed (Free Google Shopping & Image Search Listings)
Route::get('/feeds/google-merchant.xml', [SitemapController::class, 'googleMerchantFeed'])->name('feeds.google_merchant');
Route::get('/google-merchant-feed.xml', [SitemapController::class, 'googleMerchantFeed']);

// High-Performance Dynamic Image Optimization (WebP Resizer & Edge Cache)
Route::get('/img-optimized/{width}/{path}', [\App\Http\Controllers\ImageOptimizerController::class, 'render'])
    ->where('path', '.*')
    ->name('image.optimized');

Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/suggest', [CatalogController::class, 'suggest'])->middleware('throttle:90,1')->name('catalog.suggest');
Route::get('/api/search/suggest', [CatalogController::class, 'suggest'])->middleware('throttle:90,1')->name('api.search.suggest');
Route::get('/category/{slug}', [CatalogController::class, 'category'])->name('category.show');
Route::get('/product/{slug}', [ProductViewController::class, 'show'])->name('product.show');
Route::get('/catalog/product/{slug}', [ProductViewController::class, 'show'])->name('catalog.product');
Route::get('/products/{slug}', fn($slug) => redirect()->route('product.show', $slug));

// Robots.txt Handler
Route::get('/robots.txt', [\App\Http\Controllers\SitemapController::class, 'robots'])->name('robots');

// Session Heartbeat & CSRF Token Refresher (Guarantees Zero 419 Page Expired)
Route::get('/api/heartbeat', function() {
    return response()->json([
        'status' => 'ok',
        'csrf_token' => csrf_token(),
        'authenticated' => auth()->check(),
    ]);
})->name('api.heartbeat');

// Mandatory Legal, Compliance & Information Pages (PhonePe & Banking Audited)
Route::get('/about-us', [\App\Http\Controllers\PageController::class, 'about'])->name('pages.about');
Route::get('/contact', [\App\Http\Controllers\PageController::class, 'contact'])->name('pages.contact');
Route::get('/terms-and-conditions', [\App\Http\Controllers\PageController::class, 'terms'])->name('pages.terms');
Route::get('/privacy-policy', [\App\Http\Controllers\PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/refund-policy', [\App\Http\Controllers\PageController::class, 'refund'])->name('pages.refund');
Route::get('/return-policy', [\App\Http\Controllers\PageController::class, 'refund']);
Route::get('/shipping-policy', [\App\Http\Controllers\PageController::class, 'shipping'])->name('pages.shipping');

Route::get('/wishlist', [\App\Http\Controllers\WishlistController::class, 'index'])->name('wishlist.index');
Route::get('/wishlist/json', [\App\Http\Controllers\WishlistController::class, 'getJson'])->name('wishlist.json');
Route::post('/wishlist/toggle', [\App\Http\Controllers\WishlistController::class, 'toggle'])->name('wishlist.toggle');
Route::post('/wishlist/{product}/move-to-cart', [\App\Http\Controllers\WishlistController::class, 'moveToCart'])->name('wishlist.move_to_cart');

// Shorts (Short-form video commerce)
Route::get('/shorts', [ShortsController::class, 'index'])->name('shorts.index');
Route::match(['get', 'post'], '/shorts/ajax', [ShortsAjaxController::class, 'dispatch'])->name('shorts.ajax');
Route::post('/shorts/ajax/view', [ShortsAjaxController::class, 'recordView'])->name('shorts.ajax.view');
Route::post('/shorts/ajax/like', [ShortsAjaxController::class, 'recordLike'])->name('shorts.ajax.like');
Route::post('/shorts/ajax/comment', [ShortsAjaxController::class, 'postComment'])->name('shorts.ajax.comment');
Route::match(['get', 'post'], '/admin-ajax.php', [ShortsAjaxController::class, 'dispatch']);
Route::get('/shorts/v/{id}', [ShortsController::class, 'show'])->name('shorts.show');
Route::get('/shorts/cat/{slug}', [ShortsController::class, 'category'])->name('shorts.category');
Route::get('/shorts/spin/check', [ShortsSpinController::class, 'check'])->name('shorts.spin.check');
Route::post('/shorts/spin/result', [ShortsSpinController::class, 'result'])->name('shorts.spin.result');

// Food & Restaurants Vertical Routes
Route::get('/food', [FoodController::class, 'index'])->name('food.index');
Route::post('/food/location', [FoodController::class, 'setLocation'])->middleware('throttle:60,1')->name('food.location.set');
Route::get('/food/suggest', [FoodController::class, 'suggest'])->middleware('throttle:90,1')->name('food.suggest');
Route::get('/food/category/{slug}', [FoodController::class, 'category'])->name('food.category');
Route::get('/food/cuisine/{slug}', [FoodController::class, 'category'])->name('food.cuisine');
Route::get('/food/restaurant/{slug}', [FoodController::class, 'restaurant'])->name('food.restaurant');
Route::get('/food/{slug}/live-status', [FoodController::class, 'liveStatus'])->name('food.live_status');
Route::post('/food/reorder/{order}', [FoodController::class, 'reorder'])->middleware('auth')->name('food.reorder');
Route::post('/food/orders/{order}/review', [\App\Http\Controllers\ReviewController::class, 'storeFoodReview'])->middleware('auth')->name('food.orders.review');
Route::get('/food/orders/{order}/live', [FoodController::class, 'orderLiveStatus'])->middleware('auth')->name('food.orders.live');

// K71 Food QR Dine-In Table Ordering & Session Experience
Route::get('/food/table/{token}', [FoodDineInController::class, 'scan'])->name('food.table.scan');
Route::post('/food/table/{token}/pin', [FoodDineInController::class, 'verifyPin'])->middleware('throttle:20,1')->name('food.table.pin');
Route::post('/food/table/{token}/order', [FoodDineInController::class, 'submitOrder'])->middleware('throttle:30,1')->name('food.table.order');
Route::post('/food/table/{token}/service-request', [FoodDineInController::class, 'submitServiceRequest'])->middleware('throttle:20,1')->name('food.table.service_request');
Route::get('/food/table/{token}/live', [FoodDineInController::class, 'liveStatus'])->middleware('throttle:60,1')->name('food.table.live');
Route::post('/food/table/{token}/settle', [FoodDineInController::class, 'settleOrSplit'])->middleware('throttle:30,1')->name('food.table.settle');
Route::post('/food/table/{token}/receipt', [FoodDineInController::class, 'requestReceipt'])->middleware('throttle:20,1')->name('food.table.receipt');
Route::post('/food/table/{token}/game', [FoodDineInController::class, 'submitGameAnswer'])->middleware('throttle:60,1')->name('food.table.game');
Route::post('/food/table/{token}/review', [FoodDineInController::class, 'submitTableReview'])->middleware('throttle:20,1')->name('food.table.review');

// Used Items Marketplace & Offers Routes
Route::get('/used', [\App\Http\Controllers\UsedController::class, 'index'])->name('used.index');
Route::get('/used/seller/{handle}', [\App\Http\Controllers\UsedSellerController::class, 'profile'])->name('used.seller.profile');

Route::middleware('auth')->group(function () {
    Route::get('/used/sell', [\App\Http\Controllers\UsedListingController::class, 'create'])->name('used.sell');
    Route::post('/used/sell', [\App\Http\Controllers\UsedListingController::class, 'store'])->name('used.sell.store');
    Route::post('/used/post-ad', [\App\Http\Controllers\UsedListingController::class, 'store'])->name('used.post-ad');
    Route::get('/used/api/category-fields/{category}', [\App\Http\Controllers\UsedListingController::class, 'categoryFields'])->name('used.category_fields');

    Route::get('/used/dashboard', [\App\Http\Controllers\UsedSellerController::class, 'dashboard'])->name('used.dashboard');
    Route::post('/used/seller/profile', [\App\Http\Controllers\UsedSellerController::class, 'updateProfile'])->name('used.seller.update');

    Route::post('/used/saved-searches', [\App\Http\Controllers\UsedController::class, 'saveSearch'])->name('used.saved_searches.store');
    Route::delete('/used/saved-searches/{savedSearch}', [\App\Http\Controllers\UsedController::class, 'deleteSearch'])->name('used.saved_searches.destroy');

    Route::get('/used/ad/{product}/edit', [\App\Http\Controllers\UsedListingController::class, 'edit'])->name('used.edit');
    Route::get('/used/{product}/edit', [\App\Http\Controllers\UsedListingController::class, 'edit'])->name('used.item.edit');
    Route::put('/used/ad/{product}', [\App\Http\Controllers\UsedListingController::class, 'update'])->name('used.update');
    Route::post('/used/ad/{product}/status', [\App\Http\Controllers\UsedListingController::class, 'updateStatus'])->name('used.status');
    Route::post('/used/ad/{product}/toggle-sold', [\App\Http\Controllers\UsedListingController::class, 'toggleSold'])->name('used.toggle-sold');
    Route::delete('/used/ad/{product}', [\App\Http\Controllers\UsedListingController::class, 'destroy'])->name('used.delete');

    Route::post('/used/enquire/{product}', [\App\Http\Controllers\UsedThreadController::class, 'enquire'])->name('used.enquire');
    Route::get('/used/threads/{thread}', [\App\Http\Controllers\UsedThreadController::class, 'show'])->name('used.threads.show');
    Route::post('/used/threads/{thread}/reply', [\App\Http\Controllers\UsedThreadController::class, 'reply'])->name('used.threads.reply');
    Route::post('/used/threads/{thread}/share-pickup', [\App\Http\Controllers\UsedThreadController::class, 'sharePickupLocation'])->name('used.threads.share_pickup');

    Route::post('/used/transactions/{transaction}/complete', [\App\Http\Controllers\UsedTransactionController::class, 'complete'])->name('used.transactions.complete');
    Route::post('/used/transactions/{transaction}/cancel', [\App\Http\Controllers\UsedTransactionController::class, 'cancel'])->name('used.transactions.cancel');
    Route::post('/used/transactions/{transaction}/review', [\App\Http\Controllers\UsedTransactionController::class, 'storeReview'])->name('used.transactions.review');

    Route::post('/used/offers/{offer}/withdraw', [\App\Http\Controllers\OfferController::class, 'withdraw'])->name('used.offers.withdraw');
    Route::post('/used/offers/{offer}/respond', [\App\Http\Controllers\OfferController::class, 'buyerRespondCounter'])->name('used.offers.respond_counter');
    Route::match(['post', 'put'], '/used/offers/{offer}/seller-respond', [\App\Http\Controllers\OfferController::class, 'vendorRespond'])->name('used.offers.seller_respond');
});

Route::get('/used/{slug}', [\App\Http\Controllers\UsedController::class, 'show'])->name('used.show');
Route::post('/offers/product/{product}', [\App\Http\Controllers\OfferController::class, 'store'])->middleware('throttle:30,1')->name('offers.store');
Route::post('/classifieds/offer/{product}', [\App\Http\Controllers\OfferController::class, 'store'])->middleware('throttle:30,1')->name('classifieds.offer');

// K71 Services & Freelance Marketplace Routes
Route::get('/services', [\App\Http\Controllers\ServicesController::class, 'index'])->name('services.index');
Route::get('/services/category/{slug}', [\App\Http\Controllers\ServicesController::class, 'category'])->name('services.category');
Route::get('/services/become-seller', [\App\Http\Controllers\ServicesController::class, 'becomeSeller'])->name('services.become_seller');
Route::post('/services/become-seller', [\App\Http\Controllers\ServicesController::class, 'storeSeller'])->name('services.store_seller');
Route::get('/services/onboarding', [\App\Http\Controllers\ServiceOnboardingController::class, 'show'])->name('services.onboarding');
Route::post('/services/onboarding', [\App\Http\Controllers\ServiceOnboardingController::class, 'saveStep'])->name('services.onboarding.save');
Route::get('/services/check-subdomain', [\App\Http\Controllers\ServiceOnboardingController::class, 'checkSubdomain'])->name('services.check_subdomain');
Route::post('/services/enquire/{slug}', [\App\Http\Controllers\StorefrontController::class, 'submitEnquiry'])->name('services.enquire');

// Upwork-Style Custom Project Briefs, Proposals & Contracts Marketplace
Route::get('/services/projects', [\App\Http\Controllers\ProjectMarketplaceController::class, 'index'])->name('services.projects.index');
Route::middleware('auth')->group(function () {
    Route::get('/services/projects/create', [\App\Http\Controllers\ProjectMarketplaceController::class, 'create'])->name('services.projects.create');
    Route::post('/services/projects', [\App\Http\Controllers\ProjectMarketplaceController::class, 'store'])->name('services.projects.store');
    Route::post('/services/projects/{project}/proposals', [\App\Http\Controllers\ProjectMarketplaceController::class, 'submitProposal'])->name('services.proposals.store');
    Route::post('/services/proposals/{proposal}/shortlist', [\App\Http\Controllers\ProjectMarketplaceController::class, 'shortlistProposal'])->name('services.proposals.shortlist');
    Route::post('/services/proposals/{proposal}/reject', [\App\Http\Controllers\ProjectMarketplaceController::class, 'rejectProposal'])->name('services.proposals.reject');
    Route::post('/services/proposals/{proposal}/withdraw', [\App\Http\Controllers\ProjectMarketplaceController::class, 'withdrawProposal'])->name('services.proposals.withdraw');
    Route::post('/services/proposals/{proposal}/interview', [\App\Http\Controllers\ProjectMarketplaceController::class, 'interviewProposal'])->name('services.proposals.interview');
    Route::post('/services/proposals/{proposal}/hire', [\App\Http\Controllers\ProjectMarketplaceController::class, 'hireProposal'])->name('services.proposals.hire');
    Route::get('/services/contracts/{contract}', [\App\Http\Controllers\ProjectMarketplaceController::class, 'showContract'])->name('services.contracts.show');
    Route::post('/services/contracts/{contract}/milestones/{milestone}/submit', [\App\Http\Controllers\ProjectMarketplaceController::class, 'submitMilestone'])->name('services.milestones.submit');
    Route::post('/services/contracts/{contract}/milestones/{milestone}/approve', [\App\Http\Controllers\ProjectMarketplaceController::class, 'approveMilestone'])->name('services.milestones.approve');
    Route::post('/services/contracts/{contract}/milestones/{milestone}/revision', [\App\Http\Controllers\ProjectMarketplaceController::class, 'requestMilestoneRevision'])->name('services.milestones.revision');
    Route::post('/services/contracts/{contract}/complete', [\App\Http\Controllers\ProjectMarketplaceController::class, 'completeContract'])->name('services.contracts.complete');
    Route::post('/services/contracts/{contract}/dispute', [\App\Http\Controllers\ProjectMarketplaceController::class, 'disputeContract'])->name('services.contracts.dispute');
    Route::post('/services/contracts/{contract}/cancel', [\App\Http\Controllers\ProjectMarketplaceController::class, 'cancelContract'])->name('services.contracts.cancel');
});
Route::get('/services/projects/{project}', [\App\Http\Controllers\ProjectMarketplaceController::class, 'show'])->name('services.projects.show');

Route::get('/services/provider/{slug}', [\App\Http\Controllers\ServicesController::class, 'provider'])->name('services.provider');
Route::get('/services/gig/{product}/edit', [\App\Http\Controllers\ServicesController::class, 'editService'])->middleware('auth')->name('services.gig.edit');
Route::get('/services/{product}/edit', [\App\Http\Controllers\ServicesController::class, 'editService'])->middleware('auth')->name('services.item.edit');
Route::put('/services/gig/{product}', [\App\Http\Controllers\ServicesController::class, 'updateService'])->middleware('auth')->name('services.gig.update');
Route::delete('/services/gig/{product}', [\App\Http\Controllers\ServicesController::class, 'deleteService'])->middleware('auth')->name('services.gig.destroy');
Route::get('/services/{slug}', [\App\Http\Controllers\ServicesController::class, 'show'])->name('services.show');

// Unified Customer Listings Hub
Route::get('/account/listings', [\App\Http\Controllers\CustomerListingController::class, 'index'])->middleware('auth')->name('account.listings');

// Service Ordering & Checkout
Route::get('/services/order/{product}', [\App\Http\Controllers\ServiceOrderController::class, 'checkout'])->name('services.order.checkout');
Route::post('/services/order/{product}', [\App\Http\Controllers\ServiceOrderController::class, 'placeOrder'])->name('services.order.place');

// Protected Service Workspace & Deliverables Management
Route::middleware('auth')->group(function () {
    Route::get('/account/service-orders', [\App\Http\Controllers\ServiceOrderController::class, 'myOrders'])->name('services.orders.index');
    Route::get('/services/workspace/{order}', [\App\Http\Controllers\ServiceWorkspaceController::class, 'show'])->name('services.workspace');
    Route::post('/services/workspace/{order}/message', [\App\Http\Controllers\ServiceWorkspaceController::class, 'sendMessage'])->name('services.workspace.message');
    Route::post('/services/workspace/{order}/deliver', [\App\Http\Controllers\ServiceWorkspaceController::class, 'submitDelivery'])->name('services.workspace.deliver');
    Route::post('/services/workspace/{order}/revision', [\App\Http\Controllers\ServiceWorkspaceController::class, 'requestRevision'])->name('services.workspace.revision');
    Route::post('/services/workspace/{order}/approve', [\App\Http\Controllers\ServiceWorkspaceController::class, 'approveOrder'])->name('services.workspace.approve');
    Route::post('/services/workspace/{order}/dispute', [\App\Http\Controllers\ServiceWorkspaceController::class, 'raiseDispute'])->name('services.workspace.dispute');
});

// Preserved In-Person / Doorstep Bookings
Route::post('/services/book/{product}', [\App\Http\Controllers\BookingController::class, 'store'])->middleware('throttle:30,1')->name('services.book');
Route::get('/bookings/{booking_number}', [\App\Http\Controllers\BookingController::class, 'show'])->name('bookings.show');
Route::post('/bookings/{booking_number}/cancel', [\App\Http\Controllers\BookingController::class, 'cancel'])->middleware('throttle:20,1')->name('bookings.cancel');

// Enquiry Marketplace & Quotes Routes (Phase 8)
Route::get('/enquiry', [\App\Http\Controllers\EnquiryController::class, 'index'])->name('enquiry.index');
Route::get('/b2b', [\App\Http\Controllers\EnquiryController::class, 'index'])->name('b2b.index');
Route::get('/enquiry/create', [\App\Http\Controllers\EnquiryController::class, 'create'])->name('enquiry.create');
Route::get('/b2b/create', [\App\Http\Controllers\EnquiryController::class, 'create'])->name('b2b.create');
Route::post('/enquiry', [\App\Http\Controllers\EnquiryController::class, 'store'])->middleware('throttle:30,1')->name('enquiry.store');
Route::post('/rfq/submit/{product}', [\App\Http\Controllers\EnquiryController::class, 'submitRfq'])->middleware('throttle:30,1')->name('rfq.submit');
Route::get('/enquiry/{enquiry_number}', [\App\Http\Controllers\EnquiryController::class, 'show'])->name('enquiry.show');
Route::post('/enquiry/{enquiry_number}/close', [\App\Http\Controllers\EnquiryController::class, 'close'])->middleware('auth')->name('enquiry.close');
Route::post('/quotes/{quote}/accept', [\App\Http\Controllers\EnquiryController::class, 'acceptQuote'])->middleware('throttle:30,1')->name('quotes.accept');

// Auctions & Bidding Routes (Phase 9)
Route::get('/auctions/{product:slug}', [\App\Http\Controllers\AuctionController::class, 'show'])->name('auctions.show');
Route::post('/auctions/{product}/bid', [\App\Http\Controllers\AuctionController::class, 'placeBid'])->middleware('throttle:30,1')->name('auctions.bid');

// Customer Direct Messaging & Notifications Routes (Phase 9)
Route::middleware('auth')->group(function () {
    Route::get('/direct', fn() => redirect()->route('messages.index'))->name('messages.instagram_direct');
    Route::get('/dm', fn() => redirect()->route('messages.index'))->name('messages.dm');
    Route::get('/messages.php', fn() => redirect()->route('messages.index'));
    Route::get('/messages', [\App\Http\Controllers\MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/unread-count', [\App\Http\Controllers\MessageController::class, 'apiGetUnreadCount'])->name('messages.unread_count');
    Route::get('/messages/{conversation}', [\App\Http\Controllers\MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages', [\App\Http\Controllers\MessageController::class, 'store'])->name('messages.store');
    Route::post('/messages/{conversation}/reply', [\App\Http\Controllers\MessageController::class, 'reply'])->name('messages.reply');

    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('notifications.unread_count');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Customer Reviews & Community Trust Reports (Phase 10)
    Route::post('/products/{product}/reviews', [\App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/reports', [\App\Http\Controllers\ReportController::class, 'store'])->middleware('throttle:15,1')->name('reports.store');
});

// Instagram Direct Chat Real-time API Endpoints (Auth checked internally, returns clean JSON)
Route::middleware('web')->group(function () {
    Route::get('/api/chat/get_conversations.php', [\App\Http\Controllers\MessageController::class, 'apiGetConversations']);
    Route::get('/api/chat/get_messages.php', [\App\Http\Controllers\MessageController::class, 'apiGetMessages']);
    Route::post('/api/chat/send_message.php', [\App\Http\Controllers\MessageController::class, 'apiSendMessage']);
    Route::post('/api/chat/edit_message.php', [\App\Http\Controllers\MessageController::class, 'apiEditMessage']);
    Route::match(['get', 'post'], '/api/chat/search_users.php', [\App\Http\Controllers\MessageController::class, 'apiSearchUsers']);
    Route::post('/api/chat/follow_actions.php', [\App\Http\Controllers\MessageController::class, 'apiFollowActions']);
    Route::post('/api/chat/request_action.php', [\App\Http\Controllers\MessageController::class, 'apiRequestAction']);
    Route::post('/api/chat/typing.php', [\App\Http\Controllers\MessageController::class, 'apiTyping']);
    Route::post('/api/chat/unsend_message.php', [\App\Http\Controllers\MessageController::class, 'apiUnsendMessage']);
    Route::post('/api/chat/delete_conversation.php', [\App\Http\Controllers\MessageController::class, 'apiDeleteConversation']);
    Route::post('/api/chat/upload_photo.php', [\App\Http\Controllers\MessageController::class, 'apiUploadPhoto']);
    Route::post('/api/chat/upload_video.php', [\App\Http\Controllers\MessageController::class, 'apiUploadVideo']);
    Route::post('/api/chat/upload_voice.php', [\App\Http\Controllers\MessageController::class, 'apiUploadVoice']);
    Route::get('/api/chat/get_unread_count.php', [\App\Http\Controllers\MessageController::class, 'apiGetUnreadCount']);
    Route::post('/chat/api/upload-voice', [\App\Http\Controllers\MessageController::class, 'apiUploadVoice'])->name('chat.api.upload_voice');

    Route::get('/chat/api/conversations', [\App\Http\Controllers\MessageController::class, 'apiGetConversations'])->name('chat.api.conversations');
    Route::get('/chat/api/messages', [\App\Http\Controllers\MessageController::class, 'apiGetMessages'])->name('chat.api.messages');
    Route::post('/chat/api/send', [\App\Http\Controllers\MessageController::class, 'apiSendMessage'])->name('chat.api.send');
    Route::post('/chat/api/edit_message', [\App\Http\Controllers\MessageController::class, 'apiEditMessage'])->name('chat.api.edit_message');
    Route::match(['get', 'post'], '/chat/api/search', [\App\Http\Controllers\MessageController::class, 'apiSearchUsers'])->name('chat.api.search');
    Route::post('/chat/api/follow', [\App\Http\Controllers\MessageController::class, 'apiFollowActions'])->name('chat.api.follow');
    Route::post('/chat/api/request_action', [\App\Http\Controllers\MessageController::class, 'apiRequestAction'])->name('chat.api.request_action');
    Route::post('/chat/api/typing', [\App\Http\Controllers\MessageController::class, 'apiTyping'])->name('chat.api.typing');
    Route::post('/chat/api/unsend', [\App\Http\Controllers\MessageController::class, 'apiUnsendMessage'])->name('chat.api.unsend');
    Route::post('/chat/api/delete_conversation', [\App\Http\Controllers\MessageController::class, 'apiDeleteConversation'])->name('chat.api.delete_conversation');
    Route::post('/chat/api/upload_photo', [\App\Http\Controllers\MessageController::class, 'apiUploadPhoto'])->name('chat.api.upload_photo');
    Route::post('/chat/api/upload_video', [\App\Http\Controllers\MessageController::class, 'apiUploadVideo'])->name('chat.api.upload_video');
    Route::post('/chat/api/upload_voice', [\App\Http\Controllers\MessageController::class, 'apiUploadVoice'])->name('chat.api.upload_voice');
    Route::post('/chat/api/react', [\App\Http\Controllers\MessageController::class, 'apiReactMessage'])->name('chat.api.react');
    Route::get('/chat/api/unread_count', [\App\Http\Controllers\MessageController::class, 'apiGetUnreadCount'])->name('chat.api.unread_count');

    // Chat PIN Lock APIs
    Route::get('/chat/api/locks/status', [\App\Http\Controllers\ChatLockController::class, 'status'])->name('chat.api.locks.status');
    Route::post('/chat/api/locks/lock', [\App\Http\Controllers\ChatLockController::class, 'lock'])->name('chat.api.locks.lock');
    Route::post('/chat/api/locks/verify', [\App\Http\Controllers\ChatLockController::class, 'verify'])->middleware('throttle:20,1')->name('chat.api.locks.verify');
    Route::post('/chat/api/locks/revoke', [\App\Http\Controllers\ChatLockController::class, 'revoke'])->name('chat.api.locks.revoke');
    Route::post('/chat/api/locks/remove', [\App\Http\Controllers\ChatLockController::class, 'remove'])->middleware('throttle:20,1')->name('chat.api.locks.remove');

    // WebRTC Voice & Video Call Signaling APIs
    Route::post('/chat/api/calls/initiate', [\App\Http\Controllers\CallSignalingController::class, 'initiate'])->name('chat.api.calls.initiate');
    Route::get('/chat/api/calls/poll', [\App\Http\Controllers\CallSignalingController::class, 'poll'])->name('chat.api.calls.poll');
    Route::get('/chat/api/calls/{callUuid}/state', [\App\Http\Controllers\CallSignalingController::class, 'state'])->name('chat.api.calls.state');
    Route::post('/chat/api/calls/{callUuid}/accept', [\App\Http\Controllers\CallSignalingController::class, 'accept'])->name('chat.api.calls.accept');
    Route::post('/chat/api/calls/{callUuid}/decline', [\App\Http\Controllers\CallSignalingController::class, 'decline'])->name('chat.api.calls.decline');
    Route::post('/chat/api/calls/{callUuid}/cancel', [\App\Http\Controllers\CallSignalingController::class, 'cancel'])->name('chat.api.calls.cancel');
    Route::post('/chat/api/calls/{callUuid}/end', [\App\Http\Controllers\CallSignalingController::class, 'end'])->name('chat.api.calls.end');
    Route::post('/chat/api/calls/{callUuid}/signal', [\App\Http\Controllers\CallSignalingController::class, 'signal'])->name('chat.api.calls.signal');

    // Mutual-Consent Call Recording, Chunked Private Storage & Playback APIs
    Route::get('/chat/api/recordings', [\App\Http\Controllers\CallRecordingController::class, 'index'])->name('chat.api.recordings.index');
    Route::post('/chat/api/calls/{callUuid}/recording/request-consent', [\App\Http\Controllers\CallRecordingController::class, 'requestConsent'])->name('chat.api.calls.recording.request_consent');
    Route::post('/chat/api/calls/{callUuid}/recording/consent', [\App\Http\Controllers\CallRecordingController::class, 'respondConsent'])->name('chat.api.calls.recording.consent');
    Route::post('/chat/api/calls/{callUuid}/recording/stop', [\App\Http\Controllers\CallRecordingController::class, 'stopRecording'])->name('chat.api.calls.recording.stop');
    Route::post('/chat/api/recordings/upload-init', [\App\Http\Controllers\CallRecordingController::class, 'initUpload'])->name('chat.api.recordings.upload_init');
    Route::post('/chat/api/recordings/upload-chunk/{uploadUuid}', [\App\Http\Controllers\CallRecordingController::class, 'uploadChunk'])->name('chat.api.recordings.upload_chunk');
    Route::post('/chat/api/recordings/upload-finalize/{uploadUuid}', [\App\Http\Controllers\CallRecordingController::class, 'finalizeUpload'])->name('chat.api.recordings.upload_finalize');
    Route::post('/chat/api/recordings/upload-abort/{uploadUuid}', [\App\Http\Controllers\CallRecordingController::class, 'abortUpload'])->name('chat.api.recordings.upload_abort');
    Route::get('/chat/api/recordings/{recordingUuid}/stream', [\App\Http\Controllers\CallRecordingController::class, 'stream'])->name('chat.api.recordings.stream');
    Route::get('/chat/api/recordings/{recordingUuid}/download', [\App\Http\Controllers\CallRecordingController::class, 'download'])->name('chat.api.recordings.download');
    Route::delete('/chat/api/recordings/{recordingUuid}', [\App\Http\Controllers\CallRecordingController::class, 'destroy'])->name('chat.api.recordings.destroy');
});


// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:15,1')->name('register.submit');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback']);
});

// Vendor Onboarding (Guest or Authenticated Customer)
Route::get('/sell', [RegisterController::class, 'vendorShow'])->name('vendor.register');
Route::post('/sell', [RegisterController::class, 'vendorStore'])->middleware('throttle:15,1');
Route::get('/vendor/register', [RegisterController::class, 'vendorShow']);
Route::post('/vendor/register', [RegisterController::class, 'vendorStore'])->middleware('throttle:15,1');
Route::get('/vendor/onboarding', fn() => redirect()->route('vendor.register'))->name('vendor.onboarding');

// OTP Routes (Needs session, but not necessarily fully authenticated)
Route::get('/verify-otp', [OtpController::class, 'show'])->name('otp.show');
Route::post('/verify-otp', [OtpController::class, 'verify'])->middleware('throttle:20,1')->name('otp.verify');
Route::post('/resend-otp', [OtpController::class, 'resend'])->middleware('throttle:10,1')->name('otp.resend');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    
    Route::get('/account', [\App\Http\Controllers\AccountController::class, 'index'])->name('account');
    Route::get('/account/dashboard', fn() => redirect()->route('account'))->name('account.index');
    Route::get('/account/addresses', [\App\Http\Controllers\AddressController::class, 'index'])->name('addresses.index');
    Route::post('/account/addresses', [\App\Http\Controllers\AddressController::class, 'store'])->name('addresses.store');
    Route::put('/account/addresses/{address}', [\App\Http\Controllers\AddressController::class, 'update'])->name('addresses.update');
    Route::post('/account/addresses/{address}/default', [\App\Http\Controllers\AddressController::class, 'setDefault'])->name('addresses.default');
    Route::delete('/account/addresses/{address}', [\App\Http\Controllers\AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('/account/avatar', [\App\Http\Controllers\AccountController::class, 'updateAvatar'])->name('account.avatar');
    Route::post('/api/user/avatar', [\App\Http\Controllers\AccountController::class, 'updateAvatar'])->name('api.user.avatar');
    Route::get('/account/export', [\App\Http\Controllers\AccountController::class, 'export'])->name('account.export');
    Route::post('/account/delete', [\App\Http\Controllers\AccountController::class, 'delete'])->name('account.delete');
});

// Public Catalog & Products Route
Route::get('/products', function() { return redirect()->route('catalog.index'); })->name('products.index');
// Vertical Storefront Proxies (handles subdomains routed via Cloudflare/Hostinger proxying as /s/{vertical})
Route::get('/s/food', [FoodController::class, 'index'])->name('storefront.food');
Route::get('/s/food/restaurant/{slug}', [FoodController::class, 'restaurant'])->name('storefront.food.restaurant');
Route::get('/s/food/table/{token}', [FoodDineInController::class, 'scan'])->name('storefront.food.table.scan');

Route::get('/s/services', [\App\Http\Controllers\ServicesController::class, 'index'])->name('storefront.services');
Route::get('/s/services/provider/{slug}', [\App\Http\Controllers\ServicesController::class, 'provider'])->name('storefront.services.provider');

Route::get('/s/used', [\App\Http\Controllers\UsedController::class, 'index'])->name('storefront.used');
Route::get('/s/used/{slug}', [\App\Http\Controllers\UsedController::class, 'show'])->name('storefront.used.show');
Route::get('/s/enquiry', [\App\Http\Controllers\EnquiryController::class, 'index'])->name('storefront.enquiry');
Route::get('/s/feasto', [\App\Http\Controllers\FeastoController::class, 'index'])->name('storefront.feasto');
Route::get('/s/feato', [\App\Http\Controllers\FeastoController::class, 'index'])->name('storefront.feato');
Route::get('/s/shorts', [ShortsController::class, 'index'])->name('storefront.shorts');
Route::get('/s/vendor', fn() => redirect()->route('vendor.register'))->name('storefront.vendor');

// Public K71 Theme Marketplace (Portfolio & Gallery, E-commerce & Online Stores, Business & Corporate)
Route::prefix('themes')->name('themes.marketplace.')->group(function () {
    Route::get('/', [\App\Http\Controllers\PublicThemeMarketplaceController::class, 'index'])->name('index');
    Route::get('/category/{categorySlug}/{subcategorySlug?}', [\App\Http\Controllers\PublicThemeMarketplaceController::class, 'index'])->name('category');
    Route::get('/{slug}/preview-frame', [\App\Http\Controllers\PublicThemeMarketplaceController::class, 'previewFrame'])->name('preview_frame');
    Route::get('/{slug}', [\App\Http\Controllers\PublicThemeMarketplaceController::class, 'show'])->name('show');
});

// Verified Stores Directory
Route::get('/stores', [\App\Http\Controllers\StorefrontController::class, 'index'])->name('stores.index');
Route::get('/vendors', fn() => redirect()->route('stores.index'));

// Public Vendor Storefronts & Personal Service Websites
Route::get('/s/{slug}/collection/{categorySlug?}', [\App\Http\Controllers\StorefrontController::class, 'collection'])->name('storefront.collection');
Route::get('/s/{slug}/product/{productSlug}', [\App\Http\Controllers\StorefrontController::class, 'productDetail'])->name('storefront.product');
Route::get('/s/{slug}/portfolio/{projectSlug}', [\App\Http\Controllers\StorefrontController::class, 'portfolioDetail'])->name('storefront.portfolio.show');
Route::post('/s/{slug}/enquire', [\App\Http\Controllers\StorefrontController::class, 'submitEnquiry'])->name('storefront.enquire');
Route::get('/s/{slug}', [\App\Http\Controllers\StorefrontController::class, 'show'])->name('storefront.show');

// Direct Subdomain Portfolio, Collection, Product & Enquiry Paths (resolved via ResolveStorefront current_vendor)
Route::get('/collection/{categorySlug?}', [\App\Http\Controllers\StorefrontController::class, 'subdomainCollection'])->name('subdomain.collection');
Route::get('/store-product/{productSlug}', [\App\Http\Controllers\StorefrontController::class, 'subdomainProductDetail'])->name('subdomain.product');
Route::get('/portfolio/{projectSlug}', [\App\Http\Controllers\StorefrontController::class, 'subdomainPortfolioDetail'])->name('subdomain.portfolio.show');
Route::post('/enquire', [\App\Http\Controllers\StorefrontController::class, 'subdomainEnquire'])->name('subdomain.enquire');

// Cart Routes
Route::get('/cart', [\App\Http\Controllers\CartController::class, 'index'])->name('cart.index');
Route::get('/cart/data', [\App\Http\Controllers\CartController::class, 'data'])->name('cart.data');
Route::get('/cart/json', [\App\Http\Controllers\CartController::class, 'data'])->name('cart.json');
Route::post('/cart/add', [\App\Http\Controllers\CartController::class, 'add'])->name('cart.add');
Route::get('/cart/count', [\App\Http\Controllers\CartController::class, 'getCount'])->name('cart.count');
Route::put('/cart/{item}', [\App\Http\Controllers\CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{item}', [\App\Http\Controllers\CartController::class, 'remove'])->name('cart.remove');

// Checkout and Orders
// Checkout and Orders (Full Guest Checkout & Authenticated Support)
Route::get('/checkout/{vendor}', [\App\Http\Controllers\CheckoutController::class, 'index'])->name('checkout.vendor');
Route::get('/checkout', fn() => redirect()->route('cart.index'))->name('checkout.index');
Route::post('/checkout/{vendor}', [\App\Http\Controllers\CheckoutController::class, 'process'])->name('checkout.process');
Route::post('/checkout/{vendor}/coupon', [\App\Http\Controllers\CheckoutController::class, 'applyCoupon'])->name('checkout.coupon.apply');
Route::delete('/checkout/{vendor}/coupon', [\App\Http\Controllers\CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::post('/checkout/{vendor}/shipping-rate', [\App\Http\Controllers\CheckoutController::class, 'calculateShippingRate'])->name('checkout.shipping_rate');
Route::post('/checkout/otp/send', [\App\Http\Controllers\CheckoutController::class, 'sendOtp'])->middleware('throttle:10,1')->name('checkout.otp.send');
Route::post('/checkout/otp/verify', [\App\Http\Controllers\CheckoutController::class, 'verifyOtp'])->middleware('throttle:20,1')->name('checkout.otp.verify');

Route::get('/checkout/{order}/payment', [\App\Http\Controllers\CheckoutController::class, 'payment'])->name('checkout.payment');
Route::post('/checkout/{order}/payment', [\App\Http\Controllers\CheckoutController::class, 'processPayment'])->name('checkout.payment.process');

// PhonePe Automated Payment Initiation (Guest & Authenticated)
Route::get('/payment/phonepe/initiate/{order}', [\App\Http\Controllers\PaymentController::class, 'initiate'])->name('payment.phonepe.initiate');

Route::get('/orders/success/{order}', [\App\Http\Controllers\OrderController::class, 'success'])->name('orders.success');
Route::get('/orders/{order}/invoice', [\App\Http\Controllers\OrderController::class, 'invoice'])->name('orders.invoice');
Route::get('/orders/{order}', [\App\Http\Controllers\OrderController::class, 'show'])->name('orders.show');
Route::get('/orders/{order}/cancel', fn(\App\Models\Order $order) => redirect()->route('orders.show', $order));
Route::post('/orders/{order}/cancel', [\App\Http\Controllers\OrderController::class, 'cancel'])->name('orders.cancel');
Route::post('/orders/{order}/return', [\App\Http\Controllers\OrderController::class, 'requestReturn'])->middleware('auth')->name('orders.return');

// Authenticated Account Orders History List
Route::middleware('auth')->group(function () {
    Route::get('/orders', [\App\Http\Controllers\OrderController::class, 'index'])->name('orders.index');
});

// Master Admin Authentication Routes (Guest accessible)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    Route::get('/verify-otp', [\App\Http\Controllers\Admin\AuthController::class, 'showOtp'])->name('otp.show');
    Route::post('/verify-otp', [\App\Http\Controllers\Admin\AuthController::class, 'verifyOtp'])->middleware('throttle:20,1')->name('otp.verify');
    Route::post('/resend-otp', [\App\Http\Controllers\Admin\AuthController::class, 'resendOtp'])->middleware('throttle:10,1')->name('otp.resend');
    Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');
});

// Protected Master Admin Panel Routes (Guarded by IsAdmin & 2FA)
Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn() => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [\App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
    // Users & Superpowers Control
    Route::get('/users', [\App\Http\Controllers\AdminController::class, 'users'])->name('users.index');
    Route::delete('/users/{user}', [\App\Http\Controllers\AdminController::class, 'deleteUser'])->name('users.destroy');
    Route::post('/users/{user}/role', [\App\Http\Controllers\AdminController::class, 'updateUserRole'])->name('users.role');

    // Vendors Control
    Route::get('/vendors', [\App\Http\Controllers\AdminController::class, 'vendors'])->name('vendors');
    Route::put('/vendors/{vendor}/status', [\App\Http\Controllers\AdminController::class, 'updateVendorStatus'])->name('vendors.status');
    Route::post('/vendors/{vendor}/verify-fssai', [\App\Http\Controllers\AdminController::class, 'verifyFssai'])->name('vendors.verify_fssai');
    Route::post('/vendors/{vendor}/toggle-kinetic-scroll', [\App\Http\Controllers\AdminController::class, 'toggleKineticScroll'])->name('vendors.toggle_kinetic_scroll');
    Route::delete('/vendors/{vendor}', [\App\Http\Controllers\AdminController::class, 'deleteVendor'])->name('vendors.destroy');

    // K71 Food Operating System Control Center
    Route::get('/food', [\App\Http\Controllers\Admin\FoodAdminController::class, 'index'])->name('food.index');
    Route::post('/food/settings', [\App\Http\Controllers\Admin\FoodAdminController::class, 'updateSettings'])->name('food.settings');

    // Products Control
    Route::get('/products', [\App\Http\Controllers\AdminController::class, 'products'])->name('products');
    Route::delete('/products/{product}', [\App\Http\Controllers\AdminController::class, 'deleteProduct'])->name('products.destroy');

    // Services Control
    Route::get('/services', [\App\Http\Controllers\AdminController::class, 'services'])->name('services.index');
    Route::delete('/services/{service}', [\App\Http\Controllers\AdminController::class, 'deleteService'])->name('services.destroy');
    Route::patch('/services/{service}/status', [\App\Http\Controllers\AdminController::class, 'updateServiceStatus'])->name('services.status');

    // Orders & Treasury
    Route::get('/orders', [\App\Http\Controllers\AdminController::class, 'orders'])->name('orders');
    Route::get('/shipping-wallet', [\App\Http\Controllers\Admin\ShippingWalletAdminController::class, 'index'])->name('shipping_wallet.index');
    Route::post('/shipping-wallet/upi', [\App\Http\Controllers\Admin\ShippingWalletAdminController::class, 'updatePlatformUpi'])->name('shipping_wallet.upi');
    Route::post('/shipping-wallet/{topup}/verify', [\App\Http\Controllers\Admin\ShippingWalletAdminController::class, 'verify'])->name('shipping_wallet.verify');
    Route::post('/shipping-wallet/{topup}/reject', [\App\Http\Controllers\Admin\ShippingWalletAdminController::class, 'reject'])->name('shipping_wallet.reject');
    Route::post('/orders/batch-settlement', [\App\Http\Controllers\AdminController::class, 'processBatchSettlements'])->name('orders.batch_settlement');
    Route::get('/orders/{order}', [\App\Http\Controllers\AdminController::class, 'showOrder'])->name('orders.show');
    Route::post('/orders/{order}/mark-settled', [\App\Http\Controllers\AdminController::class, 'markSettled'])->name('orders.mark_settled');
    Route::post('/orders/{order}/disburse-payout', [\App\Http\Controllers\AdminController::class, 'disbursePayout'])->name('orders.disburse_payout');
    Route::post('/orders/{order}/add-note', [\App\Http\Controllers\AdminController::class, 'addOrderNote'])->name('orders.add_note');
    Route::get('/homepage', [\App\Http\Controllers\Admin\HomepageController::class, 'edit'])->name('homepage');
    Route::put('/homepage', [\App\Http\Controllers\Admin\HomepageController::class, 'update'])->name('homepage.update');
    Route::post('/homepage/categories', [\App\Http\Controllers\Admin\HomepageController::class, 'storeCategory'])->name('homepage.categories.store');
    Route::delete('/homepage/categories/{category}', [\App\Http\Controllers\Admin\HomepageController::class, 'deleteCategory'])->name('homepage.categories.destroy');
    Route::post('/homepage/scroll-frames/batch', [\App\Http\Controllers\Admin\HomepageController::class, 'uploadScrollFramesBatch'])->name('homepage.scroll_frames.batch');
    Route::post('/homepage/scroll-frames/zip', [\App\Http\Controllers\Admin\HomepageController::class, 'uploadScrollFramesZip'])->name('homepage.scroll_frames.zip');
    Route::delete('/homepage/scroll-frames', [\App\Http\Controllers\Admin\HomepageController::class, 'clearScrollFrames'])->name('homepage.scroll_frames.clear');
    Route::get('/settlements', [\App\Http\Controllers\Admin\SettlementController::class, 'index'])->name('settlements');
    Route::get('/shorts', [ShortsAdminController::class, 'index'])->name('shorts.index');
    Route::post('/shorts/{short}/approve', [ShortsAdminController::class, 'approve'])->name('shorts.approve');
    Route::post('/shorts/{short}/reject', [ShortsAdminController::class, 'reject'])->name('shorts.reject');
    Route::post('/shorts/{short}/manual-boost', [ShortsAdminController::class, 'manualBoost'])->name('shorts.manual_boost');
    Route::delete('/shorts/{short}', [ShortsAdminController::class, 'destroy'])->name('shorts.destroy');

    // Trust Moderation, Promotions & Audit Logs (Phase 10)
    Route::get('/reports', [\App\Http\Controllers\AdminController::class, 'reports'])->name('reports.index');
    Route::post('/reports/{report}/resolve', [\App\Http\Controllers\AdminController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('/promotions', [\App\Http\Controllers\AdminController::class, 'promotions'])->name('promotions.index');
    Route::post('/promotions', [\App\Http\Controllers\AdminController::class, 'storePromotion'])->name('promotions.store');
    Route::post('/promotions/{promotion}/toggle', [\App\Http\Controllers\AdminController::class, 'togglePromotion'])->name('promotions.toggle');
    Route::get('/audit-logs', [\App\Http\Controllers\AdminController::class, 'auditLogs'])->name('audit_logs.index');
    Route::get('/diagnostics', [\App\Http\Controllers\AdminController::class, 'diagnostics'])->name('diagnostics');
    Route::post('/diagnostics/reconcile', [\App\Http\Controllers\AdminController::class, 'reconcile'])->name('diagnostics.reconcile');

    // Session Login/Logout Audit & MasterAdmin Chat/Presence Automation
    Route::prefix('session-activity')->name('session_activity.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'index'])->name('index');
        Route::post('/toggle-logging', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'toggleSessionLogging'])->name('toggle_logging');
        Route::post('/toggle-presence', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'togglePresenceCycle'])->name('toggle_presence');
        Route::post('/toggle-auto-message', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'toggleAutoMessage'])->name('toggle_auto_message');
        Route::post('/settings', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'updateSettings'])->name('settings');
        Route::post('/send-now', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'sendAutoMessageNow'])->name('send_now');
        Route::post('/close-stale', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'closeStaleSessions'])->name('close_stale');
        Route::post('/logs/{sessionLog}/close', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'closeSingleSession'])->name('close_one');
        Route::get('/export-chat', [\App\Http\Controllers\Admin\SessionAutomationController::class, 'exportSafiyaChat'])->name('export_chat');
    });

    // Navigation & Mobile App Drawer Studio
    Route::get('/navigation', [\App\Http\Controllers\Admin\NavigationController::class, 'index'])->name('navigation.index');
    Route::get('/navigation/{item}', fn() => redirect()->route('admin.navigation.index'));
    Route::post('/navigation', [\App\Http\Controllers\Admin\NavigationController::class, 'store'])->name('navigation.store');
    Route::put('/navigation/{item}', [\App\Http\Controllers\Admin\NavigationController::class, 'update'])->name('navigation.update');
    Route::delete('/navigation/{item}', [\App\Http\Controllers\Admin\NavigationController::class, 'destroy'])->name('navigation.destroy');
    Route::post('/navigation/reorder', [\App\Http\Controllers\Admin\NavigationController::class, 'reorder'])->name('navigation.reorder');
    Route::post('/navigation/reset-defaults', [\App\Http\Controllers\Admin\NavigationController::class, 'resetDefaults'])->name('navigation.reset');

    // Floating 6-in-1 Radial Launcher Studio
    Route::get('/floating-launcher', [\App\Http\Controllers\Admin\FloatingLauncherController::class, 'index'])->name('floating_launcher.index');
    Route::post('/floating-launcher', [\App\Http\Controllers\Admin\FloatingLauncherController::class, 'save'])->name('floating_launcher.save');
    Route::post('/floating-launcher/reset', [\App\Http\Controllers\Admin\FloatingLauncherController::class, 'resetDefaults'])->name('floating_launcher.reset');

    // Storefront Theme Marketplace Administration (61 Themes, Individual Pricing, Manual WhatsApp Payment Verification, Entitlements & Audit)
    Route::prefix('themes')->name('themes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'index'])->name('index');
        Route::post('/import', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'importZip'])->name('import');
        Route::post('/bulk-update', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'bulkUpdate'])->name('bulk_update');
        Route::post('/categories', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/subcategories', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'storeSubcategory'])->name('subcategories.store');
        Route::put('/subcategories/{subcategory}', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'updateSubcategory'])->name('subcategories.update');
        Route::delete('/subcategories/{subcategory}', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'destroySubcategory'])->name('subcategories.destroy');
        Route::put('/catalogue/{theme}', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'updateTheme'])->name('catalogue.update');
        Route::delete('/catalogue/{theme}', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'destroyTheme'])->name('catalogue.destroy');
        Route::get('/{themeId}/preview', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'previewTheme'])->name('preview');
        Route::get('/{themeId}/preview-frame', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'previewThemeFrame'])->name('preview_frame');
        Route::post('/settings', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'updateSettings'])->name('settings.update');

        Route::get('/requests', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'requests'])->name('requests');
        Route::post('/requests/{themeRequest}/status', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'updateRequestStatus'])->name('requests.status');
        Route::post('/requests/{themeRequest}/confirm-payment', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'confirmPayment'])->name('requests.confirm_payment');
        Route::post('/requests/{themeRequest}/grant', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'grantFromRequest'])->name('requests.grant');
        Route::post('/requests/{themeRequest}/decline', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'declineRequest'])->name('requests.decline');

        Route::get('/entitlements', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'entitlements'])->name('entitlements');
        Route::post('/entitlements/direct-grant', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'directGrant'])->name('entitlements.direct_grant');
        Route::post('/entitlements/{entitlement}/revoke', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'revokeEntitlement'])->name('entitlements.revoke');

        Route::get('/audit', [\App\Http\Controllers\Admin\ThemeManagementController::class, 'auditLogs'])->name('audit');
    });

    // Vendor Management: Verification, Manual Subscriptions, Plans, Commissions & Expiry Automation
    Route::prefix('vendor-management')->name('vendor_management.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\VendorManagementController::class, 'index'])->name('index');
        Route::get('/overview', [\App\Http\Controllers\Admin\VendorManagementController::class, 'overview'])->name('overview');
        Route::get('/vendors/{vendor}', [\App\Http\Controllers\Admin\VendorManagementController::class, 'show'])->name('show');
        Route::post('/vendors/{vendor}/verification', [\App\Http\Controllers\Admin\VendorManagementController::class, 'updateVerification'])->name('verification.update');
        Route::post('/vendors/{vendor}/assign-plan', [\App\Http\Controllers\Admin\VendorManagementController::class, 'assignPlan'])->name('assign_plan');

        Route::post('/subscriptions/{subscription}/payment', [\App\Http\Controllers\Admin\VendorManagementController::class, 'recordPayment'])->name('subscriptions.payment');
        Route::post('/subscriptions/{subscription}/activate', [\App\Http\Controllers\Admin\VendorManagementController::class, 'activateSubscription'])->name('subscriptions.activate');
        Route::post('/subscriptions/{subscription}/renew', [\App\Http\Controllers\Admin\VendorManagementController::class, 'renewSubscription'])->name('subscriptions.renew');
        Route::post('/subscriptions/{subscription}/suspend', [\App\Http\Controllers\Admin\VendorManagementController::class, 'suspendSubscription'])->name('subscriptions.suspend');
        Route::post('/subscriptions/{subscription}/cancel', [\App\Http\Controllers\Admin\VendorManagementController::class, 'cancelSubscription'])->name('subscriptions.cancel');
        Route::post('/subscriptions/{subscription}/apply-latest-version', [\App\Http\Controllers\Admin\VendorManagementController::class, 'applyLatestVersion'])->name('subscriptions.apply_version');

        Route::get('/leads', [\App\Http\Controllers\Admin\VendorManagementController::class, 'leads'])->name('leads');
        Route::post('/leads', [\App\Http\Controllers\Admin\VendorManagementController::class, 'storeLead'])->name('leads.store');
        Route::put('/leads/{lead}', [\App\Http\Controllers\Admin\VendorManagementController::class, 'updateLead'])->name('leads.update');

        Route::get('/plans', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'plans'])->name('plans');
        Route::post('/plans', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'storePlan'])->name('plans.store');
        Route::put('/plans/{plan}', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'updatePlan'])->name('plans.update');
        Route::post('/plans/{plan}/duplicate', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'duplicatePlan'])->name('plans.duplicate');
        Route::post('/plans/{plan}/archive', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'archivePlan'])->name('plans.archive');

        Route::get('/commissions', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'commissions'])->name('commissions');
        Route::post('/commission-rules', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'storeCommissionRule'])->name('commission_rules.store');
        Route::post('/commission-rules/{rule}/toggle', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'toggleCommissionRule'])->name('commission_rules.toggle');
        Route::post('/order-commissions/{orderCommission}/override', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'overrideOrderCommission'])->name('order_commissions.override');
        Route::get('/commissions/export', [\App\Http\Controllers\Admin\PlanAndCommissionController::class, 'exportCommissionsCsv'])->name('commissions.export');

        Route::get('/history', [\App\Http\Controllers\Admin\VendorManagementController::class, 'history'])->name('history');
        Route::post('/renewal-requests/{renewalRequest}/resolve', [\App\Http\Controllers\Admin\VendorManagementController::class, 'resolveRenewalRequest'])->name('renewal_requests.resolve');
        Route::post('/renewal-requests/{renewalRequest}/reply', [\App\Http\Controllers\Admin\VendorManagementController::class, 'replyRenewalRequest'])->name('renewal_requests.reply');
        Route::post('/renewal-requests/{renewalRequest}/reject', [\App\Http\Controllers\Admin\VendorManagementController::class, 'rejectRenewalRequest'])->name('renewal_requests.reject');
        Route::post('/renewal-requests/{renewalRequest}/approve-renew', [\App\Http\Controllers\Admin\VendorManagementController::class, 'approveRenewRenewalRequest'])->name('renewal_requests.approve_renew');

        Route::get('/automation', [\App\Http\Controllers\Admin\VendorManagementController::class, 'automation'])->name('automation');
        Route::post('/automation/settings', [\App\Http\Controllers\Admin\VendorManagementController::class, 'updateAutomationSettings'])->name('automation.settings');
        Route::post('/automation/run-now', [\App\Http\Controllers\Admin\VendorManagementController::class, 'runExpiryNow'])->name('automation.run_now');

        Route::get('/reports', [\App\Http\Controllers\Admin\VendorManagementController::class, 'reports'])->name('reports');
        Route::get('/reports/export', [\App\Http\Controllers\Admin\VendorManagementController::class, 'exportReportsCsv'])->name('reports.export');
    });
});

// PhonePe Gateway Callback & S2S Webhook
Route::match(['get', 'post'], '/payment/phonepe/callback/{order}', [\App\Http\Controllers\PaymentController::class, 'callback'])->name('payment.phonepe.callback');
Route::post('/webhooks/phonepe', [\App\Http\Controllers\Webhook\PhonePeWebhookController::class, 'handle'])->name('webhook.phonepe');

// Dynamic Category Attributes & Vertical Blueprints API
Route::get('/api/vendor/category-attributes', [\App\Http\Controllers\Api\CategoryAttributeController::class, 'show']);
Route::get('/api/vendor/category-attributes.php', [\App\Http\Controllers\Api\CategoryAttributeController::class, 'show']);

// Logistics Tracking Webhook (clean URL without prohibited keywords)
Route::post('/delivery-status', [\App\Http\Controllers\Webhook\ShiprocketWebhookController::class, 'handle'])->name('delivery.status');
Route::post('/webhook/shiprocket', [\App\Http\Controllers\Webhook\ShiprocketWebhookController::class, 'handle'])->name('webhook.shiprocket');

// REMOVED: /setup-database route (security risk — use: php artisan migrate --force && php artisan db:seed --force)

// Dynamic Fallback Storage Route for environments where symlink() is disabled
Route::get('/storage/{path}', function ($path) {
    $normalized = ltrim(str_replace('\\', '/', (string) $path), '/');
    if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..') || preg_match('#(^|/)\.#', $normalized)) {
        abort(404);
    }

    $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
    $blockedExts = ['php', 'phtml', 'phar', 'env', 'htaccess', 'sh', 'bat', 'exe', 'sql', 'sqlite'];
    if (in_array($ext, $blockedExts, true)) {
        abort(404);
    }

    foreach ([storage_path('app/public'), public_path('storage'), base_path('storage')] as $candidateRoot) {
        $storageRoot = @realpath($candidateRoot);
        $source = $storageRoot ? @realpath($storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized)) : false;
        if ($source && is_file($source) && str_starts_with($source, $storageRoot . DIRECTORY_SEPARATOR)) {
            k71_sync_public_storage($normalized);
            return response()->file($source);
        }
    }

    // 2. Return product placeholder SVG if file is missing (never cache placeholder)
    $placeholder = public_path('images/product-placeholder.svg');
    if (file_exists($placeholder)) {
        return response()->file($placeholder, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    abort(404);
})->where('path', '.*');

// Feasto 10-Minute Blinkit-Speed Hyperlocal Commerce
Route::get('/feasto', [\App\Http\Controllers\FeastoController::class, 'index'])->name('feasto.index');
Route::get('/feasto/eta', [\App\Http\Controllers\FeastoController::class, 'estimateEta'])->name('feasto.eta');
Route::get('/feato', [\App\Http\Controllers\FeastoController::class, 'index'])->name('feato.index');

// Earn on K71 by Delivery Partner Fleet
Route::get('/delivery-partner', [\App\Http\Controllers\DeliveryPartnerController::class, 'showOnboarding'])->name('delivery.onboarding');
Route::post('/delivery-partner', [\App\Http\Controllers\DeliveryPartnerController::class, 'register'])->name('delivery.register');
Route::get('/delivery/onboarding', [\App\Http\Controllers\DeliveryPartnerController::class, 'showOnboarding']);
Route::post('/delivery/onboarding', [\App\Http\Controllers\DeliveryPartnerController::class, 'register']);
Route::get('/delivery/dashboard', [\App\Http\Controllers\DeliveryPartnerController::class, 'dashboard'])->name('delivery.dashboard');
Route::post('/delivery/location', [\App\Http\Controllers\DeliveryPartnerController::class, 'updateLocation'])->name('delivery.location');
Route::post('/delivery/pricing', [\App\Http\Controllers\DeliveryPartnerController::class, 'updatePricing'])->name('delivery.pricing');
Route::get('/delivery/check-assignments', [\App\Http\Controllers\DeliveryPartnerController::class, 'checkNewAssignments'])->name('delivery.check_assignments');
Route::post('/delivery/assignments/{assignment}/accept', [\App\Http\Controllers\DeliveryPartnerController::class, 'acceptAssignment'])->name('delivery.assignments.accept');
Route::post('/delivery/assignments/{assignment}/pickup', [\App\Http\Controllers\DeliveryPartnerController::class, 'pickupAssignment'])->name('delivery.assignments.pickup');
Route::post('/delivery/assignments/{assignment}/deliver', [\App\Http\Controllers\DeliveryPartnerController::class, 'deliverAssignment'])->name('delivery.assignments.deliver');
Route::post('/delivery/assignments/{assignment}/fail', [\App\Http\Controllers\DeliveryPartnerController::class, 'failAssignment'])->name('delivery.assignments.fail');




