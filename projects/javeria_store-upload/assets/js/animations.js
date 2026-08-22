/**
 * Javeria Store - Premium Animations System
 * ========================================
 * GSAP · AOS · Button Ripple · Card 3D Tilt
 * Page Transitions · Hover Effects · Counter Animation
 */

// ═══════════════════════════════════════════════════════════════
// 1. GSAP MASTER ANIMATOR
// ═══════════════════════════════════════════════════════════════
const JaveriaAnimator = {
    fadeIn(selector, opts = {}) {
        if (typeof gsap === 'undefined') return;
        const els = document.querySelectorAll(selector);
        if (!els.length) return;
        const defaults = { stagger: 0.05, y: 20, duration: 0.5, ease: 'power2.out', delay: 0 };
        const config = { ...defaults, ...opts };
        gsap.fromTo(els,
            { y: config.y, opacity: 0 },
            { y: 0, opacity: 1, stagger: config.stagger, duration: config.duration, ease: config.ease, delay: config.delay }
        );
    },

    countUp(el, to, opts = {}) {
        if (typeof gsap === 'undefined') return;
        const elem = typeof el === 'string' ? document.querySelector(el) : el;
        if (!elem) return;
        const defaults = { duration: 2, suffix: '' };
        const config = { ...defaults, ...opts };
        const orig = { val: 0 };
        gsap.to(orig, {
            val: to,
            duration: config.duration,
            ease: 'power2.out',
            onUpdate() {
                elem.textContent = Math.round(orig.val).toLocaleString() + config.suffix;
            },
            onComplete() {
                elem.textContent = to.toLocaleString() + config.suffix;
            }
        });
    },

    slideUp(selector, opts = {}) {
        if (typeof gsap === 'undefined') return;
        const els = document.querySelectorAll(selector);
        if (!els.length) return;
        const defaults = { stagger: 0.06, y: 60, duration: 0.6, ease: 'back.out(1.2)' };
        const config = { ...defaults, ...opts };
        gsap.fromTo(els,
            { y: config.y, opacity: 0 },
            { y: 0, opacity: 1, stagger: config.stagger, duration: config.duration, ease: config.ease }
        );
    },

    parallax(selector, speed = 0.3) {
        if (typeof gsap === 'undefined' || typeof gsap.ScrollTrigger === 'undefined') return;
        const els = document.querySelectorAll(selector);
        if (!els.length) return;
        els.forEach(el => {
            gsap.to(el, {
                y: () => (1 - speed) * -200,
                ease: 'none',
                scrollTrigger: {
                    trigger: el,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: true
                }
            });
        });
    },

    marquee(selector, speed = 30) {
        const el = typeof selector === 'string' ? document.querySelector(selector) : selector;
        if (!el) return;
        if (typeof gsap !== 'undefined' && gsap.core.timeline) {
            // Stop CSS animation first to avoid flash
            el.style.animation = 'none';
            const parent = el.parentNode;
            if (!parent) return;
            const items = el.children;
            if (items.length < 2) return;
            const clone = el.cloneNode(true);
            parent.appendChild(clone);
            gsap.to([el, clone], {
                xPercent: -100,
                repeat: -1,
                duration: speed,
                ease: 'linear'
            });
        }
    }
};

// ═══════════════════════════════════════════════════════════════
// 2. BUTTON RIPPLE EFFECT
// ═══════════════════════════════════════════════════════════════
function initButtonRipple(container) {
    const root = container || document;
    root.addEventListener('click', function(e) {
        // Generic button/button-like selector
        const btn = e.target.closest('button, .btn, [type="submit"], .ripple-btn, a[class*="btn"], a[class*="view-details"], a[class*="add-to-cart"]');
        if (!btn) return;

        const old = btn.querySelector('.javeria-ripple');
        if (old) old.remove();

        const ripple = document.createElement('span');
        ripple.className = 'javeria-ripple';

        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;

        ripple.style.cssText = [
            'position:absolute;top:' + y + 'px;left:' + x + 'px;',
            'width:' + size + 'px;height:' + size + 'px;',
            'border-radius:50%;background:rgba(255,255,255,0.4);',
            'transform:scale(0);pointer-events:none;',
            'animation:javeriaRipple 0.6s ease-out forwards;'
        ].join('');
        btn.style.position = 'relative';
        btn.style.overflow = 'hidden';
        btn.appendChild(ripple);
        setTimeout(() => ripple.remove(), 700);
    });
}

// Inject ripple CSS
(function() {
    if (document.getElementById('javeriaRippleStyle')) return;
    const s = document.createElement('style');
    s.id = 'javeriaRippleStyle';
    s.textContent = '@keyframes javeriaRipple{to{transform:scale(4);opacity:0}}';
    document.head.appendChild(s);
})();

