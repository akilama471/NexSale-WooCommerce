<?php
/**
 * Frontend AJAX handlers for pagination & add-to-cart.
 *
 * @package NexSale\Ajax
 */

declare(strict_types=1);

namespace NexSale\Ajax;

use NexSale\Frontend\TemplateLoader;
use NexSale\Options;
use NexSale\Query\ProductQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Handler {

	public static function init(): void {
		add_action( 'wp_ajax_nexsale_load_more', array( self::class, 'load_more' ) );
		add_action( 'wp_ajax_nopriv_nexsale_load_more', array( self::class, 'load_more' ) );

		add_action( 'wp_ajax_nexsale_add_to_cart', array( self::class, 'add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_nexsale_add_to_cart', array( self::class, 'add_to_cart' ) );
	}

	public static function load_more(): void {
		check_ajax_referer( 'nexsale_frontend_nonce', 'nonce' );

		$page     = max( 1, absint( $_POST['page'] ?? 1 ) );
		$raw_atts = isset( $_POST['atts'] ) ? wp_unslash( (string) $_POST['atts'] ) : '{}';
		$atts     = json_decode( $raw_atts, true );
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}

		$result   = ProductQuery::get_products( $atts, $page );
		$settings = Options::all();

		ob_start();
		foreach ( $result['products'] as $product ) {
			TemplateLoader::get_template(
				'product-card.php',
				array(
					'product'  => $product,
					'atts'     => $atts,
					'settings' => $settings,
				)
			);
		}
		$html = (string) ob_get_clean();

		wp_send_json_success(
			array(
				'html'      => $html,
				'page'      => $result['page'],
				'max_pages' => $result['max_pages'],
			)
		);
	}

	public static function add_to_cart(): void {
		check_ajax_referer( 'nexsale_frontend_nonce', 'nonce' );

		$product_id = absint( $_POST['product_id'] ?? 0 );
		if ( $product_id <= 0 || ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'nexsale' ) ) );
		}

		$added = WC()->cart->add_to_cart( $product_id, 1 );
		if ( $added ) {
			wp_send_json_success( array( 'cart_hash' => WC()->cart->get_cart_hash() ) );
		}

		wp_send_json_error( array( 'message' => __( 'Could not add product to cart.', 'nexsale' ) ) );
	}
}
