// wishlist page logic (homeCards comes from js/products.js)
(function () {
    function getWishlist() {
        return JSON.parse(localStorage.getItem("petbotWishlist") || "[]");
    }

    function saveWishlist(list) {
        localStorage.setItem("petbotWishlist", JSON.stringify(list));
        if (typeof updateWishlistBadge === "function") updateWishlistBadge();
    }

    // renderStars, buildProductCard and showToast come from js/products.js

    function renderWishlist() {
        const display = document.getElementById("wishlistDisplay");
        const empty = document.getElementById("wishlistEmpty");
        const total = document.getElementById("wishlistTotal");
        if (!display) return;

        const list = getWishlist();
        let html = "";

        list.forEach(index => {
            const p = homeCards[index];
            if (!p) return;
            html += buildProductCard(p, index, {
                show: true,
                quickView: false,
                activeWishlist: true,
                label: "Remove from wishlist",
                moveToCart: true
            });
        });

        display.innerHTML = html;
        if (total) total.textContent = list.length;

        // empty state
        if (empty) empty.style.display = list.length ? "none" : "block";

        // remove handlers
        display.querySelectorAll(".wishlist-btn").forEach(btn => {
            btn.addEventListener("click", function () {
                const idx = parseInt(this.dataset.index);
                const list = getWishlist().filter(x => x !== idx);
                saveWishlist(list);
                showToast("Removed from wishlist");
                renderWishlist();
            });
        });
    }

    // move a product from the wishlist into the cart (localStorage)
    window.moveToCart = function (index) {
        const newlyAdded = addToCart(index);

        const list = getWishlist().filter(x => x !== index);
        saveWishlist(list);
        showToast(newlyAdded ? "Moved to cart" : "Already in cart");
        renderWishlist();
    };

    // keep the grid in sync when the wishlist changes in another tab
    window.addEventListener("storage", function (e) {
        if (e.key === "petbotWishlist") renderWishlist();
    });

    document.addEventListener("DOMContentLoaded", renderWishlist);
})();
