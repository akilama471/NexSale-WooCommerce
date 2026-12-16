<?php
/**
 * Plugin Name:       Nextgenware Advance Sales
 * Plugin URI:        https://github.com/akilama471/NexSale-WooCommerce
 * Description:       High-performance, customizable WooCommerce on-sale products showcase with grid, carousel, and list layouts, smart variable discount calculation, and shortcode generator.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            H.G Akila Madhushanka
 * Author URI:        https://github.com/akilama471
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       nexsale
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   11.3.1
 *
 * @package NexSale
 * @author  Nextgenware (Contribution: akilama471)
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEXSALE_VERSION', '1.1.0' );
define( 'NEXSALE_FILE', __FILE__ );
define( 'NEXSALE_PATH', plugin_dir_path( __FILE__ ) );
define( 'NEXSALE_URL', plugin_dir_url( __FILE__ ) );
define( 'NEXSALE_BASENAME', plugin_basename( __FILE__ ) );

// PSR-4 style autoloader for NexSale namespace.
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'NexSale\\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$file     = NEXSALE_PATH . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

// Declare WooCommerce HPOS compatibility.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

// Bootstrap plugin after plugins_loaded.
add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain( 'nexsale', false, dirname( NEXSALE_BASENAME ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>';
					esc_html_e( 'NexSale requires WooCommerce to be installed and active.', 'nexsale' );
					echo '</p></div>';
				}
			);
			return;
		}

		\NexSale\Plugin::instance()->init();
	}
);

register_activation_hook(
	__FILE__,
	static function (): void {
		if ( false === get_option( 'nexsale_settings', false ) ) {
			update_option( 'nexsale_settings', \NexSale\Options::defaults() );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		\NexSale\Cache::flush_all();
	}
);
