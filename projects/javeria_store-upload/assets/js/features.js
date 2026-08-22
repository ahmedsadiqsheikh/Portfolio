/**
 * Javeria Store - Premium UX Features
 * ===================================
 * Page Loader · Notifications · Empty States · Error Handler
 * Recently Viewed · Compare · Flash Sale Timer · Cart Notifications
 */

// ═══════════════════════════════════════════════════════════════
// 1. PREMIUM PAGE LOADER + SKELETON HELPER
// ═══════════════════════════════════════════════════════════════
const PageLoader = {
    show(text) {
        let overlay = document.getElementById('pageLoader');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'pageLoader';
            document.body.appendChild(overlay);
        }
        overlay.innerHTML = `
            <div class="pl-inner">
                <div class="pl-logo">Javeria</div>
                <div class="pl-spinner"></div>
                <div class="pl-text">${text || 'Loading...'}</div>
            </div>
        `;
        overlay.style.display = 'flex';
        overlay.style.opacity = '1';
    },
    hide() {
        const overlay = document.getElementById('pageLoader');
        if (overlay) {
            overlay.style.opacity = '0';
            setTimeout(() => { overlay.style.display = 'none'; }, 300);
        }
    }
};

/**
 * Hide skeleton placeholders and reveal real content.
 * Call after content is ready: hideSkeletons(containerId)
 */
function hideSkeletons(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const skels = container.querySelectorAll('.sk-placeholder');
    skels.forEach(s => { s.style.display = 'none'; });
    const real = container.querySelectorAll('.sk-real');
    real.forEach(r => { r.style.display = ''; });
}

// Inject loader + skeleton CSS
(function() {
    const s = document.createElement('style');
    s.id = 'pageLoaderStyle';
    s.textContent = `
        #pageLoader {
            position: fixed; inset: 0; z-index: 999999;
            background: var(--color-bg, #fff);
            display: none; align-items: center; justify-content: center;
            flex-direction: column; transition: opacity 0.3s;
        }
        .pl-inner { text-align: center; }
        .pl-logo {
            font-family: 'Cormorant Garamond', serif; font-style: italic;
            font-size: 3rem; font-weight: 600; color: var(--color-accent, #d4a574);
            letter-spacing: 4px; line-height: 1; margin-bottom: 1.5rem;
            animation: plPulse 1.5s ease-in-out infinite;
        }
        @keyframes plPulse { 0%,100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.05); opacity: 0.8; } }
        .pl-spinner {
            width: 40px; height: 40px; margin: 0 auto 1rem;
            border: 3px solid var(--color-border, #e8e8e8);
            border-top-color: var(--color-accent, #d4a574);
            border-radius: 50%; animation: plSpin 0.8s linear infinite;
        }
        @keyframes plSpin { to { transform: rotate(360deg); } }
        .pl-text { font-family: 'Lato', sans-serif; font-size: 0.85rem; color: var(--color-text-light, #888); letter-spacing: 1px; }
        /* Skeleton */
        .sk-placeholder { display: contents; }
        .sk-real { display: none; }
        .sk-ready .sk-placeholder { display: none; }
        .sk-ready .sk-real { display: contents; }
        .sk-shimmer {
            background: linear-gradient(90deg, var(--color-border,#e8e8e8) 25%, var(--color-secondary,#f8f8f8) 50%, var(--color-border,#e8e8e8) 75%);
            background-size: 200% 100%;
            animation: skShimmer 1.5s ease-in-out infinite;
            border-radius: 6px;
        }
        .sk-shimmer-card { width: 100%; padding-top: 100%; border-radius: 12px; }
        .sk-shimmer-line { height: 14px; margin-bottom: 10px; border-radius: 4px; }
        .sk-shimmer-btn { height: 44px; border-radius: 8px; }
        .sk-shimmer-thumb { width: 72px; height: 72px; border-radius: 12px; display:inline-block; }
        @keyframes skShimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
    `;
    document.head.appendChild(s);
})();

