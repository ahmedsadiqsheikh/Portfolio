/* ============================================================
   PETBOT — Gallery: category filter + lightbox
   ============================================================ */
(function () {
  "use strict";

  var grid = document.getElementById("galleryGrid");
  if (!grid) return;

  var items = Array.prototype.slice.call(grid.querySelectorAll(".g-item"));
  var filterBtns = document.querySelectorAll(".filter-btn");
  var visibleItems = items.slice(); // currently visible (filtered) items

  /* ---------- lightbox ---------- */
  var lb = document.getElementById("lightbox");
  var lbImg = document.getElementById("lbImg");
  var lbCat = document.getElementById("lbCategory");
  var lbTitle = document.getElementById("lbTitle");
  var closeBtn = document.getElementById("lbClose");
  var prevBtn = document.getElementById("lbPrev");
  var nextBtn = document.getElementById("lbNext");
  var currentIndex = 0;
  var lastFocused = null;

  function openLightbox(index) {
    if (!visibleItems.length) return;
    currentIndex = (index + visibleItems.length) % visibleItems.length;
    var item = visibleItems[currentIndex];
    var img = item.querySelector("img");
    var cat = item.querySelector(".g-cat");
    var title = item.querySelector(".g-title");

    lbImg.src = img.src;
    lbImg.alt = img.alt || "Gallery image";
    lbCat.textContent = cat ? cat.textContent : "";
    lbTitle.textContent = title ? title.textContent : "";
    lb.setAttribute("aria-hidden", "false");
    lb.classList.add("open");
    lastFocused = document.activeElement;
    document.body.style.overflow = "hidden";
    if (closeBtn) closeBtn.focus();
  }

  function closeLightbox() {
    lb.classList.remove("open");
    lb.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
    if (lastFocused && lastFocused.focus) lastFocused.focus();
  }

  function step(dir) {
    if (!visibleItems.length) return;
    openLightbox(currentIndex + dir);
  }

  /* ---------- category filter ---------- */
  function applyFilter(filter, skipAnim) {
    filterBtns.forEach(function (btn) {
      btn.classList.toggle("active", btn.getAttribute("data-filter") === filter);
    });

    visibleItems = items.filter(function (it) {
      return filter === "all" || it.getAttribute("data-category") === filter;
    });

    items.forEach(function (it) {
      var show = visibleItems.indexOf(it) !== -1;
      it.style.display = show ? "" : "none";
      if (show && !skipAnim) {
        // replay the small entrance animation
        it.classList.remove("g-in");
        void it.offsetWidth; /* force reflow to restart the animation */
        it.classList.add("g-in");
      }
    });
  }

  filterBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      // close the lightbox so navigation never points at a filtered-out item
      if (lb.classList.contains("open")) closeLightbox();
      applyFilter(btn.getAttribute("data-filter"));
    });
  });

  items.forEach(function (it) {
    it.addEventListener("click", function () {
      openLightbox(visibleItems.indexOf(it));
    });
    // keyboard access: Enter / Space opens the lightbox
    it.addEventListener("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        openLightbox(visibleItems.indexOf(it));
      }
    });
  });

  if (closeBtn) closeBtn.addEventListener("click", closeLightbox);
  if (prevBtn) prevBtn.addEventListener("click", function () { step(-1); });
  if (nextBtn) nextBtn.addEventListener("click", function () { step(1); });

  // click on the dark backdrop closes the lightbox
  lb.addEventListener("click", function (e) {
    if (e.target === lb) closeLightbox();
  });

  // keyboard: Esc closes, arrows navigate
  document.addEventListener("keydown", function (e) {
    if (!lb.classList.contains("open")) return;
    if (e.key === "Escape") closeLightbox();
    if (e.key === "ArrowLeft") step(-1);
    if (e.key === "ArrowRight") step(1);
  });

  /* show everything on load — AOS handles the entrance reveal */
  applyFilter("all", true);
})();
