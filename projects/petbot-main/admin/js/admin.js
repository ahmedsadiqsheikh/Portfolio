/* ============================================================
   PETBOT — ADMIN PANEL (client-side, localStorage-backed)
   Single shared script: auth gate · shell · data store ·
   dashboard charts · CRUD for every module
   ============================================================ */
(function () {
  "use strict";

  /* ============================================================
     HELPERS
     ============================================================ */
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (m) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[m];
    });
  }

  function uid(p) {
    return p + "-" + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
  }

  var LS = {
    get: function (k, d) {
      try { var v = JSON.parse(localStorage.getItem(k)); return v === null || v === undefined ? d : v; }
      catch (e) { return d; }
    },
    set: function (k, v) { localStorage.setItem(k, JSON.stringify(v)); },
    del: function (k) { localStorage.removeItem(k); }
  };

  function initialsOf(name) {
    return String(name || "?").trim().split(/\s+/).slice(0, 2).map(function (w) { return (w[0] || "").toUpperCase(); }).join("") || "?";
  }

  // friendly first name for the dashboard greeting ("Welcome back, …")
  function greetName() {
    var n = String(Settings().profile.name || "").trim();
    if (!n || n.toLowerCase() === "store admin") return "Admin"; // legacy default name
    return n.split(/\s+/)[0];
  }

  var MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

  function fmtMoney(n) {
    var cur = (Settings().general || {}).currency || "Rs";
    return cur + " " + Number(n || 0).toLocaleString("en-PK");
  }

  function fmtNum(n) { return Number(n || 0).toLocaleString("en-PK"); }

  function fmtDate(iso) {
    if (!iso) return "-";
    var d = new Date(iso);
    if (isNaN(d)) return "-";
    return d.getDate() + " " + MONTHS[d.getMonth()] + " " + d.getFullYear();
  }

  function fmtTimeAgo(iso) {
    if (!iso) return "";
    var t = new Date(iso).getTime();
    if (isNaN(t)) return "";
    var s = Math.max(1, Math.floor((Date.now() - t) / 1000));
    if (s < 60) return "just now";
    var m = Math.floor(s / 60);
    if (m < 60) return m + "m ago";
    var h = Math.floor(m / 60);
    if (h < 24) return h + "h ago";
    var d = Math.floor(h / 24);
    if (d < 30) return d + "d ago";
    return fmtDate(iso);
  }

  function daysAgo(n, h) {
    var d = new Date();
    d.setDate(d.getDate() - n);
    d.setHours(h == null ? 11 : h, 20, 0, 0);
    return d.toISOString();
  }

  /* ============================================================
     DEFAULT SETTINGS + STORE KEYS
     ============================================================ */
  var K = {
    seeded: "pbAdmin_seeded",
    products: "pbAdmin_products",
    orders: "pbAdmin_orders",
    customers: "pbAdmin_customers",
    categories: "pbAdmin_categories",
    gallery: "pbAdmin_gallery",
    messages: "pbAdmin_messages",
    reviews: "pbAdmin_reviews",
    settings: "pbAdmin_settings",
    importedOrders: "pbAdmin_importedOrders",
    importedMsgs: "pbAdmin_importedMsgs"
  };

  function defaultSettings() {
    return {
      profile: { name: "Admin", email: "admin@petbot.com", phone: "0316 0260319", avatar: "" },
      website: {
        name: "PETBOT", tagline: "Premium PET Packaging",
        email: "petbot@gmail.com", phone: "0316 0260319",
        address: "Baldia Town, Karachi, Pakistan"
      },
      social: { facebook: "", instagram: "", whatsapp: "", youtube: "", linkedin: "" },
      security: (window.PB_CONFIG && window.PB_CONFIG.security) || { user: "admin", pass: "admin123" },
      general: { currency: "Rs", lowStock: 10, perPage: 8, maintenance: false }
    };
  }

  function Settings() {
    var s = LS.get(K.settings, null);
    var def = defaultSettings();
    if (!s) return def;
    // deep-merge so newly added keys never break old data
    return {
      profile: Object.assign({}, def.profile, s.profile),
      website: Object.assign({}, def.website, s.website),
      social: Object.assign({}, def.social, s.social),
      security: Object.assign({}, def.security, s.security),
      general: Object.assign({}, def.general, s.general)
    };
  }

  function saveSettings(s) { LS.set(K.settings, s); }

  /* ============================================================
     SEED DATA
     ============================================================ */
  function img(p) { return "../images_src/" + p; }

  function seedProducts() {
    var mk = function (name, category, price, oldPrice, qty, file, rating, desc, added) {
      return {
        id: uid("p"), name: name, category: category,
        price: price, oldPrice: oldPrice, qty: qty,
        image: img(file), rating: rating || 4.5,
        desc: desc || "Premium " + category.toLowerCase() + " — eco-friendly, food-grade PET packaging.",
        added: added || daysAgo(Math.floor(Math.random() * 200))
      };
    };
    var P = [];
    // bottles
    P.push(mk("Classic Water Bottle 500ml", "Bottles", 150, 250, 240, "bottles/bottles1.webp", 4.5));
    P.push(mk("Sports Bottle 750ml", "Bottles", 220, 320, 180, "bottles/bottles2.webp", 4));
    P.push(mk("Mineral Bottle 1L", "Bottles", 200, 300, 320, "bottles/bottles3.webp", 4.5));
    P.push(mk("Dispenser Bottle 1.5L", "Bottles", 380, 480, 96, "bottles/bottles4.webp", 4.2));
    P.push(mk("Round Jar Medium", "Bottles", 549, 649, 60, "bottles/bottles5.webp", 4));
    P.push(mk("Round Jar Long", "Bottles", 550, 700, 44, "bottles/bottles6.webp", 5));
    P.push(mk("Travel Bottle 250ml", "Bottles", 120, 180, 150, "bottles/bottles7.webp", 3.8));
    P.push(mk("Oil Bottle 1L", "Bottles", 450, 550, 8, "bottles/bottles8.webp", 4.3));
    P.push(mk("Pharma Bottle 100ml", "Bottles", 110, 150, 0, "bottles/bottles9.webp", 4));
    // jars
    P.push(mk("Pantry Storage Jar", "Jars", 249, 399, 130, "jars/jar1.webp", 4.5));
    P.push(mk("5 LBS Jar", "Jars", 650, 850, 70, "jars/jar2.webp", 4));
    P.push(mk("Round Jar Small", "Jars", 399, 500, 110, "jars/jar3.webp", 3.5));
    P.push(mk("Spice Jar Set", "Jars", 330, 420, 85, "jars/jar4.webp", 4.7));
    P.push(mk("Bulk Food Jar 2L", "Jars", 540, 690, 40, "jars/jar5.webp", 4.4));
    P.push(mk("Glass Canister 1L", "Jars", 290, 380, 5, "jars/jar6.webp", 4.1));
    P.push(mk("Honey Jar 500ml", "Jars", 190, 260, 210, "jars/jar7.webp", 4.6));
    P.push(mk("Cosmetic Jar 100g", "Jars", 150, 210, 160, "jars/jar8.webp", 4.2));
    P.push(mk("Square Jar 750ml", "Jars", 360, 460, 55, "jars/jar9.webp", 3.9));
    // cups
    P.push(mk("Cold Cup 12oz", "Cups", 250, 350, 300, "cups/cup1.webp", 4.5));
    P.push(mk("Party Cup 9oz", "Cups", 190, 280, 260, "cups/cup2.webp", 4));
    P.push(mk("Smoothie Cup 16oz", "Cups", 320, 420, 120, "cups/cup3.webp", 4.8));
    P.push(mk("Iced Coffee Cup 20oz", "Cups", 370, 480, 90, "cups/cup4.webp", 4.3));
    P.push(mk("Shot Cup 2oz", "Cups", 60, 90, 500, "cups/cup5.webp", 4));
    P.push(mk("Hot Drink Cup 8oz", "Cups", 170, 240, 145, "cups/cup6.webp", 3.7));

    // a few products ship with size variants (each with its own price + stock)
    var withVariants = function (p, list) {
      p.variants = list.map(function (v) {
        return { id: uid("v"), label: v[0], price: v[1], oldPrice: v[2] || 0, qty: v[3] };
      });
      p.price = Math.min.apply(null, p.variants.map(function (v) { return v.price; }));
      var omax = Math.max.apply(null, p.variants.map(function (v) { return v.oldPrice || 0; }));
      p.oldPrice = omax > 0 ? omax : p.oldPrice;
      p.qty = p.variants.reduce(function (s, v) { return s + v.qty; }, 0);
      return p;
    };
    withVariants(P[0], [["250ml", 120, 200, 90], ["500ml", 150, 250, 240], ["1L", 200, 300, 120]]);
    withVariants(P[1], [["500ml", 160, 240, 100], ["750ml", 220, 320, 180], ["1L", 260, 360, 6]]);   // 1L is low stock
    withVariants(P[2], [["500ml", 130, 200, 150], ["1L", 200, 300, 320], ["1.5L", 260, 360, 0]]);  // 1.5L is out of stock
    withVariants(P[18], [["9oz", 190, 280, 120], ["12oz", 250, 350, 300], ["16oz", 300, 400, 90]]);
    return P;
  }

  function seedCategories() {
    return [
      { id: "cat-bottles", name: "Bottles", slug: "bottles", desc: "Water, beverage & oil PET bottles", image: img("bottles/bottles1.webp") },
      { id: "cat-jars", name: "Jars", slug: "jars", desc: "Storage, spice & bulk food jars", image: img("jars/jar1.webp") },
      { id: "cat-cups", name: "Cups", slug: "cups", desc: "Cold cups, party & beverage cups", image: img("cups/cup1.webp") }
    ];
  }

  function seedCustomers() {
    var mk = function (name, email, phone, city, joined, status) {
      return { id: uid("c"), name: name, email: email, phone: phone, city: city, joined: joined, status: status || "active" };
    };
    return [
      mk("Ahmed Raza", "ahmed.raza@gmail.com", "0300 1234567", "Karachi", daysAgo(320), "active"),
      mk("Fatima Khan", "fatima.khan@outlook.com", "0312 7654321", "Lahore", daysAgo(280), "active"),
      mk("Bilal Hussain", "bilal.h@yahoo.com", "0333 4567890", "Islamabad", daysAgo(240), "active"),
      mk("Ayesha Siddiqui", "ayesha.s@gmail.com", "0345 2345678", "Karachi", daysAgo(205), "active"),
      mk("Usman Tariq", "usman.t@hotmail.com", "0321 8765432", "Faisalabad", daysAgo(170), "blocked"),
      mk("Sara Malik", "sara.malik@gmail.com", "0301 9988776", "Multan", daysAgo(140), "active"),
      mk("Hassan Ali", "hassan.ali@gmail.com", "0344 1122334", "Rawalpindi", daysAgo(95), "active"),
      mk("Zainab Noor", "zainab.noor@gmail.com", "0313 4455667", "Karachi", daysAgo(60), "active"),
      mk("Omar Farooq", "omar.f@gmail.com", "0302 6677889", "Hyderabad", daysAgo(28), "active"),
      mk("Mahnoor Shah", "mahnoor.s@gmail.com", "0335 2233445", "Peshawar", daysAgo(6), "active")
    ];
  }

  function seedOrders(customers) {
    // reuse the SAME customer ids that are stored, so order→customer links stay valid
    customers = customers || seedCustomers();
    var cid = function (i) { return customers[i % customers.length].id; };
    // status, days ago, item tuples [productIdx(1-24), qty], payment
    var defs = [
      ["delivered", 3,  [[0, 12], [18, 24]], "COD"],
      ["delivered", 6,  [[9, 10], [11, 16]], "Card"],
      ["delivered", 12, [[19, 40], [22, 20]], "COD"],
      ["delivered", 18, [[1, 25], [0, 30]], "Card"],
      ["delivered", 26, [[12, 8], [14, 6]], "COD"],
      ["shipped", 2,    [[2, 50], [20, 18]], "Card"],
      ["shipped", 5,    [[15, 20]], "COD"],
      ["processing", 1, [[3, 15], [5, 22]], "Card"],
      ["processing", 4, [[21, 12], [23, 60]], "COD"],
      ["pending", 0,     [[6, 10], [7, 8]], "COD"],
      ["pending", 0,     [[8, 24]], "Card"],
      ["cancelled", 8,   [[4, 6]], "COD"],
      ["cancelled", 14,  [[16, 5], [17, 9]], "COD"],
      ["delivered", 34,  [[13, 14], [10, 20]], "Card"]
    ];
    var products = seedProducts();
    return defs.map(function (d, i) {
      var items = d[2].map(function (t) {
        var p = products[t[0]];
        return { pid: p.id, name: p.name, price: p.price, qty: t[1] };
      });
      var subtotal = items.reduce(function (sum, it) { return sum + it.price * it.qty; }, 0);
      var shipping = subtotal > 5000 ? 0 : 199;
      return {
        id: "PB-" + (1000 + i * 37).toString(36).toUpperCase() + (i + 1),
        customerId: cid(i * 3 + 1),
        items: items,
        subtotal: subtotal,
        shipping: shipping,
        total: subtotal + shipping,
        status: d[0],
        payment: d[3] || "COD",
        date: daysAgo(d[1], 10 + i),
        notes: i % 3 === 0 ? "Please call before delivery." : ""
      };
    });
  }

  function seedGallery() {
    var list = [];
    var folders = { "Bottles": "bottles/bottles", "Jars": "jars/jar", "Cups": "cups/cup" };
    var titles = {
      "Bottles": ["Classic Water Bottle", "Sports Bottle", "Mineral Bottle", "Dispenser Bottle", "Round Jar Medium", "Round Jar Long", "Travel Bottle", "Oil Bottle", "Pharma Bottle"],
      "Jars": ["Pantry Jar", "5 LBS Jar", "Round Jar Small", "Spice Jar Set", "Bulk Food Jar", "Canister 1L", "Honey Jar", "Cosmetic Jar", "Square Jar"],
      "Cups": ["Cold Cup 12oz", "Party Cup 9oz", "Smoothie Cup", "Iced Coffee Cup", "Shot Cup", "Hot Cup 8oz", "Cold Cup XL", "Juice Cup", "Mini Cup"]
    };
    Object.keys(folders).forEach(function (cat) {
      for (var i = 1; i <= 9; i++) {
        list.push({
          id: uid("g"),
          src: img(folders[cat] + i + ".webp"),
          category: cat,
          title: titles[cat][i - 1],
          added: daysAgo(Math.floor(Math.random() * 180))
        });
      }
    });
    return list;
  }

  function seedMessages() {
    var mk = function (name, email, subject, message, days, read) {
      return { id: uid("m"), name: name, email: email, subject: subject, message: message, at: daysAgo(days), read: !!read };
    };
    return [
      mk("Imran Sheikh", "imran.sheikh@gmail.com", "Bulk order for water bottles",
        "Assalam o Alaikum, we run a beverage company in Lahore and need 50,000 bottles (500ml) per month. Please share bulk pricing and lead time.",
        0, false),
      mk("Nadia Pervez", "nadia.p@gmail.com", "Custom label printing?",
        "Hi, do you offer custom label printing on jars? We need 5 LBS jars with our brand label for a honey business.",
        1, false),
      mk("Farhan Qureshi", "farhan.q@yahoo.com", "Sample request",
        "Can you courier 3 samples (one bottle, one jar, one cup) to our office in Karachi? We will pay the charges.",
        3, false),
      mk("Sana Javed", "sana.j@gmail.com", "Price list please",
        "Please send your latest price list for jars (all sizes). Thank you!",
        6, true),
      mk("Danish Aziz", "danish.aziz@gmail.com", "Partnership inquiry",
        "We are a packaging distributor in Multan looking for a manufacturing partner. Are you open to a partnership?",
        9, true)
    ];
  }

  function seedReviews() {
    var products = seedProducts();
    var mk = function (pi, name, rating, text, days, status) {
      return { id: uid("r"), pid: products[pi].id, name: name, rating: rating, text: text, at: daysAgo(days), status: status };
    };
    return [
      mk(0, "Imran Sheikh", 5, "Excellent quality bottles, delivery was on time. Bulk pricing is very competitive.", 2, "pending"),
      mk(9, "Nadia Pervez", 4, "Jars look great and are food-grade. Slightly slow delivery but worth it.", 5, "pending"),
      mk(18, "Sana Javed", 5, "Perfect cups for our cold drink shop. Customers love them!", 7, "pending"),
      mk(2, "Ahmed Raza", 5, "Very durable bottles, survived our logistics perfectly. Highly recommended.", 14, "approved"),
      mk(10, "Fatima Khan", 4, "Good jars at a fair price. Would order again.", 20, "approved"),
      mk(20, "Bilal Hussain", 5, "Best PET packaging supplier we have worked with so far.", 25, "approved"),
      mk(13, "Usman Tariq", 3, "Decent quality but shipping took longer than promised.", 32, "rejected"),
      mk(4, "Ayesha Siddiqui", 5, "The 5 LBS jars are perfect for our pantry line. Thank you PETBOT!", 40, "approved")
    ];
  }

  // one-time repairs for data created by older versions of the panel (idempotent)
  function migrateLegacyData() {
    try {
      var custs = LS.get(K.customers, []);
      var ords = LS.get(K.orders, null);
      var st = LS.get(K.settings, null);

      // seed order ids are deterministic → rebuild once and reuse for all repairs
      var seedCusts = seedCustomers();
      var rebuilt = seedOrders(seedCusts);
      var rebuiltById = {};
      rebuilt.forEach(function (r) { rebuiltById[r.id] = r; });

      var linked = {};
      var byEmail = {};
      custs.forEach(function (c) {
        linked[c.id] = true;
        byEmail[(c.email || "").toLowerCase()] = c.id;
      });

      // map each seed order → the stored customer that owns its original email,
      // so relinking stays correct even when signup accounts were appended later
      var seedById = {};
      seedCusts.forEach(function (c) { seedById[c.id] = c; });
      var relink = {};
      rebuilt.forEach(function (r) {
        var sc = seedById[r.customerId];
        var id = sc && byEmail[(sc.email || "").toLowerCase()];
        if (id) relink[r.id] = id;
      });

      var changed = false;
      (ords || []).forEach(function (o) {
        if (!o) return;
        // 1) seed orders stored the wrong payment value (day-count instead of the method)
        if (/^\d+$/.test(String(o.payment || "")) && rebuiltById[o.id]) {
          o.payment = rebuiltById[o.id].payment;
          changed = true;
        }
        // 3) broken customer link — older seeds created separate customer lists,
        //    so every order fell back to "Guest". Only touch seed-pattern orders.
        if (/^PB-/.test(o.id || "") && !linked[o.customerId] && relink[o.id]) {
          o.customerId = relink[o.id];
          changed = true;
        }
      });
      if (changed && ords) LS.set(K.orders, ords);

      // 2) legacy default profile name → "Admin" (keeps the greeting & topbar consistent)
      if (st && st.profile && st.profile.name === "Store Admin") {
        st.profile.name = "Admin";
        saveSettings(st);
      }
    } catch (e) { /* ignore */ }
  }

  function ensureSeeded() {
    if (LS.get(K.seeded, false)) return;
    LS.set(K.products, seedProducts());
    LS.set(K.categories, seedCategories());
    var custs = seedCustomers();
    LS.set(K.customers, custs);
    LS.set(K.orders, seedOrders(custs));
    LS.set(K.gallery, seedGallery());
    LS.set(K.messages, seedMessages());
    LS.set(K.reviews, seedReviews());
    LS.set(K.settings, defaultSettings());
    LS.set(K.importedOrders, []);
    LS.set(K.importedMsgs, []);
    LS.set(K.seeded, true);
  }

  function resetDemoData() {
    ["seeded", "products", "orders", "customers", "categories", "gallery", "messages", "reviews", "settings", "importedOrders", "importedMsgs"].forEach(function (k) {
      LS.del(K[k]);
    });
  }

  /* ============================================================
     LIVE IMPORT FROM THE STOREFRONT (localStorage)
     ============================================================ */
  function importLiveData() {
    // 1) orders — the checkout page stores the latest placed order
    try {
      var last = JSON.parse(localStorage.getItem("petbotLastOrder"));
      if (last && last.id) {
        var imported = LS.get(K.importedOrders, []);
        if (imported.indexOf(last.id) === -1) {
          var orders = LS.get(K.orders, []);
          var subtotal = last.subtotal || 0;
          var rawItems = (last.items || []).map(function (it) {
            return { pid: "store-" + it.id, name: "Storefront product", qty: it.qty || 1 };
          });
          var totalQty = rawItems.reduce(function (s, it) { return s + it.qty; }, 0) || 1;
          // the checkout only stores a subtotal, so spread it across the items
          // proportionally by quantity (remainder lands on the first line)
          var distributed = 0;
          var items = rawItems.map(function (it, i) {
            var price = i === 0 ? 0 : Math.round(subtotal * it.qty / totalQty);
            distributed += price;
            return { pid: it.pid, name: it.name, price: price, qty: it.qty };
          });
          if (items.length) items[0].price = Math.max(0, subtotal - distributed);
          orders.push({
            id: last.id, customerId: null, items: items, subtotal: subtotal,
            shipping: 0, total: subtotal, status: "pending", payment: "COD",
            date: last.date ? new Date(last.date).toISOString() : daysAgo(0), notes: "Placed via the store checkout."
          });
          LS.set(K.orders, orders);
          imported.push(last.id);
          LS.set(K.importedOrders, imported);
        }
      }
    } catch (e) { /* ignore */ }

    // 2) contact messages — contact.js already persists them
    try {
      var msgs = JSON.parse(localStorage.getItem("petbotMessages") || "[]");
      var stored = LS.get(K.messages, []);
      var known = LS.get(K.importedMsgs, []);
      var changed = false;
      msgs.forEach(function (m) {
        if (!m || !m.name || !m.message) return;
        var key = (m.at || "") + "|" + m.name + "|" + m.subject;
        if (known.indexOf(key) !== -1) return;
        stored.push({ id: uid("m"), name: m.name, email: m.email || "", subject: m.subject || "Contact message", message: m.message, at: m.at || daysAgo(0), read: false, source: "site" });
        known.push(key);
        changed = true;
      });
      if (changed) {
        LS.set(K.messages, stored);
        LS.set(K.importedMsgs, known);
      }
    } catch (e) { /* ignore */ }

    // 3) customers — signup.js persists accounts
    try {
      var accs = JSON.parse(localStorage.getItem("petbotAccounts") || "[]");
      var custs = LS.get(K.customers, []);
      var emails = {};
      custs.forEach(function (c) { emails[(c.email || "").toLowerCase()] = true; });
      var added = false;
      accs.forEach(function (a) {
        if (!a || !a.email || emails[a.email.toLowerCase()]) return;
        custs.push({ id: uid("c"), name: a.name || "Customer", email: a.email, phone: "", city: "", joined: a.joined || daysAgo(0), status: "active", source: "signup" });
        emails[a.email.toLowerCase()] = true;
        added = true;
      });
      if (added) LS.set(K.customers, custs);
    } catch (e) { /* ignore */ }

    // 4) reviews — the homepage review form persists to petbotReviews
    try {
      var revs = JSON.parse(localStorage.getItem("petbotReviews") || "[]");
      var storedR = LS.get(K.reviews, []);
      var haveIds = {};
      storedR.forEach(function (r) { haveIds[r.id] = true; });
      var addedR = false;
      revs.forEach(function (r) {
        if (!r || !r.text || haveIds[r.id]) return;
        storedR.push(r);
        haveIds[r.id] = true;
        addedR = true;
      });
      if (addedR) LS.set(K.reviews, storedR);
    } catch (e) { /* ignore */ }
  }

  /* ============================================================
     STATUS / BADGE MAPPINGS
     ============================================================ */
  var ORDER_STATUS = {
    pending: { label: "Pending", cls: "amber", icon: "bi-hourglass-split" },
    processing: { label: "Processing", cls: "blue", icon: "bi-gear" },
    shipped: { label: "Shipped", cls: "purple", icon: "bi-truck" },
    delivered: { label: "Delivered", cls: "green", icon: "bi-check-circle" },
    cancelled: { label: "Cancelled", cls: "red", icon: "bi-x-circle" }
  };

  function statusBadge(status, kind) {
    var map = kind === "review" ? {
      pending: { label: "Pending", cls: "amber" },
      approved: { label: "Approved", cls: "green" },
      rejected: { label: "Rejected", cls: "red" }
    } : ORDER_STATUS;
    var s = map[status] || { label: status || "—", cls: "gray" };
    return '<span class="pb-badge dot ' + s.cls + '"><i></i>' + esc(s.label) + "</span>";
  }

  function stockInfoQty(qty) {
    var low = (Settings().general || {}).lowStock || 10;
    if (qty <= 0) return { label: "Out of stock", cls: "red", key: "out" };
    if (qty <= low) return { label: "Low stock", cls: "orange", key: "low" };
    return { label: "In stock", cls: "green", key: "ok" };
  }

  function stockInfo(p) {
    return stockInfoQty(p.qty);
  }

  function discountOf(p) {
    if (!p.oldPrice || p.oldPrice <= p.price) return 0;
    return Math.round((1 - p.price / p.oldPrice) * 100);
  }

  // products with size variants (p.variants) expose a min/max price + total stock
  function variantInfo(p) {
    var v = p && p.variants;
    if (!v || !v.length) return null;
    var prices = v.map(function (x) { return Number(x.price) || 0; }).sort(function (a, b) { return a - b; });
    return {
      count: v.length,
      min: prices[0],
      max: prices[prices.length - 1],
      totalQty: v.reduce(function (s, x) { return s + (parseInt(x.qty, 10) || 0); }, 0)
    };
  }

  // best single-variant discount, used for the "% off" chip on variant products
  function maxVariantDiscount(p) {
    var best = 0;
    (p.variants || []).forEach(function (v) {
      if (v.oldPrice > v.price) best = Math.max(best, Math.round((1 - v.price / v.oldPrice) * 100));
    });
    return best;
  }

  function starHTML(rating) {
    var r = Number(rating) || 0;
    var html = "";
    for (var i = 1; i <= 5; i++) {
      html += i <= r ? '<i class="bi bi-star-fill"></i>' : (i - 0.5 <= r ? '<i class="bi bi-star-half"></i>' : '<i class="bi bi-star"></i>');
    }
    return '<span class="pb-stars" style="color:#f5a623;font-size:13px">' + html + "</span>";
  }

  /* ============================================================
     TOASTS
     ============================================================ */
  function toast(msg, type) {
    var wrap = $("#pbToasts");
    if (!wrap) { alert(msg); return; }
    var t = document.createElement("div");
    t.className = "pb-toast " + (type || "ok");
    t.innerHTML = '<i class="bi ' + (type === "err" ? "bi-x-circle-fill" : type === "warn" ? "bi-exclamation-triangle-fill" : "bi-check-circle-fill") + '"></i><span>' + esc(msg) + "</span>";
    wrap.appendChild(t);
    setTimeout(function () {
      t.classList.add("out");
      setTimeout(function () { t.remove(); }, 320);
    }, 2800);
  }

  /* ============================================================
     MODALS
     ============================================================ */
  var activeModal = null;

  function openModal(html, wide) {
    closeModal(true);
    var root = $("#pbModals");
    var back = document.createElement("div");
    back.className = "pb-modal-backdrop show";
    back.innerHTML = '<div class="pb-modal' + (wide ? " wide" : "") + '" role="dialog" aria-modal="true">' + html + "</div>";
    root.appendChild(back);
    activeModal = back;
    var first = back.querySelector("input, select, textarea, button");
    if (first) setTimeout(function () { first.focus(); }, 60);
    back.addEventListener("click", function (e) {
      if (e.target === back) closeModal();
    });
    document.addEventListener("keydown", pbEscHandler);
    return back;
  }

  function pbEscHandler(e) {
    if (e.key === "Escape") closeModal();
  }

  function closeModal(silent) {
    if (!silent) document.removeEventListener("keydown", pbEscHandler);
    var root = $("#pbModals");
    if (activeModal) { activeModal.remove(); activeModal = null; }
  }

  function confirmDialog(opts) {
    return new Promise(function (resolve) {
      var ico = opts.danger ? "bi-exclamation-triangle-fill danger" : opts.warn ? "bi-question-circle-fill info" : "bi-check-circle-fill success";
      var back = openModal(
        '<div class="pb-modal-head"><h3>' + esc(opts.title || "Are you sure?") + "</h3></div>" +
        '<div class="pb-modal-body" style="text-align:center">' +
        '<div class="pb-confirm-ico ' + ico.split(" ")[1] + '"><i class="bi ' + ico.split(" ")[0] + '"></i></div>' +
        "<p style='margin:0;font-size:14px;color:var(--pb-muted)'>" + esc(opts.message || "") + "</p></div>" +
        '<div class="pb-modal-foot">' +
        '<button class="pb-btn pb-btn-light" data-act="no">Cancel</button>' +
        '<button class="pb-btn ' + (opts.danger ? "pb-btn-danger" : "pb-btn-primary") + '" data-act="yes">' + esc(opts.okText || "Confirm") + "</button>" +
        "</div>", false);
      back.querySelectorAll("button").forEach(function (b) {
        b.addEventListener("click", function () {
          closeModal();
          resolve(b.getAttribute("data-act") === "yes");
        });
      });
    });
  }

  /* ============================================================
     THUMBNAIL / TABLE HELPERS
     ============================================================ */
  function fixThumbs(scope) {
    $$(".pb-thumb", scope).forEach(function (im) {
      im.addEventListener("error", function () {
        var s = document.createElement("span");
        s.className = im.className + " tile";
        s.style.cssText = "display:flex;align-items:center;justify-content:center";
        s.textContent = initialsOf(im.alt || "?");
        im.replaceWith(s);
      });
    });
  }

  function thumbHTML(src, alt, cls) {
    cls = cls || "pb-thumb";
    if (!src) {
      return '<span class="' + cls + ' tile" style="display:flex;align-items:center;justify-content:center">' + esc(initialsOf(alt || "?")) + "</span>";
    }
    return '<img class="' + cls + '" src="' + esc(src) + '" alt="' + esc(alt || "") + '" loading="lazy">';
  }

  function renderPager(holder, page, pages, onGo) {
    if (!holder) return;
    if (pages <= 1) { holder.innerHTML = ""; return; }
    var html = '<span class="pb-pager-info">Page ' + page + " of " + pages + "</span>";
    html += '<button data-p="' + (page - 1) + '" ' + (page <= 1 ? "disabled" : "") + '><i class="bi bi-chevron-left"></i></button>';
    var start = Math.max(1, page - 2);
    var end = Math.min(pages, start + 4);
    start = Math.max(1, end - 4);
    for (var i = start; i <= end; i++) {
      html += '<button data-p="' + i + '" class="' + (i === page ? "active" : "") + '">' + i + "</button>";
    }
    html += '<button data-p="' + (page + 1) + '" ' + (page >= pages ? "disabled" : "") + '><i class="bi bi-chevron-right"></i></button>';
    holder.innerHTML = html;
    $$("button", holder).forEach(function (b) {
      b.addEventListener("click", function () {
        if (b.disabled) return;
        onGo(parseInt(b.getAttribute("data-p"), 10));
      });
    });
  }

  function emptyState(icon, title, sub) {
    return '<div class="pb-empty"><i class="bi ' + icon + '"></i><b>' + esc(title) + "</b><span>" + esc(sub || "") + "</span></div>";
  }

  /* ============================================================
     CHARTS (dependency-free SVG)
     ============================================================ */
  function monthlySeries() {
    var orders = LS.get(K.orders, []);
    var months = [];
    for (var i = 5; i >= 0; i--) {
      var d = new Date();
      d.setDate(1);
      d.setMonth(d.getMonth() - i);
      months.push({ label: MONTHS[d.getMonth()] + " '" + String(d.getFullYear()).slice(2), key: d.getFullYear() + "-" + (d.getMonth() + 1), value: 0, count: 0 });
    }
    orders.forEach(function (o) {
      if (o.status === "cancelled") return;
      var d = new Date(o.date);
      var key = d.getFullYear() + "-" + (d.getMonth() + 1);
      var m = months.filter(function (x) { return x.key === key; })[0];
      if (m) { m.value += o.total; m.count++; }
    });
    return months;
  }

  function drawSalesChart() {
    var box = $("#salesChart");
    if (!box) return;
    var data = monthlySeries();
    var W = box.clientWidth || 600;
    var H = 240;
    var padL = 52, padR = 14, padT = 20, padB = 34;
    var max = Math.max.apply(null, data.map(function (m) { return m.value; })).valueOf() || 1;
    var innerW = W - padL - padR;
    var innerH = H - padT - padB;
    var step = innerW / Math.max(1, data.length - 1);

    var fmtAxis = function (v) {
      if (v >= 1000000) return (v / 1000000).toFixed(1) + "M";
      if (v >= 1000) return (v / 1000).toFixed(0) + "k";
      return String(Math.round(v));
    };

    var html = '<svg width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + " " + H + '" role="img" aria-label="Sales overview chart">';
    // grid lines + y labels
    for (var g = 0; g <= 4; g++) {
      var y = padT + innerH - (innerH * g / 4);
      var val = max * g / 4;
      html += '<line x1="' + padL + '" y1="' + y + '" x2="' + (W - padR) + '" y2="' + y + '" stroke="#e8efea" stroke-width="1" stroke-dasharray="3 4"/>';
      html += '<text x="' + (padL - 8) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10.5" fill="#93a69c">' + fmtAxis(val) + "</text>";
    }
    // area + line
    var pts = data.map(function (m, i) {
      var x = padL + i * step;
      var y = padT + innerH - (m.value / max) * innerH;
      return { x: x, y: y, value: m.value };
    });
    var line = pts.map(function (p, i) { return (i ? "L" : "M") + p.x.toFixed(1) + " " + p.y.toFixed(1); }).join(" ");
    var area = line + " L" + pts[pts.length - 1].x.toFixed(1) + " " + (padT + innerH) + " L" + pts[0].x.toFixed(1) + " " + (padT + innerH) + " Z";
    html += '<defs><linearGradient id="pbArea" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="#2EA05F" stop-opacity="0.34"/><stop offset="100%" stop-color="#2EA05F" stop-opacity="0.02"/></linearGradient></defs>';
    html += '<path d="' + area + '" fill="url(#pbArea)"/>';
    html += '<path d="' + line + '" fill="none" stroke="#198754" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>';
    // dots + x labels
    pts.forEach(function (p, i) {
      html += '<circle cx="' + p.x + '" cy="' + p.y + '" r="4.5" fill="#fff" stroke="#198754" stroke-width="2.5" data-i="' + i + '" style="cursor:pointer"/>';
      html += '<text x="' + p.x + '" y="' + (H - 10) + '" text-anchor="middle" font-size="10.5" fill="#6b7c72">' + data[i].label + "</text>";
    });
    html += "</svg>";
    html += '<div class="pb-chart-tooltip" id="salesTip"></div>';
    box.innerHTML = html;

    var tip = $("#salesTip", box);
    $$("circle", box).forEach(function (c) {
      c.addEventListener("mouseenter", function () {
        var i = parseInt(c.getAttribute("data-i"), 10);
        tip.innerHTML = "<b>" + esc(data[i].label) + "</b> · " + fmtMoney(data[i].value) + " · " + data[i].count + " order" + (data[i].count === 1 ? "" : "s");
        var r = c.getBoundingClientRect();
        var b = box.getBoundingClientRect();
        tip.style.left = (r.left - b.left + r.width / 2) + "px";
        tip.style.top = (r.top - b.top) + "px";
        tip.style.opacity = 1;
      });
      c.addEventListener("mouseleave", function () { tip.style.opacity = 0; });
    });

    var sum = data.reduce(function (a, m) { return a + m.value; }, 0);
    var avg = data.length ? Math.round(sum / data.length) : 0;
    var sumEl = $("#salesSummary");
    if (sumEl) sumEl.innerHTML = "<b>" + fmtMoney(sum) + "</b> total · avg " + fmtMoney(avg) + "/mo";
  }

  function drawStatusDonut() {
    var box = $("#statusDonut");
    if (!box) return;
    var orders = LS.get(K.orders, []);
    var counts = { pending: 0, processing: 0, shipped: 0, delivered: 0, cancelled: 0 };
    orders.forEach(function (o) { if (counts[o.status] !== undefined) counts[o.status]++; });
    var total = orders.length;
    var colors = { pending: "#ff9f1c", processing: "#0d6efd", shipped: "#7c3aed", delivered: "#198754", cancelled: "#dc3545" };
    var labels = { pending: "Pending", processing: "Processing", shipped: "Shipped", delivered: "Delivered", cancelled: "Cancelled" };

    if (!total) {
      box.innerHTML = emptyState("bi-clipboard-data", "No orders yet", "Orders will appear here.");
      return;
    }

    var size = 210, cx = size / 2, cy = size / 2, r = 76, sw = 30;
    var html = '<svg width="' + size + '" height="' + size + '" viewBox="0 0 ' + size + " " + size + '">';
    var circ = 2 * Math.PI * r;
    var offset = 0;
    ["pending", "processing", "shipped", "delivered", "cancelled"].forEach(function (k) {
      var frac = counts[k] / total;
      if (!frac) return;
      html += '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="none" stroke="' + colors[k] + '" stroke-width="' + sw + '" ' +
        'stroke-dasharray="' + (frac * circ) + " " + circ + '" stroke-dashoffset="' + (-offset) + '" transform="rotate(-90 ' + cx + " " + cy + ')" stroke-linecap="butt"/>';
      offset += frac * circ;
    });
    html += '<text x="' + cx + '" y="' + (cy - 4) + '" text-anchor="middle" font-size="26" font-weight="800" fill="#12372A" font-family="Inter,sans-serif">' + total + "</text>";
    html += '<text x="' + cx + '" y="' + (cy + 16) + '" text-anchor="middle" font-size="10.5" fill="#6b7c72">orders</text>';
    html += "</svg>";
    box.innerHTML = html;

    var legend = $("#donutLegend");
    if (legend) {
      legend.innerHTML = Object.keys(labels).map(function (k) {
        return '<span><i style="background:' + colors[k] + '"></i>' + labels[k] + " · " + counts[k] + "</span>";
      }).join("");
    }
  }

  function topProductsHTML(limit) {
    var orders = LS.get(K.orders, []);
    var agg = {};
    orders.forEach(function (o) {
      (o.items || []).forEach(function (it) {
        if (!agg[it.name]) agg[it.name] = { qty: 0, revenue: 0 };
        agg[it.name].qty += it.qty;
        agg[it.name].revenue += it.qty * (it.price || 0);
      });
    });
    var list = Object.keys(agg).map(function (n) { return { name: n, qty: agg[n].qty, revenue: agg[n].revenue }; })
      .sort(function (a, b) { return b.revenue - a.revenue; }).slice(0, limit || 6);
    if (!list.length) return emptyState("bi-box-seam", "No sales yet", "Ordered products will rank here.");
    return list.map(function (t, i) {
      return '<div class="pb-top-row">' +
        '<span class="pb-top-rank">' + (i + 1) + "</span>" +
        "<div style='min-width:0'><b>" + esc(t.name) + "</b><small>" + fmtNum(t.qty) + " units sold</small></div>" +
        '<div class="pb-top-meta"><b>' + fmtMoney(t.revenue) + "</b><small>revenue</small></div></div>";
    }).join("");
  }

  /* ============================================================
     DASHBOARD: STOCK ALERTS
     ============================================================ */
  function renderStockAlerts() {
    var box = $("#stockAlerts");
    if (!box) return;
    var products = LS.get(K.products, []);
    if (!products.length) {
      box.innerHTML = emptyState("bi-box-seam", "No products yet", "Add products to see stock alerts here.");
      return;
    }
    var low = (Settings().general || {}).lowStock || 10;
    var outP = [], lowP = [];
    var sizeOut = 0, sizeLow = 0;

    products.forEach(function (p) {
      var hasOut = false, hasLow = false;
      if (p.variants && p.variants.length) {
        p.variants.forEach(function (v) {
          var k = stockInfoQty(v.qty).key;
          if (k === "out") { hasOut = true; sizeOut++; }
          else if (k === "low") { hasLow = true; sizeLow++; }
        });
      } else {
        var k = stockInfoQty(p.qty).key;
        if (k === "out") hasOut = true;
        else if (k === "low") hasLow = true;
      }
      if (hasOut) outP.push(p);
      else if (hasLow) lowP.push(p);
    });

    var healthy = products.length - outP.length - lowP.length;
    var stat = function (num, sub, label, color) {
      return '<div class="pb-alert-stat"><b style="color:' + color + '">' + num + '</b><span>' + label + "</span><small> " + sub + "</small></div>";
    };

    var html = '<div class="pb-alert-stats">' +
      stat(outP.length, "product" + (outP.length === 1 ? "" : "s") + (sizeOut ? " · " + sizeOut + " size" + (sizeOut === 1 ? "" : "s") + " out" : ""), "Out of stock", "var(--pb-danger)") +
      stat(lowP.length, "product" + (lowP.length === 1 ? "" : "s") + (sizeLow ? " · " + sizeLow + " size" + (sizeLow === 1 ? "" : "s") + " low" : ""), "Low stock", "var(--pb-warn)") +
      stat(healthy, "product" + (healthy === 1 ? "" : "s") + " healthy", "In stock", "var(--pb-green)") +
      "</div>";

    var all = outP.concat(lowP);
    var alerts = all.slice(0, 6);
    if (!alerts.length) {
      html += '<div class="pb-empty" style="padding:20px"><i class="bi bi-check-circle" style="color:var(--pb-green)"></i><b>All products are in stock</b><span>Nothing needs attention right now.</span></div>';
    } else {
      html += '<div class="pb-top-list">' + alerts.map(function (p, i) {
        var critical = outP.indexOf(p) !== -1;
        var badges = (p.variants && p.variants.length)
          ? p.variants.filter(function (v) { return stockInfoQty(v.qty).key !== "ok"; }).map(function (v) {
              return '<span class="pb-badge ' + (v.qty <= 0 ? "red" : "orange") + '" style="margin:2px 0">' + esc(v.label) + " · " + fmtNum(v.qty) + "</span>";
            }).join(" ")
          : '<span class="pb-badge ' + (p.qty <= 0 ? "red" : "orange") + '">' + fmtNum(p.qty) + " left</span>";
        return '<div class="pb-top-row">' +
          '<span class="pb-top-rank" style="background:' + (critical ? "#fdecee" : "#fff3e0") + ";color:" + (critical ? "var(--pb-danger)" : "var(--pb-amber)") + '">' + (i + 1) + "</span>" +
          thumbHTML(p.image, p.name) +
          "<div style='min-width:0'><b>" + esc(p.name) + "</b><small>" + esc(p.category) + "</small></div>" +
          '<div class="pb-top-meta" style="max-width:52%;flex:none">' + badges +
          '<a href="edit-product.html?id=' + encodeURIComponent(p.id) + '" style="font-size:12px;font-weight:600;display:inline-block;margin-top:4px">Fix stock →</a></div>' +
          "</div>";
      }).join("") + "</div>";
      if (all.length > alerts.length) {
        html += '<div style="text-align:right;font-size:12px;color:var(--pb-muted);margin-top:10px">+' + (all.length - alerts.length) + ' more need attention · <a href="products.html" style="font-weight:600">view all products</a></div>';
      }
    }
    box.innerHTML = html;
  }

  /* ============================================================
     AUTH GATE
     ============================================================ */
  function buildLoginGate() {
    var gate = $("#pbLoginGate");
    if (!gate) return;
    gate.innerHTML =
      '<div class="pb-login-card">' +
      '<div class="pb-login-logo"><img src="../images_src/logo/logo1.webp" alt="PETBOT"></div>' +
      "<h1>PETBOT Admin</h1>" +
      '<p class="sub">Sign in to manage your store</p>' +
      '<div class="pb-login-err" id="loginErr"><i class="bi bi-shield-exclamation"></i><span>Invalid username or password</span></div>' +
      '<div class="pb-field"><label for="loginUser">Username</label><input class="pb-input" id="loginUser" type="text" autocomplete="username" placeholder="Username"></div>' +
      '<div class="pb-field"><label for="loginPass">Password</label><input class="pb-input" id="loginPass" type="password" autocomplete="current-password" placeholder="••••••••"></div>' +
      '<button class="pb-btn pb-btn-primary pb-btn-block" id="loginBtn" type="button"><i class="bi bi-box-arrow-in-right"></i> Sign In</button>' +
      '<div class="pb-login-extra">' +
      '<button type="button" class="pb-forgot-btn" id="forgotBtn" aria-expanded="false"><i class="bi bi-question-circle"></i> Forgot password?</button>' +
      '<div class="pb-forgot-note" id="forgotNote" hidden>' +
      "Passwords are stored privately in this browser — they can't be emailed or recovered online.<br>" +
      "Contact the store owner, who can reset it from <b>Settings → Password</b>.<br>" +
      "As a last resort, <b>Reset Demo Data</b> in Settings restores the demo login." +
      "</div>" +
      "</div>" +
      '<div class="pb-login-hint"><a href="../index.html" style="font-size:12px">← Back to store</a></div>' +
      "</div>";

    var doLogin = function () {
      var u = $("#loginUser").value.trim();
      var p = $("#loginPass").value;
      var sec = Settings().security;
      var err = $("#loginErr");
      if (u === sec.user && p === sec.pass) {
        sessionStorage.setItem("pbAdmin_authed", "1");
        gate.classList.remove("show");
        updateShellUser();
        toast("Welcome back, " + u + "!");
      } else {
        err.classList.add("show");
        $("#loginPass").value = "";
        $("#loginPass").focus();
        $("#loginPass").classList.add("err");
        setTimeout(function () { $("#loginPass").classList.remove("err"); }, 600);
      }
    };

    $("#loginBtn").addEventListener("click", doLogin);
    $("#loginPass").addEventListener("keydown", function (e) { if (e.key === "Enter") doLogin(); });
    $("#loginUser").addEventListener("keydown", function (e) { if (e.key === "Enter") { $("#loginPass").focus(); } });
    $("#loginPass").addEventListener("input", function () { $("#loginErr").classList.remove("show"); });

    // forgot-password toggle
    var forgotBtn = $("#forgotBtn");
    if (forgotBtn) {
      forgotBtn.addEventListener("click", function () {
        var note = $("#forgotNote");
        var show = note.hidden;
        note.hidden = !show;
        forgotBtn.classList.toggle("open", show);
        forgotBtn.setAttribute("aria-expanded", show ? "true" : "false");
      });
    }
  }

  /* ============================================================
     SHELL (sidebar + topbar)
     ============================================================ */
  var PAGE_TITLES = {
    dashboard: "Dashboard", products: "Products", addproduct: "Add Product", editproduct: "Edit Product",
    orders: "Orders", orderdetails: "Order Details", customers: "Customers", categories: "Categories",
    gallery: "Gallery", messages: "Messages", reviews: "Reviews", settings: "Settings"
  };

  function activeKey() {
    var p = document.body.getAttribute("data-page") || "dashboard";
    if (p === "addproduct" || p === "editproduct") return "products";
    if (p === "orderdetails") return "orders";
    return p;
  }

  function unreadCount() {
    return LS.get(K.messages, []).filter(function (m) { return !m.read; }).length;
  }

  function pendingReviewsCount() {
    return LS.get(K.reviews, []).filter(function (r) { return r.status === "pending"; }).length;
  }

  function buildSidebar() {
    var sb = $("#pbSidebar");
    if (!sb) return;
    var ak = activeKey();
    var unread = unreadCount();
    var pend = pendingReviewsCount();

    var navItem = function (key, href, icon, label, badge) {
      var b = badge ? '<span class="pb-nav-badge ' + badge.cls + '">' + badge.n + "</span>" : "";
      return '<a href="' + href + '" class="' + (ak === key ? "active" : "") + '"><i class="bi ' + icon + '"></i>' + label + b + "</a>";
    };

    sb.innerHTML =
      '<div class="pb-brand">' +
      '<img src="../images_src/logo/logo1.webp" alt="PETBOT logo">' +
      '<div class="pb-brand-name" id="sideBrandName">PETBOT<small>Admin Panel</small></div>' +
      "</div>" +
      '<nav class="pb-nav">' +
      '<div class="pb-nav-label">Main menu</div>' +
      navItem("dashboard", "index.html", "bi-grid-1x2-fill", "Dashboard") +
      '<a href="products.html" class="pb-nav-link ' + (ak === "products" ? "active" : "") + '" id="productsNavLink">' +
      '<i class="bi bi-box-seam"></i>Products<i class="bi bi-chevron-right pb-caret"></i></a>' +
      '<div class="pb-sub' + (ak === "products" ? " open" : "") + '" id="productsSub">' +
      '<a href="products.html" class="' + (ak === "products" && document.body.getAttribute("data-page") !== "addproduct" && document.body.getAttribute("data-page") !== "editproduct" ? "active" : "") + '">All Products</a>' +
      '<a href="add-product.html" class="' + (document.body.getAttribute("data-page") === "addproduct" ? "active" : "") + '">Add Product</a>' +
      "</div>" +
      '<div class="pb-nav-label">Store</div>' +
      navItem("orders", "orders.html", "bi-cart3", "Orders") +
      navItem("customers", "customers.html", "bi-people", "Customers") +
      navItem("categories", "categories.html", "bi-tags", "Categories") +
      navItem("gallery", "gallery.html", "bi-images", "Gallery") +
      navItem("messages", "messages.html", "bi-envelope", "Messages", unread ? { n: unread, cls: "" } : null) +
      navItem("reviews", "reviews.html", "bi-star", "Reviews", pend ? { n: pend, cls: "warn" } : null) +
      '<div class="pb-nav-label">System</div>' +
      navItem("settings", "settings.html", "bi-gear", "Settings") +
      "</nav>" +
      '<div class="pb-sidebar-foot">' +
      '<a class="pb-store-link" href="../index.html" target="_blank" rel="noopener"><i class="bi bi-shop"></i> View Store</a>' +
      '<button class="pb-logout-btn" id="logoutBtn"><i class="bi bi-box-arrow-right"></i> Logout</button>' +
      "</div>";

    // submenu toggle
    var link = $("#productsNavLink");
    link.addEventListener("click", function (e) {
      e.preventDefault();
      link.classList.toggle("open");
      $("#productsSub").classList.toggle("open");
    });

    var logoutBtn = $("#logoutBtn");
    logoutBtn.addEventListener("click", function () {
      confirmDialog({
        title: "Log out?", message: "You will need to sign in again to open the admin panel.",
        okText: "Log out", danger: true
      }).then(function (ok) {
        if (ok) { sessionStorage.removeItem("pbAdmin_authed"); location.reload(); }
      });
    });

    $("#sideBrandName").innerHTML = esc(Settings().website.name || "PETBOT") + "<small>Admin Panel</small>";
  }

  function buildTopbar() {
    var tb = $("#pbTopbar");
    if (!tb) return;
    var unread = unreadCount();
    tb.innerHTML =
      '<button class="pb-menu-btn" id="pbMenuBtn" aria-label="Toggle menu"><i class="bi bi-list"></i></button>' +
      '<div class="pb-search"><i class="bi bi-search"></i><input type="text" id="pbGlobalSearch" placeholder="Search ' + (PAGE_TITLES[document.body.getAttribute("data-page")] || "store") + '..."></div>' +
      '<div class="pb-topbar-actions">' +
      '<button class="pb-icon-btn" id="pbBell" aria-label="Notifications" style="position:relative">' +
      '<i class="bi bi-bell"></i>' + (unread ? '<span class="pb-bell-dot">' + unread + "</span>" : "") + "</button>" +
      '<div class="pb-pop" id="pbBellPop"></div>' +
      '<div class="pb-user-chip" id="pbUserChip">' +
      '<span class="pb-avatar" id="pbUserAvatar"></span>' +
      '<span class="pb-user-meta"><strong id="pbUserName">Admin</strong><small id="pbUserRole">Store Manager</small></span>' +
      "</div>" +
      "</div>";

    $("#pbMenuBtn").addEventListener("click", function () {
      $("#pbSidebar").classList.toggle("open");
      $("#pbSidebarOverlay").classList.toggle("show");
    });
    var ov = $("#pbSidebarOverlay");
    if (ov) ov.addEventListener("click", function () {
      $("#pbSidebar").classList.remove("open");
      ov.classList.remove("show");
    });

    // bell dropdown
    var bell = $("#pbBell");
    var pop = $("#pbBellPop");
    bell.addEventListener("click", function (e) {
      e.stopPropagation();
      renderBellPop();
      pop.classList.toggle("open");
    });
    document.addEventListener("click", function (e) {
      if (!e.target.closest("#pbBellPop, #pbBell")) pop.classList.remove("open");
    });

    // topbar search → page filter (also keep the page-level search box in sync)
    var searchEl = $("#pbGlobalSearch");
    searchEl.addEventListener("input", function () {
      var page = document.body.getAttribute("data-page");
      var q = searchEl.value.trim();
      if (pageFilters[page]) {
        pageFilters[page](q);
        var pageSearch = $("#pbListSearch");
        if (pageSearch && pageSearch.value !== q) pageSearch.value = q;
      } else if (q && !searchEl.dataset.hinted) {
        // this page has no list to filter — guide the admin instead of silently doing nothing
        searchEl.dataset.hinted = "1";
        toast("Search works on Products, Orders, Customers & Messages pages.", "warn");
      }
    });

    // user chip → settings
    $("#pbUserChip").addEventListener("click", function () { location.href = "settings.html"; });

    updateShellUser();
  }

  function updateShellUser() {
    var s = Settings();
    var name = s.profile.name || "Store Admin";
    var av = $("#pbUserAvatar");
    if (av) {
      if (s.profile.avatar) av.innerHTML = '<img src="' + esc(s.profile.avatar) + '" alt="">';
      else av.innerHTML = initialsOf(name);
    }
    var nm = $("#pbUserName");
    if (nm) nm.textContent = name;
    var br = $("#sideBrandName");
    if (br) br.innerHTML = esc(s.website.name || "PETBOT") + "<small>Admin Panel</small>";
  }

  function renderBellPop() {
    var pop = $("#pbBellPop");
    if (!pop) return;
    var msgs = LS.get(K.messages, []).slice().sort(function (a, b) { return new Date(b.at) - new Date(a.at); }).slice(0, 5);
    var unread = msgs.filter(function (m) { return !m.read; }).length;
    var html = '<div class="pb-pop-head"><span>Notifications</span>' + (unread ? '<span class="pb-badge red">' + unread + " new</span>" : "") + "</div>";
    if (!msgs.length) {
      html += '<div class="pb-pop-list"><div style="padding:22px;text-align:center;color:var(--pb-muted);font-size:13px">All caught up</div></div>';
    } else {
      html += '<div class="pb-pop-list">' + msgs.map(function (m) {
        return '<div class="pb-pop-item' + (m.read ? "" : " unread") + '" data-id="' + m.id + '">' +
          '<span class="pb-pop-ico ' + (m.read ? "green" : "orange") + '"><i class="bi ' + (m.read ? "bi-envelope-open" : "bi-envelope-fill") + '"></i></span>' +
          "<div style='min-width:0'><b>" + esc(m.name) + "</b><p>" + esc((m.subject || "Message").slice(0, 42)) + "</p>" +
          '<span class="pb-pop-time">' + fmtTimeAgo(m.at) + "</span></div></div>";
      }).join("") + "</div>";
      html += '<div class="pb-pop-foot"><a href="messages.html">View all messages</a></div>';
    }
    pop.innerHTML = html;
    $$(".pb-pop-item", pop).forEach(function (it) {
      it.addEventListener("click", function () {
        var msg = LS.get(K.messages, []).filter(function (m) { return m.id === it.getAttribute("data-id"); })[0];
        if (msg && !msg.read) {
          msg.read = true;
          var all = LS.get(K.messages, []);
          var idx = all.map(function (m) { return m.id; }).indexOf(msg.id);
          if (idx > -1) all[idx] = msg;
          LS.set(K.messages, all);
          updateBadges();
        }
        location.href = "messages.html";
      });
    });
  }

  function updateBadges() {
    var sb = $("#pbSidebar");
    if (sb) {
      // re-render sidebar nav badges simply by rebuilding (cheap enough)
      buildSidebar();
      if (document.body.getAttribute("data-page") === "messages") {
        var se = $("#pbGlobalSearch");
        if (se && pageFilters.messages) pageFilters.messages(se.value.trim());
      }
    }
    var tb = $("#pbTopbar");
    if (tb && $("#pbBell")) {
      var unread = unreadCount();
      var dot = $("#pbBell").querySelector(".pb-bell-dot");
      if (unread) {
        if (dot) dot.textContent = unread;
        else $("#pbBell").insertAdjacentHTML("beforeend", '<span class="pb-bell-dot">' + unread + "</span>");
      } else if (dot) dot.remove();
    }
  }

  /* ============================================================
     SHARED FILTER STATE
     ============================================================ */
  var pageFilters = {};

  // mirror a page-level search into the topbar global search box
  function syncGlobalSearch(val) {
    var gs = $("#pbGlobalSearch");
    if (gs && gs.value !== val) gs.value = val;
  }

  /* ============================================================
     PAGE: DASHBOARD
     ============================================================ */
  function renderDashboard() {
    var products = LS.get(K.products, []);
    var orders = LS.get(K.orders, []);
    var customers = LS.get(K.customers, []);
    var low = (Settings().general || {}).lowStock || 10;
    var lowStockCount = products.filter(function (p) { return p.qty <= low; }).length;

    var active = orders.filter(function (o) { return o.status !== "cancelled"; });
    var revenue = active.reduce(function (s, o) { return s + o.total; }, 0);
    var now = new Date();
    var thisMonth = orders.filter(function (o) {
      var d = new Date(o.date);
      return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear() && o.status !== "cancelled";
    });
    var lastMonth = orders.filter(function (o) {
      var d = new Date(o.date);
      d.setMonth(d.getMonth() + 1);
      return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear() && o.status !== "cancelled";
    });
    var revThis = thisMonth.reduce(function (s, o) { return s + o.total; }, 0);
    var revLast = lastMonth.reduce(function (s, o) { return s + o.total; }, 0);
    var orderDelta = lastMonth.length ? Math.round((thisMonth.length - lastMonth.length) / lastMonth.length * 100) : (thisMonth.length ? 100 : 0);
    var revDelta = revLast ? Math.round((revThis - revLast) / revLast * 100) : (revThis ? 100 : 0);

    var stat = function (icon, bg, num, label, trend, trendCls, sub) {
      return '<div class="pb-stat" style="--pb-stat-bg:' + bg + '">' +
        '<div class="pb-stat-ico"><i class="bi ' + icon + '"></i></div>' +
        '<div class="pb-stat-num">' + num + "</div>" +
        '<div class="pb-stat-label">' + label + "</div>" +
        (trend !== null ? '<span class="pb-stat-trend ' + trendCls + '"><i class="bi ' + (trendCls === "up" ? "bi-arrow-up-right" : trendCls === "down" ? "bi-arrow-down-right" : "bi-dash") + '"></i>' + trend + "</span>" : "") +
        (sub ? '<div style="position:relative;z-index:1;margin-top:4px;font-size:11.5px;color:var(--pb-muted)">' + sub + "</div>" : "") +
        "</div>";
    };

    var greet = $("#dashAdminName");
    if (greet) greet.textContent = greetName();

    $("#statCards").innerHTML =
      stat("bi-box-seam", "var(--pb-deep-forest)", fmtNum(products.length), "Total Products", "+" + lowStockCount + " low / out", "flat", "across " + LS.get(K.categories, []).length + " categories") +
      stat("bi-cart3", "var(--pb-deep-forest)", fmtNum(orders.length), "Total Orders", (orderDelta >= 0 ? "+" : "") + orderDelta + "% this month", orderDelta > 0 ? "up" : orderDelta < 0 ? "down" : "flat", thisMonth.length + " this month") +
      stat("bi-people", "var(--pb-deep-forest)", fmtNum(customers.length), "Total Customers", "+" + customers.filter(function (c) { var d = new Date(c.joined); return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear(); }).length + " new this month", "up", LS.get(K.messages, []).length + " messages received") +
      stat("bi-currency-rupee", "var(--pb-deep-forest)", fmtMoney(revenue), "Total Revenue", (revDelta >= 0 ? "+" : "") + revDelta + "% vs last month", revDelta > 0 ? "up" : revDelta < 0 ? "down" : "flat", active.length + " paid orders");

    // recent orders (5)
    var recent = orders.slice().sort(function (a, b) { return new Date(b.date) - new Date(a.date); }).slice(0, 5);
    var ro = $("#recentOrders");
    if (!recent.length) {
      ro.innerHTML = emptyState("bi-clipboard-data", "No orders yet", "Orders placed on the store will appear here.");
    } else {
      var rows = recent.map(function (o) {
        var cust = customers.filter(function (c) { return c.id === o.customerId; })[0];
        var count = (o.items || []).reduce(function (s, it) { return s + it.qty; }, 0);
        return '<tr>' +
          '<td><b style="font-weight:700">' + esc(o.id) + "</b><br><small class='pb-muted'>" + fmtDate(o.date) + "</small></td>" +
          '<td><div class="pb-cell-customer"><span class="pb-avatar-sm">' + (cust ? initialsOf(cust.name) : "G") + "</span><div><b>" + esc(cust ? cust.name : "Guest Checkout") + "</b><small>" + esc(cust ? cust.email : "—") + "</small></div></div></td>" +
          '<td><span class="pb-badge gray">' + fmtNum(count) + " items</span></td>" +
          '<td class="pb-price">' + fmtMoney(o.total) + "</td>" +
          "<td>" + statusBadge(o.status) + "</td>" +
          '<td><div class="pb-actions"><button class="pb-icon-act view" data-go="order-details.html?id=' + encodeURIComponent(o.id) + '" title="View"><i class="bi bi-eye"></i></button></div></td>' +
          "</tr>";
      }).join("");
      ro.innerHTML = '<div class="pb-table-wrap"><table class="pb-table"><thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>' + rows + "</tbody></table></div>";
      $$("[data-go]", ro).forEach(function (b) {
        b.addEventListener("click", function () { location.href = b.getAttribute("data-go"); });
      });
    }

    $("#topProducts").innerHTML = topProductsHTML(6);
    renderStockAlerts();
  }

  /* ============================================================
     PAGE: PRODUCTS
     ============================================================ */
  function renderProducts(page, query, cat, stock) {
    page = page || 1;
    query = (query == null ? "" : query).toLowerCase();
    cat = cat || "all";
    stock = stock || "all";
    var products = LS.get(K.products, []);

    var list = products.filter(function (p) {
      var okQ = !query || p.name.toLowerCase().indexOf(query) !== -1 || p.category.toLowerCase().indexOf(query) !== -1;
      var okC = cat === "all" || p.category === cat;
      var st = stockInfo(p);
      var okS = stock === "all" || (stock === "out" ? st.cls === "red" : stock === "low" ? st.cls === "orange" : st.cls === "green");
      return okQ && okC && okS;
    });

    var per = (Settings().general || {}).perPage || 8;
    var pages = Math.max(1, Math.ceil(list.length / per));
    page = Math.min(page, pages);
    var slice = list.slice((page - 1) * per, page * per);

    var tbody = $("#productsTbody");
    var pager = $("#productsPager");

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="7">' + emptyState("bi-box-seam", "No products found", "Try a different search or filter.") + "</td></tr>";
      renderPager(pager, page, pages, function (p) { renderProducts(p, query, cat, stock); });
      return;
    }

    tbody.innerHTML = slice.map(function (p) {
      var st = stockInfo(p);
      var vi = variantInfo(p);
      var disc = vi ? maxVariantDiscount(p) : discountOf(p);
      var priceHTML = vi
        ? '<span class="pb-price">' + fmtMoney(vi.min) + (vi.max > vi.min ? " – " + fmtMoney(vi.max) : "") + "</span>"
        : '<span class="pb-price">' + fmtMoney(p.price) + "</span>";
      var sizeNote = vi ? " · " + vi.count + " size" + (vi.count === 1 ? "" : "s") : "";
      return '<tr>' +
        '<td><div class="pb-cell-product">' + thumbHTML(p.image, p.name) + "<div><b>" + esc(p.name) + "</b><small>" + esc(p.category) + sizeNote + "</small></div></div></td>" +
        '<td><span class="pb-badge ' + st.cls + '">' + esc(st.label) + '</span><br><small class="pb-muted">' + fmtNum(vi ? vi.totalQty : p.qty) + " units</small></td>" +
        '<td>' + priceHTML + (disc ? '<br><small class="pb-muted">' + disc + "% off</small>" : "") + "</td>" +
        '<td>' + starHTML(p.rating) + '<br><small class="pb-muted">' + (p.rating || 5).toFixed(1) + " / 5</small></td>" +
        '<td><small class="pb-muted">' + fmtDate(p.added) + "</small></td>" +
        '<td><div class="pb-actions">' +
        (vi ? '<button class="pb-icon-act edit" data-variants="' + p.id + '" title="Edit Variants"><i class="bi bi-layers"></i></button>' : "") +
        '<button class="pb-icon-act edit" data-go="edit-product.html?id=' + encodeURIComponent(p.id) + '" title="Edit"><i class="bi bi-pencil"></i></button>' +
        '<button class="pb-icon-act del" data-del="' + p.id + '" title="Delete"><i class="bi bi-trash"></i></button>' +
        "</div></td></tr>";
    }).join("");
    renderPager(pager, page, pages, function (p) { renderProducts(p, query, cat, stock); });
    fixThumbs(tbody);

    $$("[data-variants]", tbody).forEach(function (b) {
      b.addEventListener("click", function () { openVariantBulkEditor(b.getAttribute("data-variants")); });
    });
    $$("[data-go]", tbody).forEach(function (b) {
      b.addEventListener("click", function () { location.href = b.getAttribute("data-go"); });
    });
    $$("[data-del]", tbody).forEach(function (b) {
      b.addEventListener("click", function () {
        var id = b.getAttribute("data-del");
        var p = LS.get(K.products, []).filter(function (x) { return x.id === id; })[0];
        confirmDialog({ title: "Delete product?", message: '"' + p.name + '" will be permanently removed.', okText: "Delete", danger: true })
          .then(function (ok) {
            if (!ok) return;
            LS.set(K.products, LS.get(K.products, []).filter(function (x) { return x.id !== id; }));
            toast("Product deleted");
            renderProducts(page, query, cat, stock);
          });
      });
    });
  }

  // live filter state for the products page (module-level so the bulk variant
  // editor can re-render the same filtered view after saving)
  var productsState = { page: 1, query: "", cat: "all", stock: "all" };

  function initProductsPage() {
    var catSel = $("#catFilter");
    if (catSel) {
      var cats = LS.get(K.categories, []);
      catSel.innerHTML = '<option value="all">All categories</option>' + cats.map(function (c) { return '<option value="' + esc(c.name) + '">' + esc(c.name) + "</option>"; }).join("");
    }
    var run = function () { renderProducts(productsState.page, productsState.query, productsState.cat, productsState.stock); };

    if (catSel) catSel.addEventListener("change", function () { productsState.cat = catSel.value; productsState.page = 1; run(); });
    var stockSel = $("#stockFilter");
    if (stockSel) stockSel.addEventListener("change", function () { productsState.stock = stockSel.value; productsState.page = 1; run(); });
    var search = $("#pbListSearch");
    if (search) search.addEventListener("input", function () { productsState.query = search.value; productsState.page = 1; run(); syncGlobalSearch(search.value); });

    pageFilters.products = function (q) { productsState.query = q; productsState.page = 1; run(); };
    run();
  }

  /* ============================================================
     QUICK VARIANT BULK EDITOR (products page)
     ============================================================ */
  function openVariantBulkEditor(id) {
    var products = LS.get(K.products, []);
    var idx = products.map(function (p) { return p.id; }).indexOf(id);
    if (idx === -1) return;
    var p = products[idx];
    if (!p.variants || !p.variants.length) return;

    var rows = p.variants.map(function (v) {
      return '<div class="pb-vrow">' +
        '<div class="pb-vrow-label-wrap"><span class="pb-vrow-label">' + esc(v.label) + '</span><span class="pb-badge dot pb-vrow-badge" style="display:none"></span></div>' +
        '<input class="pb-input" data-f="price" type="number" min="1" value="' + (v.price == null ? "" : v.price) + '">' +
        '<input class="pb-input" data-f="old" type="number" min="0" value="' + (v.oldPrice || "") + '" placeholder="—">' +
        '<input class="pb-input" data-f="qty" type="number" min="0" value="' + (v.qty == null ? "" : v.qty) + '">' +
        "</div>";
    }).join("");

    openModal(
      '<div class="pb-modal-head"><h3>Edit Variants — ' + esc(p.name) + '</h3><button class="pb-modal-close" data-close><i class="bi bi-x-lg"></i></button></div>' +
      '<div class="pb-modal-body">' +
      '<div class="pb-vhead"><span>Size</span><span>Price</span><span>Old price</span><span>Stock</span></div>' +
      '<div id="bulkVRows">' + rows + "</div>" +
      '<div id="bulkVSummary" class="pb-muted" style="font-size:12.5px;margin-top:14px"></div>' +
      "</div>" +
      '<div class="pb-modal-foot"><button class="pb-btn pb-btn-light" data-close>Cancel</button><button class="pb-btn pb-btn-primary" id="bulkVSave"><i class="bi bi-check-lg"></i> Save Changes</button></div>', true);
    bindModalClose();

    var readRows = function () {
      var out = [];
      $$("#bulkVRows .pb-vrow", activeModal).forEach(function (row) {
        var label = row.querySelector(".pb-vrow-label").textContent;
        var price = parseFloat(row.querySelector('[data-f="price"]').value) || 0;
        var old = parseFloat(row.querySelector('[data-f="old"]').value) || 0;
        var qty = parseInt(row.querySelector('[data-f="qty"]').value, 10) || 0;
        out.push({ label: label, price: price, oldPrice: old, qty: qty });
      });
      return out;
    };

    var refresh = function () {
      var list = readRows();
      // per-size low-stock highlighting (updates live as stock is typed)
      $$("#bulkVRows .pb-vrow", activeModal).forEach(function (row, i) {
        var st = stockInfoQty(list[i] ? list[i].qty : 0);
        row.setAttribute("data-status", st.key);
        var b = row.querySelector(".pb-vrow-badge");
        if (b) {
          if (st.key === "ok") { b.style.display = "none"; b.className = "pb-badge dot pb-vrow-badge"; }
          else { b.className = "pb-badge dot " + st.cls + " pb-vrow-badge"; b.style.display = "inline-flex"; b.textContent = st.label; }
        }
      });
      var el = $("#bulkVSummary");
      if (!el) return;
      if (!list.length) { el.innerHTML = ""; return; }
      var min = Math.min.apply(null, list.map(function (v) { return v.price; }));
      var total = list.reduce(function (s, v) { return s + v.qty; }, 0);
      var bestDisc = 0;
      list.forEach(function (v) { if (v.oldPrice > v.price) bestDisc = Math.max(bestDisc, Math.round((1 - v.price / v.oldPrice) * 100)); });
      el.innerHTML = "From <b>" + fmtMoney(min) + "</b> · Total stock <b>" + fmtNum(total) + "</b>" +
        (bestDisc ? " · Up to " + bestDisc + "% off" : "");
    };

    $$("#bulkVRows input", activeModal).forEach(function (i) {
      i.addEventListener("input", refresh);
    });
    refresh();

    $("#bulkVSave").addEventListener("click", function () {
      var list = readRows();
      var bad = list.filter(function (v) { return v.price <= 0 || v.qty < 0; })[0];
      if (bad) { toast("Size '" + bad.label + "' needs a price above 0 and stock of 0 or more", "err"); return; }

      p.variants = list;
      p.price = Math.min.apply(null, list.map(function (v) { return v.price; }));
      var omax = Math.max.apply(null, list.map(function (v) { return v.oldPrice || 0; }));
      p.oldPrice = omax > 0 ? omax : 0;
      p.qty = list.reduce(function (s, v) { return s + v.qty; }, 0);
      LS.set(K.products, products);
      toast("Variants updated");
      closeModal();
      renderProducts(productsState.page, productsState.query, productsState.cat, productsState.stock);
    });
  }

  /* ============================================================
     PAGE: ADD / EDIT PRODUCT
     ============================================================ */
  function initProductForm() {
    var isEdit = document.body.getAttribute("data-page") === "editproduct";
    var editId = new URLSearchParams(location.search).get("id");
    var existing = null;

    var catSel = $("#pCategory");
    if (catSel) {
      catSel.innerHTML = LS.get(K.categories, []).map(function (c) {
        return '<option value="' + esc(c.name) + '">' + esc(c.name) + "</option>";
      }).join("");
    }

    var formTitle = $("#productFormTitle");
    if (formTitle) formTitle.textContent = isEdit ? "Edit Product" : "Add New Product";

    if (isEdit) {
      if (!editId) {
        toast("No product selected for editing", "warn");
        setTimeout(function () { location.href = "products.html"; }, 600);
        return;
      }
      existing = LS.get(K.products, []).filter(function (p) { return p.id === editId; })[0];
      if (!existing) {
        toast("Product not found — it may have been deleted", "warn");
        setTimeout(function () { location.href = "products.html"; }, 600);
        return;
      }
      if (existing) {
        $("#pName").value = existing.name;
        $("#pCategory").value = existing.category;
        $("#pPrice").value = existing.price;
        $("#pOldPrice").value = existing.oldPrice || "";
        $("#pQty").value = existing.qty;
        $("#pRating").value = existing.rating;
        $("#pDesc").value = existing.desc || "";
        $("#pImageUrl").value = existing.image || "";
        if (existing.image) {
          var pr = $("#pImgPreview");
          if (pr) { pr.src = existing.image; pr.style.display = "block"; }
        }
      } else {
        toast("Product not found", "warn");
      }
    }

    // ---- Sizes & Variants ----
    var hasVar = $("#pHasVariants");
    var variantBox = $("#variantRows");
    var variantEditor = $("#variantEditor");
    var variantHint = $("#variantOffHint");
    var addVariantBtn = $("#addVariantBtn");
    var variantSummary = $("#variantSummary");
    var variantMode = false;

    function variantFieldWrap(id) {
      var el = $("#" + id);
      return el ? el.closest(".pb-field") : null;
    }

    function addVariantRow(v) {
      v = v || {};
      if (!variantBox) return;
      var row = document.createElement("div");
      row.className = "pb-variant-row";
      row.setAttribute("data-vrow", "");
      row.innerHTML =
        '<input class="pb-input" data-v="label" placeholder="Size (e.g. 500ml)" value="' + esc(v.label || "") + '">' +
        '<input class="pb-input" type="number" min="1" data-v="price" placeholder="Price (PKR)" value="' + (v.price == null ? "" : v.price) + '">' +
        '<input class="pb-input" type="number" min="0" data-v="old" placeholder="Old price" value="' + (v.oldPrice || "") + '">' +
        '<input class="pb-input" type="number" min="0" data-v="qty" placeholder="Stock" value="' + (v.qty == null ? "" : v.qty) + '">' +
        '<button type="button" class="pb-icon-act del" data-v-del title="Remove size"><i class="bi bi-trash"></i></button>';
      row.querySelector("[data-v-del]").addEventListener("click", function () { row.remove(); updateVariantSummary(); });
      variantBox.appendChild(row);
    }

    function collectVariants() {
      var out = [];
      if (!variantBox) return out;
      $$("[data-vrow]", variantBox).forEach(function (row) {
        var g = function (k) { var i = row.querySelector('[data-v="' + k + '"]'); return i ? i.value.trim() : ""; };
        var label = g("label");
        if (!label) return;
        out.push({ label: label, price: parseFloat(g("price")) || 0, oldPrice: parseFloat(g("old")) || 0, qty: parseInt(g("qty"), 10) || 0 });
      });
      return out;
    }

    function updateVariantSummary() {
      if (!variantSummary) return;
      var list = collectVariants();
      if (!variantMode || !list.length) { variantSummary.innerHTML = ""; return; }
      var min = Math.min.apply(null, list.map(function (v) { return v.price; }));
      var total = list.reduce(function (s, v) { return s + v.qty; }, 0);
      var hasZero = list.some(function (v) { return v.price <= 0; });
      var bestDisc = 0;
      list.forEach(function (v) { if (v.oldPrice > v.price) bestDisc = Math.max(bestDisc, Math.round((1 - v.price / v.oldPrice) * 100)); });
      variantSummary.innerHTML = '<span class="pb-badge green">' + list.length + " size" + (list.length === 1 ? "" : "s") + '</span> ' +
        '<span class="pb-muted">From <b>' + fmtMoney(min) + "</b> · Total stock <b>" + fmtNum(total) + "</b>" +
        (bestDisc ? " · Up to " + bestDisc + "% off" : "") +
        (hasZero ? ' <span style="color:var(--pb-danger)">· fill in prices</span>' : "") + "</span>";
    }

    function setVariantMode(on) {
      if (!on && variantBox && variantBox.children.length) {
        // going back to a single price: carry the cheapest price / total stock over
        var list = collectVariants();
        if (list.length) {
          var carryMin = Math.min.apply(null, list.map(function (v) { return v.price; }));
          var carryMax = Math.max.apply(null, list.map(function (v) { return v.oldPrice || 0; }));
          var carryQty = list.reduce(function (s, v) { return s + v.qty; }, 0);
          if ($("#pPrice")) $("#pPrice").value = carryMin || "";
          if ($("#pOldPrice")) $("#pOldPrice").value = carryMax > 0 ? carryMax : "";
          if ($("#pQty")) $("#pQty").value = carryQty;
          discountPreview();
        }
        variantBox.innerHTML = ""; // discard rows so re-enabling starts clean
      }
      variantMode = on;
      if (hasVar) hasVar.checked = on;
      ["pPrice", "pOldPrice", "pQty", "pDiscFieldWrap"].forEach(function (id) {
        var w = variantFieldWrap(id);
        if (w) w.style.display = on ? "none" : "";
      });
      if (variantEditor) variantEditor.style.display = on ? "block" : "none";
      if (variantHint) variantHint.style.display = on ? "none" : "";
      if (addVariantBtn) addVariantBtn.style.display = on ? "" : "none";
      updateVariantSummary();
    }

    if (hasVar) hasVar.addEventListener("change", function () { setVariantMode(hasVar.checked); });
    if (addVariantBtn) addVariantBtn.addEventListener("click", function () { addVariantRow(); updateVariantSummary(); });

    if (isEdit && existing && existing.variants && existing.variants.length) {
      setVariantMode(true);
      existing.variants.forEach(function (v) { addVariantRow(v); });
      updateVariantSummary();
    }

    // image picker: file → base64, or URL
    var fileInput = $("#pImageFile");
    var urlInput = $("#pImageUrl");
    var preview = $("#pImgPreview");

    function setPreview(src) {
      preview.src = src;
      preview.style.display = "block";
    }

    if (fileInput) fileInput.addEventListener("change", function () {
      var f = fileInput.files && fileInput.files[0];
      if (!f) return;
      if (f.size > 1800000) { toast("Image too large (max 1.8 MB)", "err"); fileInput.value = ""; return; }
      var reader = new FileReader();
      reader.onload = function (e) { setPreview(e.target.result); urlInput.value = ""; };
      reader.readAsDataURL(f);
    });
    if (urlInput) urlInput.addEventListener("input", function () {
      if (urlInput.value.trim()) setPreview(urlInput.value.trim());
    });

    function discountPreview() {
      var price = parseFloat($("#pPrice").value) || 0;
      var old = parseFloat($("#pOldPrice").value) || 0;
      var el = $("#pDiscountPreview");
      if (el) {
        if (old > price && price > 0) el.textContent = Math.round((1 - price / old) * 100) + "% discount";
        else el.textContent = "";
      }
    }
    ["pPrice", "pOldPrice"].forEach(function (id) {
      var el = $(id === "pPrice" ? "#pPrice" : "#pOldPrice");
      if (el) el.addEventListener("input", discountPreview);
    });

    var form = $("#productForm");
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var invalid = false;

      function markInvalid(el, bad) {
        if (!el) return;
        var wrap = el.closest(".pb-field");
        if (bad) { el.classList.add("err"); if (wrap) wrap.classList.add("invalid"); }
        else { el.classList.remove("err"); if (wrap) wrap.classList.remove("invalid"); }
        if (bad) invalid = true;
      }

      // name + category are always required
      [["pName"], ["pCategory"]].forEach(function (f) {
        var el = $("#" + f[0]);
        markInvalid(el, !el.value.trim());
      });

      var variants = [];
      var price, old, qty;
      if (variantMode) {
        // variant mode: base price/qty are derived from the size rows
        variants = collectVariants();
        if (!variants.length) {
          invalid = true;
          toast("Add at least one size — or turn off 'Multiple sizes'", "err");
        } else {
          var seen = {};
          variants.forEach(function (v) {
            if (v.price <= 0) { invalid = true; toast("Every size needs a price above 0", "err"); }
            if (v.qty < 0) { invalid = true; toast("Stock can't be negative", "err"); }
            var key = v.label.toLowerCase();
            if (seen[key]) { invalid = true; toast("Size '" + v.label + "' is duplicated", "err"); }
            seen[key] = true;
          });
        }
        if (!invalid) {
          price = Math.min.apply(null, variants.map(function (v) { return v.price; }));
          var omax = Math.max.apply(null, variants.map(function (v) { return v.oldPrice || 0; }));
          old = omax > 0 ? omax : 0;
          qty = variants.reduce(function (s, v) { return s + v.qty; }, 0);
        }
      } else {
        markInvalid($("#pPrice"), !(parseFloat($("#pPrice").value) > 0));
        markInvalid($("#pQty"), !(parseFloat($("#pQty").value) >= 0));
        price = parseFloat($("#pPrice").value);
        old = parseFloat($("#pOldPrice").value) || 0;
        qty = parseInt($("#pQty").value, 10) || 0;
        if (old && old <= price) {
          markInvalid($("#pOldPrice"), true);
          toast("Original price must be higher than the sale price", "err");
        } else {
          markInvalid($("#pOldPrice"), false);
        }
      }

      if (invalid) { toast("Please fix the highlighted fields", "err"); return; }

      var image = preview.src && preview.style.display !== "none" ? preview.src : (urlInput ? urlInput.value.trim() : "");
      var data = {
        name: $("#pName").value.trim(),
        category: $("#pCategory").value,
        price: price,
        oldPrice: old || 0,
        qty: qty,
        variants: variants,
        rating: Math.min(5, Math.max(0, parseFloat($("#pRating").value) || 0)),
        desc: $("#pDesc").value.trim() || "Premium PET packaging.",
        image: image || "../images_src/cups/cup1.webp"
      };

      var products = LS.get(K.products, []);
      if (isEdit && existing) {
        var idx = products.map(function (p) { return p.id; }).indexOf(existing.id);
        if (idx > -1) { products[idx] = Object.assign({}, existing, data); }
        toast("Product updated");
      } else {
        data.id = uid("p");
        data.added = new Date().toISOString();
        products.push(data);
        toast("Product added");
      }
      LS.set(K.products, products);
      setTimeout(function () { location.href = "products.html"; }, 450);
    });
  }

  /* ============================================================
     PAGE: ORDERS
     ============================================================ */
  function renderOrders(page, query, status) {
    page = page || 1;
    query = (query == null ? "" : query).toLowerCase();
    status = status || "all";
    var orders = LS.get(K.orders, []).slice().sort(function (a, b) { return new Date(b.date) - new Date(a.date); });
    var customers = LS.get(K.customers, []);
    var custById = {};
    customers.forEach(function (c) { custById[c.id] = c; });

    var list = orders.filter(function (o) {
      var cust = custById[o.customerId];
      var name = (cust ? cust.name : "Guest").toLowerCase();
      var okS = status === "all" || o.status === status;
      var okQ = !query || o.id.toLowerCase().indexOf(query) !== -1 || name.indexOf(query) !== -1;
      return okS && okQ;
    });

    // keep the status tabs in sync with the live data
    var countFor = { all: orders.length };
    orders.forEach(function (o) { countFor[o.status] = (countFor[o.status] || 0) + 1; });
    $$(".pb-tab[data-status]").forEach(function (t) {
      var k = t.getAttribute("data-status");
      var c = t.querySelector(".pb-count");
      if (c) c.textContent = countFor[k] || 0;
    });

    var per = (Settings().general || {}).perPage || 8;
    var pages = Math.max(1, Math.ceil(list.length / per));
    page = Math.min(page, pages);
    var slice = list.slice((page - 1) * per, page * per);

    var tbody = $("#ordersTbody");
    var pager = $("#ordersPager");
    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="7">' + emptyState("bi-cart3", "No orders found", "Orders in this state will appear here.") + "</td></tr>";
      renderPager(pager, page, pages, function (p) { renderOrders(p, query, status); });
      return;
    }

    tbody.innerHTML = slice.map(function (o) {
      var cust = custById[o.customerId];
      var count = (o.items || []).reduce(function (s, it) { return s + it.qty; }, 0);
      return '<tr>' +
        '<td><b style="font-weight:700">' + esc(o.id) + "</b><br><small class='pb-muted'>" + fmtDate(o.date) + "</small></td>" +
        '<td><div class="pb-cell-customer"><span class="pb-avatar-sm">' + (cust ? initialsOf(cust.name) : "G") + "</span><div><b>" + esc(cust ? cust.name : "Guest Checkout") + "</b><small>" + esc(cust ? cust.email : "—") + "</small></div></div></td>" +
        '<td><span class="pb-badge gray">' + fmtNum(count) + " items</span><br><small class='pb-muted'>" + esc(o.payment || "COD") + "</small></td>" +
        '<td class="pb-price">' + fmtMoney(o.total) + "</td>" +
        "<td>" + statusBadge(o.status) + "</td>" +
        '<td><select class="pb-select pb-order-status" data-id="' + o.id + '" style="padding:7px 10px;font-size:12.5px;min-width:118px">' +
        Object.keys(ORDER_STATUS).map(function (k) {
          return '<option value="' + k + '" ' + (k === o.status ? "selected" : "") + ">" + ORDER_STATUS[k].label + "</option>";
        }).join("") + "</select></td>" +
        '<td><div class="pb-actions"><button class="pb-icon-act view" data-go="order-details.html?id=' + encodeURIComponent(o.id) + '" title="View"><i class="bi bi-eye"></i></button></div></td>' +
        "</tr>";
    }).join("");
    renderPager(pager, page, pages, function (p) { renderOrders(p, query, status); });

    $$(".pb-order-status", tbody).forEach(function (sel) {
      sel.addEventListener("change", function () {
        var id = sel.getAttribute("data-id");
        var all = LS.get(K.orders, []);
        var idx = all.map(function (o) { return o.id; }).indexOf(id);
        if (idx > -1) { all[idx].status = sel.value; LS.set(K.orders, all); toast("Order " + id + " → " + ORDER_STATUS[sel.value].label); }
        renderOrders(page, query, status);
      });
    });
    $$("[data-go]", tbody).forEach(function (b) {
      b.addEventListener("click", function () { location.href = b.getAttribute("data-go"); });
    });
  }

  function initOrdersPage() {
    var tabs = $$(".pb-tab[data-status]");
    var state = { page: 1, query: "", status: "all" };
    var run = function () { renderOrders(state.page, state.query, state.status); };

    tabs.forEach(function (t) {
      t.addEventListener("click", function () {
        tabs.forEach(function (x) { x.classList.remove("active"); });
        t.classList.add("active");
        state.status = t.getAttribute("data-status");
        state.page = 1;
        run();
      });
    });
    var search = $("#pbListSearch");
    if (search) search.addEventListener("input", function () { state.query = search.value; state.page = 1; run(); syncGlobalSearch(search.value); });
    pageFilters.orders = function (q) { state.query = q; state.page = 1; run(); };
    run();
  }

  /* ============================================================
     PAGE: ORDER DETAILS
     ============================================================ */
  function renderOrderDetails() {
    var id = new URLSearchParams(location.search).get("id");
    var wrap = $("#orderDetails");
    if (!id) {
      wrap.innerHTML = emptyState("bi-cart-x", "No order selected", '<a href="orders.html">Back to orders</a>');
      return;
    }
    var order = LS.get(K.orders, []).filter(function (o) { return o.id === id; })[0];
    if (!order) {
      wrap.innerHTML = emptyState("bi-cart-x", "Order not found", '<a href="orders.html">Back to orders</a>');
      return;
    }
    var customers = LS.get(K.customers, []);
    var cust = customers.filter(function (c) { return c.id === order.customerId; })[0];

    // header
    $("#odTitle").innerHTML = "Order <span style='color:var(--pb-deep-forest)'>" + esc(order.id) + "</span>";
    $("#odStatus").innerHTML = statusBadge(order.status);
    $("#odDate").textContent = fmtDate(order.date) + " · " + fmtTimeAgo(order.date);

    // items table
    var rows = (order.items || []).map(function (it) {
      return "<tr>" +
        "<td><b>" + esc(it.name) + "</b></td>" +
        '<td class="pb-text-right">' + fmtNum(it.qty) + "</td>" +
        '<td class="pb-text-right">' + fmtMoney(it.price) + "</td>" +
        '<td class="pb-text-right pb-price">' + fmtMoney(it.qty * it.price) + "</td></tr>";
    }).join("");
    $("#odItems").innerHTML = rows;
    $("#odSubtotal").textContent = fmtMoney(order.subtotal);
    $("#odShipping").textContent = order.shipping ? fmtMoney(order.shipping) : "Free";
    $("#odTotal").textContent = fmtMoney(order.total);
    $("#odPayment").textContent = order.payment || "COD";
    $("#odNotes").textContent = order.notes || "—";

    // customer
    if (cust) {
      $("#odCustAvatar").textContent = initialsOf(cust.name);
      $("#odCustName").textContent = cust.name;
      $("#odCustEmail").textContent = cust.email;
      $("#odCustPhone").textContent = cust.phone || "—";
      $("#odCustCity").textContent = cust.city || "—";
    } else {
      $("#odCustAvatar").textContent = "G";
      $("#odCustName").textContent = "Guest Checkout";
      $("#odCustEmail").textContent = "Placed without an account";
      $("#odCustPhone").textContent = "—";
      $("#odCustCity").textContent = "—";
    }

    // status update
    var sel = $("#odStatusSelect");
    sel.innerHTML = Object.keys(ORDER_STATUS).map(function (k) {
      return '<option value="' + k + '" ' + (k === order.status ? "selected" : "") + ">" + ORDER_STATUS[k].label + "</option>";
    }).join("");
    $("#odSaveStatus").onclick = function () {
      var all = LS.get(K.orders, []);
      var idx = all.map(function (o) { return o.id; }).indexOf(order.id);
      if (idx > -1) {
        all[idx].status = sel.value;
        LS.set(K.orders, all);
        toast("Order marked as " + ORDER_STATUS[sel.value].label);
        renderOrderDetails();
      }
    };

    // timeline
    var flow = ["pending", "processing", "shipped", "delivered"];
    var currentIdx = flow.indexOf(order.status);
    var tl = $("#odTimeline");
    var html = "";
    flow.forEach(function (s, i) {
      var done = currentIdx > i || order.status === "delivered" && i === 3;
      var active = s === order.status;
      var cls = order.status === "cancelled" && i === 0 ? "cancelled" : active ? "active" : done ? "done" : "";
      html += '<div class="pb-tl-step ' + cls + '"><b>' + ORDER_STATUS[s].label + "</b><small>" +
        (active ? "Current stage" : done ? "Completed" : "Upcoming") + "</small></div>";
    });
    if (order.status === "cancelled") {
      html = '<div class="pb-tl-step cancelled"><b>Cancelled</b><small>This order was cancelled</small></div>';
    }
    tl.innerHTML = html;

    // back button (fall back to the orders list when there is no page history)
    $("#odBack").onclick = function () {
      if (window.history.length > 1) window.history.back();
      else location.href = "orders.html";
    };
  }

  /* ============================================================
     PAGE: CUSTOMERS
     ============================================================ */
  function renderCustomers(page, query) {
    page = page || 1;
    query = (query == null ? "" : query).toLowerCase();
    var customers = LS.get(K.customers, []).slice().sort(function (a, b) { return new Date(b.joined) - new Date(a.joined); });
    var orders = LS.get(K.orders, []);

    var list = customers.filter(function (c) {
      if (!query) return true;
      return (c.name || "").toLowerCase().indexOf(query) !== -1 || (c.email || "").toLowerCase().indexOf(query) !== -1 || (c.city || "").toLowerCase().indexOf(query) !== -1;
    });

    var per = (Settings().general || {}).perPage || 8;
    var pages = Math.max(1, Math.ceil(list.length / per));
    page = Math.min(page, pages);
    var slice = list.slice((page - 1) * per, page * per);

    var tbody = $("#customersTbody");
    var pager = $("#customersPager");
    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="7">' + emptyState("bi-people", "No customers found", "New signups will appear here.") + "</td></tr>";
      renderPager(pager, page, pages, function (p) { renderCustomers(p, query); });
      return;
    }

    tbody.innerHTML = slice.map(function (c) {
      var cOrders = orders.filter(function (o) { return o.customerId === c.id; });
      var spent = cOrders.filter(function (o) { return o.status !== "cancelled"; }).reduce(function (s, o) { return s + o.total; }, 0);
      return "<tr>" +
        '<td><div class="pb-cell-customer"><span class="pb-avatar-sm">' + initialsOf(c.name) + "</span><div><b>" + esc(c.name) + "</b><small>" + esc(c.email) + "</small></div></div></td>" +
        "<td><small>" + esc(c.phone || "—") + "</small></td>" +
        "<td><small>" + esc(c.city || "—") + "</small></td>" +
        "<td><small>" + fmtDate(c.joined) + "</small></td>" +
        '<td><span class="pb-badge gray">' + fmtNum(cOrders.length) + " orders</span></td>" +
        '<td class="pb-price">' + fmtMoney(spent) + "</td>" +
        '<td><span class="pb-badge ' + (c.status === "blocked" ? "red" : "green") + '">' + (c.status === "blocked" ? "Blocked" : "Active") + "</span></td>" +
        '<td><div class="pb-actions">' +
        '<button class="pb-icon-act view" data-profile="' + c.id + '" title="Profile"><i class="bi bi-person-lines-fill"></i></button>' +
        '<button class="pb-icon-act ' + (c.status === "blocked" ? "edit" : "del") + '" data-toggle="' + c.id + '" title="' + (c.status === "blocked" ? "Unblock" : "Block") + '"><i class="bi ' + (c.status === "blocked" ? "bi-unlock" : "bi-lock") + '"></i></button>' +
        "</div></td></tr>";
    }).join("");
    renderPager(pager, page, pages, function (p) { renderCustomers(p, query); });

    $$("[data-profile]", tbody).forEach(function (b) {
      b.addEventListener("click", function () { openCustomerProfile(b.getAttribute("data-profile")); });
    });
    $$("[data-toggle]", tbody).forEach(function (b) {
      b.addEventListener("click", function () {
        var id = b.getAttribute("data-toggle");
        var all = LS.get(K.customers, []);
        var idx = all.map(function (c) { return c.id; }).indexOf(id);
        if (idx === -1) return;
        var c = all[idx];
        var toBlock = c.status !== "blocked";
        confirmDialog({
          title: toBlock ? "Block customer?" : "Unblock customer?",
          message: (toBlock ? "Block " : "Unblock ") + c.name + " — they will " + (toBlock ? "no longer be able to place orders." : "regain access to the store."),
          okText: toBlock ? "Block" : "Unblock", danger: toBlock
        }).then(function (ok) {
          if (!ok) return;
          all[idx].status = toBlock ? "blocked" : "active";
          LS.set(K.customers, all);
          toast(c.name + " " + (toBlock ? "blocked" : "unblocked"));
          renderCustomers(page, query);
        });
      });
    });
  }

  function openCustomerProfile(id) {
    var c = LS.get(K.customers, []).filter(function (x) { return x.id === id; })[0];
    if (!c) return;
    var orders = LS.get(K.orders, []).filter(function (o) { return o.customerId === id; }).sort(function (a, b) { return new Date(b.date) - new Date(a.date); });
    var spent = orders.filter(function (o) { return o.status !== "cancelled"; }).reduce(function (s, o) { return s + o.total; }, 0);
    var history = orders.length ? '<table class="pb-table pb-orders-history"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>' +
      orders.map(function (o) {
        return '<tr><td><a href="order-details.html?id=' + encodeURIComponent(o.id) + '">' + esc(o.id) + "</a></td><td>" + fmtDate(o.date) + "</td><td>" + fmtMoney(o.total) + "</td><td>" + statusBadge(o.status) + "</td></tr>";
      }).join("") + "</tbody></table>"
      : '<div class="pb-muted" style="font-size:13px">No orders yet.</div>';

    openModal(
      '<div class="pb-modal-head"><h3>Customer Profile</h3><button class="pb-modal-close" data-close><i class="bi bi-x-lg"></i></button></div>' +
      '<div class="pb-modal-body">' +
      '<div class="pb-profile-head"><span class="pb-avatar-lg">' + initialsOf(c.name) + "</span>" +
      "<div><b>" + esc(c.name) + "</b><small>" + esc(c.email) + "</small>" +
      '<div style="margin-top:6px"><span class="pb-badge ' + (c.status === "blocked" ? "red" : "green") + '">' + (c.status === "blocked" ? "Blocked" : "Active") + "</span></div></div></div>" +
      '<div class="pb-msg-meta">' +
      '<div class="pb-msg-meta-item"><small>Phone</small><b>' + esc(c.phone || "—") + "</b></div>" +
      '<div class="pb-msg-meta-item"><small>City</small><b>' + esc(c.city || "—") + "</b></div>" +
      '<div class="pb-msg-meta-item"><small>Joined</small><b>' + fmtDate(c.joined) + "</b></div>" +
      '<div class="pb-msg-meta-item"><small>Lifetime spend</small><b>' + fmtMoney(spent) + "</b></div>" +
      "</div>" +
      '<h4 style="font-size:14px;margin:4px 0 12px">Order history (' + orders.length + ")</h4>" + history +
      "</div>", true);
    bindModalClose();
  }

  function initCustomersPage() {
    var search = $("#pbListSearch");
    var state = { page: 1, query: "" };
    var run = function () { renderCustomers(state.page, state.query); };
    if (search) search.addEventListener("input", function () { state.query = search.value; state.page = 1; run(); syncGlobalSearch(search.value); });
    pageFilters.customers = function (q) { state.query = q; state.page = 1; run(); };
    run();
  }

  /* ============================================================
     PAGE: CATEGORIES
     ============================================================ */
  function renderCategories() {
    var grid = $("#categoriesGrid");
    if (!grid) return;
    var cats = LS.get(K.categories, []);
    var products = LS.get(K.products, []);
    if (!cats.length) {
      grid.innerHTML = emptyState("bi-tags", "No categories yet", "Create your first category.");
      return;
    }
    grid.innerHTML = '<div class="pb-stats" style="margin-bottom:0">' + cats.map(function (c) {
      var count = products.filter(function (p) { return p.category === c.name; }).length;
      return '<div class="pb-stat" style="display:flex;flex-direction:column">' +
        '<div class="pb-stat-ico" style="background:#eef1f0;color:var(--pb-deep-forest);width:54px;height:54px;border-radius:14px;overflow:hidden;font-size:0">' +
        (c.image ? '<img src="' + esc(c.image) + '" style="width:100%;height:100%;object-fit:cover" alt="">' : '<i class="bi bi-tag" style="font-size:22px"></i>') +
        "</div>" +
        '<div class="pb-stat-num" style="font-size:19px;margin-top:10px">' + esc(c.name) + "</div>" +
        '<div class="pb-stat-label">' + esc(c.desc || "") + "</div>" +
        '<span class="pb-badge gray" style="margin-top:12px;align-self:flex-start">' + fmtNum(count) + " product" + (count === 1 ? "" : "s") + "</span>" +
        '<div class="pb-chip-row" style="margin-top:14px">' +
        '<button class="pb-btn pb-btn-light pb-btn-sm" data-edit="' + c.id + '"><i class="bi bi-pencil"></i> Edit</button>' +
        '<button class="pb-btn pb-btn-soft-danger pb-btn-sm" data-del="' + c.id + '"><i class="bi bi-trash"></i> Delete</button>' +
        "</div></div>";
    }).join("") + "</div>";

    $$("[data-edit]", grid).forEach(function (b) {
      b.addEventListener("click", function () { openCategoryModal(b.getAttribute("data-edit")); });
    });
    $$("[data-del]", grid).forEach(function (b) {
      b.addEventListener("click", function () { deleteCategory(b.getAttribute("data-del")); });
    });
  }

  function openCategoryModal(id) {
    var cats = LS.get(K.categories, []);
    var c = id ? cats.filter(function (x) { return x.id === id; })[0] : null;
    openModal(
      '<div class="pb-modal-head"><h3>' + (c ? "Edit Category" : "Add Category") + '</h3><button class="pb-modal-close" data-close><i class="bi bi-x-lg"></i></button></div>' +
      '<div class="pb-modal-body">' +
      '<div class="pb-field" style="margin-bottom:14px"><label>Name <span class="req">*</span></label><input class="pb-input" id="catName" placeholder="e.g. Bottles" value="' + esc(c ? c.name : "") + '"></div>' +
      '<div class="pb-field" style="margin-bottom:14px"><label>Slug</label><input class="pb-input" id="catSlug" placeholder="bottles" value="' + esc(c ? c.slug : "") + '"></div>' +
      '<div class="pb-field" style="margin-bottom:14px"><label>Description</label><input class="pb-input" id="catDesc" placeholder="Short description" value="' + esc(c ? c.desc : "") + '"></div>' +
      '<div class="pb-field"><label>Image URL</label><input class="pb-input" id="catImage" placeholder="https://…" value="' + esc(c && c.image ? c.image : "") + '"></div>' +
      "</div>" +
      '<div class="pb-modal-foot"><button class="pb-btn pb-btn-light" data-close>Cancel</button><button class="pb-btn pb-btn-primary" id="catSave"><i class="bi bi-check-lg"></i> Save</button></div>', false);
    bindModalClose();
    $("#catSave").addEventListener("click", function () {
      var name = $("#catName").value.trim();
      if (!name) { toast("Category name is required", "err"); $("#catName").classList.add("err"); return; }
      var cats = LS.get(K.categories, []);
      var data = { name: name, slug: ($("#catSlug").value.trim() || name.toLowerCase().replace(/\s+/g, "-")), desc: $("#catDesc").value.trim(), image: $("#catImage").value.trim() || "" };
      if (c) {
        var idx = cats.map(function (x) { return x.id; }).indexOf(c.id);
        if (idx > -1) cats[idx] = Object.assign({}, cats[idx], data);
        toast("Category updated");
      } else {
        data.id = uid("cat");
        cats.push(data);
        toast("Category added");
      }
      LS.set(K.categories, cats);
      closeModal();
      renderCategories();
      var catSel = $("#catFilter");
      if (catSel) {
        catSel.innerHTML = '<option value="all">All categories</option>' + cats.map(function (x) { return '<option value="' + esc(x.name) + '">' + esc(x.name) + "</option>"; }).join("");
      }
    });
  }

  function deleteCategory(id) {
    var cats = LS.get(K.categories, []);
    var c = cats.filter(function (x) { return x.id === id; })[0];
    if (!c) return;
    var count = LS.get(K.products, []).filter(function (p) { return p.category === c.name; }).length;
    confirmDialog({
      title: "Delete category?",
      message: count ? '"' + c.name + '" still has ' + count + " product(s). Move them to another category first, then try again." : 'Delete "' + c.name + '"?',
      okText: "Delete", danger: true
    }).then(function (ok) {
      if (!ok) return;
      if (count) { toast("Move its products first", "warn"); return; }
      LS.set(K.categories, cats.filter(function (x) { return x.id !== id; }));
      toast("Category deleted");
      renderCategories();
    });
  }

  /* ============================================================
     PAGE: GALLERY
     ============================================================ */
  function renderGallery(cat) {
    cat = cat || "all";
    var grid = $("#galleryGrid");
    if (!grid) return;
    var items = LS.get(K.gallery, []).slice().sort(function (a, b) { return new Date(b.added) - new Date(a.added); });
    var list = cat === "all" ? items : items.filter(function (g) { return g.category === cat; });

    $$(".pb-tab[data-gcat]").forEach(function (t) {
      t.classList.toggle("active", t.getAttribute("data-gcat") === cat);
    });

    if (!list.length) {
      grid.innerHTML = emptyState("bi-images", "No images here", "Upload images or pick another category.");
      return;
    }

    grid.innerHTML = list.map(function (g) {
      return '<div class="pb-gitem pb-fade-in">' +
        '<span class="pb-gitem-cat">' + esc(g.category) + "</span>" +
        '<img src="' + esc(g.src) + '" alt="' + esc(g.title) + '" loading="lazy">' +
        '<div class="pb-gitem-overlay"><div><small>' + fmtDate(g.added) + "</small><b>" + esc(g.title) + "</b></div></div>" +
        '<div class="pb-gitem-actions">' +
        '<button class="pb-icon-act view" data-view="' + g.id + '" title="View"><i class="bi bi-eye"></i></button>' +
        '<button class="pb-icon-act del" data-del="' + g.id + '" title="Delete"><i class="bi bi-trash"></i></button>' +
        "</div></div>";
    }).join("");
    fixThumbs(grid);

    $$("[data-del]", grid).forEach(function (b) {
      b.addEventListener("click", function () {
        var id = b.getAttribute("data-del");
        confirmDialog({ title: "Delete image?", message: "This image will be removed from the gallery.", okText: "Delete", danger: true })
          .then(function (ok) {
            if (!ok) return;
            LS.set(K.gallery, LS.get(K.gallery, []).filter(function (g) { return g.id !== id; }));
            toast("Image deleted");
            renderGallery(cat);
          });
      });
    });
    $$("[data-view]", grid).forEach(function (b) {
      b.addEventListener("click", function () {
        var g = LS.get(K.gallery, []).filter(function (x) { return x.id === b.getAttribute("data-view"); })[0];
        if (!g) return;
        openModal(
          '<div class="pb-modal-head"><h3>' + esc(g.title) + '</h3><button class="pb-modal-close" data-close><i class="bi bi-x-lg"></i></button></div>' +
          '<div class="pb-modal-body" style="padding:0"><img src="' + esc(g.src) + '" style="width:100%;max-height:60vh;object-fit:contain" alt=""></div>' +
          '<div class="pb-modal-foot"><span class="pb-muted">' + esc(g.category) + " · " + fmtDate(g.added) + "</span></div>", true);
        bindModalClose();
      });
    });
  }

  function openUploadModal() {
    var cats = LS.get(K.categories, []);
    openModal(
      '<div class="pb-modal-head"><h3>Upload Image</h3><button class="pb-modal-close" data-close><i class="bi bi-x-lg"></i></button></div>' +
      '<div class="pb-modal-body">' +
      '<div class="pb-field" style="margin-bottom:14px"><label>Title</label><input class="pb-input" id="upTitle" placeholder="e.g. New bottle shot"></div>' +
      '<div class="pb-field" style="margin-bottom:14px"><label>Category</label><select class="pb-select" id="upCat">' +
      cats.map(function (c) { return '<option>' + esc(c.name) + "</option>"; }).join("") +
      "</select></div>" +
      '<div class="pb-drop" id="upDrop"><i class="bi bi-cloud-arrow-up"></i><b>Click to choose an image</b><small>PNG, JPG or WEBP · max 1.8 MB</small></div>' +
      '<input type="file" id="upFile" accept="image/*" style="display:none">' +
      '<div style="display:flex;align-items:center;gap:10px;margin:12px 0"><span class="pb-muted" style="font-size:12.5px">or paste URL</span></div>' +
      '<input class="pb-input" id="upUrl" placeholder="https://… (optional)">' +
      '<img id="upPreview" class="pb-img-preview" style="display:none;margin-top:14px" alt="preview">' +
      "</div>" +
      '<div class="pb-modal-foot"><button class="pb-btn pb-btn-light" data-close>Cancel</button><button class="pb-btn pb-btn-primary" id="upSave"><i class="bi bi-upload"></i> Upload</button></div>', false);
    bindModalClose();

    var drop = $("#upDrop");
    var file = $("#upFile");
    var preview = $("#upPreview");
    var urlInput = $("#upUrl");
    var dataUrl = "";

    drop.addEventListener("click", function () { file.click(); });
    drop.addEventListener("dragover", function (e) { e.preventDefault(); drop.classList.add("dragover"); });
    drop.addEventListener("dragleave", function () { drop.classList.remove("dragover"); });
    drop.addEventListener("drop", function (e) {
      e.preventDefault();
      drop.classList.remove("dragover");
      if (e.dataTransfer.files && e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]);
    });
    file.addEventListener("change", function () {
      if (file.files && file.files[0]) handleFile(file.files[0]);
    });

    function handleFile(f) {
      if (f.size > 1800000) { toast("Image too large (max 1.8 MB)", "err"); return; }
      var r = new FileReader();
      r.onload = function (e) { dataUrl = e.target.result; preview.src = dataUrl; preview.style.display = "block"; urlInput.value = ""; };
      r.readAsDataURL(f);
    }
    urlInput.addEventListener("input", function () {
      if (urlInput.value.trim()) { preview.src = urlInput.value.trim(); preview.style.display = "block"; dataUrl = ""; }
    });

    $("#upSave").addEventListener("click", function () {
      var src = dataUrl || urlInput.value.trim();
      if (!src) { toast("Choose an image or paste a URL", "err"); return; }
      var gallery = LS.get(K.gallery, []);
      gallery.push({ id: uid("g"), src: src, category: $("#upCat").value, title: $("#upTitle").value.trim() || "Untitled", added: new Date().toISOString() });
      LS.set(K.gallery, gallery);
      toast("Image uploaded");
      closeModal();
      renderGallery();
    });
  }

  function initGalleryPage() {
    var bar = $("#galleryTabs");
    if (bar) {
      var cats = LS.get(K.categories, []);
      bar.innerHTML = '<button class="pb-tab active" data-gcat="all">All</button>' +
        cats.map(function (c) { return '<button class="pb-tab" data-gcat="' + esc(c.name) + '">' + esc(c.name) + "</button>"; }).join("");
    }
    $$(".pb-tab[data-gcat]").forEach(function (t) {
      t.addEventListener("click", function () { renderGallery(t.getAttribute("data-gcat")); });
    });
    var up = $("#galleryUploadBtn");
    if (up) up.addEventListener("click", openUploadModal);
    renderGallery("all");
  }

  /* ============================================================
     PAGE: MESSAGES
     ============================================================ */
  function renderMessages(page, query, onlyUnread) {
    page = page || 1;
    query = (query == null ? "" : query).toLowerCase();
    var msgs = LS.get(K.messages, []).slice().sort(function (a, b) { return new Date(b.at) - new Date(a.at); });
    var list = msgs.filter(function (m) {
      var okU = !onlyUnread || !m.read;
      var okQ = !query || (m.name || "").toLowerCase().indexOf(query) !== -1 || (m.subject || "").toLowerCase().indexOf(query) !== -1 || (m.email || "").toLowerCase().indexOf(query) !== -1;
      return okU && okQ;
    });

    var per = (Settings().general || {}).perPage || 8;
    var pages = Math.max(1, Math.ceil(list.length / per));
    page = Math.min(page, pages);
    var slice = list.slice((page - 1) * per, page * per);

    var tbody = $("#messagesTbody");
    var pager = $("#messagesPager");

    // keep the all/unread tab counts in sync with the live data
    var unreadAll = msgs.filter(function (m) { return !m.read; }).length;
    $$(".pb-tab[data-mtab]").forEach(function (t) {
      var c = t.querySelector(".pb-count");
      if (c) c.textContent = t.getAttribute("data-mtab") === "unread" ? unreadAll : msgs.length;
    });

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="6">' + emptyState("bi-envelope-open", "No messages", "Contact form submissions will appear here.") + "</td></tr>";
      renderPager(pager, page, pages, function (p) { renderMessages(p, query, onlyUnread); });
      return;
    }

    tbody.innerHTML = slice.map(function (m) {
      return '<tr class="' + (m.read ? "" : "pb-unread-row") + '" style="' + (m.read ? "" : "background:#f4fbf7") + '">' +
        '<td><div class="pb-cell-customer"><span class="pb-avatar-sm" style="background:' + (m.read ? "#eef1f0" : "#ffe9c7") + ';color:' + (m.read ? "var(--pb-deep-forest)" : "#b7791f") + '">' + initialsOf(m.name) + "</span><div><b>" + esc(m.name) + "</b><small>" + esc(m.email) + "</small></div></div></td>" +
        '<td><b style="font-weight:600">' + esc(m.subject || "Message") + '</b><br><small class="pb-muted">' + esc((m.message || "").slice(0, 60)) + "</small></td>" +
        '<td><span class="pb-badge ' + (m.read ? "gray" : "amber") + '">' + (m.read ? "Read" : "New") + "</span></td>" +
        "<td><small class='pb-muted'>" + fmtTimeAgo(m.at) + "</small></td>" +
        '<td><div class="pb-actions">' +
        '<button class="pb-icon-act view" data-open="' + m.id + '" title="Open"><i class="bi bi-envelope-open"></i></button>' +
        '<button class="pb-icon-act del" data-del="' + m.id + '" title="Delete"><i class="bi bi-trash"></i></button>' +
        "</div></td></tr>";
    }).join("");
    renderPager(pager, page, pages, function (p) { renderMessages(p, query, onlyUnread); });

    $$("[data-open]", tbody).forEach(function (b) {
      b.addEventListener("click", function () { openMessage(b.getAttribute("data-open")); });
    });
    $$("[data-del]", tbody).forEach(function (b) {
      b.addEventListener("click", function () {
        var id = b.getAttribute("data-del");
        confirmDialog({ title: "Delete message?", message: "This message will be permanently removed.", okText: "Delete", danger: true })
          .then(function (ok) {
            if (!ok) return;
            LS.set(K.messages, LS.get(K.messages, []).filter(function (m) { return m.id !== id; }));
            toast("Message deleted");
            updateBadges();
            renderMessages(page, query, onlyUnread);
          });
      });
    });
  }

  function openMessage(id) {
    var all = LS.get(K.messages, []);
    var idx = all.map(function (m) { return m.id; }).indexOf(id);
    if (idx === -1) return;
    var m = all[idx];
    if (!m.read) {
      all[idx].read = true;
      LS.set(K.messages, all);
      updateBadges();
    }
    openModal(
      '<div class="pb-modal-head"><h3>Message Details</h3><button class="pb-modal-close" data-close><i class="bi bi-x-lg"></i></button></div>' +
      '<div class="pb-modal-body">' +
      '<div class="pb-msg-meta">' +
      '<div class="pb-msg-meta-item"><small>From</small><b>' + esc(m.name) + "</b></div>" +
      '<div class="pb-msg-meta-item"><small>Email</small><b>' + esc(m.email) + "</b></div>" +
      '<div class="pb-msg-meta-item"><small>Subject</small><b>' + esc(m.subject || "—") + "</b></div>" +
      '<div class="pb-msg-meta-item"><small>Received</small><b>' + fmtDate(m.at) + " · " + fmtTimeAgo(m.at) + "</b></div>" +
      "</div>" +
      '<div class="pb-msg-content">' + esc(m.message) + "</div>" +
      "</div>" +
      '<div class="pb-modal-foot">' +
      '<button class="pb-btn pb-btn-light" data-unread>Mark as unread</button>' +
      '<button class="pb-btn pb-btn-soft-danger" data-del>Delete</button>' +
      "</div>", true);
    bindModalClose();

    $("[data-unread]", activeModal).addEventListener("click", function () {
      all[idx].read = false;
      LS.set(K.messages, all);
      updateBadges();
      toast("Marked as unread");
      closeModal();
      renderMessages(messagesState.page, messagesState.query, messagesState.onlyUnread);
    });
    $("[data-del]", activeModal).addEventListener("click", function () {
      LS.set(K.messages, all.filter(function (x) { return x.id !== id; }));
      updateBadges();
      toast("Message deleted");
      closeModal();
      renderMessages(messagesState.page, messagesState.query, messagesState.onlyUnread);
    });
  }

  var messagesState = { page: 1, query: "", onlyUnread: false };

  function initMessagesPage() {
    var tabs = $$(".pb-tab[data-mtab]");
    tabs.forEach(function (t) {
      t.addEventListener("click", function () {
        tabs.forEach(function (x) { x.classList.remove("active"); });
        t.classList.add("active");
        messagesState.onlyUnread = t.getAttribute("data-mtab") === "unread";
        messagesState.page = 1;
        renderMessages(messagesState.page, messagesState.query, messagesState.onlyUnread);
      });
    });
    var search = $("#pbListSearch");
    if (search) search.addEventListener("input", function () {
      messagesState.query = search.value;
      messagesState.page = 1;
      renderMessages(messagesState.page, messagesState.query, messagesState.onlyUnread);
      syncGlobalSearch(search.value);
    });
    pageFilters.messages = function (q) {
      messagesState.query = q;
      messagesState.page = 1;
      renderMessages(messagesState.page, messagesState.query, messagesState.onlyUnread);
    };
    renderMessages(1, "", false);
  }

  /* ============================================================
     PAGE: REVIEWS
     ============================================================ */
  function renderReviews(status) {
    status = status || "all";
    var reviews = LS.get(K.reviews, []).slice().sort(function (a, b) { return new Date(b.at) - new Date(a.at); });
    var products = LS.get(K.products, []);
    var prodById = {};
    products.forEach(function (p) { prodById[p.id] = p; });

    var list = status === "all" ? reviews : reviews.filter(function (r) { return r.status === status; });

    $$(".pb-tab[data-rstatus]").forEach(function (t) {
      t.classList.toggle("active", t.getAttribute("data-rstatus") === status);
    });

    var counts = { all: reviews.length, pending: 0, approved: 0, rejected: 0 };
    reviews.forEach(function (r) { counts[r.status] = (counts[r.status] || 0) + 1; });
    $$(".pb-tab[data-rstatus]").forEach(function (t) {
      var k = t.getAttribute("data-rstatus");
      var c = t.querySelector(".pb-count");
      if (c) c.textContent = counts[k] || 0;
    });

    var tbody = $("#reviewsTbody");
    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="6">' + emptyState("bi-star", "No reviews here", "Customer reviews will appear in this list.") + "</td></tr>";
      return;
    }

    tbody.innerHTML = list.map(function (r) {
      var p = prodById[r.pid];
      return "<tr>" +
        '<td><div class="pb-cell-product">' + thumbHTML(p ? p.image : "", r.name) + "<div><b>" + esc(r.name) + "</b><small>" + esc(p ? p.name : "Product") + "</small></div></div></td>" +
        '<td>' + starHTML(r.rating) + '<br><small class="pb-muted">' + Number(r.rating || 0).toFixed(1) + " / 5</small></td>" +
        '<td style="max-width:260px"><small style="line-height:1.5;display:block">' + esc((r.text || "").slice(0, 90)) + "</small></td>" +
        "<td><small class='pb-muted'>" + fmtTimeAgo(r.at) + "</small></td>" +
        "<td>" + statusBadge(r.status, "review") + "</td>" +
        '<td><div class="pb-actions">' +
        (r.status !== "approved" ? '<button class="pb-icon-act view" data-act="approve" data-id="' + r.id + '" title="Approve"><i class="bi bi-check-lg"></i></button>' : "") +
        (r.status !== "rejected" ? '<button class="pb-icon-act edit" data-act="reject" data-id="' + r.id + '" title="Reject"><i class="bi bi-x-lg"></i></button>' : "") +
        '<button class="pb-icon-act del" data-act="delete" data-id="' + r.id + '" title="Delete"><i class="bi bi-trash"></i></button>' +
        "</div></td></tr>";
    }).join("");
    fixThumbs(tbody);

    $$("[data-act]", tbody).forEach(function (b) {
      b.addEventListener("click", function () {
        var act = b.getAttribute("data-act");
        var id = b.getAttribute("data-id");
        var all = LS.get(K.reviews, []);
        var idx = all.map(function (x) { return x.id; }).indexOf(id);
        if (idx === -1) return;
        if (act === "delete") {
          confirmDialog({ title: "Delete review?", message: "This review will be permanently removed.", okText: "Delete", danger: true })
            .then(function (ok) {
              if (!ok) return;
              LS.set(K.reviews, all.filter(function (x) { return x.id !== id; }));
              toast("Review deleted");
              updateBadges();
              renderReviews(status);
            });
        } else {
          all[idx].status = act === "approve" ? "approved" : "rejected";
          LS.set(K.reviews, all);
          toast(act === "approve" ? "Review approved" : "Review rejected");
          updateBadges();
          renderReviews(status);
        }
      });
    });
  }

  function initReviewsPage() {
    $$(".pb-tab[data-rstatus]").forEach(function (t) {
      t.addEventListener("click", function () { renderReviews(t.getAttribute("data-rstatus")); });
    });
    renderReviews("all");
  }

  /* ============================================================
     PAGE: SETTINGS
     ============================================================ */
  function initSettingsPage() {
    var s = Settings();
    var paneMap = { profile: "paneProfile", website: "paneWebsite", social: "paneSocial", password: "panePassword", general: "paneGeneral" };

    // nav switching
    $$(".pb-settings-nav button").forEach(function (b) {
      b.addEventListener("click", function () {
        $$(".pb-settings-nav button").forEach(function (x) { x.classList.remove("active"); });
        b.classList.add("active");
        Object.keys(paneMap).forEach(function (k) {
          $("#" + paneMap[k]).classList.toggle("active", paneMap[k] === b.getAttribute("data-pane"));
        });
      });
    });

    // ---- Profile ----
    $("#setPName").value = s.profile.name;
    $("#setPEmail").value = s.profile.email;
    $("#setPPhone").value = s.profile.phone;
    var pv = $("#setPAvatar");
    if (pv && s.profile.avatar) { pv.src = s.profile.avatar; pv.style.display = "block"; }
    $("#setPAvatarFile").addEventListener("change", function () {
      var f = this.files && this.files[0];
      if (!f) return;
      if (f.size > 800000) { toast("Avatar too large (max 800 KB)", "err"); return; }
      var r = new FileReader();
      r.onload = function (e) { pv.src = e.target.result; pv.style.display = "block"; };
      r.readAsDataURL(f);
    });
    $("#saveProfile").addEventListener("click", function () {
      s.profile.name = $("#setPName").value.trim() || "Admin";
      s.profile.email = $("#setPEmail").value.trim();
      s.profile.phone = $("#setPPhone").value.trim();
      s.profile.avatar = pv.src || "";
      saveSettings(s);
      updateShellUser();
      toast("Profile saved");
    });

    // ---- Website ----
    $("#setWName").value = s.website.name;
    $("#setWTagline").value = s.website.tagline;
    $("#setWEmail").value = s.website.email;
    $("#setWPhone").value = s.website.phone;
    $("#setWAddress").value = s.website.address;
    $("#saveWebsite").addEventListener("click", function () {
      s.website.name = $("#setWName").value.trim() || "PETBOT";
      s.website.tagline = $("#setWTagline").value.trim();
      s.website.email = $("#setWEmail").value.trim();
      s.website.phone = $("#setWPhone").value.trim();
      s.website.address = $("#setWAddress").value.trim();
      saveSettings(s);
      updateShellUser();
      toast("Website info saved");
    });

    // ---- Social ----
    $("#setSFacebook").value = s.social.facebook;
    $("#setSInstagram").value = s.social.instagram;
    $("#setSWhatsapp").value = s.social.whatsapp;
    $("#setSYoutube").value = s.social.youtube;
    $("#setSLinkedin").value = s.social.linkedin;
    $("#saveSocial").addEventListener("click", function () {
      s.social.facebook = $("#setSFacebook").value.trim();
      s.social.instagram = $("#setSInstagram").value.trim();
      s.social.whatsapp = $("#setSWhatsapp").value.trim();
      s.social.youtube = $("#setSYoutube").value.trim();
      s.social.linkedin = $("#setSLinkedin").value.trim();
      saveSettings(s);
      toast("Social links saved");
    });

    // ---- Password ----
    var meter = $("#setPwMeter");
    var hint = $("#setPwHint");
    $("#setPwNew").addEventListener("input", function () {
      var v = this.value;
      var score = 0;
      if (v.length >= 6) score++;
      if (v.length >= 10) score++;
      if (/[A-Za-z]/.test(v) && /\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      var labels = ["", "Weak", "Fair", "Good", "Strong"];
      var classes = ["", "pw-weak", "pw-fair", "pw-good", "pw-strong"];
      if (!v) { meter.style.width = "0"; hint.textContent = ""; return; }
      meter.style.width = (score / 4 * 100) + "%";
      meter.style.background = ["", "#dc3545", "#ff9f1c", "#9acd32", "#198754"][score];
      hint.textContent = labels[score];
      hint.style.color = ["", "#dc3545", "#ff9f1c", "#9acd32", "#198754"][score];
    });
    $("#savePassword").addEventListener("click", function () {
      var cur = $("#setPwCurrent").value;
      var nw = $("#setPwNew").value;
      var conf = $("#setPwConfirm").value;
      if (cur !== s.security.pass) { toast("Current password is incorrect", "err"); return; }
      if (nw.length < 6) { toast("New password must be at least 6 characters", "err"); return; }
      if (nw !== conf) { toast("Passwords do not match", "err"); return; }
      s.security.pass = nw;
      saveSettings(s);
      toast("Password updated");
      $("#setPwCurrent").value = $("#setPwNew").value = $("#setPwConfirm").value = "";
      meter.style.width = "0";
      hint.textContent = "";
    });

    // ---- General ----
    $("#setCurrency").value = s.general.currency;
    $("#setLowStock").value = s.general.lowStock;
    $("#setPerPage").value = s.general.perPage;
    $("#setMaintenance").checked = !!s.general.maintenance;
    $("#saveGeneral").addEventListener("click", function () {
      s.general.currency = $("#setCurrency").value.trim() || "Rs";
      s.general.lowStock = parseInt($("#setLowStock").value, 10) || 10;
      s.general.perPage = Math.max(3, parseInt($("#setPerPage").value, 10) || 8);
      s.general.maintenance = $("#setMaintenance").checked;
      saveSettings(s);
      toast("General settings saved");
    });

    // maintenance banner
    var bar = $("#maintenanceBar");
    if (bar) bar.style.display = s.general.maintenance ? "flex" : "none";

    // reset demo data
    var resetBtn = $("#resetDemo");
    if (resetBtn) resetBtn.addEventListener("click", function () {
      confirmDialog({ title: "Reset demo data?", message: "All products, orders, customers and settings will be restored to the demo defaults.", okText: "Reset", danger: true })
        .then(function (ok) {
          if (!ok) return;
          resetDemoData();
          location.reload();
        });
    });

    // login info — password is kept secret, never shown in plain text
    var secNote = $("#loginInfo");
    if (secNote) secNote.textContent = "Username: " + s.security.user + " · Password: ••••••••";
  }

  /* ============================================================
     MODAL CLOSE BINDING
     ============================================================ */
  function bindModalClose() {
    $$("[data-close]", activeModal).forEach(function (b) {
      b.addEventListener("click", closeModal);
    });
  }

  /* ============================================================
     PAGE DISPATCH
     ============================================================ */
  var page = document.body.getAttribute("data-page") || "dashboard";

  function initPage() {
    switch (page) {
      case "dashboard": renderDashboard(); break;
      case "products": initProductsPage(); break;
      case "addproduct":
      case "editproduct": initProductForm(); break;
      case "orders": initOrdersPage(); break;
      case "orderdetails": renderOrderDetails(); break;
      case "customers": initCustomersPage(); break;
      case "categories": renderCategories(); break;
      case "gallery": initGalleryPage(); break;
      case "messages": initMessagesPage(); break;
      case "reviews": initReviewsPage(); break;
      case "settings": initSettingsPage(); break;
      default: renderDashboard();
    }
  }

  /* ============================================================
     GLOBAL API (for inline onclick handlers in the HTML pages)
     ============================================================ */
  window.PB = {
    goto: function (u) { location.href = u; },
    toast: toast,
    openCategoryModal: openCategoryModal,
    openUploadModal: openUploadModal
  };

  /* ============================================================
     BOOT
     ============================================================ */
  function boot() {
    ensureSeeded();
    migrateLegacyData();
    importLiveData();
    buildSidebar();
    buildTopbar();
    buildLoginGate();

    if (sessionStorage.getItem("pbAdmin_authed") === "1") {
      initPage();
      var gate = $("#pbLoginGate");
      if (gate) gate.classList.remove("show");
    } else {
      var gate = $("#pbLoginGate");
      if (gate) gate.classList.add("show");
    }

    if (page === "dashboard") {
      drawSalesChart();
      drawStatusDonut();
      var rT;
      window.addEventListener("resize", function () {
        clearTimeout(rT);
        rT = setTimeout(function () { drawSalesChart(); drawStatusDonut(); }, 200);
      });
    }
    updateBadges();
  }

  document.addEventListener("DOMContentLoaded", boot);
})();
