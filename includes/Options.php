<?php
/**
 * Plugin options & defaults.
 *
 * @package NexSale
 */

declare(strict_types=1);

namespace NexSale;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Options {

	public const OPTION_KEY  = 'nexsale_settings';
	public const PRESETS_KEY = 'nexsale_presets';

	/**
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			// General.
			'enabled'              => true,
			'default_limit'        => 8,
			'default_columns'      => 4,
			'default_layout'       => 'grid',
			'default_orderby'      => 'date',
			'default_order'        => 'DESC',
			'default_stock_status' => 'instock',

			// Product Card.
			'show_image'           => true,
			'show_secondary_image' => false,
			'show_title'           => true,
			'show_price'           => true,
			'show_rating'          => true,
			'show_badge'           => true,
			'show_button'          => true,
			'show_view_button'     => false,
			'show_stock_status'    => false,
			'show_category'        => false,
			'show_sku'             => false,

			// Sale Badge.
			'badge_style'          => 'percent_off', // sale, minus_percent, percent_off, save_percent, custom, ribbon, circle, corner.
			'badge_text'           => 'SAVE {discount}%',
			'badge_bg_color'       => '#e63946',
			'badge_text_color'     => '#ffffff',
			'badge_font_size'      => 12,
			'badge_position'       => 'top-left',

			// Layout & Appearance.
			'columns_tablet'       => 3,
			'columns_mobile'       => 2,
			'image_aspect_ratio'   => '1/1',
			'image_object_fit'     => 'cover',
			'card_border_radius'   => 8,
			'card_padding'         => 14,
			'card_gap'             => 20,
			'card_shadow'          => '0 2px 10px rgba(0,0,0,0.06)',
			'card_border'          => '1px solid #e5e7eb',
			'card_bg_color'        => '#ffffff',
			'title_size'           => 15,
			'title_color'          => '#111827',
			'title_align'          => 'left',
			'title_place'          => 'below',
			'regular_price_color'  => '#9ca3af',
			'sale_price_color'     => '#e63946',
			'button_bg_color'      => '#111827',
			'button_hover_color'   => '#374151',
			'button_text_color'    => '#ffffff',
			'text_align'           => 'left',
			'image_hover_effect'   => 'zoom',
			'card_hover_animation' => 'lift',
			'custom_css'           => '',

			// Performance.
			'enable_cache'         => true,
			'cache_expiration'     => 3600,
			'enable_ajax_cart'     => true,
			'enable_lazy_load'     => true,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * @param mixed $default
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		$all = self::all();
		return $all[ $key ] ?? $default;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_presets(): array {
		$presets = get_option( self::PRESETS_KEY, array() );
		return is_array( $presets ) ? $presets : array();
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function get_preset( string $id ): ?array {
		$id      = sanitize_key( $id );
		$presets = self::get_presets();
		return isset( $presets[ $id ] ) && is_array( $presets[ $id ] ) ? $presets[ $id ] : null;
	}

	/**
	 * @param array<string, mixed> $atts
	 */
	public static function save_preset( string $id, array $atts ): void {
		$id             = sanitize_key( $id );
		$presets        = self::get_presets();
		$presets[ $id ] = $atts;
		update_option( self::PRESETS_KEY, $presets, true );
	}

	public static function delete_preset( string $id ): void {
		$id      = sanitize_key( $id );
		$presets = self::get_presets();
		if ( isset( $presets[ $id ] ) ) {
			unset( $presets[ $id ] );
			update_option( self::PRESETS_KEY, $presets, true );
		}
	}
}