// ═══════════════════════════════════════════════════════════════
// 2. ENHANCED TOAST NOTIFICATION SYSTEM
// ═══════════════════════════════════════════════════════════════
function showNotification(message, type, duration) {
    type = type || 'info';
    duration = duration || 3500;

    let container = document.getElementById('notificationContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'notificationContainer';
        container.style.cssText =
            'position:fixed;top:20px;right:20px;z-index:999999;display:flex;flex-direction:column;gap:10px;max-width:380px;width:calc(100% - 40px)';
        document.body.appendChild(container);
    }

    const icons = {
        success: '✓', error: '✕', info: 'i', warning: '!',
        cart: '🛒', heart: '❤️', star: '⭐'
    };
    const colors = {
        success: { bg: '#10b981', shadow: 'rgba(16,185,129,0.3)' },
        error: { bg: '#ef4444', shadow: 'rgba(239,68,68,0.3)' },
        info: { bg: '#d4a574', shadow: 'rgba(212,165,116,0.3)' },
        warning: { bg: '#f59e0b', shadow: 'rgba(245,158,11,0.3)' },
        cart: { bg: '#1a1a1a', shadow: 'rgba(26,26,26,0.3)' },
        heart: { bg: '#e74c3c', shadow: 'rgba(231,76,60,0.3)' },
        star: { bg: '#f59e0b', shadow: 'rgba(245,158,11,0.3)' }
    };
    const c = colors[type] || colors.info;
    const icon = icons[type] || icons.info;

    const notif = document.createElement('div');
    notif.className = 'javeria-toast';
    notif.style.cssText =
        `background:${c.bg};color:#fff;padding:14px 18px;border-radius:12px;` +
        `box-shadow:0 8px 30px ${c.shadow};` +
        `font-size:0.9rem;font-family:'Lato',sans-serif;display:flex;align-items:center;gap:12px;` +
        `animation:toastIn 0.35s cubic-bezier(.4,0,.2,1) forwards;cursor:pointer;min-width:280px;` +
        `position:relative;overflow:hidden`;

    const progress = document.createElement('div');
    progress.style.cssText =
        `position:absolute;bottom:0;left:0;height:3px;background:rgba(255,255,255,0.4);` +
        `border-radius:0 2px 2px 0;animation:toastProgress ${duration}ms linear forwards`;
    notif.appendChild(progress);

    notif.innerHTML += `
        <span style="font-size:1.1rem;font-weight:700;display:flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:rgba(255,255,255,0.2);flex-shrink:0">${icon}</span>
        <span style="flex:1;line-height:1.4">${message}</span>
    `;
    notif.onclick = function() {
        this.style.animation = 'toastOut 0.25s ease forwards';
        setTimeout(() => this.remove(), 250);
    };

    container.appendChild(notif);
    setTimeout(() => {
        if (notif.parentNode) {
            notif.style.animation = 'toastOut 0.25s ease forwards';
            setTimeout(() => notif.remove(), 250);
        }
    }, duration);
}

(function() {
    if (document.getElementById('toastStyle')) return;
    const s = document.createElement('style');
    s.id = 'toastStyle';
    s.textContent = `
        @keyframes toastIn { from { transform: translateX(120%) scale(0.9); opacity: 0; } to { transform: translateX(0) scale(1); opacity: 1; } }
        @keyframes toastOut { from { transform: translateX(0) scale(1); opacity: 1; } to { transform: translateX(120%) scale(0.9); opacity: 0; } }
        @keyframes toastProgress { from { width: 100%; } to { width: 0%; } }
        @media (max-width: 480px) {
            #notificationContainer { top: 10px; right: 10px; left: 10px; max-width: none; width: auto; }
            .javeria-toast { min-width: unset !important; }
        }
    `;
    document.head.appendChild(s);
})();

// ═══════════════════════════════════════════════════════════════
// 3. EMPTY STATE RENDERER
// ═══════════════════════════════════════════════════════════════
function renderEmptyState(containerId, options) {
    const container = typeof containerId === 'string' ? document.getElementById(containerId) : containerId;
    if (!container) return;

    const defaults = {
        icon: 'fas fa-box-open',
        title: 'Nothing here yet',
        message: 'Check back later for updates.',
        link: null,
        linkText: 'Browse Products',
        btnClass: ''
    };
    const opts = { ...defaults, ...options };

    container.innerHTML = `
        <div class="empty-state-ux">
            <div class="es-icon"><i class="${opts.icon}"></i></div>
            <h3 class="es-title">${opts.title}</h3>
            <p class="es-msg">${opts.message}</p>
            ${opts.link ? `<a href="${opts.link}" class="es-btn ${opts.btnClass}">${opts.linkText}</a>` : ''}
        </div>
    `;
}

