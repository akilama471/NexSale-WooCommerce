<?php
/**
 * Object Cache (Redis/Memcached) & Transient caching with versioned invalidation.
 *
 * @package NexSale
 */

declare(strict_types=1);

namespace NexSale;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Cache {

	private const PREFIX      = 'nexsale_q_';
	private const GROUP       = 'nexsale';
	private const VERSION_OPT = 'nexsale_cache_version';

	public static function init(): void {
		add_action( 'woocommerce_update_product', array( self::class, 'flush_all' ) );
		add_action( 'woocommerce_new_product', array( self::class, 'flush_all' ) );
		add_action( 'woocommerce_delete_product', array( self::class, 'flush_all' ) );
		add_action( 'woocommerce_variation_set_stock_status', array( self::class, 'flush_all' ) );
		add_action( 'save_post_product', array( self::class, 'flush_all' ) );
	}

	/**
	 * Build a versioned cache key so flushing works across both
	 * external object caches (Redis/Memcached) and DB transients.
	 *
	 * @param array<string, mixed> $args
	 */
	public static function key( array $args ): string {
		$version = (int) get_option( self::VERSION_OPT, 1 );
		return self::PREFIX . $version . '_' . md5( wp_json_encode( $args ) ?: '' );
	}

	/**
	 * @return mixed
	 */
	public static function get( string $key ): mixed {
		if ( ! Options::get( 'enable_cache', true ) ) {
			return false;
		}

		if ( wp_using_ext_object_cache() ) {
			return wp_cache_get( $key, self::GROUP );
		}

		return get_transient( $key );
	}

	public static function set( string $key, mixed $value ): void {
		if ( ! Options::get( 'enable_cache', true ) ) {
			return;
		}

		$ttl = max( 60, absint( Options::get( 'cache_expiration', 3600 ) ) );

		if ( wp_using_ext_object_cache() ) {
			wp_cache_set( $key, $value, self::GROUP, $ttl );
			return;
		}

		set_transient( $key, $value, $ttl );
	}

	public static function flush_all(): void {
		$version = (int) get_option( self::VERSION_OPT, 1 );
		update_option( self::VERSION_OPT, $version + 1, false );

		if ( ! wp_using_ext_object_cache() ) {
			global $wpdb;
			$like         = $wpdb->esc_like( '_transient_' . self::PREFIX ) . '%';
			$timeout_like = $wpdb->esc_like( '_transient_timeout_' . self::PREFIX ) . '%';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
					$like,
					$timeout_like
				)
			);
		}
	}
}