// ═══════════════════════════════════════════════════════════════
// 3. CARD 3D TILT EFFECT
// ═══════════════════════════════════════════════════════════════
function initCardTilt(selector) {
    const cards = document.querySelectorAll(selector);
    if (!cards.length) return;

    cards.forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = (y - centerY) / 10;
            const rotateY = (centerX - x) / 10;

            if (typeof gsap !== 'undefined') {
                gsap.to(card, {
                    rotateX: rotateX,
                    rotateY: rotateY,
                    duration: 0.4,
                    ease: 'power2.out',
                    transformPerspective: 1000
                });
            } else {
                card.style.transform = 'perspective(1000px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg)';
                card.style.transition = 'transform 0.4s ease';
            }
        });

        card.addEventListener('mouseleave', () => {
            if (typeof gsap !== 'undefined') {
                // clearProps removes the inline transform so CSS hover's translateY works
                gsap.to(card, { clearProps: 'transform', duration: 0.3, ease: 'power2.out' });
            } else {
                card.style.transform = '';
                card.style.transition = '';
            }
        });
    });
}

// ═══════════════════════════════════════════════════════════════
// 4. PAGE TRANSITION
// ═══════════════════════════════════════════════════════════════
const JaveriaPageTransition = {
    overlay: null,
    _initialized: false,

    init() {
        if (this._initialized) return;
        this._initialized = true;

        // Create overlay if not already created by reveal()
        if (!document.getElementById('javeriaPageTransition')) {
            this.overlay = document.createElement('div');
            this.overlay.id = 'javeriaPageTransition';
            this.overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;z-index:999998;pointer-events:none;background:var(--color-primary,#1a1a1a);transform:translateY(-100%);transition:transform 0.5s cubic-bezier(0.4,0,0.2,1)';
            document.body.appendChild(this.overlay);
        } else {
            this.overlay = document.getElementById('javeriaPageTransition');
        }

        // Click handler for internal links
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (!link) return;
            const href = link.getAttribute('href');
            if (!href) return;

            // External links, special protocols, downloads
            if (href.startsWith('http') && !href.includes(window.location.host)) return;
            if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
            if (href.match(/\.(pdf|zip|csv|docx?|xlsx?)$/i)) return;
            if (link.getAttribute('target') === '_blank') return;
            // Skip search overlay interactions + wishlist toggles (no heavy transition)
            if (link.closest('.search-suggestion-item, .search-result-card, .search-overlay-close, .search-filter-pill, .search-overlay, .card-wishlist-btn')) return;

            e.preventDefault();
            this.navigate(href);
        });
    },

    navigate(url) {
        if (typeof gsap !== 'undefined') {
            gsap.to(this.overlay, {
                y: '0%',
                duration: 0.35,
                ease: 'power2.inOut',
                onComplete: () => { window.location.href = url; }
            });
        } else {
            this.overlay.style.transform = 'translateY(0)';
            setTimeout(() => { window.location.href = url; }, 350);
        }
    },

    reveal() {
        // Ensure overlay exists
        if (!this.overlay || !document.getElementById('javeriaPageTransition')) {
            if (!document.getElementById('javeriaPageTransition')) {
                this.overlay = document.createElement('div');
                this.overlay.id = 'javeriaPageTransition';
                this.overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;z-index:999998;pointer-events:none;background:var(--color-primary,#1a1a1a)';
                document.body.appendChild(this.overlay);
            } else {
                this.overlay = document.getElementById('javeriaPageTransition');
            }
        }

        if (typeof gsap !== 'undefined') {
            this.overlay.style.transform = 'translateY(0)';
            gsap.to(this.overlay, {
                y: '-100%',
                duration: 0.5,
                ease: 'power3.out',
                delay: 0.1
            });
        } else {
            this.overlay.style.transition = 'transform 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
            setTimeout(() => { this.overlay.style.transform = 'translateY(-100%)'; }, 50);
        }
    }
};

// ═══════════════════════════════════════════════════════════════
// 5. PREMIUM HOVER EFFECTS
// ═══════════════════════════════════════════════════════════════
function initPremiumHovers() {
    // Image zoom + info lift on card hover (GSAP-enhanced)
    document.querySelectorAll('[class*="product-card"], .featured-card, .product-card').forEach(card => {
        const img = card.querySelector('img');
        const info = card.querySelector('[class*="info"], [class*="body"], [class*="product-info"]');

        card.addEventListener('mouseenter', () => {
            if (img && typeof gsap !== 'undefined') {
                gsap.to(img, { scale: 1.12, duration: 0.5, ease: 'power2.out' });
            }
            if (info && typeof gsap !== 'undefined') {
                gsap.to(info, { y: -4, duration: 0.3, ease: 'power2.out' });
            }
        });

        card.addEventListener('mouseleave', () => {
            if (img && typeof gsap !== 'undefined') {
                gsap.to(img, { scale: 1, duration: 0.5, ease: 'power2.out' });
            }
            if (info && typeof gsap !== 'undefined') {
                gsap.to(info, { y: 0, duration: 0.3, ease: 'power2.out' });
            }
        });
    });

    // Nav link letter spacing animation
    document.querySelectorAll('.navbar-nav-link').forEach(link => {
        link.addEventListener('mouseenter', () => {
            if (typeof gsap !== 'undefined') {
                gsap.to(link, { letterSpacing: '1px', duration: 0.3, ease: 'power2.out' });
            }
        });
        link.addEventListener('mouseleave', () => {
            if (typeof gsap !== 'undefined') {
                gsap.to(link, { letterSpacing: '0.5px', duration: 0.3, ease: 'power2.out' });
            }
        });
    });
}

