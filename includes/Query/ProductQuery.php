<?php
/**
 * Optimized WooCommerce on-sale product query with transient caching.
 *
 * @package NexSale\Query
 */

declare(strict_types=1);

namespace NexSale\Query;

use NexSale\Cache;
use WC_Product;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProductQuery {

	/**
	 * Query on-sale products based on shortcode/AJAX attributes.
	 *
	 * @param array<string, mixed> $atts
	 * @return array{products: WC_Product[], total: int, max_pages: int, page: int}
	 */
	public static function get_products( array $atts, int $page = 1 ): array {
		$page      = max( 1, $page );
		$limit     = max( 1, min( 100, absint( $atts['limit'] ?? 8 ) ) );
		$cache_key = Cache::key( array( 'atts' => $atts, 'page' => $page ) );
		$cached    = Cache::get( $cache_key );

		if ( is_array( $cached ) && isset( $cached['ids'], $cached['total'], $cached['max_pages'] ) ) {
			$products = array_filter( array_map( 'wc_get_product', $cached['ids'] ) );
			return array(
				'products'  => array_values( $products ),
				'total'     => (int) $cached['total'],
				'max_pages' => (int) $cached['max_pages'],
				'page'      => $page,
			);
		}

		$on_sale_ids = wc_get_product_ids_on_sale();
		if ( empty( $on_sale_ids ) ) {
			return array(
				'products'  => array(),
				'total'     => 0,
				'max_pages' => 0,
				'page'      => $page,
			);
		}

		// Filter by explicit IDs or exclusions.
		$include_ids = self::parse_id_list( (string) ( $atts['ids'] ?? '' ) );
		if ( ! empty( $include_ids ) ) {
			$on_sale_ids = array_values( array_intersect( $on_sale_ids, $include_ids ) );
		}

		$exclude_ids = self::parse_id_list( (string) ( $atts['exclude_ids'] ?? '' ) );
		if ( ! empty( $exclude_ids ) ) {
			$on_sale_ids = array_values( array_diff( $on_sale_ids, $exclude_ids ) );
		}

		if ( empty( $on_sale_ids ) ) {
			return array(
				'products'  => array(),
				'total'     => 0,
				'max_pages' => 0,
				'page'      => $page,
			);
		}

		$query_args = self::build_wp_query_args( $atts, $on_sale_ids );
		$orderby    = sanitize_key( (string) ( $atts['orderby'] ?? 'date' ) );
		$order      = strtoupper( (string) ( $atts['order'] ?? 'DESC' ) ) === 'ASC' ? 'ASC' : 'DESC';
		$min_disc   = absint( $atts['min_discount'] ?? 0 );

		// If sorting by discount or filtering by min_discount, fetch matching IDs first.
		if ( 'discount' === $orderby || $min_disc > 0 ) {
			$query_args['posts_per_page'] = -1;
			$query_args['fields']         = 'ids';
			$wp_query                     = new WP_Query( $query_args );
			$candidate_ids                = array_map( 'intval', $wp_query->posts );

			$scored = array();
			foreach ( $candidate_ids as $pid ) {
				$product = wc_get_product( $pid );
				if ( ! $product instanceof WC_Product ) {
					continue;
				}
				$disc = DiscountCalculator::get_discount_percentage( $product );
				if ( $disc < $min_disc ) {
					continue;
				}
				$scored[] = array(
					'id'       => $pid,
					'discount' => $disc,
				);
			}

			if ( 'discount' === $orderby ) {
				usort(
					$scored,
					static fn( array $a, array $b ): int => 'ASC' === $order
						? $a['discount'] <=> $b['discount']
						: $b['discount'] <=> $a['discount']
				);
			}

			$all_ids   = array_column( $scored, 'id' );
			$total     = count( $all_ids );
			$max_pages = $total > 0 ? (int) ceil( $total / $limit ) : 0;
			$offset    = ( $page - 1 ) * $limit;
			$page_ids  = array_slice( $all_ids, $offset, $limit );
		} else {
			$query_args['posts_per_page'] = $limit;
			$query_args['paged']          = $page;
			$query_args['fields']         = 'ids';
			$wp_query                     = new WP_Query( $query_args );
			$page_ids                     = array_map( 'intval', $wp_query->posts );
			$total                        = (int) $wp_query->found_posts;
			$max_pages                    = (int) $wp_query->max_num_pages;
		}

		Cache::set(
			$cache_key,
			array(
				'ids'       => $page_ids,
				'total'     => $total,
				'max_pages' => $max_pages,
			)
		);

		$products = array_filter( array_map( 'wc_get_product', $page_ids ) );

		return array(
			'products'  => array_values( $products ),
			'total'     => $total,
			'max_pages' => $max_pages,
			'page'      => $page,
		);
	}

	/**
	 * @param array<string, mixed> $atts
	 * @param int[]                $on_sale_ids
	 * @return array<string, mixed>
	 */
	private static function build_wp_query_args( array $atts, array $on_sale_ids ): array {
		$tax_query  = array( 'relation' => 'AND' );
		$meta_query = array( 'relation' => 'AND' );

		// Exclude catalog-hidden products.
		$visibility_terms = wc_get_product_visibility_term_ids();
		if ( ! empty( $visibility_terms['exclude-from-catalog'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $visibility_terms['exclude-from-catalog'] ),
				'operator' => 'NOT IN',
			);
		}

		// Categories.
		if ( ! empty( $atts['category'] ) ) {
			$cats = array_map( 'sanitize_title', array_filter( array_map( 'trim', explode( ',', (string) $atts['category'] ) ) ) );
			if ( ! empty( $cats ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'slug',
					'terms'    => $cats,
					'operator' => 'IN',
				);
			}
		}

		if ( ! empty( $atts['exclude_category'] ) ) {
			$exc_cats = array_map( 'sanitize_title', array_filter( array_map( 'trim', explode( ',', (string) $atts['exclude_category'] ) ) ) );
			if ( ! empty( $exc_cats ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'slug',
					'terms'    => $exc_cats,
					'operator' => 'NOT IN',
				);
			}
		}

		// Tags.
		if ( ! empty( $atts['tags'] ) ) {
			$tags = array_map( 'sanitize_title', array_filter( array_map( 'trim', explode( ',', (string) $atts['tags'] ) ) ) );
			if ( ! empty( $tags ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_tag',
					'field'    => 'slug',
					'terms'    => $tags,
					'operator' => 'IN',
				);
			}
		}

		// Featured filter.
		if ( isset( $atts['featured'] ) && '' !== $atts['featured'] && ! empty( $visibility_terms['featured'] ) ) {
			$is_featured = filter_var( $atts['featured'], FILTER_VALIDATE_BOOLEAN );
			$tax_query[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $visibility_terms['featured'] ),
				'operator' => $is_featured ? 'IN' : 'NOT IN',
			);
		}

		// Product type.
		if ( ! empty( $atts['product_type'] ) ) {
			$types = array_map( 'sanitize_key', array_filter( array_map( 'trim', explode( ',', (string) $atts['product_type'] ) ) ) );
			if ( ! empty( $types ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => $types,
					'operator' => 'IN',
				);
			}
		}

		// Stock status.
		$stock_status = sanitize_key( (string) ( $atts['stock_status'] ?? 'instock' ) );
		if ( in_array( $stock_status, array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
			$meta_query[] = array(
				'key'     => '_stock_status',
				'value'   => $stock_status,
				'compare' => '=',
			);
		}

		// Min/Max price.
		if ( isset( $atts['min_price'] ) && '' !== $atts['min_price'] ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => (float) $atts['min_price'],
				'compare' => '>=',
				'type'    => 'DECIMAL(10,2)',
			);
		}
		if ( isset( $atts['max_price'] ) && '' !== $atts['max_price'] ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => (float) $atts['max_price'],
				'compare' => '<=',
				'type'    => 'DECIMAL(10,2)',
			);
		}

		$orderby = sanitize_key( (string) ( $atts['orderby'] ?? 'date' ) );
		$order   = strtoupper( (string) ( $atts['order'] ?? 'DESC' ) ) === 'ASC' ? 'ASC' : 'DESC';

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'post__in'            => $on_sale_ids,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
			'tax_query'           => $tax_query,
			'meta_query'          => $meta_query,
			'order'               => $order,
		);

		switch ( $orderby ) {
			case 'price':
				$args['meta_key'] = '_price';
				$args['orderby']  = 'meta_value_num';
				break;
			case 'popularity':
				$args['meta_key'] = 'total_sales';
				$args['orderby']  = 'meta_value_num';
				break;
			case 'rating':
				$args['meta_key'] = '_wc_average_rating';
				$args['orderby']  = 'meta_value_num';
				break;
			default:
				$args['orderby'] = 'date';
				break;
		}

		return apply_filters( 'nexsale_query_args', $args, $atts );
	}

	/**
	 * @return int[]
	 */
	private static function parse_id_list( string $raw ): array {
		if ( '' === trim( $raw ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
	}
}
