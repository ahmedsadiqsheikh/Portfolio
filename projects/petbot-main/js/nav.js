// navbar js
let toggleBtn = document.getElementById("toggleBtn");
let sidebar = document.getElementById("sidebar");
let overlay = document.getElementById("overlay");
let sidebarClose = document.getElementById("sidebarClose");

function openSidebar() {
    sidebar.classList.add("active");
    overlay.classList.add("active");
    document.body.classList.add("sidebar-open");
    document.body.style.overflow = "hidden"; // lock page scroll
}

function closeSidebar() {
    sidebar.classList.remove("active");
    overlay.classList.remove("active");
    document.body.classList.remove("sidebar-open");
    document.body.style.overflow = "";
}

// hamburger toggles the sidebar open/close
toggleBtn.addEventListener("click", function () {
    if (document.body.classList.contains("sidebar-open")) {
        closeSidebar();
    } else {
        openSidebar();
    }
});
sidebarClose.addEventListener("click", closeSidebar);
overlay.addEventListener("click", closeSidebar);

function openSearch() {
    document.getElementById("searchOverlay").classList.add("active");
}

function closeSearch() {
    document.getElementById("searchOverlay").classList.remove("active");
}

// wishlist count badge in the navbar
function updateWishlistBadge() {
    const badge = document.querySelector('.wishlist-count');
    if (!badge) return;
    const list = JSON.parse(localStorage.getItem('petbotWishlist') || '[]');
    badge.textContent = list.length;
    badge.style.display = list.length ? 'flex' : 'none';
}

// cart count badge in the navbar (total quantity)
function updateCartBadge() {
    const badge = document.querySelector('.cart-count');
    if (!badge) return;
    const cart = JSON.parse(localStorage.getItem('petbotCart') || '[]');
    const count = cart.reduce(function (sum, item) {
        return sum + (item && item.qty ? item.qty : 1);
    }, 0);
    badge.textContent = count;
    badge.style.display = count ? 'flex' : 'none';
}

// live sync when wishlist/cart change in another tab
window.addEventListener('storage', function (e) {
    if (e.key === 'petbotWishlist') updateWishlistBadge();
    if (e.key === 'petbotCart') updateCartBadge();
});

updateWishlistBadge();
updateCartBadge();

document.addEventListener('DOMContentLoaded', function () {
    // 1) sticky navbar: strengthen the glassy shadow after scrolling
    const navbar = document.querySelector('.navbar');
    function onScroll() {
        navbar.classList.toggle('scrolled', window.scrollY > 20);
    }
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    updateWishlistBadge();
    updateCartBadge();

    // 2) highlight the menu link of the current page on load
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    document.querySelectorAll('.nav-link, .side-link').forEach(function (link) {
        const href = link.getAttribute('href');
        if (href && href.split('#')[0] === currentPage) {
            link.classList.add('active');
        }
    });

    // 3) desktop hover dropdown
    if (window.innerWidth > 991) {
        const dropdowns = document.querySelectorAll('.navbar .dropdown');

        dropdowns.forEach(dropdown => {
            dropdown.addEventListener('mouseenter', function () {
                const bsDropdown = bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('.nav-link'));
                bsDropdown.show();
            });

            dropdown.addEventListener('mouseleave', function () {
                const bsDropdown = bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('.nav-link'));
                bsDropdown.hide();
            });
        });
    }
});

// clicking a nav link marks it as active
const navLinks = document.querySelectorAll('.nav-link');

navLinks.forEach(link => {
    link.addEventListener('click', function () {
        // pehle sabhi se active class hata do
        navLinks.forEach(l => l.classList.remove('active'));

        // click ki hui link ko active class do
        this.classList.add('active');
    });
});

// navbar js end