(function() {
    if (document.getElementById('emptyStateStyle')) return;
    const s2 = document.createElement('style');
    s2.id = 'emptyStateStyle';
    s2.textContent = `
        .empty-state-ux { text-align: center; padding: 4rem 2rem; max-width: 400px; margin: 0 auto; }
        .es-icon { font-size: 4rem; color: var(--color-border, #e0e0e0); margin-bottom: 1.2rem; }
        .es-icon i { opacity: 0.5; }
        .es-title { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; font-weight: 700; color: var(--color-primary, #1a1a1a); margin-bottom: 0.5rem; }
        .es-msg { font-size: 0.95rem; color: var(--color-text-light, #888); line-height: 1.6; margin-bottom: 1.5rem; }
        .es-btn { display: inline-block; padding: 0.8rem 2rem; background: var(--color-primary, #1a1a1a); color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 0.85rem; transition: all 0.3s ease; }
        .es-btn:hover { background: var(--color-accent, #d4a574); transform: translateY(-2px); }
    `;
    document.head.appendChild(s2);
})();

// ═══════════════════════════════════════════════════════════════
// 4. INLINE ERROR HANDLER
// ═══════════════════════════════════════════════════════════════
const UXErrorHandler = {
    showInline(element, message, type) {
        type = type || 'error';
        let errEl = element.querySelector('.ux-error-msg');
        if (!errEl) {
            errEl = document.createElement('div');
            errEl.className = 'ux-error-msg';
            element.appendChild(errEl);
        }
        const colors = { error: '#ef4444', warning: '#f59e0b', info: '#d4a574' };
        errEl.style.cssText = `padding:0.7rem 1rem;margin-top:0.5rem;background:${colors[type] || '#ef4444'}15;border:1px solid ${colors[type] || '#ef4444'}30;border-radius:8px;color:${colors[type] || '#ef4444'};font-size:0.85rem;font-weight:600;animation:errSlideIn 0.3s ease both;`;
        errEl.textContent = message;
    },
    clearInline(element) {
        const errEl = element.querySelector('.ux-error-msg');
        if (errEl) errEl.remove();
    }
};

(function() {
    if (document.getElementById('uxErrorStyle')) return;
    const s3 = document.createElement('style');
    s3.id = 'uxErrorStyle';
    s3.textContent = `@keyframes errSlideIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }`;
    document.head.appendChild(s3);
})();

// ═══════════════════════════════════════════════════════════════
// 5. RECENTLY VIEWED PRODUCTS
// ═══════════════════════════════════════════════════════════════
const RecentlyViewed = {
    STORAGE_KEY: 'javeria_recently_viewed',
    MAX_ITEMS: 8,
    add(product) {
        let items = this.getAll();
        items = items.filter(p => p.id != product.id);
        items.unshift({ id: product.id, name: product.name, price: product.price, image: product.image, url: product.url });
        if (items.length > this.MAX_ITEMS) items = items.slice(0, this.MAX_ITEMS);
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items));
    },
    getAll() {
        try { return JSON.parse(localStorage.getItem(this.STORAGE_KEY)) || []; }
        catch (e) { return []; }
    },
    render(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const items = this.getAll();
        if (items.length === 0) { container.innerHTML = ''; return; }
        // Optional: pages may set window.RV_EXCLUDE_ID to hide the current product
        // (e.g. the product detail page shows "Recently Viewed" excluding itself).
        const exclude = window.RV_EXCLUDE_ID ? String(window.RV_EXCLUDE_ID) : null;
        const base = window.JAVERIA_BASE || '';
        const list = exclude ? items.filter(p => String(p.id) !== exclude) : items;
        container.innerHTML = list.length
            ? list.map(p => `
                <a href="${this.escape(p.url)}" class="rv-card">
                    <img src="${p.image}" alt="${this.escape(p.name)}" loading="lazy" onerror="this.src='${base}/assets/placeholder.php?name=Product&cat=cosmetics'">
                    <div class="rv-info"><div class="rv-name">${this.escape(p.name)}</div><div class="rv-price">Rs. ${this.escape(String(p.price))}</div></div>
                </a>
            `).join('')
            : '';
        // Show/hide the wrapping section based on whether there are cards
        const section = container.closest ? container.closest('.rv-section') : null;
        if (section) section.classList.toggle('has-items', container.children.length > 0);
    },
    escape(text) { const d = document.createElement('div'); d.textContent = text; return d.innerHTML; }
};

