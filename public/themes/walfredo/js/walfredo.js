/* K71 Theme: Walfredo Cloud interactive JS (cart add, variant pills, gallery thumbs, toast) */
(function () {
    'use strict';

    function showToast(msg) {
        var el = document.getElementById('wf-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2500);
    }

    function initAddToCart() {
        var root = document.querySelector('.wf-root');
        var csrf = (root && root.dataset.csrf) || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
        var cartUrl = (root && root.dataset.cartUrl) || '';

        document.querySelectorAll('[data-wf-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var isDemo = btn.dataset.demo === '1';
                var productId = btn.dataset.productId;
                var variantId = btn.dataset.variantId || null;
                var buyNow = btn.dataset.buyNow === '1';
                var checkoutUrl = (root && root.dataset.checkoutUrl) || '';

                if (isDemo || !cartUrl || !productId) {
                    showToast('Added to cart (demo preview)!');
                    return;
                }

                var orig = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Adding...';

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
                    if (data && typeof data.cart_count !== 'undefined') {
                        document.querySelectorAll('[data-wf-cart-count]').forEach(function (c) {
                            c.textContent = String(data.cart_count);
                        });
                    }
                    if (buyNow && checkoutUrl) {
                        window.location.href = checkoutUrl;
                        return;
                    }
                    showToast((data && data.message) || 'Pair added to your cart!');
                })
                .catch(function () {
                    showToast('Could not add item. Try again.');
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.textContent = orig;
                });
            });
        });
    }

    function initPdpGalleryAndVariants() {
        var mainImg = document.getElementById('wf-pdp-main-img');
        document.querySelectorAll('[data-wf-thumb]').forEach(function (t) {
            t.addEventListener('click', function () {
                document.querySelectorAll('[data-wf-thumb]').forEach(function (x) { x.classList.remove('is-on'); });
                t.classList.add('is-on');
                if (mainImg && t.dataset.wfThumb) {
                    mainImg.src = t.dataset.wfThumb;
                }
            });
        });

        var priceEl = document.getElementById('wf-pdp-price-val');
        document.querySelectorAll('[data-wf-variant]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('[data-wf-variant]').forEach(function (x) { x.classList.remove('is-on'); });
                btn.classList.add('is-on');
                document.querySelectorAll('[data-wf-atc]').forEach(function (a) {
                    a.dataset.variantId = btn.dataset.wfVariant || '';
                });
                if (priceEl && btn.dataset.price) {
                    priceEl.textContent = btn.dataset.price;
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initAddToCart();
        initPdpGalleryAndVariants();
    });
})();
