# 🍼 PETBOT — Premium PET Packaging E-Commerce Store

**A complete, responsive e-commerce storefront for a PET packaging manufacturer — built with vanilla HTML, CSS, and JavaScript.**

![PETBOT Home](screenshots/home.png)

---

> **🪧 Portfolio / Concept Project**
> This is a front-end concept project showcasing e-commerce UI/UX design. All products, testimonials, client names, brand logos, and statistics are **illustrative demo content** — they do not represent real customers, brand relationships, or a live business.

---

## ✨ What This Project Demonstrates

| Skill | Details |
|-------|---------|
| **Responsive Design** | Mobile-first layouts from 320px to 4K, with fluid grids and breakpoints |
| **CSS Architecture** | Custom design system with CSS variables, BEM-inspired naming, reusable component styles |
| **JavaScript** | Vanilla JS — cart logic, wishlist, search, form validation, AOS scroll animations, counter animations |
| **UI/UX Design** | Hero carousel, product cards with hover effects, quick-view modals, sticky navigation, micro-interactions |
| **Accessibility** | Semantic HTML, ARIA labels, keyboard navigation, reduced-motion support |
| **Performance** | Optimized WebP/AVIF images, lazy loading, no framework overhead |
| **Admin Panel** | Full CRUD dashboard for products, orders, customers, reviews, and store settings |
| **Git & Deployment** | GitHub Actions CI/CD pipeline for automatic GitHub Pages deployment |

---

## 🛍 Features

### Storefront
- **Product catalogs** — Bottles, Jars, Cups & Glasses with filtering and hover-swap imagery
- **Product cards** — Ratings, pricing, discount badges, quick-view modal, wishlist toggle
- **Shopping cart** — Quantity controls, live totals, persistent across sessions (localStorage)
- **Checkout flow** — Billing form with order-success confirmation
- **Search** — Real-time product search across all categories
- **Gallery** — Product showcase with image optimization
- **FAQ** — Interactive accordion with smooth animations
- **Newsletter** — Email subscription with localStorage persistence

### Admin Panel (`/admin`)
Dashboard, products (add/edit/delete), categories, orders, order details, customers, messages, reviews, and store settings.

> **Demo credentials:** `admin` / `admin123` (stored in localStorage — no real backend)

---

## 📸 Screenshots

### Storefront
| Home | Products | Cart | Checkout | Wishlist |
|------|----------|------|----------|----------|
| ![Home](screenshots/home.png) | ![Bottles](screenshots/bottles.png) | ![Cart](screenshots/cart.png) | ![Checkout](screenshots/checkout.png) | ![Wishlist](screenshots/wishlist.png) |

### Admin Panel
| Dashboard | Products | Orders | Settings |
|-----------|----------|--------|----------|
| ![Admin](screenshots/admin.png) | ![Products](screenshots/admin-products.png) | ![Orders](screenshots/admin-orders.png) | ![Settings](screenshots/admin-settings.png) |

---

## 🛠 Tech Stack

| Layer | Technology |
|-------|------------|
| **Markup** | HTML5 (semantic, accessible) |
| **Styling** | CSS3, Bootstrap 5.0.2, CSS Custom Properties |
| **Animations** | AOS (Animate On Scroll), custom CSS transitions |
| **Scripting** | Vanilla JavaScript (no frameworks) |
| **Images** | Optimized WebP/AVIF, lazy-loaded, responsive |
| **Hosting** | GitHub Pages (static) |
| **CI/CD** | GitHub Actions — auto-deploy on push |

**No build step required** — pure static files, works on any host.

---

## 🚀 Live Demo

**[→ View Live Site](https://ahmedsadiqsheikh.github.io/Petbot/)**

---

## 🚀 Quick Start

### Deploy to GitHub Pages (2 minutes)
1. Fork or clone this repo
2. Go to **Settings → Pages → Source → GitHub Actions**
3. The included workflow auto-deploys on every push
4. Your site will be live at `https://yourusername.github.io/Petbot/`

### Run Locally
```bash
# Any static server works
python -m http.server 8080        # Python
npx http-server -p 8080           # Node
# or drop the folder into XAMPP/WAMP htdocs
```
Then open `http://localhost:8080/`

---

## 📁 Project Structure

```
├── index.html              # Homepage with hero, stats, products, reviews, FAQ
├── bottles.html            # PET bottles catalog
├── jar.html                # PET jars catalog
├── glass.html              # Cups & glasses catalog
├── gallery.html            # Product gallery
├── about.html              # Company story & team
├── contact.html            # Contact form & info
├── cart.html               # Shopping cart
├── wishlist.html           # Saved items
├── checkout.html           # Checkout flow
├── order-success.html      # Order confirmation
├── signup.html             # Account signup / login
├── admin/                  # Admin panel (dashboard, products, orders, etc.)
├── css/                    # Stylesheets (colors, nav, cards, forms, etc.)
├── js/                     # Scripts (cart, search, products, animations)
├── images_src/             # Optimized product imagery (WebP/AVIF)
├── .github/workflows/      # GitHub Actions deployment config
└── config.example.js       # Config template
```

---

## 🔮 Future Enhancements

- [ ] Backend integration (Node.js/Express or serverless functions)
- [ ] Database for products, orders, and user accounts
- [ ] Payment gateway integration (Stripe/PayPal)
- [ ] Real-time inventory management
- [ ] Email notifications for orders
- [ ] Multi-language support (Urdu/English)
- [ ] PWA (Progressive Web App) capabilities
- [ ] Unit tests for cart and checkout logic

---

## 📝 Note

> **Frontend-only concept project.** Backend integration (database, auth, order processing, payments) is planned. All contact details, testimonials, and statistics are sample content for portfolio demonstration purposes.

---

## 📄 License

All rights reserved. This project is proprietary and not licensed for redistribution.

---

**Built with ❤️ by [Ahmed Sadiq Sheikh](https://github.com/ahmedsadiqsheikh)**