// ═══════════════════════════════════════════════════════════════
// 6. AOS INITIALIZATION
// ═══════════════════════════════════════════════════════════════
function initAOS() {
    if (typeof AOS === 'undefined') return;
    AOS.init({
        duration: 700,
        easing: 'ease-out-cubic',
        once: true,
        offset: 80,
        delay: 50,
        disable: 'mobile'
    });
}

// ═══════════════════════════════════════════════════════════════
// 7. HERO BANNER GSAP ANIMATION
// ═══════════════════════════════════════════════════════════════
function animateHeroBanner() {
    if (typeof gsap === 'undefined') return;

    const heroSelectors = '.main-hero-banner, .shop-banner, .cosmetics-banner, .jewellery-banner';
    const hero = document.querySelector(heroSelectors);
    if (!hero) return;

    const title = hero.querySelector('h1');
    const subtitle = hero.querySelector('p, [class*="subtitle"], [class*="desc"]');
    const btn = hero.querySelector('a, button');

    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (title) {
        tl.fromTo(title,
            { y: 60, opacity: 0, scale: 0.95 },
            { y: 0, opacity: 1, scale: 1, duration: 0.9 }
        );
    }
    if (subtitle) {
        tl.fromTo(subtitle,
            { y: 30, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.7 },
            '-=0.4'
        );
    }
    if (btn) {
        tl.fromTo(btn,
            { y: 20, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.5 },
            '-=0.3'
        );
    }
}

// ═══════════════════════════════════════════════════════════════
// 8. STAT COUNTER ANIMATION
// ═══════════════════════════════════════════════════════════════
function initStatCounters() {
    const counters = document.querySelectorAll('[data-count-to]');
    if (!counters.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const to = parseFloat(el.dataset.countTo);
                const suffix = el.dataset.countSuffix || '';
                JaveriaAnimator.countUp(el, to, { suffix });
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(c => observer.observe(c));
}

// ═══════════════════════════════════════════════════════════════
// 9. NAVBAR SCROLL ENHANCED
// ═══════════════════════════════════════════════════════════════
function initNavScroll() {
    const nav = document.getElementById('navbar-main');
    if (!nav) return;

    let lastScroll = 0;
    window.addEventListener('scroll', () => {
        const current = window.pageYOffset;
        nav.classList.toggle('navbar-scrolled', current > 50);

        if (current > 200) {
            if (typeof gsap !== 'undefined') {
                gsap.to(nav, {
                    y: current > lastScroll ? -10 : 0,
                    duration: 0.3,
                    ease: 'power2.out'
                });
            }
        } else if (typeof gsap !== 'undefined') {
            gsap.to(nav, { y: 0, duration: 0.3 });
        }
        lastScroll = current;
    }, { passive: true });
}

// ═══════════════════════════════════════════════════════════════
// 10. COMPLETE INIT
// ═══════════════════════════════════════════════════════════════
(function() {
    'use strict';

    function waitForLibraries(callback) {
        const timeout = setTimeout(callback, 2000);
        const wrapped = () => { clearTimeout(timeout); callback(); };
        const check = () => {
            if (typeof gsap !== 'undefined' || typeof AOS !== 'undefined') wrapped();
            else setTimeout(check, 100);
        };
        check();
    }

    document.addEventListener('DOMContentLoaded', function() {
        // ── Init Page Transition FIRST (catches all clicks) ──
        JaveriaPageTransition.init();
        JaveriaPageTransition.reveal();

        // ── Button Ripple ──
        initButtonRipple();

        // ── Wait for GSAP/AOS ──
        waitForLibraries(() => {
            animateHeroBanner();
            JaveriaAnimator.fadeIn('.cosmetics-product-card, .jewellery-product-card, .product-card, .featured-card');
            JaveriaAnimator.slideUp('.section-title, .shop-section-header, .featured-title, .cosmetics-products-toolbar');
            initAOS();
            initPremiumHovers();
            initNavScroll();
            initStatCounters();

            const marquee = document.querySelector('.navbar-marquee-content');
            if (marquee) JaveriaAnimator.marquee(marquee, 40);
        });
    });
})();
