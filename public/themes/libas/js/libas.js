/* K71 Theme: Libas Plum interactions (countdown, drawer, search, variant select, quick add) */
(function () {
    'use strict';

    // 1. Live Flash Sale Countdown (5h 12m rolling session timer)
    function initCountdown() {
        var boxH = document.getElementById('lb-cd-h');
        var boxM = document.getElementById('lb-cd-m');
        var boxS = document.getElementById('lb-cd-s');
        if (!boxH || !boxM || !boxS) return;

        var key = 'lb_flash_end_v1';
        var end = Number(sessionStorage.getItem(key) || 0);
        var now = Date.now();
        if (!end || end <= now) {
            end = now + (5 * 3600 + 12 * 60 + 40) * 1000;
            try { sessionStorage.setItem(key, String(end)); } catch (e) {}
        }

        function tick() {
            var diff = Math.max(0, Math.floor((end - Date.now()) / 1000));
            var h = Math.floor(diff / 3600);
            var m = Math.floor((diff % 3600) / 60);
            var s = diff % 60;
            boxH.textContent = String(h).padStart(2, '0');
            boxM.textContent = String(m).padStart(2, '0');
            boxS.textContent = String(s).padStart(2, '0');
        }
        tick();
        setInterval(tick, 1000);
    }

    // 2. Slide-out Navigation Drawer & Search Toggle
    function initChrome() {
        var openMenu = document.querySelectorAll('[data-lb-menu-open]');
        var closeMenu = document.querySelectorAll('[data-lb-menu-close]');
        var drawer = document.getElementById('lb-drawer');
        var backdrop = document.getElementById('lb-drawer-backdrop');

        function setDrawer(open) {
            if (!drawer || !backdrop) return;
            drawer.classList.toggle('is-open', open);
            backdrop.classList.toggle('is-open', open);
            document.body.style.overflow = open ? 'hidden' : '';
        }

        openMenu.forEach(function (btn) {
            btn.addEventListener('click', function () { setDrawer(true); });
        });
        closeMenu.forEach(function (btn) {
            btn.addEventListener('click', function () { setDrawer(false); });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setDrawer(false);
        });

        var searchBtn = document.querySelector('[data-lb-search-toggle]');
        var searchBar = document.getElementById('lb-search-bar');
        if (searchBtn && searchBar) {
            searchBtn.addEventListener('click', function () {
                searchBar.classList.toggle('is-open');
                if (searchBar.classList.contains('is-open')) {
                    var input = searchBar.querySelector('input');
                    if (input) input.focus();
                }
            });
        }
    }

    // 3. Toast helper
    function showToast(msg) {
        var el = document.getElementById('lb-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._timer);
        el._timer = setTimeout(function () {
            el.classList.remove('is-show');
        }, 2600);
    }

    // 4. Add to Cart helper (real K71 cart endpoint)
    function initAddToCart() {
        var root = document.querySelector('.lb-root');
        var csrf = (root && root.dataset.csrf) || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
        var cartUrl = (root && root.dataset.cartUrl) || '';

        document.querySelectorAll('[data-lb-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var isDemo = btn.dataset.demo === '1';
                var productId = btn.dataset.productId;
                var variantId = btn.dataset.variantId || null;

                if (isDemo || !cartUrl || !productId) {
                    showToast('Added to bag (demo preview)');
                    return;
                }

                var orig = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'ADDING...';

                fetch(cartUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({
                        product_id: Number(productId),
                        variant_id: variantId ? Number(variantId) : null,
                        quantity: 1
                    })
                })
                .then(function (r) { return r.json().catch(function () { return {}; }); })
                .then(function (data) {
                    showToast((data && data.message) || 'Added to your bag!');
                    var badges = document.querySelectorAll('[data-lb-cart-count]');
                    if (data && typeof data.cart_count !== 'undefined') {
                        badges.forEach(function (b) { b.textContent = String(data.cart_count); });
                    }
                })
                .catch(function () {
                    showToast('Could not add item. Please try again.');
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.textContent = orig;
                });
            });
        });
    }

    // 5. PDP Variant Selector
    function initVariantSelect() {
        var opts = document.querySelectorAll('[data-lb-variant]');
        var atcBtn = document.getElementById('lb-pdp-atc-btn');
        var priceEl = document.getElementById('lb-pdp-price-val');
        if (!opts.length) return;

        opts.forEach(function (opt) {
            opt.addEventListener('click', function () {
                opts.forEach(function (o) { o.classList.remove('is-selected'); });
                opt.classList.add('is-selected');
                if (atcBtn) {
                    atcBtn.dataset.variantId = opt.dataset.variant || '';
                }
                if (priceEl && opt.dataset.price) {
                    priceEl.textContent = opt.dataset.price;
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initCountdown();
        initChrome();
        initAddToCart();
        initVariantSelect();
    });
})();
