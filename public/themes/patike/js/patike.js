(function () {
    'use strict';
    function toast(msg) {
        var el = document.getElementById('pt-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2400);
    }
    document.addEventListener('DOMContentLoaded', function () {
        var ov = document.getElementById('pt-menu-overlay');
        document.querySelectorAll('[data-pt-menu-open]').forEach(function (b) {
            b.addEventListener('click', function () { if (ov) ov.classList.add('is-open'); });
        });
        document.querySelectorAll('[data-pt-menu-close]').forEach(function (b) {
            b.addEventListener('click', function () { if (ov) ov.classList.remove('is-open'); });
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ov) ov.classList.remove('is-open'); });

        var root = document.querySelector('.pt-root');
        var csrf = (root && root.dataset.csrf) || '';
        var cartUrl = (root && root.dataset.cartUrl) || '';

        document.querySelectorAll('[data-pt-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.dataset.demo === '1' || !cartUrl || !btn.dataset.productId) {
                    toast('Added to bag (demo preview)');
                    return;
                }
                var t = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Adding…';
                fetch(cartUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({
                        product_id: Number(btn.dataset.productId),
                        variant_id: btn.dataset.variantId ? Number(btn.dataset.variantId) : null,
                        quantity: 1
                    })
                }).then(function (r) { return r.json().catch(function () { return {}; }); })
                  .then(function (d) {
                      if (d && typeof d.cart_count !== 'undefined') {
                          document.querySelectorAll('[data-pt-bag-count]').forEach(function (c) { c.textContent = String(d.cart_count); });
                      }
                      toast((d && d.message) || 'Added to bag');
                  }).finally(function () { btn.disabled = false; btn.textContent = t; });
            });
        });

        document.querySelectorAll('[data-pt-variant]').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('[data-pt-variant]').forEach(function (x) { x.classList.remove('is-on'); });
                b.classList.add('is-on');
                var atc = document.getElementById('pt-pdp-atc');
                if (atc) atc.dataset.variantId = b.dataset.ptVariant || '';
                var pe = document.getElementById('pt-pdp-price');
                if (pe && b.dataset.price) pe.textContent = b.dataset.price;
            });
        });
    });
})();