// ═══════════════════════════════════════════════════════════════
// 6. COMPARE PRODUCTS
// ═══════════════════════════════════════════════════════════════
const CompareProducts = {
    STORAGE_KEY: 'javeria_compare',
    MAX_ITEMS: 4,
    _list: null, // in-memory mirror of the list — keeps the UI working when storage is blocked
    toggle(product) {
        let items = this.getAll();
        const idx = items.findIndex(p => p.id == product.id);
        if (idx >= 0) {
            items.splice(idx, 1);
            showNotification('Removed from compare', 'info');
        } else {
            if (items.length >= this.MAX_ITEMS) {
                showNotification('Max 4 products can be compared', 'warning');
                return false;
            }
            items.push(product);
            showNotification('Added to compare ✓', 'success');
        }
        // Keep the in-memory mirror in sync so the badge + button state update
        // even when storage is blocked (private mode, sandboxed iframe).
        this._list = items;
        try {
            localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items));
        } catch (e) {
            console.warn('Compare storage unavailable — changes won\'t persist', e);
        }
        this.updateBadge();
        return true;
    },
    getAll() {
        try {
            const raw = localStorage.getItem(this.STORAGE_KEY);
            if (raw !== null) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    this._list = parsed; // keep mirror in sync with the persisted list
                    return parsed;
                }
            }
        } catch (e) { /* storage unavailable — fall back to the in-memory mirror */ }
        return Array.isArray(this._list) ? this._list : [];
    },
    remove(productId) {
        let items = this.getAll();
        const before = items.length;
        items = items.filter(p => String(p.id) !== String(productId));
        if (items.length === before) return; // not in the list — nothing to do
        this._list = items;
        try {
            localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items));
        } catch (e) {
            console.warn('Compare storage unavailable — changes won\'t persist', e);
        }
        this.updateBadge();
        showNotification('Removed from compare', 'info');
    },
    clear() {
        this._list = [];
        try {
            localStorage.removeItem(this.STORAGE_KEY);
        } catch (e) {
            console.warn('Compare storage unavailable — changes won\'t persist', e);
        }
        this.updateBadge();
    },
    updateBadge() {
        const badge = document.getElementById('compareBadge');
        if (!badge) return;
        const count = this.getAll().length;
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
};

// ═══════════════════════════════════════════════════════════════
// 7. FLASH SALE TIMER
// ═══════════════════════════════════════════════════════════════
function initFlashSaleTimer(endTimeStr, elementId) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const endTime = new Date(endTimeStr).getTime();
    function update() {
        const now = new Date().getTime();
        const diff = endTime - now;
        if (diff <= 0) { el.innerHTML = '<span style="color:#ef4444;font-weight:700;">Sale Ended</span>'; return; }
        const d = Math.floor(diff / (1000 * 60 * 60 * 24));
        const h = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const s = Math.floor((diff % (1000 * 60)) / 1000);
        el.innerHTML =
            (d > 0 ? `<span class="fs-timer-unit">${d}<span class="fs-timer-label">Days</span></span><span class="fs-timer-sep">:</span>` : '') +
            `<span class="fs-timer-unit">${String(h).padStart(2,'0')}<span class="fs-timer-label">Hrs</span></span>` +
            `<span class="fs-timer-sep">:</span>` +
            `<span class="fs-timer-unit">${String(m).padStart(2,'0')}<span class="fs-timer-label">Min</span></span>` +
            `<span class="fs-timer-sep">:</span>` +
            `<span class="fs-timer-unit">${String(s).padStart(2,'0')}<span class="fs-timer-label">Sec</span></span>`;
    }
    update();
    setInterval(update, 1000);
}

// ═══════════════════════════════════════════════════════════════
// 8. CART / WISHLIST NOTIFICATION HELPERS
// ═══════════════════════════════════════════════════════════════
function notifyAddToCart(productName) {
    showNotification(productName + ' added to cart ✓', 'cart');
}
function notifyWishlist(productName, added) {
    showNotification(added ? productName + ' added to wishlist ❤️' : productName + ' removed from wishlist', added ? 'heart' : 'info');
}

