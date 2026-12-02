<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site Identity
    |--------------------------------------------------------------------------
    */
    'name' => env('MARKETPLACE_NAME', 'K71'),
    'tagline' => env('MARKETPLACE_TAGLINE', "Unified Creative Agency & Multi-Vertical Super-Platform"),
    'domain' => env('MARKETPLACE_DOMAIN', 'marblemandi.org'),
    'contact_email' => env('MARKETPLACE_CONTACT_EMAIL', 'crab.hashir@gmail.com'),
    'contact_phone' => env('MARKETPLACE_CONTACT_PHONE', '+91 95493 11580'),
    'logo' => env('MARKETPLACE_LOGO', '/images/k71-logo.png'),
    'favicon' => env('MARKETPLACE_FAVICON', '/favicon.ico'),

    /*
    |--------------------------------------------------------------------------
    | Subdomain / Path Tenancy
    |--------------------------------------------------------------------------
    */
    'use_subdomains' => env('MARKETPLACE_USE_SUBDOMAINS', true),
    'storefront_path_prefix' => 's', // used when subdomains are off: /s/{shop-slug}

    /*
    |--------------------------------------------------------------------------
    | Reserved Subdomains (system-level, non-editable)
    |--------------------------------------------------------------------------
    | Admin-managed blocklist is stored in the `reserved_slugs` DB table.
    */
    'reserved_subdomains' => [
        'www', 'admin', 'api', 'app', 'mail', 'ftp', 'cpanel', 'support',
        'help', 'blog', 'shop', 'store', 'stores', 'dashboard', 'login',
        'register', 'cdn', 'static', 'assets', 'billing', 'staging', 'dev',
        'test', 'vendor', 'vendors', 'seller', 'sellers', 'account', 'my',
        'checkout', 'cart', 'search', 'category', 'categories', 'product',
        'products', 'order', 'orders', 'payment', 'payments', 'page',
        'pages', 'sitemap', 'feed', 'rss', 'robots', 'styleguide',
        'notifications', 'settings', 'profile', 'wishlist', 'auth',
        'oauth', 'callback', 'verify', 'reset', 'confirm',
    ],

    /*
    |--------------------------------------------------------------------------
    | Shop Slug Rules
    |--------------------------------------------------------------------------
    */
    'slug' => [
        'min_length' => 3,
        'max_length' => 30,
        'pattern' => '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', // no leading/trailing/consecutive hyphens
        'deleted_hold_days' => 90, // days a deleted vendor's slug is reserved
        'reservation_hours' => 24, // hours slug is held during email verification
    ],

    /*
    |--------------------------------------------------------------------------
    | Vendor Settings
    |--------------------------------------------------------------------------
    */
    'vendor' => [
        'auto_approve' => env('MARKETPLACE_AUTO_APPROVE_VENDORS', true),
        'product_approval_required' => env('MARKETPLACE_PRODUCT_APPROVAL', false),
        'max_images_per_product' => 10,
        'max_image_size_kb' => 5120, // 5MB
        'allowed_image_types' => ['jpeg', 'jpg', 'png', 'webp'],
        'default_processing_days' => 3,
        'default_return_window_days' => 7,
        'default_low_stock_threshold' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment
    |--------------------------------------------------------------------------
    */
    'payment' => [
        'default_driver' => env('PAYMENT_DRIVER', 'upi_direct'),
        'cod_enabled' => env('PAYMENT_COD_ENABLED', false),
        'upi_apps' => [
            'phonepe' => [
                'name' => 'PhonePe',
                'scheme' => 'phonepe://pay',
                'icon' => '/images/upi/phonepe.svg',
            ],
            'googlepay' => [
                'name' => 'Google Pay',
                'scheme' => 'tez://upi/pay',
                'icon' => '/images/upi/googlepay.svg',
            ],
            'paytm' => [
                'name' => 'Paytm',
                'scheme' => 'paytmmp://pay',
                'icon' => '/images/upi/paytm.svg',
            ],
            'generic' => [
                'name' => 'Any UPI App',
                'scheme' => 'upi://pay',
                'icon' => '/images/upi/upi.svg',
            ],
        ],
        'payment_deadline_minutes' => 30,
        'verification_deadline_hours' => 48,
        'utr_pattern' => '/^\d{12}$/', // 12-digit UTR
    ],

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    */
    'orders' => [
        'number_prefix' => 'MP',
        'stock_reservation_minutes' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | OTP Configuration
    |--------------------------------------------------------------------------
    */
    'otp' => [
        'length' => 6,
        'expiry_minutes' => 10,
        'max_attempts' => 5,
        'lockout_minutes' => 15,
        'resend_cooldown_seconds' => 60,
        'max_resend_per_hour' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | GST / Tax
    |--------------------------------------------------------------------------
    */
    'tax' => [
        'default_gst_rate' => 5.00,
        'gst_rates' => [0, 5, 12, 18, 28], // valid GST slab rates
        'marketplace_state_code' => env('MARKETPLACE_STATE_CODE', '27'), // Maharashtra default
    ],

    /*
    |--------------------------------------------------------------------------
    | SEO Defaults
    |--------------------------------------------------------------------------
    */
    'seo' => [
        'title_suffix' => env('MARKETPLACE_NAME', 'K71'),
        'default_description' => 'Shop & source across K71 Multi-Category Marketplace: Fashion, Footwear, Kirana, Electronics, Food, Doorstep Services, Certified Pre-Owned, and Industrial Marble & Machinery RFQs.',
        'og_image' => '/images/og-default.jpg',
        'canonical_domain' => env('MARKETPLACE_DOMAIN', 'marblemandi.org'),
        'google_analytics_id' => env('GOOGLE_ANALYTICS_ID', ''),
        'google_search_console_id' => env('GOOGLE_SEARCH_CONSOLE_ID', ''),
        'meta_pixel_id' => env('META_PIXEL_ID', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recaptcha / Turnstile
    |--------------------------------------------------------------------------
    */
    'captcha' => [
        'driver' => env('CAPTCHA_DRIVER', 'recaptcha'), // recaptcha | turnstile | none
        'recaptcha_site_key' => env('RECAPTCHA_SITE_KEY', ''),
        'recaptcha_secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
        'turnstile_site_key' => env('TURNSTILE_SITE_KEY', ''),
        'turnstile_secret_key' => env('TURNSTILE_SECRET_KEY', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Display / Locale
    |--------------------------------------------------------------------------
    */
    'currency' => 'INR',
    'currency_symbol' => '₹',
    'display_timezone' => 'Asia/Kolkata',

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    */
    'features' => [
        'reviews' => false,            // Phase 6 optional
        'wishlist_price_alerts' => false,
        'abandoned_cart_emails' => false,
        'vendor_chat' => false,
        'flash_sales' => false,
        'dark_mode' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | K71 Messages: Chat PIN Locks, WebRTC Calls & Private Call Recordings
    |--------------------------------------------------------------------------
    */
    'messages' => [
        'lock_unlock_ttl_seconds' => (int) env('CHAT_LOCK_UNLOCK_TTL_SECONDS', 900),
        'lock_max_attempts' => (int) env('CHAT_LOCK_MAX_ATTEMPTS', 5),
        'lock_cooldown_seconds' => (int) env('CHAT_LOCK_COOLDOWN_SECONDS', 60),
        'call_ring_timeout_seconds' => (int) env('CHAT_CALL_RING_TIMEOUT_SECONDS', 45),
        'recording_policy' => env('CALL_RECORDING_POLICY', 'server_archive'),
        'recording_storage_disk' => env('CALL_RECORDING_DISK', 'local'),
        'recording_retention_days' => (int) env('CALL_RECORDING_RETENTION_DAYS', 90),
        'recording_max_mb' => (int) env('CALL_RECORDING_MAX_MB', 250),
        'recording_chunk_max_mb' => (int) env('CALL_RECORDING_CHUNK_MAX_MB', 8),
        'recording_upload_ttl_hours' => (int) env('CALL_RECORDING_UPLOAD_TTL_HOURS', 6),
        'webrtc' => [
            'stun_urls' => array_values(array_filter(array_map('trim', explode(',', (string) env('WEBRTC_STUN_URLS', 'stun:stun.l.google.com:19302,stun:stun1.l.google.com:19302,stun:stun2.l.google.com:19302,stun:stun.cloudflare.com:3478'))))),
            'turn_url' => env('WEBRTC_TURN_URL', ''),
            'turn_username' => env('WEBRTC_TURN_USERNAME', ''),
            'turn_credential' => env('WEBRTC_TURN_CREDENTIAL', ''),
        ],
    ],

];
