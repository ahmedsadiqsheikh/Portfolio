// checkout page logic (homeCards + cart helpers come from js/products.js)
// validation states + masks use shared helpers from js/formkit.js
(function () {
    // 3-letter abbreviations only — the input mask caps the month field at
    // 3 characters, so full names can never be typed
    const MONTHS = [
        "jan", "feb", "mar", "apr", "may", "jun",
        "jul", "aug", "sep", "oct", "nov", "dec"
    ];

    // validation rules: { id, mask?, test(value) -> bool, msg }
    const rules = [
        { id: "fname", test: v => v.trim().length >= 3, msg: "Please enter your full name" },
        { id: "email", test: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()), msg: "Please enter a valid email address" },
        { id: "adr", test: v => v.trim().length >= 5, msg: "Please enter your address" },
        { id: "city", test: v => v.trim().length >= 2, msg: "Please enter your city" },
        { id: "state", test: v => v.trim().length >= 2, msg: "Please enter your state" },
        { id: "zip", test: v => /^[0-9A-Za-z -]{4,10}$/.test(v.trim()), msg: "Enter a valid zip / postal code" },
        { id: "cname", test: v => v.trim().length >= 3, msg: "Please enter the name on your card" },
        { id: "ccnum", mask: "card",
            test: v => /^\d{16}$/.test(v.replace(/[\s-]/g, "")),
            msg: "Card number must be 16 digits",
            testLuhn: v => FormKit.luhn(v) },
        { id: "expmonth", mask: "month",
            test: v => /^(0?[1-9]|1[0-2])$/.test(v.trim()) || MONTHS.indexOf(v.trim().toLowerCase()) !== -1,
            msg: "Enter a valid month (1-12)" },
        { id: "expyear", mask: "digits4",
            test: v => /^\d{4}$/.test(v.trim()) && parseInt(v.trim(), 10) >= new Date().getFullYear() && parseInt(v.trim(), 10) <= new Date().getFullYear() + 25,
            msg: "Enter a valid expiry year" },
        { id: "cvv", mask: "digits4",
            test: v => /^\d{3,4}$/.test(v.trim()),
            msg: "CVV must be 3-4 digits" }
    ];

    function ruleMsg(rule, value) {
        if (!rule.test(value)) return rule.msg;
        if (rule.id === "ccnum" && !rule.testLuhn(value)) return "Card number failed the checksum — please re-check the digits";
        return "";
    }

    function applyMask(rule) {
        const input = document.getElementById(rule.id);
        if (!input || !rule.mask) return;
        if (rule.mask === "card") FormKit.maskCardNumber(input);
        else if (rule.mask === "month") FormKit.maskMonth(input);
        else if (rule.mask === "digits4") FormKit.maskDigits(input, 4);
    }

    // returns the first invalid input (or null when everything is valid)
    function validateCheckout() {
        let firstInvalid = null;
        rules.forEach(rule => {
            const input = document.getElementById(rule.id);
            if (!input) return;
            const msg = ruleMsg(rule, input.value);
            if (msg) {
                FormKit.markInvalid(input, msg);
                if (!firstInvalid) firstInvalid = input;
            } else {
                FormKit.markValid(input);
            }
        });
        return firstInvalid;
    }

    // show the inline success panel + confetti, hide the form, then redirect
    function showSuccessThenRedirect() {
        const form = document.querySelector("form");
        const success = document.getElementById("checkoutSuccess");
        const btn = document.getElementById("orderBtn");
        if (form) form.classList.add("d-none");
        if (btn) btn.style.display = "none";
        if (success) {
            success.classList.remove("d-none");
            FormKit.confetti(success);
            success.scrollIntoView({ behavior: "smooth", block: "center" });
        }
        setTimeout(function () {
            window.location.href = "order-success.html";
        }, 1600);
    }

    function renderCheckoutCart() {
        const listEl = document.getElementById("checkoutItems");
        if (!listEl) return;
        const emptyEl = document.getElementById("checkoutEmpty");
        const totalsEl = document.getElementById("checkoutTotals");
        const subtotalEl = document.getElementById("checkoutSubtotal");
        const totalEl = document.getElementById("checkoutTotal");

        const cart = getCart();
        const valid = cart.filter(x => homeCards[x.id]);

        let html = "";
        let subtotal = 0;
        valid.forEach(item => {
            const p = homeCards[item.id];
            const line = p.p_2 * item.qty;
            subtotal += line;
            html += '<div class="checkout-line">' +
                '<span>' + p.desc + ' <small>&times; ' + item.qty + '</small></span>' +
                '<span>' + formatPrice(line) + '</span></div>';
        });

        listEl.innerHTML = html;
        if (emptyEl) emptyEl.style.display = valid.length ? "none" : "block";
        if (totalsEl) totalsEl.style.display = valid.length ? "block" : "none";
        if (subtotalEl) subtotalEl.textContent = formatPrice(subtotal);
        if (totalEl) totalEl.textContent = formatPrice(subtotal);
    }

    document.addEventListener("DOMContentLoaded", function () {
        renderCheckoutCart();

        // masks first, then live validation on blur / typing (mask listeners
        // run before the validation ones, so the value is already formatted)
        rules.forEach(rule => {
            const input = document.getElementById(rule.id);
            if (!input) return;
            applyMask(rule);
            FormKit.wireLive(input, function (value) {
                return ruleMsg(rule, value);
            });
        });

        // placing the order: cart first, then validate fields, then clear the cart
        const form = document.querySelector("form");
        if (form) {
            form.addEventListener("submit", function (e) {
                e.preventDefault();

                const valid = getCart().filter(x => homeCards[x.id]);
                if (valid.length === 0) {
                    // gentle inline notice instead of a jarring alert()
                    const emptyEl = document.getElementById("checkoutEmpty");
                    if (emptyEl) {
                        emptyEl.style.display = "block";
                        emptyEl.classList.add("shake");
                        emptyEl.scrollIntoView({ behavior: "smooth", block: "center" });
                        setTimeout(function () { emptyEl.classList.remove("shake"); }, 500);
                    }
                    return;
                }

                const firstInvalid = validateCheckout();
                if (firstInvalid) {
                    FormKit.focusFirstInvalid(form);
                    return;
                }

                // save the order, clear the cart, show success, then go to confirmation
                let subtotal = 0;
                valid.forEach(item => { subtotal += homeCards[item.id].p_2 * item.qty; });
                const order = {
                    id: "PB-" + Date.now().toString(36).slice(-6).toUpperCase(),
                    items: valid.map(item => ({ id: item.id, qty: item.qty })),
                    subtotal: subtotal,
                    date: new Date().toLocaleDateString(undefined, { year: "numeric", month: "long", day: "numeric" })
                };
                localStorage.setItem("petbotLastOrder", JSON.stringify(order));
                saveCart([]);
                showSuccessThenRedirect();
            });
        }
    });
})();
