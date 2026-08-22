// shared product data (used by index.html and wishlist.html)
const homeCards = [
    {
        img_card: "images_src/cups/cup1.webp",
        desc: "Premium PET Cup — 12oz",
        p_1: 250,
        p_2: 150,
        rating: 4.6,
        href: "glass.html"
    },
    {
        img_card: "images_src/cups/cup2.webp",
        desc: "Sipper Cup — 9oz",
        p_1: 300,
        p_2: 220,
        rating: 4.2,
        href: "glass.html"
    },
    {
        img_card: "images_src/cups/cup3.webp",
        desc: "Party Cups — Set of 6",
        p_1: 350,
        p_2: 250,
        rating: 5,
        href: "glass.html"
    },
    {
        img_card: "images_src/jars/jar1.webp",
        desc: "Air-tight PET Jar — Small",
        p_1: 399,
        p_2: 249,
        rating: 4.6,
        href: "jar.html"
    },
    {
        img_card: "images_src/jars/jar2.webp",
        desc: "5 LBS Bulk Storage Jar",
        p_1: 850,
        p_2: 650,
        rating: 4.3,
        href: "jar.html"
    },
    {
        img_card: "images_src/jars/jar3.webp",
        desc: "Round Jar — Small (Set of 6)",
        p_1: 500,
        p_2: 399,
        rating: 3.8,
        href: "jar.html"
    },
    {
        img_card: "images_src/bottles/bottles1.webp",
        desc: "Round Bottle — Medium",
        p_1: 649,
        p_2: 549,
        rating: 4.4,
        href: "bottles.html"
    },
    {
        img_card: "images_src/bottles/bottles5.webp",
        desc: "Round Bottle — Long",
        p_1: 700,
        p_2: 550,
        rating: 4.8,
        href: "bottles.html"
    }
];

// shared helpers ------------------------------------------------------------

// format a price as PKR with thousands separator (en-IN: 2,2,3 grouping)
function formatPrice(n) {
    const num = Math.round(Number(n) || 0);
    return "PKR " + num.toLocaleString("en-IN");
}

// cart helpers (shared by index, wishlist and cart pages)
function getCart() {
    const raw = JSON.parse(localStorage.getItem("petbotCart") || "[]");
    // normalize legacy plain-index entries to { id, qty }
    return raw.map(item => (typeof item === "number" ? { id: item, qty: 1 } : item));
}

function saveCart(cart) {
    localStorage.setItem("petbotCart", JSON.stringify(cart));
    if (typeof updateCartBadge === "function") updateCartBadge();
}

// returns true if the item was newly added, false if qty was incremented
function addToCart(index) {
    const cart = getCart();
    const found = cart.find(x => x.id === index);
    if (found) {
        found.qty++;
        saveCart(cart);
        return false;
    }
    cart.push({ id: index, qty: 1 });
    saveCart(cart);
    return true;
}

// toast notification (shared by index, wishlist, cart, and now all pages)
let toastTimer;
function showToast(msg) {
    // fallback: create toast element on the fly if missing from page
    let t = document.getElementById("toastMsg");
    if (!t) {
        t = document.createElement("div");
        t.id = "toastMsg";
        t.className = "toast-msg";
        document.body.appendChild(t);
    }
    t.innerText = msg;
    t.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove("show"), 2200);
}

// star rating renderer (full / half / empty)
function renderStars(rating) {
    let html = "";
    for (let i = 1; i <= 5; i++) {
        if (rating >= i) {
            html += '<i class="bi bi-star-fill"></i>';
        } else if (rating >= i - 0.5) {
            html += '<i class="bi bi-star-half"></i>';
        } else {
            html += '<i class="bi bi-star"></i>';
        }
    }
    return html;
}

// shared product card template
// opts: { show: bool, quickView: bool, activeWishlist: bool, label: string }
function buildProductCard(p, index, opts) {
    opts = opts || {};
    const discount = Math.max(0, Math.round((1 - p.p_2 / p.p_1) * 100));
    const showClass = opts.show ? " show" : "";
    const activeClass = opts.activeWishlist ? " active" : "";
    const iconClass = opts.activeWishlist ? "bi-heart-fill" : "bi-heart";
    const label = opts.label || "Add to wishlist";
    const quickViewBtn = opts.quickView === false
        ? ""
        : `<button class="card-quickview" onclick="quickView(${index})">
                  <i class="bi bi-eye"></i> Quick View
                </button>`;
    // note: moveToCart() is defined in js/wishlist.js, addToCartFromCard() in js/script.js
    // (only pass these flags on pages that provide the matching global)
    const cartBtn = opts.moveToCart
        ? `<button class="card-cart-btn" onclick="moveToCart(${index})">
                  <i class="bi bi-cart-plus"></i> Move to Cart
                </button>`
        : opts.addToCart
            ? `<button class="card-cart-btn" onclick="addToCartFromCard(${index})">
                  <i class="bi bi-cart-plus"></i> Add to Cart
                </button>`
            : "";

    return `
          <div class="col-lg-3 col-md-4 col-12 p-0">
            <div class="home-card${showClass}">
              <span class="card-discount">-${discount}%</span>
              <button class="wishlist-btn${activeClass}" data-index="${index}" aria-label="${label}">
                  <i class="${iconClass}"></i>
              </button>
              <div class="card-img-wrap">
                <a href="${p.href}"><img loading="lazy" class="home-card-img" src="${p.img_card}" alt="${p.desc}"></a>
                ${quickViewBtn}
              </div>
              <div class="card-body">
                <p class="home-card-descrip">${p.desc}</p>
                <div class="card-rating">${renderStars(p.rating || 5)}<span class="rating-num">${(p.rating || 5).toFixed(1)}</span></div>
                <div class="card-foot">
                  <div class="card-prices">
                    <span class="duplicate-price">${formatPrice(p.p_1)}</span>
                    <span class="price">${formatPrice(p.p_2)}</span>
                  </div>
                  ${cartBtn}
                </div>
              </div>
            </div>
          </div>`;
}
