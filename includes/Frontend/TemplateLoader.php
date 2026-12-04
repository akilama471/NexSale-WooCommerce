<?php
/**
 * Theme-overridable template loader.
 *
 * @package NexSale\Frontend
 */

declare(strict_types=1);

namespace NexSale\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TemplateLoader {

	/**
	 * Load a template from active theme's `nexsale/` directory or plugin `templates/`.
	 *
	 * @param array<string, mixed> $args
	 */
	public static function get_template( string $template_name, array $args = array() ): void {
		$located = locate_template(
			array(
				'nexsale/' . $template_name,
			)
		);

		if ( ! $located ) {
			$located = NEXSALE_PATH . 'templates/' . $template_name;
		}

		$located = apply_filters( 'nexsale_locate_template', $located, $template_name, $args );

		if ( ! file_exists( $located ) ) {
			return;
		}

		if ( ! empty( $args ) ) {
			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			extract( $args, EXTR_SKIP );
		}

		include $located;
	}
}
