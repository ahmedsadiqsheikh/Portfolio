/* ============================================================
   PETBOT — AOS scroll animations (shared init, loaded on every page)
   ============================================================ */
(function () {
  "use strict";

  /* 1) Tag dynamically-rendered elements BEFORE AOS.init() so they animate.
        - product grids on bottles / jars / cups pages  -> fade-up, staggered
        - gallery images                                -> zoom-in, staggered   */
  var productGrid = document.getElementById("bottles_display");
  if (productGrid) {
    var cards = productGrid.querySelectorAll(".home-card");
    cards.forEach(function (card, i) {
      card.setAttribute("data-aos", "fade-up");
      card.setAttribute("data-aos-delay", String((i % 3) * 100));
    });
  }

  var galleryItems = document.querySelectorAll(".gallery .g-item");
  galleryItems.forEach(function (item, i) {
    item.setAttribute("data-aos", "zoom-in");
    item.setAttribute("data-aos-delay", String((i % 4) * 80));
  });

  /* 2) Initialise AOS */
  if (typeof AOS !== "undefined") {
    AOS.init({
      duration: 600,          /* calm, not rushed */
      easing: "ease-out-cubic",
      once: true,
      offset: 60
    });
    // recalc once images have loaded so offsets stay accurate
    window.addEventListener("load", function () {
      if (typeof AOS.refresh === "function") AOS.refresh();
    });
  } else {
    /* Safety net: if the AOS CDN script failed to load, aos.css would
       otherwise leave every [data-aos] element invisible — reveal them. */
    document.querySelectorAll("[data-aos]").forEach(function (el) {
      el.classList.add("aos-animate");
    });
  }

  /* 2b) Tag JS-rendered content AFTER the page scripts build it (cart items,
        wishlist cards, order summary / empty states) so it animates too. */
  document.addEventListener("DOMContentLoaded", function () {
    // only hand content over to AOS when it actually loaded; otherwise leave
    // elements untouched so existing CSS keeps them visible (no-op safety net)
    var aosAvailable = typeof AOS !== "undefined";
    var added = false;

    document.querySelectorAll("#cartItems .cart-item").forEach(function (el, i) {
      if (!aosAvailable) return;
      el.setAttribute("data-aos", "fade-up");
      el.setAttribute("data-aos-delay", String((i % 3) * 100));
      added = true;
    });

    // wishlist cards: switch from the CSS .show reveal to AOS
    document.querySelectorAll("#wishlistDisplay .home-card").forEach(function (el, i) {
      if (!aosAvailable) return; // keep .show so cards stay visible
      el.classList.remove("show");
      el.setAttribute("data-aos", "fade-up");
      el.setAttribute("data-aos-delay", String((i % 3) * 100));
      added = true;
    });

    // only animate blocks that are actually visible after render
    var cartSummary = document.getElementById("cartSummary");
    if (aosAvailable && cartSummary && cartSummary.style.display !== "none") {
      cartSummary.setAttribute("data-aos", "fade-left");
      added = true;
    }
    var cartEmpty = document.getElementById("cartEmpty");
    if (aosAvailable && cartEmpty && cartEmpty.style.display !== "none") {
      cartEmpty.setAttribute("data-aos", "fade-up");
      added = true;
    }
    var orderEmpty = document.getElementById("orderEmpty");
    if (aosAvailable && orderEmpty && orderEmpty.style.display !== "none") {
      orderEmpty.setAttribute("data-aos", "fade-up");
      added = true;
    }

    if (added && aosAvailable && typeof AOS.refreshHard === "function") {
      AOS.refreshHard();
    }
  });

  /* 2c) Newsletter subscribe — binds every .js-newsletter form (footer on all pages).
        Class-based on purpose: index.html already has its own #newsletterForm section,
        so using ids here would create duplicates. */
  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".js-newsletter").forEach(function (form) {
      var input = form.querySelector('input[type="email"]');
      if (!input) return;
      var msg = form.nextElementSibling;
      if (!msg || !msg.classList || !msg.classList.contains("news-msg")) msg = null;

      function setMsg(text, ok) {
        if (!msg) return;
        msg.textContent = text;
        msg.className = "news-msg" + (ok ? " ok" : " err");
      }

      form.addEventListener("submit", function (e) {
        e.preventDefault();
        var email = input.value.trim();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          setMsg("Please enter a valid email address.", false);
          input.focus();
          return;
        }
        var subs = JSON.parse(localStorage.getItem("petbotSubscribers") || "[]");
        if (subs.indexOf(email) > -1) {
          setMsg("You are already subscribed — thank you!", true);
        } else {
          subs.push(email);
          localStorage.setItem("petbotSubscribers", JSON.stringify(subs));
          setMsg("Subscribed! Welcome to PETBOT.", true);
          if (typeof showToast === "function") showToast("Subscribed! Welcome to PETBOT");
        }
        form.reset();
      });
    });
  });

  /* 2d) Scroll features — back-to-top button + top scroll-progress bar (one
        rAF-throttled scroll handler drives both) */
  document.addEventListener("DOMContentLoaded", function () {
    var btn = document.getElementById("backToTop");
    var prog = document.getElementById("scrollProgress");
    var reduce =
      window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function update() {
      var y = window.scrollY || document.documentElement.scrollTop || 0;
      var max = document.documentElement.scrollHeight - window.innerHeight;
      var p = max > 0 ? Math.min(y / max, 1) : 0;
      if (btn) {
        btn.classList.toggle("show", y > 300);
        btn.style.setProperty("--prog", (p * 100).toFixed(1));
      }
      if (prog) prog.style.width = (p * 100).toFixed(2) + "%";
    }

    var ticking = false;
    window.addEventListener("scroll", function () {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(function () {
          update();
          ticking = false;
        });
      }
    }, { passive: true });
    window.addEventListener("resize", update);
    window.addEventListener("load", update);
    update();

    if (btn) {
      btn.addEventListener("click", function () {
        window.scrollTo({ top: 0, behavior: reduce ? "auto" : "smooth" });
      });
    }
  });

  /* 2e) Loading screen — hides once the page has fully loaded (with a safety cap)
        so slow external assets never trap the visitor behind the loader */
  document.addEventListener("DOMContentLoaded", function () {
    var preloader = document.getElementById("preloader");
    if (!preloader) return;
    var reduce =
      window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var hidden = false;

    document.body.classList.add("preloading"); // lock scroll while loading
    // make everything behind the loader inert so focus can't land on hidden content
    var siblings = [];
    for (var i = 0; i < document.body.children.length; i++) {
      var child = document.body.children[i];
      if (child !== preloader) {
        child.inert = true;
        siblings.push(child);
      }
    }

    function hidePreloader() {
      if (hidden) return;
      hidden = true;
      document.body.classList.remove("preloading");
      siblings.forEach(function (el) { el.inert = false; });
      if (reduce) {
        // reduced-motion users: remove instantly, no fade
        if (preloader.parentNode) preloader.parentNode.removeChild(preloader);
        return;
      }
      preloader.classList.add("preloader-hidden");
      setTimeout(function () {
        if (preloader.parentNode) preloader.parentNode.removeChild(preloader);
      }, 500);
    }

    if (document.readyState === "complete") {
      hidePreloader();
    } else {
      window.addEventListener("load", hidePreloader);
      setTimeout(hidePreloader, 3000); // safety cap
    }
  });

  /* 3) Counter animation — counts up when the stats band scrolls into view */
  var counters = document.querySelectorAll(".counter[data-target]");
  if (counters.length) {
    function animateCounter(el) {
      var target = parseInt(el.getAttribute("data-target"), 10) || 0;
      var duration = 1200;
      var start = null;
      function step(now) {
        if (!start) start = now;
        var p = Math.min((now - start) / duration, 1);
        var eased = 1 - Math.pow(1 - p, 3); /* ease-out cubic */
        el.textContent = Math.floor(eased * target).toLocaleString();
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    }

    var prefersReducedMotion =
      window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (prefersReducedMotion) {
      /* show final values instantly for reduced-motion users */
      counters.forEach(function (c) {
        c.textContent = parseInt(c.getAttribute("data-target"), 10).toLocaleString();
      });
    } else if ("IntersectionObserver" in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            animateCounter(entry.target);
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.4 });
      counters.forEach(function (c) { observer.observe(c); });
    } else {
      /* fallback for very old browsers: show final values */
      counters.forEach(function (c) {
        c.textContent = parseInt(c.getAttribute("data-target"), 10).toLocaleString();
      });
    }
  }
})();
