
<?php echo render_flash(); ?>

<style>
.dashboard-sidebar{width:260px;background:var(--color-primary,#1a1a1a);color:var(--color-white,#fff);padding:2rem 0;position:fixed;height:100vh;left:0;top:0;overflow-y:auto;z-index:999;transition:var(--transition,all .3s ease)}
.sidebar-close-btn{display:none;position:absolute;top:1rem;right:1.5rem;background:transparent;border:none;color:var(--color-white,#fff);font-size:1.8rem;cursor:pointer;padding:.5rem;z-index:1000}
.dashboard-logo{font-family:var(--font-display,'Cormorant Garamond',serif);font-size:2rem;font-weight:700;text-align:center;margin-bottom:2rem;color:var(--color-accent,#d4a574)}
.nav-menu{list-style:none;padding:0;margin:0}
.nav-item{margin:.5rem 1rem}
.nav-link{display:flex;align-items:center;padding:.9rem 1.2rem;color:rgba(255,255,255,.8);text-decoration:none;border-radius:8px;transition:var(--transition,all .3s ease);font-size:.95rem}
.nav-link:hover,.nav-link.active{background:var(--color-accent,#d4a574);color:var(--color-white,#fff)}
.nav-icon{margin-right:.8rem;font-size:1.2rem}
.mobile-menu-toggle{display:none;position:fixed;top:1rem;left:1rem;z-index:998;background:var(--color-accent,#d4a574);color:var(--color-white,#fff);border:none;padding:.8rem 1rem;border-radius:8px;cursor:pointer;font-size:1.2rem;box-shadow:0 2px 20px rgba(0,0,0,.15)}
.mobile-menu-overlay{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.5);z-index:997;backdrop-filter:blur(2px)}
.mobile-menu-overlay.active{display:block}
@media(max-width:992px){.mobile-menu-toggle{display:block}.dashboard-sidebar{transform:translateX(-100%)}.dashboard-sidebar.active{transform:translateX(0)}.sidebar-close-btn{display:block}}
</style>
<button class="mobile-menu-toggle" onclick="toggleSidebar()" aria-label="Open navigation menu" aria-expanded="false" aria-controls="dashboardSidebar">☰ Menu</button>
    
    <div class="mobile-menu-overlay" id="mobileOverlay" onclick="toggleSidebar()" aria-hidden="true"></div>

    <aside class="dashboard-sidebar" id="dashboardSidebar">
        <button class="sidebar-close-btn" onclick="toggleSidebar()" aria-label="Close navigation menu">✕</button>
        
        <div class="dashboard-logo">Javeria Store</div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="products.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'products.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">🛍️</span> Products
                </a>
            </li>
            <li class="nav-item">
                <a href="categories.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📂</span> Categories
                </a>
            </li>
            <li class="nav-item">
                <a href="coupons.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'coupons.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">🎫</span> Coupons
                </a>
            </li>
            <li class="nav-item">
                <a href="orders.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'orders.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📦</span> Orders
                </a>
            </li>
            <li class="nav-item">
                <a href="customers.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'customers.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span> Users
                </a>
            </li>
            <li class="nav-item">
                <a href="payments.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'payments.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">💳</span> Payments
                </a>
            </li>
            <li class="nav-item">
                <a href="reports.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span> Reports
                </a>
            </li>
            <li class="nav-item">
                <a href="analytics.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'analytics.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📈</span> Analytics
                </a>
            </li>
            <li class="nav-item">
                <a href="reviews.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'reviews.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">⭐</span> Reviews
                </a>
            </li>
            <li class="nav-item">
                <a href="messages.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'messages.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">✉️</span> Contact Messages
                </a>
            </li>
            <li class="nav-item">
                <a href="about.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'about.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📝</span> Manage About
                </a>
            </li>
            <li class="nav-item">
                <a href="contact.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">📞</span> Manage Contact
                </a>
            </li>
            <li class="nav-item">
                <a href="admins.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admins.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">🛡️</span> Manage Admins
                </a>
            </li>
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>">
                    <span class="nav-icon">⚙️</span> Admin Profile
                </a>
            </li>
            <li class="nav-item" style="margin-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 1rem;">
                <a href="logout.php" class="nav-link" style="color: #ef4444;">
                    <span class="nav-icon">🚪</span> Logout
                </a>
            </li>
        </ul>
    </aside>

    <script>
        function toggleSidebar(force) {
            const sidebar = document.getElementById('dashboardSidebar');
            const overlay = document.getElementById('mobileOverlay');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            const isActive = typeof force === 'boolean' ? force : !sidebar.classList.contains('active');
            sidebar.classList.toggle('active', isActive);
            overlay.classList.toggle('active', isActive);
            if (toggle) toggle.setAttribute('aria-expanded', isActive ? 'true' : 'false');
            return isActive;
        }

        // Auto-close sidebar on mobile when a link is clicked
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    toggleSidebar(false);
                }
            });
        });

        // Close with Escape key and return focus to the toggle button
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('dashboardSidebar').classList.contains('active')) {
                toggleSidebar(false);
                const toggle = document.querySelector('.mobile-menu-toggle');
                if (toggle) toggle.focus();
            }
        });
    </script>
