<?php
/**
 * Main plugin coordinator.
 *
 * @package NexSale
 */

declare(strict_types=1);

namespace NexSale;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public function init(): void {
		Cache::init();
		Frontend\Shortcode::init();
		Ajax\Handler::init();

		if ( is_admin() ) {
			Admin\SettingsPage::init();
		}
	}
}
