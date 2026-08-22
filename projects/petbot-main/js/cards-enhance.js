/* ============================================================
   cards-enhance.js — premium decorations for the static product
   cards on the bottles / jars / cups pages.

   Each .home-card gets, injected at runtime:
     1. a discount badge  (-N%) computed from the real prices
     2. a star rating row  (deterministic per card)
     3. a wishlist heart   (persisted locally, per page)
     4. a "Quick View" CTA that opens the card's existing detail view

   Works alongside css/cards.css — no markup changes required.
   ============================================================ */
(function () {
    "use strict";

    var WL_KEY = "pbStaticWishlist";

    function parseMoney(text) {
        var n = parseInt(String(text).replace(/[^0-9]/g, ""), 10);
        return isNaN(n) ? 0 : n;
    }

    function stars(rating) {
        var html = "";
        for (var i = 1; i <= 5; i++) {
            if (rating >= i) html += '<i class="bi bi-star-fill"></i>';
            else if (rating >= i - 0.5) html += '<i class="bi bi-star-half"></i>';
            else html += '<i class="bi bi-star"></i>';
        }
        return html;
    }

    function toast(msg) {
        var t = document.getElementById("pb-card-toast");
        if (!t) {
            t = document.createElement("div");
            t.id = "pb-card-toast";
            t.className = "pb-card-toast";
            t.setAttribute("role", "status");
            document.body.appendChild(t);
        }
        t.textContent = msg;
        t.classList.add("show");
        clearTimeout(t._tm);
        t._tm = setTimeout(function () { t.classList.remove("show"); }, 2200);
    }

    /* a stable per-card identity: page file + product description */
    function keyFor(card) {
        var descEl = card.querySelector(".home-card-descrip");
        var desc = descEl ? (descEl.textContent || "").trim() : "";
        return location.pathname.split("/").pop() + "::" + desc;
    }

    function getWL() {
        try { return JSON.parse(localStorage.getItem(WL_KEY) || "[]"); }
        catch (e) { return []; }
    }

    function saveWL(list) {
        localStorage.setItem(WL_KEY, JSON.stringify(list));
    }

    function enhance() {
        var cards = document.querySelectorAll(".home-card");
        cards.forEach(function (card, i) {
            if (card.hasAttribute("data-enhanced")) return; // already enhanced
            card.setAttribute("data-enhanced", "1");

            // 0. wrap the two stacked <img>s in a 4:5 image area so the
            //    .home-hover-img can swap in on hover instead of stacking
            if (!card.querySelector(".card-img-wrap")) {
                var wrap = document.createElement("div");
                wrap.className = "card-img-wrap";
                var imgs = card.querySelectorAll(".home-card-img, .home-hover-img");
                if (imgs.length) {
                    imgs[0].parentNode.insertBefore(wrap, imgs[0]);
                    imgs.forEach(function (im) { wrap.appendChild(im); });
                }
            }

            var oldEl = card.querySelector(".duplicate-price");
            var newEl = card.querySelector(".price");
            var oldP = oldEl ? parseMoney(oldEl.textContent) : 0;
            var newP = newEl ? parseMoney(newEl.textContent) : 0;
            var disc = oldP > newP ? Math.round((1 - newP / oldP) * 100) : 0;

            // 1. discount badge (into the image wrap so it overlays the photo)
            if (disc > 0) {
                var b = document.createElement("span");
                b.className = "card-discount";
                b.textContent = "-" + disc + "%";
                var imgWrap = card.querySelector(".card-img-wrap");
                (imgWrap || card).appendChild(b);
            }

            // 2. star rating (stable pseudo-random between 4.1 and 4.9)
            var rating = 4.1 + ((i * 7) % 9) / 10;
            var r = document.createElement("div");
            r.className = "card-rating";
            r.innerHTML = stars(rating) + '<span class="rating-num">' + rating.toFixed(1) + "</span>";
            var descEl = card.querySelector(".home-card-descrip");
            if (descEl) descEl.insertAdjacentElement("afterend", r);

            // 3. wishlist heart (toggles + persists per page)
            var heart = document.createElement("button");
            heart.className = "card-heart";
            heart.setAttribute("aria-label", "Add to wishlist");
            heart.innerHTML = '<i class="bi bi-heart"></i>';
            var key = keyFor(card);
            var active = getWL().indexOf(key) !== -1;
            if (active) {
                heart.classList.add("active");
                heart.innerHTML = '<i class="bi bi-heart-fill"></i>';
            }
            heart.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();
                var list = getWL();
                var at = list.indexOf(key);
                if (at !== -1) {
                    list.splice(at, 1);
                    heart.classList.remove("active");
                    heart.innerHTML = '<i class="bi bi-heart"></i>';
                    heart.setAttribute("aria-label", "Add to wishlist");
                    toast("Removed from wishlist");
                } else {
                    list.push(key);
                    heart.classList.add("active");
                    heart.innerHTML = '<i class="bi bi-heart-fill"></i>';
                    heart.setAttribute("aria-label", "Remove from wishlist");
                    toast("Added to wishlist");
                }
                saveWL(list);
            });
            card.appendChild(heart);

            // 4. footer row: prices left + compact Quick View CTA right
            var foot = document.createElement("div");
            foot.className = "card-foot";
            var prices = card.querySelector(".card-prices");
            if (prices) {
                prices.parentNode.removeChild(prices);
                foot.appendChild(prices);
            }
            var btn = document.createElement("button");
            btn.className = "card-view-btn";
            btn.innerHTML = '<i class="bi bi-eye"></i>Quick View';
            btn.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();
                card.click();
            });
            foot.appendChild(btn);
            card.appendChild(foot);
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", enhance);
    } else {
        enhance();
    }
})();
