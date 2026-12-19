/* K71 Shared Cart & Variant Adapter for Studio-Inspired Storefronts (no visual styling) */
(function () {
    'use strict';

    function toast(msg) {
        var el = document.querySelector('[data-k71-toast]');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2400);
    }

    document.addEventListener('click', function (e) {
        var vBtn = e.target.closest('[data-k71-variant]');
        if (vBtn) {
            var group = vBtn.closest('[data-k71-variant-group]') || document;
            group.querySelectorAll('[data-k71-variant]').forEach(function (b) { b.classList.remove('is-active'); });
            vBtn.classList.add('is-active');
            var atc = document.querySelector('[data-k71-pdp-atc]');
            if (atc) atc.dataset.variantId = vBtn.dataset.variantId || '';
            var pEl = document.querySelector('[data-k71-pdp-price]');
            if (pEl && vBtn.dataset.price) pEl.textContent = vBtn.dataset.price;
            return;
        }

        var btn = e.target.closest('[data-k71-atc]');
        if (!btn) return;
        var root = btn.closest('[data-k71-cart-url]') || document.querySelector('[data-k71-cart-url]');
        var cartUrl = root ? root.dataset.k71CartUrl : '';
        var csrf = root ? root.dataset.k71Csrf : '';
        var pid = btn.dataset.productId;
        var vid = btn.dataset.variantId || null;
        var isDemo = btn.dataset.demo === '1';

        if (isDemo || !cartUrl || !pid) {
            toast('Added to bag (preview)');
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
                product_id: Number(pid),
                variant_id: vid ? Number(vid) : null,
                quantity: 1
            })
        })
        .then(function (r) { return r.json().catch(function () { return {}; }); })
        .then(function (d) {
            toast((d && d.message) || 'Added to bag');
            if (d && typeof d.cart_count !== 'undefined') {
                document.querySelectorAll('[data-k71-bag-count]').forEach(function (el) {
                    el.textContent = String(d.cart_count);
                });
            }
        })
        .catch(function () { toast('Could not add item'); })
        .finally(function () {
            btn.disabled = false;
            btn.textContent = orig;
        });
    });
})();
