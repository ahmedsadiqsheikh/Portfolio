// cart page logic (homeCards + getCart/saveCart/addToCart/showToast come from js/products.js)
(function () {
    function removeItem(id) {
        const cart = getCart().filter(x => x.id !== id);
        saveCart(cart);
        showToast("Removed from cart");
        renderCart();
    }

    function renderCart() {
        const listEl = document.getElementById("cartItems");
        if (!listEl) return;
        const summary = document.getElementById("cartSummary");
        const empty = document.getElementById("cartEmpty");
        const subtotalEl = document.getElementById("subtotal");
        const totalEl = document.getElementById("cartTotal");
        const countEl = document.getElementById("cartItemCount");

        const cart = getCart();
        const valid = cart.filter(x => homeCards[x.id]);

        let html = "";
        let subtotal = 0;
        let itemCount = 0;

        valid.forEach(item => {
            const p = homeCards[item.id];
            const lineTotal = p.p_2 * item.qty;
            subtotal += lineTotal;
            itemCount += item.qty;
            html += `
                <div class="cart-item" data-index="${item.id}">
                    <img src="${p.img_card}" alt="${p.desc}">
                    <div class="cart-item-info">
                        <p class="cart-item-name">${p.desc}</p>
                        <div class="cart-item-rating">${renderStars(p.rating || 5)}</div>
                        <p class="cart-item-unit">${formatPrice(p.p_2)} / piece</p>
                    </div>
                    <div class="qty-control">
                        <button class="qty-btn" data-action="dec" aria-label="Decrease quantity">&minus;</button>
                        <span class="qty-val">${item.qty}</span>
                        <button class="qty-btn" data-action="inc" aria-label="Increase quantity">+</button>
                    </div>
                    <div class="cart-item-total">${formatPrice(lineTotal)}</div>
                    <button class="cart-remove" aria-label="Remove item"><i class="bi bi-trash3"></i></button>
                </div>`;
        });

        listEl.innerHTML = html;
        if (subtotalEl) subtotalEl.textContent = formatPrice(subtotal);
        if (totalEl) totalEl.textContent = formatPrice(subtotal);
        if (countEl) countEl.textContent = itemCount;
        if (empty) empty.style.display = valid.length ? "none" : "block";
        if (summary) summary.style.display = valid.length ? "block" : "none";

        // quantity + / - controls
        listEl.querySelectorAll(".qty-btn").forEach(btn => {
            btn.addEventListener("click", function () {
                const row = this.closest(".cart-item");
                const id = parseInt(row.dataset.index);
                const cart = getCart();
                const item = cart.find(x => x.id === id);
                if (!item) return;

                if (this.dataset.action === "inc") {
                    item.qty++;
                } else {
                    item.qty--;
                    if (item.qty <= 0) {
                        removeItem(id);
                        return;
                    }
                }
                saveCart(cart);
                renderCart();
            });
        });

        // remove buttons
        listEl.querySelectorAll(".cart-remove").forEach(btn => {
            btn.addEventListener("click", function () {
                const row = this.closest(".cart-item");
                removeItem(parseInt(row.dataset.index));
            });
        });
    }

    // keep the page in sync when the cart changes in another tab
    window.addEventListener("storage", function (e) {
        if (e.key === "petbotCart") renderCart();
    });

    document.addEventListener("DOMContentLoaded", renderCart);
})();
