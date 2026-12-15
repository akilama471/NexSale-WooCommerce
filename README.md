# NexSale — WooCommerce On-Sale Products Showcase

**Version:** `1.1.0`  
**License:** GNU GPLv3 (`GPL-3.0-or-later`)  
**Contributors:** `akilama471`, `nextgenware`  
**Requires:** WordPress 6.0+, WooCommerce 7.0+, PHP 8.1+

## Purpose

NexSale was created to provide a **100% free and open-source** WooCommerce plugin that delivers the features of premium/pro plugins—without paywalls, bloat, or performance compromises.

## Author & Developer

- **Author:** H.G Akila Madhushanka
- **Portfolio:** [akilama471.github.io](https://akilama471.github.io)
- **GitHub:** [https://github.com/akilama471](https://github.com/akilama471)
- **Plugin URL:** [https://github.com/akilama471/NexSale-WooCommerce](https://github.com/akilama471/NexSale-WooCommerce)
- **Email:** developer.akila5@gmail.com
- **Organization:** Nextgenware

## Key Features

- **Accurate Variable Product Discounts:** Calculates real discount percentages from actual variation prices (`get_variation_prices()`).
- **3 Responsive Layouts:** Grid (1–6 columns), Infinite Auto-Scrolling Carousel, and List.
- **8 Sale Badge Styles:** `SALE`, `-20%`, `20% OFF`, `SAVE 20%`, Custom Text (`{discount}`), Ribbon, Circle, and Corner.
- **Live Preview Customizer:** Real-time sticky preview for card elements, badges, typography, and colors.
- **Reusable Shortcode Presets:** Use `[nexsale id="home-deals"]` once in Elementor/pages and update anytime from the admin dashboard.
- **Performance First:** Conditional asset loading, vanilla JS, Redis/Memcached object cache support, and versioned transient invalidation.

## Plugin File Structure

```text
nexsale/
├── assets/
│   ├── css/
│   │   ├── admin.css          # Admin dashboard, live preview & toast styles
│   │   └── nexsale.css        # Namespaced frontend grid, carousel, list & badge styles
│   └── js/
│       ├── admin.js           # AJAX tabs/save, live preview, shortcode generator & presets
│       └── nexsale.js         # Vanilla JS infinite carousel, AJAX load-more & add-to-cart
├── includes/
│   ├── Admin/
│   │   └── SettingsPage.php   # Nextgenware menu, 6-tab dashboard, presets & tools
│   ├── Ajax/
│   │   └── Handler.php        # Frontend AJAX pagination & add-to-cart endpoints
│   ├── Frontend/
│   │   ├── Shortcode.php      # [nexsale] shortcode & conditional asset loading
│   │   └── TemplateLoader.php # Theme-overridable template loader
│   ├── Query/
│   │   ├── DiscountCalculator.php # Simple & variable product discount calculation
│   │   └── ProductQuery.php       # Cached WooCommerce on-sale product query
│   ├── Cache.php              # Redis/Memcached & transient caching with versioned invalidation
│   ├── Options.php            # Plugin settings & reusable presets storage
│   └── Plugin.php             # Core plugin coordinator
├── templates/
│   ├── product-card.php       # Reusable product card template
│   └── wrapper.php            # Shortcode wrapper & CSS variable injector
├── .gitignore
├── LICENSE                    # GNU GPLv3
├── nexsale.php                # Plugin bootstrap & HPOS compatibility
├── README.md                  # Developer documentation
├── readme.txt                 # WordPress.org plugin readme
└── uninstall.php              # Clean uninstallation
```