// ═══════════════════════════════════════════════════════════════
// 9. CLICKABLE PRODUCT CARDS
// ═══════════════════════════════════════════════════════════════
// Shop listing cards (all.php, cosmetics.php, jewellery.php) are <div>s with
// cursor:pointer but only the inner "View Details" link navigates. Make the
// whole card open the product detail page — mouse AND keyboard — while inner
// buttons/links/forms (Add to Cart, View Details) keep working normally.
function initProductCardClicks() {
    const cards = document.querySelectorAll(
        '.shop-all-product-card, .cosmetics-product-card, .jewellery-product-card'
    );
    cards.forEach(card => {
        card.setAttribute('tabindex', '0');
        card.setAttribute('role', 'link');
        card.style.cursor = 'pointer';

        card.addEventListener('click', (e) => {
            if (e.target.closest('a, button, form')) return;
            const link = card.querySelector('a[href*="product-detail.php"]');
            if (link) window.location.href = link.getAttribute('href');
        });

        // Keyboard accessibility: Enter / Space opens the product.
        // Defer to inner interactive elements (Add to Cart button, View
        // Details link, inputs) so their native behavior is never hijacked.
        card.addEventListener('keydown', (e) => {
            if (e.target.closest('a, button, form, input, select')) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const link = card.querySelector('a[href*="product-detail.php"]');
                if (link) window.location.href = link.getAttribute('href');
            }
        });
    });
}

// ── Compare-button styles (shared by every listing page) ──
(function() {
    if (document.getElementById('compareBtnStyle')) return;
    const s = document.createElement('style');
    s.id = 'compareBtnStyle';
    s.textContent = `
        .card-compare-btn{
            width:44px;height:44px;flex:0 0 44px;padding:0;display:inline-flex;align-items:center;justify-content:center;
            border:2px solid var(--color-border,#e8e8e8);border-radius:8px;background:#fff;color:#bbb;cursor:pointer;
            font-size:1rem;transition:all .3s cubic-bezier(.4,0,.2,1);
        }
        .card-compare-btn:hover{border-color:var(--color-accent,#d4a574);color:var(--color-accent,#d4a574);transform:translateY(-2px)}
        .card-compare-btn.active{border-color:var(--color-accent,#d4a574);background:var(--color-accent,#d4a574);color:#fff}
    `;
    document.head.appendChild(s);
})();

// ── Wishlist-button styles (heart overlaid on the product image, shared by listing pages) ──
(function() {
    if (document.getElementById('wishlistBtnStyle')) return;
    const s = document.createElement('style');
    s.id = 'wishlistBtnStyle';
    s.textContent = `
        .card-wishlist-btn{
            position:absolute;top:10px;right:10px;z-index:3;
            width:38px;height:38px;border-radius:50%;
            display:flex;align-items:center;justify-content:center;
            background:rgba(255,255,255,.92);border:1px solid var(--color-border,#e8e8e8);
            color:#bbb;font-size:.95rem;text-decoration:none;
            transition:all .3s cubic-bezier(.4,0,.2,1);
            box-shadow:0 2px 10px rgba(0,0,0,.08);
        }
        .card-wishlist-btn:hover{color:#e74c3c;transform:scale(1.1)}
        .card-wishlist-btn.active{color:#fff;background:#e74c3c;border-color:#e74c3c}
    `;
    document.head.appendChild(s);
})();

// ═══════════════════════════════════════════════════════════════
// 10. COMPARE BUTTONS ON PRODUCT CARDS (any page)
// ═══════════════════════════════════════════════════════════════
// Any element with a `data-compare` attribute holding product JSON
// ({id,name,price,image,url}) becomes a working Add/Remove to Compare
// button, with active-state styling synced to the localStorage list.
// Server renders: <button class="..." data-compare='{...}'>
function initCompareCardButtons() {
    document.querySelectorAll('[data-compare]').forEach(btn => {
        let product = null;
        try {
            product = JSON.parse(btn.dataset.compare);
        } catch (e) {
            return;
        }
        if (!product || product.id == null) return;

        const refresh = () => {
            const inList = CompareProducts.getAll().some(p => p.id == product.id);
            btn.classList.toggle('active', inList);
            btn.title = inList ? 'Remove from Compare' : 'Add to Compare';
        };

        refresh();
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            CompareProducts.toggle(product);
            refresh();
        });
    });
}

// ═══════════════════════════════════════════════════════════════
// 11. INIT ON PAGE LOAD
// ═══════════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function() {
    CompareProducts.updateBadge();
    RecentlyViewed.render('recentlyViewedContainer');
    initProductCardClicks();
    initCompareCardButtons();
    PageLoader.hide();
});
