(function () {
    'use strict';

    // Lightweight volumetric dust-mote particle field matching theinfinitysocks.com
    function initDust() {
        var canvas = document.getElementById('inf-dust-canvas');
        if (!canvas || !canvas.getContext) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var ctx = canvas.getContext('2d');
        var w = 0, h = 0, motes = [];
        function resize() {
            w = canvas.width = canvas.offsetWidth || window.innerWidth;
            h = canvas.height = canvas.offsetHeight || window.innerHeight;
        }
        resize();
        window.addEventListener('resize', resize);
        for (var i = 0; i < 42; i++) {
            motes.push({
                x: Math.random() * w,
                y: Math.random() * h,
                r: 0.8 + Math.random() * 1.9,
                vx: (Math.random() - 0.5) * 0.25,
                vy: -0.15 - Math.random() * 0.3,
                a: 0.18 + Math.random() * 0.5
            });
        }
        function frame() {
            ctx.clearRect(0, 0, w, h);
            for (var j = 0; j < motes.length; j++) {
                var m = motes[j];
                m.x += m.vx;
                m.y += m.vy;
                if (m.y < -10) { m.y = h + 10; m.x = Math.random() * w; }
                if (m.x < -10) m.x = w + 10;
                if (m.x > w + 10) m.x = -10;
                ctx.beginPath();
                ctx.arc(m.x, m.y, m.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(240, 227, 204, ' + m.a + ')';
                ctx.fill();
            }
            requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    function toast(msg) {
        var el = document.getElementById('inf-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2400);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initDust();
        var root = document.querySelector('.inf-root');
        var csrf = (root && root.dataset.csrf) || '';
        var cartUrl = (root && root.dataset.cartUrl) || '';
        var checkoutUrl = (root && root.dataset.checkoutUrl) || '';

        document.querySelectorAll('[data-inf-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.dataset.demo === '1' || !cartUrl || !btn.dataset.productId) {
                    toast('Added to court bag (demo preview)');
                    return;
                }
                var t = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'ADDING…';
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
                          document.querySelectorAll('[data-inf-bag]').forEach(function (c) { c.textContent = String(d.cart_count); });
                      }
                      if (btn.dataset.buyNow === '1' && checkoutUrl) {
                          window.location.href = checkoutUrl;
                          return;
                      }
                      toast((d && d.message) || 'ADDED TO BAG');
                  }).finally(function () { btn.disabled = false; btn.textContent = t; });
            });
        });

        document.querySelectorAll('[data-inf-variant]').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('[data-inf-variant]').forEach(function (x) { x.classList.remove('is-on'); });
                b.classList.add('is-on');
                document.querySelectorAll('[data-inf-atc]').forEach(function (a) { a.dataset.variantId = b.dataset.infVariant || ''; });
                var pe = document.getElementById('inf-pdp-price');
                if (pe && b.dataset.price) pe.textContent = b.dataset.price;
            });
        });
    });
})();
