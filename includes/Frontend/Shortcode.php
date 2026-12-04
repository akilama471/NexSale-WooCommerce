<?php
/**
 * [nexsale] shortcode registration & rendering.
 *
 * @package NexSale\Frontend
 */

declare(strict_types=1);

namespace NexSale\Frontend;

use NexSale\Options;
use NexSale\Query\ProductQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Shortcode {

	private static int $instance_count = 0;

	public static function init(): void {
		add_shortcode( 'nexsale', array( self::class, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'register_assets' ) );
	}

	public static function register_assets(): void {
		wp_register_style(
			'nexsale',
			NEXSALE_URL . 'assets/css/nexsale.css',
			array(),
			NEXSALE_VERSION
		);

		wp_register_script(
			'nexsale',
			NEXSALE_URL . 'assets/js/nexsale.js',
			array(),
			NEXSALE_VERSION,
			true
		);
	}

	/**
	 * Enqueue assets only when shortcode is rendered.
	 */
	public static function enqueue_assets(): void {
		static $enqueued = false;
		if ( $enqueued ) {
			return;
		}
		$enqueued = true;

		wp_enqueue_style( 'nexsale' );
		wp_enqueue_script( 'nexsale' );

		$custom_css = (string) Options::get( 'custom_css', '' );
		if ( '' !== trim( $custom_css ) ) {
			wp_add_inline_style( 'nexsale', wp_strip_all_tags( $custom_css ) );
		}

		wp_localize_script(
			'nexsale',
			'nexsaleData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'nexsale_frontend_nonce' ),
				'i18n'    => array(
					'added'   => __( 'Added!', 'nexsale' ),
					'adding'  => __( 'Adding...', 'nexsale' ),
					'error'   => __( 'Could not add to cart.', 'nexsale' ),
					'loading' => __( 'Loading...', 'nexsale' ),
				),
			)
		);
	}

	/**
	 * @param array<string, mixed>|string $raw_atts
	 */
	public static function render( array|string $raw_atts = array() ): string {
		if ( ! Options::get( 'enabled', true ) ) {
			return '';
		}

		self::enqueue_assets();
		++self::$instance_count;
		$instance_id = 'nexsale-instance-' . self::$instance_count;

		$defaults = array(
			'limit'            => Options::get( 'default_limit', 8 ),
			'columns'          => Options::get( 'default_columns', 4 ),
			'layout'           => Options::get( 'default_layout', 'grid' ),
			'category'         => '',
			'exclude_category' => '',
			'ids'              => '',
			'exclude_ids'      => '',
			'tags'             => '',
			'featured'         => '',
			'min_price'        => '',
			'max_price'        => '',
			'min_discount'     => 0,
			'product_type'     => '',
			'orderby'          => Options::get( 'default_orderby', 'date' ),
			'order'            => Options::get( 'default_order', 'DESC' ),
			'stock_status'     => Options::get( 'default_stock_status', 'instock' ),
			'show_image'       => Options::get( 'show_image', true ) ? 'true' : 'false',
			'show_title'       => Options::get( 'show_title', true ) ? 'true' : 'false',
			'show_price'       => Options::get( 'show_price', true ) ? 'true' : 'false',
			'show_rating'      => Options::get( 'show_rating', true ) ? 'true' : 'false',
			'show_badge'       => Options::get( 'show_badge', true ) ? 'true' : 'false',
			'show_button'      => Options::get( 'show_button', true ) ? 'true' : 'false',
			'badge'            => '',
			'pagination'       => 'false',
			'title'            => '',
		);

		$raw_array = is_array( $raw_atts ) ? $raw_atts : array();
		if ( ! empty( $raw_array['id'] ) ) {
			$preset = Options::get_preset( (string) $raw_array['id'] );
			if ( is_array( $preset ) ) {
				$raw_array = array_merge( $preset, $raw_array );
			}
		}

		$atts   = shortcode_atts( $defaults, $raw_array, 'nexsale' );
		$result = ProductQuery::get_products( $atts, 1 );

		ob_start();
		TemplateLoader::get_template(
			'wrapper.php',
			array(
				'instance_id' => $instance_id,
				'atts'        => $atts,
				'products'    => $result['products'],
				'total'       => $result['total'],
				'max_pages'   => $result['max_pages'],
				'page'        => $result['page'],
				'settings'    => Options::all(),
			)
		);
		return (string) ob_get_clean();
	}
}
