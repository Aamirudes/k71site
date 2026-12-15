/**
 * ODALINE — Unified Single-Source Runway Progress & Commerce Controller
 * One scalar state (`progress`) drives all 8 models' CSS 3D depth variables,
 * the left/bottom product rail position, parallax, look counter roller, and bottom sheet.
 */
(function () {
  'use strict';

  function initOdaline(root) {
    if (!root || root.dataset.odInitialized === '1') return;
    root.dataset.odInitialized = '1';

    let payload = {};
    try {
      const jsonEl = document.getElementById('odaline-payload');
      payload = jsonEl ? JSON.parse(jsonEl.textContent || '{}') : {};
    } catch (e) {
      payload = {};
    }

    const looks = Array.isArray(payload.looks) ? payload.looks : [];
    const totalLooks = looks.length;
    if (totalLooks === 0) return;

    const initialIdx = Math.max(0, Math.min(totalLooks - 1, Number(payload.initial_index ?? 2)));
    const isDemo = Boolean(payload.is_demo);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const cartAddUrl = root.dataset.cartAddUrl || '/cart/add';
    const wishlistToggleUrl = root.dataset.wishlistToggleUrl || '/wishlist/toggle';
    const isAuthenticated = root.dataset.authenticated === '1';

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // DOM handles
    const stage = root.querySelector('[data-od-stage]');
    const modelEls = Array.from(root.querySelectorAll('[data-od-model]'));
    const railTrack = root.querySelector('[data-od-rail-track]');
    const mobileRail = root.querySelector('[data-od-mobile-rail]');
    const digitTens = root.querySelector('[data-od-digit-tens]');
    const digitOnes = root.querySelector('[data-od-digit-ones]');
    const dots = Array.from(root.querySelectorAll('[data-od-dot]'));
    const dragCursor = root.querySelector('[data-od-cursor]');

    const sheet = root.querySelector('[data-od-sheet]');
    const sheetBackdrop = root.querySelector('[data-od-sheet-backdrop]');
    const sheetTitle = root.querySelector('[data-od-sheet-title]');
    const sheetCaption = root.querySelector('[data-od-sheet-caption]');
    const sheetItems = root.querySelector('[data-od-sheet-items]');
    const buyCompleteBtn = root.querySelector('[data-od-buy-complete]');

    const navDrawer = root.querySelector('[data-od-drawer]');
    const navDrawerBackdrop = root.querySelector('[data-od-drawer-backdrop]');

    // Single source of truth state
    let progress = initialIdx;
    let targetProgress = initialIdx;
    let velocity = 0;
    let activeIdx = initialIdx;
    let isDragging = false;
    let startX = 0;
    let startY = 0;
    let lastX = 0;
    let pointerParallaxX = 0;
    let pointerParallaxY = 0;
    let rafId = null;

    // Wishlist memory
    let likedIds = new Set();
    try {
      const saved = JSON.parse(localStorage.getItem('k71_odaline_wishlist') || '[]');
      if (Array.isArray(saved)) saved.forEach((id) => likedIds.add(String(id)));
    } catch (_) {}

    function clampProgress(val) {
      return Math.max(0, Math.min(totalLooks - 1, val));
    }

    function escapeHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function getViewportMode() {
      const w = window.innerWidth;
      if (w >= 1100) return 'desktop';
      if (w >= 768) return 'tablet';
      return 'mobile';
    }

    function updateCounterDigits(indexZeroBased) {
      const num = indexZeroBased + 1;
      const tens = Math.floor(num / 10);
      const ones = num % 10;
      if (digitTens) digitTens.style.transform = `translateY(${-tens * 100}%)`;
      if (digitOnes) digitOnes.style.transform = `translateY(${-ones * 100}%)`;

      dots.forEach((dot, idx) => {
        dot.classList.toggle('is-active', idx === indexZeroBased);
        dot.setAttribute('aria-current', idx === indexZeroBased ? 'true' : 'false');
      });
    }

    function syncMobileRailScroll(indexZeroBased) {
      if (!mobileRail) return;
      const look = looks[indexZeroBased];
      if (!look || !look.products || !look.products.length) return;
      const firstId = String(look.products[0].id);
      const targetCard = mobileRail.querySelector(`[data-mobile-look="${indexZeroBased}"]`)
        || mobileRail.querySelector(`[data-prod-id="${firstId}"]`);
      if (targetCard && getViewportMode() === 'mobile') {
        mobileRail.scrollTo({
          left: Math.max(0, targetCard.offsetLeft - 8),
          behavior: prefersReducedMotion ? 'auto' : 'smooth',
        });
      }
    }

    function renderFrame() {
      const mode = getViewportMode();
      const maxVisibleBack = mode === 'desktop' ? 7.2 : (mode === 'tablet' ? 4.2 : 3.2);
      const stageW = stage ? stage.clientWidth : window.innerWidth;

      // Lazy preload active model and next 2 looks cleanly
      const preloadCenter = Math.round(progress);
      modelEls.forEach((el, idx) => {
        const img = el.querySelector('img');
        if (img && img.dataset.src && Math.abs(idx - preloadCenter) <= 3 && !img.src) {
          img.src = img.dataset.src;
        }
      });

      // Position each model from the single scalar `progress`
      for (let i = 0; i < modelEls.length; i++) {
        const el = modelEls[i];
        const depth = i - progress; // 0 = sharp foreground, >0 = receding behind, <0 = stepped past camera

        if (depth < -0.75 || depth > maxVisibleBack) {
          el.style.setProperty('--od-opacity', '0');
          el.style.setProperty('--od-z', '0');
          continue;
        }

        if (depth < 0) {
          // Glides past viewer toward front-left smoothly as you move forward
          const exitT = Math.abs(depth) / 0.75;
          const scale = 1 + exitT * 0.24;
          const tx = -exitT * stageW * 0.28 + pointerParallaxX * 14;
          const ty = exitT * 24 + pointerParallaxY * 8;
          const op = Math.max(0, 1 - exitT * 1.15);
          const blur = mode === 'mobile' ? 0 : exitT * 4;
          el.style.setProperty('--od-tx', `${tx.toFixed(1)}px`);
          el.style.setProperty('--od-ty', `${ty.toFixed(1)}px`);
          el.style.setProperty('--od-tz', `${(exitT * 160).toFixed(1)}px`);
          el.style.setProperty('--od-scale', scale.toFixed(4));
          el.style.setProperty('--od-opacity', op.toFixed(3));
          el.style.setProperty('--od-blur', `${blur.toFixed(2)}px`);
          el.style.setProperty('--od-bright', '1');
          el.style.setProperty('--od-fog', '0');
          el.style.setProperty('--od-z', '30');
          continue;
        }

        // Monotonic perspective decay converging smoothly toward a horizon vanishing point
        const scale = Math.pow(0.79, depth);
        const rightSpread = mode === 'desktop'
          ? (1 - Math.exp(-depth * 0.42)) * (stageW * 0.52)
          : (mode === 'tablet' ? (1 - Math.exp(-depth * 0.46)) * (stageW * 0.42) : (1 - Math.exp(-depth * 0.55)) * (stageW * 0.34));

        const horizonLift = mode === 'desktop'
          ? -depth * 18 - Math.pow(depth, 1.15) * 4
          : -depth * 14;

        const tz = -depth * 150;
        const opacity = depth <= 0.12
          ? 1
          : Math.max(0.08, 1 - Math.pow(depth / (maxVisibleBack + 0.4), 0.78) * 0.88);

        // Mobile performance rule: apply gaussian blur strictly to nearest 3 back models
        const rawBlur = mode === 'mobile'
          ? (depth <= 2.9 ? Math.min(5.5, depth * 1.9) : 0)
          : Math.min(11, Math.pow(depth, 1.15) * 1.85);

        const fogTint = Math.min(0.68, depth * 0.11);
        const bright = Math.max(0.82, 1 - depth * 0.025);
        const parallaxFactor = Math.max(0.18, 1 - depth * 0.12);
        const finalTx = rightSpread + pointerParallaxX * 14 * parallaxFactor;
        const finalTy = horizonLift + pointerParallaxY * 7 * parallaxFactor;

        el.style.setProperty('--od-tx', `${finalTx.toFixed(1)}px`);
        el.style.setProperty('--od-ty', `${finalTy.toFixed(1)}px`);
        el.style.setProperty('--od-tz', `${tz.toFixed(1)}px`);
        el.style.setProperty('--od-scale', scale.toFixed(4));
        el.style.setProperty('--od-opacity', opacity.toFixed(3));
        el.style.setProperty('--od-blur', `${rawBlur.toFixed(2)}px`);
        el.style.setProperty('--od-bright', bright.toFixed(3));
        el.style.setProperty('--od-fog', fogTint.toFixed(3));
        el.style.setProperty('--od-z', String(Math.round(28 - depth * 3)));
      }

      // Sync desktop looping vertical product rail directly to `progress`
      if (railTrack && mode === 'desktop') {
        const firstCard = railTrack.querySelector('.od-dcard');
        const cardH = firstCard ? firstCard.offsetHeight : 226;
        const loopCount = Number(railTrack.dataset.loopCount || 1);
        const loopHeight = loopCount * cardH;

        // Calculate cumulative card offset per look so active look's items always headline top of rail
        const lookOffsets = railTrack.dataset.lookOffsets ? JSON.parse(railTrack.dataset.lookOffsets) : [];
        let desiredCardIdx = 0;
        if (lookOffsets.length) {
          const lo = Math.floor(progress);
          const hi = Math.min(lookOffsets.length - 1, lo + 1);
          const t = progress - lo;
          const offLo = Number(lookOffsets[lo] || 0);
          const offHi = Number(lookOffsets[hi] || offLo);
          desiredCardIdx = offLo + (offHi - offLo) * t;
        }
        const offsetPx = loopHeight > 0 ? ((desiredCardIdx * cardH) % loopHeight) : 0;
        railTrack.style.transform = `translate3d(0, ${-offsetPx.toFixed(1)}px, 0)`;
      }

      const nearest = Math.round(progress);
      if (nearest !== activeIdx && looks[nearest]) {
        activeIdx = nearest;
        updateCounterDigits(activeIdx);
        syncMobileRailScroll(activeIdx);
      }
    }

    function tick() {
      if (!isDragging) {
        const diff = targetProgress - progress;
        if (Math.abs(velocity) > 0.0008) {
          targetProgress = clampProgress(targetProgress + velocity);
          velocity *= 0.9;
        } else {
          velocity = 0;
          // Gently snap to closest look once inertia fades
          targetProgress = clampProgress(targetProgress + (Math.round(targetProgress) - targetProgress) * 0.14);
        }
        progress += diff * (prefersReducedMotion ? 1 : 0.16);
      }

      renderFrame();

      const stillMoving = isDragging || Math.abs(targetProgress - progress) > 0.0015 || Math.abs(velocity) > 0.001;
      if (stillMoving) {
        rafId = requestAnimationFrame(tick);
      } else {
        progress = Math.round(targetProgress);
        renderFrame();
        rafId = null;
      }
    }

    function kickRaf() {
      if (!rafId) {
        rafId = requestAnimationFrame(tick);
      }
    }

    function goToLook(idx) {
      velocity = 0;
      targetProgress = clampProgress(idx);
      kickRaf();
    }

    // ── Drag & Touch Swipe ──
    if (stage) {
      let dragAxisLocked = null;
      stage.addEventListener('pointerdown', (e) => {
        if (e.target.closest('button, a, select, input')) return;
        isDragging = true;
        dragAxisLocked = null;
        startX = e.clientX;
        startY = e.clientY;
        lastX = e.clientX;
        velocity = 0;
        stage.classList.add('is-dragging');
        if (e.pointerType !== 'touch' && stage.setPointerCapture) {
          try { stage.setPointerCapture(e.pointerId); } catch (_) {}
        }
        kickRaf();
      });

      window.addEventListener('pointermove', (e) => {
        // Custom desktop DRAG cursor & subtle parallax
        if (e.pointerType === 'mouse' && getViewportMode() === 'desktop' && !prefersReducedMotion) {
          if (dragCursor) {
            const rect = stage ? stage.getBoundingClientRect() : null;
            const insideStage = rect && e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom;
            dragCursor.classList.toggle('is-visible', Boolean(insideStage));
            if (insideStage) {
              dragCursor.style.transform = `translate3d(${e.clientX + 14}px, ${e.clientY - 14}px, 0)`;
            }
          }
          if (stage) {
            const rect = stage.getBoundingClientRect();
            pointerParallaxX = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 2;
            pointerParallaxY = ((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 2;
            kickRaf();
          }
        }

        if (!isDragging) return;
        const dx = e.clientX - lastX;
        const totalDx = e.clientX - startX;
        const totalDy = e.clientY - startY;

        if (!dragAxisLocked && (Math.abs(totalDx) > 8 || Math.abs(totalDy) > 8)) {
          dragAxisLocked = Math.abs(totalDx) >= Math.abs(totalDy) * 0.8 ? 'x' : 'y';
        }
        if (dragAxisLocked === 'y' && e.pointerType === 'touch') {
          isDragging = false;
          stage.classList.remove('is-dragging');
          return;
        }

        lastX = e.clientX;
        const sensitivity = getViewportMode() === 'mobile' ? 185 : 260;
        const delta = -dx / sensitivity;
        progress = clampProgress(progress + delta);
        targetProgress = progress;
        velocity = delta * 0.72;
        renderFrame();
      });

      const endDrag = () => {
        if (!isDragging) return;
        isDragging = false;
        if (stage) stage.classList.remove('is-dragging');
        targetProgress = clampProgress(Math.round(progress + velocity * 3.5));
        kickRaf();
      };
      window.addEventListener('pointerup', endDrag);
      window.addEventListener('pointercancel', endDrag);

      // Gentle wheel navigation over desktop runway stage without trapping vertical page scroll
      stage.addEventListener('wheel', (e) => {
        if (getViewportMode() !== 'desktop') return;
        const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
        if ((delta < 0 && targetProgress <= 0.02) || (delta > 0 && targetProgress >= totalLooks - 1.02)) {
          return; // Release to normal page scroll at boundary
        }
        e.preventDefault();
        targetProgress = clampProgress(targetProgress + delta * 0.0022);
        kickRaf();
      }, { passive: false });
    }

    // Arrow key navigation
    window.addEventListener('keydown', (e) => {
      if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
      if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
        goToLook(Math.round(targetProgress) + 1);
      } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
        goToLook(Math.round(targetProgress) - 1);
      } else if (e.key === 'Escape') {
        closeLookSheet();
        closeDrawer();
      }
    });

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', () => goToLook(idx));
    });

    root.querySelectorAll('[data-od-prev]').forEach((btn) => btn.addEventListener('click', () => goToLook(activeIdx - 1)));
    root.querySelectorAll('[data-od-next]').forEach((btn) => btn.addEventListener('click', () => goToLook(activeIdx + 1)));

    // ── Bottom Sheet ("SHOP THE LOOK") ──
    function openLookSheet(index) {
      const look = looks[index] || looks[activeIdx];
      if (!look || !sheet) return;
      // Ensure fixed sheet & backdrop live directly under body so parent styling never shifts viewport coordinates
      if (sheetBackdrop && sheetBackdrop.parentElement !== document.body) {
        document.body.appendChild(sheetBackdrop);
      }
      if (sheet.parentElement !== document.body) {
        document.body.appendChild(sheet);
      }
      if (sheetTitle) sheetTitle.textContent = `${look.code} — ${look.title}`;
      if (sheetCaption) sheetCaption.textContent = look.caption || '';

      if (sheetItems) {
        sheetItems.innerHTML = '';
        (look.products || []).forEach((prod) => {
          const row = document.createElement('div');
          row.className = 'od-sheet-item';

          const variantsHtml = (prod.variants && prod.variants.length)
            ? `<select class="od-sheet-variant" style="margin-top:6px;width:100%;padding:6px 8px;border:1px solid rgba(20,17,15,0.2);background:#fff;font-size:11px;font-family:var(--od-font-sans);">
                ${prod.variants.map((v) => `<option value="${v.id}" ${v.stock <= 0 ? 'disabled' : ''}>${escapeHtml(v.label)} (${escapeHtml(v.price_formatted)})</option>`).join('')}
               </select>`
            : '';

          row.innerHTML = `
            <a href="${escapeHtml(prod.url || '#')}" class="od-sheet-item-img">
              <img src="${escapeHtml(prod.image)}" alt="${escapeHtml(prod.title)}" loading="lazy" />
            </a>
            <div style="flex:1;min-width:0;">
              <div style="font-size:9px;letter-spacing:0.18em;color:var(--od-muted);text-transform:uppercase;">${escapeHtml(prod.category || 'Piece')}</div>
              <a href="${escapeHtml(prod.url || '#')}" style="display:block;font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:var(--od-ink);text-decoration:none;margin-top:2px;">${escapeHtml(prod.title)}</a>
              <div style="font-size:11px;color:var(--od-muted);margin-top:3px;">${escapeHtml(prod.price_formatted)}</div>
              ${variantsHtml}
            </div>
            <button type="button" class="od-sheet-btn-outline" data-sheet-add="${escapeHtml(prod.id)}">Add +</button>
          `;

          const addBtn = row.querySelector('[data-sheet-add]');
          addBtn?.addEventListener('click', () => {
            const sel = row.querySelector('.od-sheet-variant');
            const vId = sel ? sel.value : prod.variant_id;
            addToBag(prod, vId, addBtn);
          });

          sheetItems.appendChild(row);
        });
      }

      if (buyCompleteBtn) {
        buyCompleteBtn.onclick = async () => {
          const items = look.products || [];
          if (!items.length) return;
          buyCompleteBtn.disabled = true;
          buyCompleteBtn.textContent = 'ADDING LOOK...';
          const selects = sheetItems ? Array.from(sheetItems.querySelectorAll('.od-sheet-variant')) : [];
          for (let i = 0; i < items.length; i++) {
            const vId = selects[i] ? selects[i].value : items[i].variant_id;
            await addToBag(items[i], vId, null, i < items.length - 1);
          }
          buyCompleteBtn.disabled = false;
          buyCompleteBtn.textContent = 'BUY COMPLETE LOOK';
        };
      }

      sheet.classList.add('is-open');
      sheetBackdrop?.classList.add('is-open');
    }

    function closeLookSheet() {
      sheet?.classList.remove('is-open');
      sheetBackdrop?.classList.remove('is-open');
    }

    root.querySelectorAll('[data-od-open-sheet]').forEach((btn) => {
      btn.addEventListener('click', () => openLookSheet(activeIdx));
    });
    sheetBackdrop?.addEventListener('click', closeLookSheet);
    root.querySelectorAll('[data-od-close-sheet]').forEach((btn) => btn.addEventListener('click', closeLookSheet));

    // Mobile Menu Drawer
    function openDrawer() {
      navDrawer?.classList.add('is-open');
      navDrawerBackdrop?.classList.add('is-open');
    }
    function closeDrawer() {
      navDrawer?.classList.remove('is-open');
      navDrawerBackdrop?.classList.remove('is-open');
    }
    root.querySelectorAll('[data-od-open-drawer]').forEach((b) => b.addEventListener('click', openDrawer));
    root.querySelectorAll('[data-od-close-drawer]').forEach((b) => b.addEventListener('click', closeDrawer));
    navDrawerBackdrop?.addEventListener('click', closeDrawer);

    // ── Real Cart + Wishlist Integration ──
    async function addToBag(product, variantId = null, btnEl = null, silent = false) {
      if (!product) return;
      if (isDemo || !product.numeric_id) {
        showNotice(`Preview mode: "${product.title}" added to look preview bag.`);
        if (btnEl) {
          const prev = btnEl.textContent;
          btnEl.textContent = '✓';
          setTimeout(() => { btnEl.textContent = prev; }, 1200);
        }
        return;
      }

      if (typeof window.k71QuickAdd === 'function' && !silent) {
        window.k71QuickAdd(product.numeric_id, variantId || product.variant_id || null, btnEl);
        return;
      }

      try {
        const res = await fetch(cartAddUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify({
            product_id: product.numeric_id,
            variant_id: variantId || product.variant_id || null,
            quantity: 1,
          }),
        });
        const data = await res.json();
        if (data && data.success) {
          document.querySelectorAll('[data-od-bag-count]').forEach((el) => {
            if (typeof data.count !== 'undefined') el.textContent = `(${data.count})`;
          });
          if (!silent && typeof window.openK71Cart === 'function') {
            window.openK71Cart();
          } else if (!silent) {
            showNotice(`Added ${product.title} to your bag.`);
          }
        }
      } catch (_) {
        showNotice('Could not add piece to bag.');
      }
    }

    function syncWishlistUi() {
      root.querySelectorAll('[data-od-wish]').forEach((btn) => {
        const pid = String(btn.dataset.odWish || '');
        const liked = likedIds.has(pid);
        btn.classList.toggle('is-liked', liked);
        btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
        const svg = btn.querySelector('svg');
        if (svg) svg.setAttribute('fill', liked ? 'currentColor' : 'none');
      });
    }

    async function toggleWishlist(prodId, numericId) {
      const key = String(prodId);
      if (likedIds.has(key)) likedIds.delete(key);
      else likedIds.add(key);

      try {
        localStorage.setItem('k71_odaline_wishlist', JSON.stringify(Array.from(likedIds)));
      } catch (_) {}
      syncWishlistUi();

      if (isAuthenticated && numericId && !isDemo) {
        try {
          await fetch(wishlistToggleUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ product_id: numericId }),
          });
        } catch (_) {}
      }
    }

    // Bind quick-add and wishlist buttons on desktop & mobile rails + below-the-fold catalog
    const productLookup = new Map();
    looks.forEach((l) => (l.products || []).forEach((p) => productLookup.set(String(p.id), p)));
    (payload.products || []).forEach((p) => productLookup.set(String(p.id), p));

    root.addEventListener('click', (e) => {
      const addBtn = e.target.closest('[data-od-add]');
      if (addBtn) {
        const pid = String(addBtn.dataset.odAdd || '');
        const prod = productLookup.get(pid);
        if (prod) addToBag(prod, prod.variant_id || null, addBtn);
        return;
      }

      const wishBtn = e.target.closest('[data-od-wish]');
      if (wishBtn) {
        const pid = String(wishBtn.dataset.odWish || '');
        const prod = productLookup.get(pid);
        toggleWishlist(pid, prod ? prod.numeric_id : null);
      }
    });

    function showNotice(msg) {
      let toast = document.getElementById('odaline-toast');
      if (!toast) {
        toast = document.createElement('div');
        toast.id = 'odaline-toast';
        toast.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:120;background:#14110F;color:#FAF8F4;padding:10px 18px;font-size:11px;letter-spacing:0.12em;text-transform:uppercase;border:1px solid rgba(250,248,244,0.2);';
        document.body.appendChild(toast);
      }
      toast.textContent = msg;
      toast.style.opacity = '1';
      clearTimeout(toast._t);
      toast._t = setTimeout(() => { toast.style.opacity = '0'; }, 2400);
    }

    // Search & Category filter for below-the-fold archive
    const archiveSearch = root.querySelector('[data-od-archive-search]');
    const archiveCats = Array.from(root.querySelectorAll('[data-od-cat-filter]'));
    const archiveCards = Array.from(root.querySelectorAll('[data-od-archive-card]'));
    let activeCat = 'all';

    function filterArchive() {
      const q = (archiveSearch?.value || '').trim().toLowerCase();
      archiveCards.forEach((card) => {
        const title = (card.dataset.title || '').toLowerCase();
        const cat = (card.dataset.cat || '').toLowerCase();
        const matchCat = activeCat === 'all' || cat === activeCat.toLowerCase();
        const matchQ = !q || title.includes(q) || cat.includes(q);
        card.style.display = (matchCat && matchQ) ? '' : 'none';
      });
    }

    archiveSearch?.addEventListener('input', filterArchive);
    archiveCats.forEach((btn) => {
      btn.addEventListener('click', () => {
        activeCat = btn.dataset.odCatFilter || 'all';
        archiveCats.forEach((b) => b.style.borderColor = (b === btn ? 'var(--od-ink)' : 'var(--od-hairline)'));
        filterArchive();
      });
    });

    let prevMode = getViewportMode();
    window.addEventListener('resize', () => {
      renderFrame();
      const nextMode = getViewportMode();
      if (nextMode === 'mobile' && prevMode !== 'mobile') {
        syncMobileRailScroll(activeIdx);
      }
      prevMode = nextMode;
    });

    syncWishlistUi();
    updateCounterDigits(activeIdx);
    renderFrame();
    setTimeout(() => syncMobileRailScroll(activeIdx), 80);
  }

  const bootOdaline = () => {
    document.querySelectorAll('[data-odaline-root]').forEach(initOdaline);
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootOdaline);
  } else {
    bootOdaline();
  }
})();
