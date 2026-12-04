=== NexSale ===
Contributors: akilama471, nextgenware
Tags: woocommerce, on sale, product grid, product carousel, discount badge
Requires at least: 6.0
Tested up to: 7.1.4
Requires PHP: 8.1
Stable tag: 1.0.3
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

High-performance, customizable WooCommerce on-sale products showcase with grids, infinite carousels, accurate variable discounts, and reusable presets.

== Description ==

NexSale dynamically displays WooCommerce on-sale products using responsive grids, infinite auto-scrolling carousels, and list layouts without slowing down your store.

= Key Features =
* **Accurate Variable Product Discounts:** Calculates real discount percentages from actual variation prices.
* **3 Responsive Layouts:** Grid (1-6 columns), Infinite Auto-Scrolling Carousel, and List.
* **8 Sale Badge Styles:** SALE, -20%, 20% OFF, SAVE 20%, Custom Text (`{discount}`), Ribbon, Circle, and Corner.
* **Live Preview Customizer:** Customize card elements, badges, typography, and colors with an instant live preview.
* **Reusable Shortcode Presets:** Use `[nexsale id="your-preset"]` once in Elementor or pages and update anytime from the admin dashboard.
* **Performance First:** Conditional asset loading, vanilla JS, Redis/Memcached object cache support, and versioned transient invalidation.

== Shortcode Usage ==

`[nexsale limit="8" columns="4"]`
`[nexsale layout="carousel" limit="8" columns="4"]`
`[nexsale id="home-deals"]`

== Changelog ==

= 1.0.3 =
* Initial release with Grid/Carousel/List layouts, Live Preview Customizer, Saved Presets, and Redis/Memcached caching.
