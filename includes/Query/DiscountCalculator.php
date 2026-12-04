<?php
/**
 * Accurate discount percentage calculation for simple & variable products.
 *
 * @package NexSale\Query
 */

declare(strict_types=1);

namespace NexSale\Query;

use WC_Product;
use WC_Product_Variable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DiscountCalculator {

	/**
	 * Calculate the maximum valid discount percentage for a product.
	 * For variable products, inspects actual variation regular/sale prices
	 * rather than assuming uniform discounts across variations.
	 */
	public static function get_discount_percentage( WC_Product $product ): int {
		if ( ! $product->is_on_sale() ) {
			return 0;
		}

		if ( $product instanceof WC_Product_Variable ) {
			return self::calculate_variable_discount( $product );
		}

		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();

		if ( $regular <= 0.0 || $sale <= 0.0 || $sale >= $regular ) {
			return 0;
		}

		return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}

	private static function calculate_variable_discount( WC_Product_Variable $product ): int {
		$prices = $product->get_variation_prices( true );
		if ( empty( $prices['regular_price'] ) || empty( $prices['sale_price'] ) ) {
			return 0;
		}

		$max_discount = 0;

		foreach ( $prices['regular_price'] as $variation_id => $regular_raw ) {
			$regular = (float) $regular_raw;
			$sale    = isset( $prices['sale_price'][ $variation_id ] ) ? (float) $prices['sale_price'][ $variation_id ] : 0.0;

			if ( $regular > 0.0 && $sale > 0.0 && $sale < $regular ) {
				$pct = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
				if ( $pct > $max_discount ) {
					$max_discount = $pct;
				}
			}
		}

		return $max_discount;
	}

	/**
	 * Format badge text according to style and discount percentage.
	 */
	public static function format_badge_text( int $discount, string $style, string $custom_text = '' ): string {
		if ( $discount <= 0 ) {
			return '';
		}

		return match ( $style ) {
			'sale'          => __( 'SALE', 'nexsale' ),
			'minus_percent' => '-' . $discount . '%',
			'percent_off'   => sprintf( /* translators: %d: discount percentage */ __( '%d%% OFF', 'nexsale' ), $discount ),
			'save_percent'  => sprintf( /* translators: %d: discount percentage */ __( 'SAVE %d%%', 'nexsale' ), $discount ),
			'custom'        => str_replace( '{discount}', (string) $discount, $custom_text ?: 'SAVE {discount}%' ),
			default         => sprintf( /* translators: %d: discount percentage */ __( '%d%% OFF', 'nexsale' ), $discount ),
		};
	}
}
