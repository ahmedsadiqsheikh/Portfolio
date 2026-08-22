// order success page logic (homeCards comes from js/products.js)
(function () {
    function renderOrder() {
        const raw = localStorage.getItem("petbotLastOrder");
        const order = raw ? JSON.parse(raw) : null;

        const content = document.getElementById("orderContent");
        const empty = document.getElementById("orderEmpty");

        if (!order) {
            if (content) content.style.display = "none";
            if (empty) empty.style.display = "block";
            return;
        }

        const idEl = document.getElementById("orderId");
        const dateEl = document.getElementById("orderDate");
        const itemsEl = document.getElementById("orderItems");
        const totalEl = document.getElementById("orderTotal");

        if (idEl) idEl.textContent = order.id;
        if (dateEl) dateEl.textContent = order.date || "";

        let html = "";
        (order.items || []).forEach(item => {
            const p = homeCards[item.id];
            if (!p) return;
            const line = p.p_2 * item.qty;
            html += '<div class="checkout-line">' +
                '<span>' + p.desc + ' <small>&times; ' + item.qty + '</small></span>' +
                '<span>' + formatPrice(line) + '</span></div>';
        });
        if (itemsEl) itemsEl.innerHTML = html;
        if (totalEl) totalEl.textContent = formatPrice(order.subtotal || 0);
    }

    document.addEventListener("DOMContentLoaded", renderOrder);
})();
