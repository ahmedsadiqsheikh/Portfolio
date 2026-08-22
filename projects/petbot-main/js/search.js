/* ============================================================
   PETBOT — Live Product Search (works on every page)
   Requires: js/products.js (homeCards) loaded first.
   ============================================================ */
(function () {
    "use strict";

    if (window.petbotSearch) return;
    window.petbotSearch = true;

    var input = document.getElementById("searchInput");
    var overlay = document.getElementById("searchOverlay");
    if (!input || !overlay) return;

    // helpers for min-height product link
    function catHref(p) {
        return p.href || "index.html";
    }

    function catName(href) {
        var map = { "glass.html": "Cups", "jar.html": "Jars", "bottles.html": "Bottles" };
        return map[href] || "Products";
    }

    // build the results panel once
    var panel = document.createElement("div");
    panel.className = "search-results";
    panel.setAttribute("role", "listbox");
    panel.setAttribute("aria-label", "Search results");
    overlay.querySelector(".search-box").appendChild(panel);

    // close search on Escape
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && overlay.classList.contains("active")) {
            closeSearch();
            input.blur();
        }
    });

    // Auth pages (e.g. signup.html) don't load nav.js, which normally defines
    // the base openSearch()/closeSearch(). closeSearch has no wrapper here, so
    // an eager fallback is safe. openSearch, however, must NOT be defined
    // eagerly: installOpenSearch() wraps whichever base it finds, and nav.js's
    // global function declaration would clobber a wrapper installed too early.
    // The openSearch fallback is therefore installed on the retry failure path
    // below, which only runs after all synchronous scripts have executed.
    if (typeof window.closeSearch !== "function") {
        window.closeSearch = function () { overlay.classList.remove("active"); };
    }

    // focus the input when the overlay opens.
    // nav.js defines the base openSearch() — it may load before OR after
    // this script (script order differs across pages), and a global function
    // declaration in nav.js would clobber a wrapper installed too early.
    // So install the enhanced version once the base actually exists.
    var installAttempts = 0;
    function installOpenSearch() {
        var base = window.openSearch;
        if (typeof base !== "function") {
            if (installAttempts++ < 100) {
                // pages without nav.js (auth pages): provide a base so the
                // wrapper can install; on nav.js pages the real base is
                // already present by now (all scripts have run)
                if (typeof window.openSearch !== "function") {
                    window.openSearch = function () { overlay.classList.add("active"); };
                }
                setTimeout(installOpenSearch, 0);
            }
            return;
        }
        window.openSearch = function () {
            base();
            setTimeout(function () {
                input.focus();
                input.select();
            }, 120);
            // re-run query if the overlay reopens while there's text
            if (input.value.trim()) performSearch(input.value.trim());
        };
    }
    installOpenSearch();

    function performSearch(query) {
        if (!query || typeof homeCards === "undefined") {
            panel.innerHTML = "";
            panel.classList.remove("has-results", "no-results");
            return;
        }

        var q = query.toLowerCase().trim();
        var results = [];

        homeCards.forEach(function (p, i) {
            var name = (p.desc || "").toLowerCase();
            var cat = catName(p.href).toLowerCase();
            if (name.indexOf(q) !== -1 || cat.indexOf(q) !== -1) {
                results.push({ index: i, p: p, matchStart: name.indexOf(q) });
            }
        });

        if (results.length === 0) {
            panel.innerHTML = '<div class="sr-empty">' +
                '<i class="bi bi-search"></i>' +
                '<span>No products found for "<strong>' + escHtml(query) + '</strong>"</span>' +
                '<small>Try "cup", "jar", "bottle", or browse our <a href="index.html#product-cards">full catalog</a>.</small>' +
                '</div>';
            panel.classList.remove("has-results");
            panel.classList.add("no-results");
            return;
        }

        var html = "";
        results.forEach(function (r) {
            var p = r.p;
            var discount = p.p_1 > p.p_2 ? Math.round((1 - p.p_2 / p.p_1) * 100) : 0;
            var badge = discount ? '<span class="sr-badge">-' + discount + '%</span>' : "";
            html += '<a href="' + catHref(p) + '" class="sr-item" role="option" data-index="' + r.index + '">' +
                '<img src="' + p.img_card + '" alt="' + escHtml(p.desc) + '" loading="lazy">' +
                '<div class="sr-info">' +
                '<span class="sr-name">' + highlightMatch(escHtml(p.desc), q) + '</span>' +
                '<span class="sr-cat">' + catName(p.href) + '</span>' +
                '<span class="sr-price">' + formatPrice(p.p_2) + '</span>' +
                '</div>' +
                badge +
                '</a>';
        });

        // add "Add to cart" quick action for the first result
        var firstIdx = results[0].index;
        html += '<div class="sr-actions">' +
            '<button class="sr-cart-btn" data-index="' + firstIdx + '">' +
            '<i class="bi bi-cart-plus"></i> Add to Cart</button>' +
            '<span class="sr-count">' + results.length + ' result' + (results.length === 1 ? "" : "s") + '</span>' +
            '</div>';

        panel.innerHTML = html;
        panel.classList.add("has-results");
        panel.classList.remove("no-results");

        // wire quick-add-cart button
        var cartBtn = panel.querySelector(".sr-cart-btn");
        if (cartBtn) {
            cartBtn.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();
                var idx = parseInt(this.getAttribute("data-index"), 10);
                if (typeof addToCart === "function") {
                    var newly = addToCart(idx);
                    showToast(newly ? "Added to cart" : "Quantity updated");
                }
            });
        }
    }

    // input event → live search
    input.addEventListener("input", function () {
        performSearch(this.value);
    });

    // Enter key → add to cart of first result
    input.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            var firstItem = panel.querySelector(".sr-item");
            if (firstItem) {
                window.location.href = firstItem.getAttribute("href");
            }
        }
    });

    // search button click → same as Enter
    var searchBtn = overlay.querySelector(".search-btn");
    if (searchBtn) {
        searchBtn.addEventListener("click", function (e) {
            e.preventDefault();
            var firstItem = panel.querySelector(".sr-item");
            if (firstItem) {
                window.location.href = firstItem.getAttribute("href");
            }
        });
    }

    /* ---------- helpers ---------- */

    function escHtml(s) {
        return String(s == null ? "" : s)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");
    }

    function highlightMatch(text, query) {
        if (!query) return text;
        var idx = text.toLowerCase().indexOf(query);
        if (idx === -1) return text;
        return text.slice(0, idx) +
            '<mark>' + text.slice(idx, idx + query.length) + '</mark>' +
            text.slice(idx + query.length);
    }

    // close search on overlay background click (not child clicks)
    overlay.addEventListener("click", function (e) {
        if (e.target === overlay) closeSearch();
    });

})();