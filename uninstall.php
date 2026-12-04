<?php
/**
 * Fired when NexSale is uninstalled.
 *
 * @package NexSale
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'nexsale_settings' );
delete_option( 'nexsale_presets' );
delete_option( 'nexsale_cache_version' );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_nexsale_q_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_nexsale_q_' ) . '%'
	)
);
