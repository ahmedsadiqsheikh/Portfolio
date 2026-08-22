// navbar js
// product data (homeCards) now lives in js/products.js (shared with wishlist.html)
    document.addEventListener("DOMContentLoaded", function () {
      let card_display = document.getElementById("card_display");
      if (!card_display || typeof homeCards === "undefined") return; // only runs where product cards exist
      card_data = "";

      // restore wishlist state from localStorage
      let wishlist = JSON.parse(localStorage.getItem("petbotWishlist") || "[]");

      homeCards.forEach((i, index) => {
        card_data += buildProductCard(i, index, {
          activeWishlist: wishlist.includes(index),
          addToCart: true
        });
      });
      card_display.innerHTML = card_data;

      // wishlist toggle
      document.querySelectorAll(".wishlist-btn").forEach(btn => {
        btn.addEventListener("click", function (e) {
          e.preventDefault();
          e.stopPropagation();
          let idx = parseInt(this.dataset.index);
          let list = JSON.parse(localStorage.getItem("petbotWishlist") || "[]");
          let isActive = this.classList.toggle("active");
          if (isActive) {
            if (!list.includes(idx)) list.push(idx);
            showToast("Added to wishlist");
          } else {
            list = list.filter(x => x !== idx);
            showToast("Removed from wishlist");
          }
          localStorage.setItem("petbotWishlist", JSON.stringify(list));
          if (typeof updateWishlistBadge === "function") updateWishlistBadge();
          const icon = this.querySelector("i");
          icon.classList.toggle("bi-heart-fill", isActive);
          icon.classList.toggle("bi-heart", !isActive);
          // pop animation only on click (not on page load)
          this.classList.add("pop");
          setTimeout(() => this.classList.remove("pop"), 450);
        });
      });
    });

    // renderStars + buildProductCard now live in js/products.js

    // quick view modal
    let currentQuickViewIndex = null;
    function quickView(index) {
      currentQuickViewIndex = index;
      const p = homeCards[index];
      if (!p) return;
      let discount = Math.round((1 - p.p_2 / p.p_1) * 100);
      document.getElementById("qv-img").src = p.img_card;
      document.getElementById("qv-img").alt = p.desc;
      document.getElementById("qv-title").innerText = p.desc;
      document.getElementById("qv-rating").innerHTML =
        renderStars(p.rating || 5) + '<span class="qv-rating-num">' + (p.rating || 5).toFixed(1) + " / 5</span>";
      document.getElementById("qv-price").innerText = formatPrice(p.p_2);
      document.getElementById("qv-old-price").innerText = formatPrice(p.p_1);
      document.getElementById("qv-discount").innerText = "-" + discount + "%";
      document.getElementById("qv-desc").innerText =
        "Premium " + p.desc + " \u2014 eco-friendly, food-grade PET packaging crafted for durability and complete recyclability.";
      const catMap = {
        "glass.html": "Cups & Glasses",
        "jar.html": "Jars",
        "bottles.html": "Bottles"
      };
      document.getElementById("qv-category").innerText = catMap[p.href] || "Premium PET Packaging";
      let modal = new bootstrap.Modal(document.getElementById("quickViewModal"));
      modal.show();
    }

    // add to cart directly from a home page card
    window.addToCartFromCard = function (index) {
      const newlyAdded = addToCart(index);
      showToast(newlyAdded ? "Added to cart" : "Quantity updated");
    };

    // add to cart from quick view (real cart + closes modal + shows toast)
    function addToCartFromQuickView() {
      if (currentQuickViewIndex !== null) {
        addToCart(currentQuickViewIndex);
      }
      const modalEl = document.getElementById("quickViewModal");
      const modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
      showToast("Added to cart");
    }

    // showToast + toastTimer now live in js/products.js (shared)
    window.addEventListener('DOMContentLoaded', () => {
      const cards = document.querySelectorAll('.home-card');
      cards.forEach((card, index) => {
        setTimeout(() => {
          card.classList.add('show');
        }, index * 200); // staggered effect
      });
    });

    // crousel script (scoped names + guard so pages without #heroCarousel
    // don't clash with inline copies or crash)
    const heroCarouselEl = document.querySelector('#heroCarousel');
    const controlDots = document.querySelectorAll('.control-dot');

    if (heroCarouselEl) {
      heroCarouselEl.addEventListener('slid.bs.carousel', function (event) {
        controlDots.forEach(dot => dot.classList.remove('active'));
        controlDots[event.to].classList.add('active');
      });
    }
  // end
         // overlap images (renamed vars so this doesn't clash with inline
  // copies of this snippet on pages like about.html)
  const heroImg1 = document.querySelector(".hero-img-1");
  const heroImg2 = document.querySelector(".hero-img-2");

  if (heroImg1 && heroImg2) {
    heroImg1.addEventListener("click", () => {
      heroImg1.style.zIndex = 2;
      heroImg2.style.zIndex = 1;

      heroImg1.classList.add("active");
      heroImg2.classList.remove("active");
    });

    heroImg2.addEventListener("click", () => {
      heroImg2.style.zIndex = 2;
      heroImg1.style.zIndex = 1;

      heroImg2.classList.add("active");
      heroImg1.classList.remove("active");
    });
  }
  // end
  // faqs css
      function toggleFaq(element) {
            const faqItem = element.parentElement;
            const isOpen = faqItem.classList.contains('open');
            
            // Close all other FAQs
            document.querySelectorAll('.faq-item').forEach(item => {
                item.classList.remove('open');
            });
            
            // Toggle current FAQ
            if (!isOpen) {
                faqItem.classList.add('open');
            }
        }
        function showCategory(category) {
            // Hide all containers
            document.querySelectorAll('.faq-container').forEach(container => {
                container.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected container
            document.getElementById(category).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
            
            // Close all open FAQs
            document.querySelectorAll('.faq-item').forEach(item => {
                item.classList.remove('open');
            });
        }
        // ends

    // newsletter subscribe (uses shared showToast from products.js)
    document.addEventListener("DOMContentLoaded", function () {
      const form = document.getElementById("newsletterForm");
      if (!form) return;
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        const input = document.getElementById("newsletterEmail");
        const email = input.value.trim();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          showToast("Please enter a valid email");
          return;
        }
        const subs = JSON.parse(localStorage.getItem("petbotSubscribers") || "[]");
        if (subs.includes(email)) {
          showToast("You are already subscribed");
        } else {
          subs.push(email);
          localStorage.setItem("petbotSubscribers", JSON.stringify(subs));
          showToast("Subscribed! Welcome to PETBOT");
        }
        form.reset();
      });
    });

    // testimonials auto-slider
    document.addEventListener("DOMContentLoaded", function () {
      const wrapper = document.querySelector(".reviews-wrapper");
      if (!wrapper || wrapper.children.length < 2) return;
      let idx = 0;
      setInterval(function () {
        idx = (idx + 1) % wrapper.children.length;
        wrapper.style.transform = "translateX(-" + idx * 100 + "%)";
      }, 4200);
    });

    // review submission → saved so the admin panel can moderate it (petbotReviews)
    document.addEventListener("DOMContentLoaded", function () {
      const form = document.querySelector(".submit-review form");
      if (!form) return;
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        const textEl = document.getElementById("reviewText");
        const ratingEl = document.getElementById("rating");
        if (!textEl || !ratingEl) return;
        const text = textEl.value.trim();
        if (text.length < 4) {
          showToast("Please write a short review first");
          return;
        }
        const reviews = JSON.parse(localStorage.getItem("petbotReviews") || "[]");
        reviews.push({
          id: "r-" + Date.now().toString(36) + Math.random().toString(36).slice(2, 6),
          name: "Guest Customer",
          rating: parseInt(ratingEl.value, 10) || 5,
          text: text,
          at: new Date().toISOString(),
          status: "pending"
        });
        localStorage.setItem("petbotReviews", JSON.stringify(reviews));
        showToast("Thanks! Your review is awaiting approval");
        form.reset();
      });
    });

    // Hero caption safety fallback — if CSS animation doesn't fire
    // (race condition, reduced-motion, etc.), force text visible after 1.5s
    setTimeout(function () {
      document.querySelectorAll('.hero-caption > *').forEach(function (el) {
        if (getComputedStyle(el).opacity === '0') {
          el.style.opacity = '1';
          el.style.transform = 'none';
        }
      });
    }, 1500);