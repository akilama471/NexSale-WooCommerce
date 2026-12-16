<?php
/**
 * Admin Dashboard under Nextgenware top-level menu.
 *
 * @package NexSale\Admin
 */

declare(strict_types=1);

namespace NexSale\Admin;

use NexSale\Cache;
use NexSale\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SettingsPage {

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_init', array( self::class, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
		add_action( 'admin_post_nexsale_tool_action', array( self::class, 'handle_tool_action' ) );
		add_action( 'wp_ajax_nexsale_save_settings', array( self::class, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_nexsale_save_preset', array( self::class, 'ajax_save_preset' ) );
		add_action( 'wp_ajax_nexsale_delete_preset', array( self::class, 'ajax_delete_preset' ) );
		add_filter( 'plugin_action_links_' . NEXSALE_BASENAME, array( self::class, 'add_plugin_action_links' ) );

		if ( ! defined( 'NEXTGENWARE_PLUGINS_TAB_REGISTERED' ) ) {
			define( 'NEXTGENWARE_PLUGINS_TAB_REGISTERED', true );
			add_filter( 'views_plugins', array( self::class, 'add_nextgenware_plugins_tab' ) );
			add_action( 'pre_current_active_plugins', array( self::class, 'filter_nextgenware_plugins_list' ) );
		}
	}

	/**
	 * Add "Nextgenware" custom tab to the Plugins screen using views_plugins.
	 *
	 * @param array<string, string> $views Existing plugin list views.
	 * @return array<string, string>
	 */
	public static function add_nextgenware_plugins_tab( array $views ): array {
		if ( isset( $views['nextgenware'] ) ) {
			return $views;
		}

		$all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
		$count       = 0;

		foreach ( $all_plugins as $plugin_file => $plugin_data ) {
			if ( self::is_nextgenware_plugin( $plugin_file, $plugin_data ) ) {
				++$count;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['plugin_status'] ) && 'nextgenware' === sanitize_key( wp_unslash( $_GET['plugin_status'] ) );
		$class   = $current ? ' class="current" aria-current="page"' : '';
		$url     = admin_url( 'plugins.php?plugin_status=nextgenware' );

		$views['nextgenware'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( $url ),
			$class,
			esc_html__( 'Nextgenware', 'nexsale' ),
			$count
		);

		return $views;
	}

	/**
	 * Filter the Plugins list table when the "Nextgenware" tab is active.
	 */
	public static function filter_nextgenware_plugins_list(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['plugin_status'] ) || 'nextgenware' !== sanitize_key( wp_unslash( $_GET['plugin_status'] ) ) ) {
			return;
		}

		global $wp_list_table;
		if ( ! is_object( $wp_list_table ) || empty( $wp_list_table->items ) || ! is_array( $wp_list_table->items ) ) {
			return;
		}

		$wp_list_table->items = array_filter(
			$wp_list_table->items,
			static fn( array $plugin_data, string $plugin_file ): bool => self::is_nextgenware_plugin( $plugin_file, $plugin_data ),
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Check whether a plugin belongs to Nextgenware / Akila Madhushanka.
	 *
	 * @param string               $plugin_file Plugin basename.
	 * @param array<string, mixed> $plugin_data Plugin header data.
	 * @return bool
	 */
	private static function is_nextgenware_plugin( string $plugin_file, array $plugin_data ): bool {
		if ( NEXSALE_BASENAME === $plugin_file ) {
			return true;
		}

		$haystack = strtolower(
			(string) ( $plugin_data['Author'] ?? '' ) . ' ' .
			(string) ( $plugin_data['AuthorURI'] ?? '' ) . ' ' .
			(string) ( $plugin_data['PluginURI'] ?? '' )
		);

		return str_contains( $haystack, 'nextgenware' ) || str_contains( $haystack, 'akilama471' );
	}

	/**
	 * Add Dashboard link before Deactivate on the Plugins page.
	 *
	 * @param string[] $links
	 * @return string[]
	 */
	public static function add_plugin_action_links( array $links ): array {
		$dashboard_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=nexsale' ) ),
			esc_html__( 'Dashboard', 'nexsale' )
		);
		array_unshift( $links, $dashboard_link );

		$icon_style   = 'display:inline-flex;align-items:center;vertical-align:middle;';
		$social_links = array(
			'ngw_web'    => '<a href="' . esc_url( 'https://akilama471.github.io' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Portfolio / Website', 'nexsale' ) . '" aria-label="' . esc_attr__( 'Portfolio / Website', 'nexsale' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></a>',
			'ngw_github' => '<a href="' . esc_url( 'https://github.com/akilama471' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'GitHub', 'nexsale' ) . '" aria-label="' . esc_attr__( 'GitHub', 'nexsale' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a>',
		);

		return array_merge( $links, $social_links );
	}

	public static function add_menu(): void {
		$parent_slug = 'nextgenware';

		if ( empty( menu_page_url( $parent_slug, false ) ) ) {
			$svg_icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M4.5 16V4h2.6l5.8 8.1V4h2.6v12h-2.6L7.1 7.9V16H4.5z" fill="#2271b1"/></svg>';
			$icon_url = 'data:image/svg+xml;base64,' . base64_encode( $svg_icon ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

			add_menu_page(
				__( 'Nextgenware', 'nexsale' ),
				__( 'Nextgenware', 'nexsale' ),
				'manage_options',
				$parent_slug,
				array( self::class, 'render_page' ),
				$icon_url,
				58
			);
		}

		add_submenu_page(
			$parent_slug,
			__( 'Advance Sales', 'nexsale' ),
			__( 'Advance Sales', 'nexsale' ),
			'manage_options',
			'nexsale',
			array( self::class, 'render_page' )
		);

		remove_submenu_page( $parent_slug, $parent_slug );
	}

	public static function register_settings(): void {
		register_setting(
			'nexsale_settings_group',
			Options::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize_settings' ),
				'default'           => Options::defaults(),
			)
		);
	}

	/**
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( array $input ): array {
		$defaults = Options::defaults();
		$existing = Options::all();
		$output   = $existing;

		$bool_keys = array(
			'enabled',
			'show_image',
			'show_secondary_image',
			'show_title',
			'show_price',
			'show_rating',
			'show_badge',
			'show_button',
			'show_view_button',
			'show_stock_status',
			'show_category',
			'show_sku',
			'enable_cache',
			'enable_ajax_cart',
			'enable_lazy_load',
		);

		$tab_bool_keys = array(
			'general'     => array( 'enabled' ),
			'customize'   => array(
				'show_image',
				'show_secondary_image',
				'show_title',
				'show_price',
				'show_rating',
				'show_badge',
				'show_button',
				'show_view_button',
				'show_stock_status',
				'show_category',
				'show_sku',
			),
			'performance' => array( 'enable_cache', 'enable_ajax_cart', 'enable_lazy_load' ),
		);

		$submitted_tab = isset( $input['_tab'] ) ? sanitize_key( (string) $input['_tab'] ) : '';

		foreach ( $bool_keys as $key ) {
			if ( '' !== $submitted_tab ) {
				if ( isset( $tab_bool_keys[ $submitted_tab ] ) && in_array( $key, $tab_bool_keys[ $submitted_tab ], true ) ) {
					$output[ $key ] = ! empty( $input[ $key ] );
				}
			} else {
				$output[ $key ] = isset( $input[ $key ] ) ? (bool) $input[ $key ] : (bool) ( $existing[ $key ] ?? $defaults[ $key ] );
			}
		}

		$int_keys = array(
			'default_limit',
			'default_columns',
			'badge_font_size',
			'columns_tablet',
			'columns_mobile',
			'card_border_radius',
			'card_padding',
			'card_gap',
			'title_size',
			'cache_expiration',
		);
		foreach ( $int_keys as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$output[ $key ] = absint( $input[ $key ] );
			}
		}

		$text_keys = array(
			'default_layout',
			'default_orderby',
			'default_order',
			'default_stock_status',
			'badge_style',
			'badge_text',
			'badge_position',
			'image_aspect_ratio',
			'image_object_fit',
			'card_shadow',
			'card_border',
			'text_align',
			'title_align',
			'title_place',
			'image_hover_effect',
			'card_hover_animation',
		);
		foreach ( $text_keys as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$output[ $key ] = sanitize_text_field( wp_unslash( (string) $input[ $key ] ) );
			}
		}

		$color_keys = array(
			'badge_bg_color',
			'badge_text_color',
			'card_bg_color',
			'title_color',
			'regular_price_color',
			'sale_price_color',
			'button_bg_color',
			'button_hover_color',
			'button_text_color',
		);
		foreach ( $color_keys as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$color          = sanitize_hex_color( wp_unslash( (string) $input[ $key ] ) );
				$output[ $key ] = $color ?: $defaults[ $key ];
			}
		}

		if ( isset( $input['custom_css'] ) ) {
			$output['custom_css'] = wp_strip_all_tags( wp_unslash( (string) $input['custom_css'] ) );
		}

		Cache::flush_all();
		return $output;
	}

	public static function enqueue_assets( string $hook ): void {
		if ( ! str_contains( $hook, 'nexsale' ) ) {
			return;
		}
		wp_enqueue_style( 'nexsale-frontend', NEXSALE_URL . 'assets/css/nexsale.css', array(), NEXSALE_VERSION );
		wp_enqueue_style( 'nexsale-admin', NEXSALE_URL . 'assets/css/admin.css', array( 'nexsale-frontend' ), NEXSALE_VERSION );
		wp_enqueue_script( 'nexsale-admin', NEXSALE_URL . 'assets/js/admin.js', array(), NEXSALE_VERSION, true );
		wp_localize_script(
			'nexsale-admin',
			'nexsaleAdminData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'nexsale_admin_nonce' ),
				'i18n'    => array(
					'saving' => __( 'Saving...', 'nexsale' ),
					'saved'  => __( 'Settings saved.', 'nexsale' ),
					'error'  => __( 'Failed to save settings.', 'nexsale' ),
				),
			)
		);
	}

	public static function ajax_save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'nexsale' ) ), 403 );
		}
		check_ajax_referer( 'nexsale_admin_nonce', 'nonce' );

		$raw = isset( $_POST[ Options::OPTION_KEY ] ) && is_array( $_POST[ Options::OPTION_KEY ] )
			? wp_unslash( $_POST[ Options::OPTION_KEY ] )
			: array();

		$sanitized = self::sanitize_settings( $raw );
		update_option( Options::OPTION_KEY, $sanitized );

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'nexsale' ) ) );
	}

	public static function ajax_save_preset(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'nexsale' ) ), 403 );
		}
		check_ajax_referer( 'nexsale_admin_nonce', 'nonce' );

		$preset_id = sanitize_key( (string) ( $_POST['preset_id'] ?? '' ) );
		$raw_atts  = isset( $_POST['atts'] ) ? wp_unslash( (string) $_POST['atts'] ) : '{}';
		$atts      = json_decode( $raw_atts, true );

		if ( '' === $preset_id || ! is_array( $atts ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid Preset ID (letters, numbers, hyphens).', 'nexsale' ) ) );
		}

		$clean = array();
		foreach ( $atts as $k => $v ) {
			$clean[ sanitize_key( (string) $k ) ] = sanitize_text_field( (string) $v );
		}

		Options::save_preset( $preset_id, $clean );
		Cache::flush_all();

		wp_send_json_success(
			array(
				'message'   => sprintf( /* translators: %s: preset ID */ __( 'Preset "%s" saved!', 'nexsale' ), $preset_id ),
				'preset_id' => $preset_id,
				'shortcode' => '[nexsale id="' . $preset_id . '"]',
				'atts'      => $clean,
			)
		);
	}

	public static function ajax_delete_preset(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'nexsale' ) ), 403 );
		}
		check_ajax_referer( 'nexsale_admin_nonce', 'nonce' );

		$preset_id = sanitize_key( (string) ( $_POST['preset_id'] ?? '' ) );
		if ( '' === $preset_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid Preset ID.', 'nexsale' ) ) );
		}

		Options::delete_preset( $preset_id );
		Cache::flush_all();

		wp_send_json_success( array( 'message' => __( 'Preset deleted.', 'nexsale' ) ) );
	}

	public static function handle_tool_action(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'nexsale' ) );
		}
		check_admin_referer( 'nexsale_tools_nonce', 'nexsale_nonce' );

		$action = sanitize_key( (string) ( $_POST['tool_action'] ?? '' ) );
		$notice = 'done';

		if ( 'clear_cache' === $action ) {
			Cache::flush_all();
			$notice = 'cache_cleared';
		} elseif ( 'reset_settings' === $action ) {
			update_option( Options::OPTION_KEY, Options::defaults() );
			Cache::flush_all();
			$notice = 'settings_reset';
		} elseif ( 'import_settings' === $action && ! empty( $_POST['import_json'] ) ) {
			$raw  = wp_unslash( (string) $_POST['import_json'] );
			$data = json_decode( $raw, true );
			if ( is_array( $data ) ) {
				update_option( Options::OPTION_KEY, self::sanitize_settings( $data ) );
				$notice = 'imported';
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'nexsale',
					'tab'    => 'performance',
					'notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs = array(
			'general'     => __( 'General', 'nexsale' ),
			'customize'   => __( 'Customize', 'nexsale' ),
			'performance' => __( 'Performance & Tools', 'nexsale' ),
			'generator'   => __( 'Shortcode Generator', 'nexsale' ),
			'about'       => __( 'About', 'nexsale' ),
		);

		$active_tab = sanitize_key( (string) ( $_GET['tab'] ?? 'general' ) );
		if ( ! array_key_exists( $active_tab, $tabs ) ) {
			$active_tab = 'general';
		}

		$s = Options::all();
		?>
		<div class="wrap nexsale-admin-wrap">
			<h1><?php esc_html_e( 'NexSale — WooCommerce On-Sale Showcase', 'nexsale' ); ?></h1>
			<p class="description"><?php esc_html_e( 'By Nextgenware • Fast, customizable on-sale product grids, carousels, and lists.', 'nexsale' ); ?></p>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=nexsale&tab=' . $slug ) ); ?>"
					   data-tab="<?php echo esc_attr( $slug ); ?>"
					   class="nav-tab <?php echo $active_tab === $slug ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div id="nexsale-admin-notice" class="notice is-dismissible" style="display:none;margin:12px 0 0;"><p></p></div>

			<div class="nexsale-admin-body">
				<?php foreach ( array( 'general', 'customize', 'performance' ) as $tab_slug ) : ?>
					<div class="nexsale-tab-panel" data-tab="<?php echo esc_attr( $tab_slug ); ?>" <?php echo $active_tab === $tab_slug ? '' : 'hidden'; ?>>
						<form method="post" action="options.php" class="nexsale-ajax-form">
							<?php settings_fields( 'nexsale_settings_group' ); ?>
							<input type="hidden" name="<?php echo esc_attr( Options::OPTION_KEY ); ?>[_tab]" value="<?php echo esc_attr( $tab_slug ); ?>" />
							<?php
							match ( $tab_slug ) {
								'general'     => self::render_general_tab( $s ),
								'customize'   => self::render_customize_tab( $s ),
								'performance' => self::render_performance_tab( $s ),
							};
							if ( 'customize' !== $tab_slug ) {
								echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Save Changes', 'nexsale' ) . '</button></p>';
							}
							?>
						</form>
						<?php if ( 'performance' === $tab_slug ) : ?>
							<hr style="margin:24px 0;" />
							<?php self::render_tools_tab( $s ); ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<div class="nexsale-tab-panel" data-tab="generator" <?php echo 'generator' === $active_tab ? '' : 'hidden'; ?>>
					<?php self::render_generator_tab(); ?>
				</div>

				<div class="nexsale-tab-panel" data-tab="about" <?php echo 'about' === $active_tab ? '' : 'hidden'; ?>>
					<?php self::render_about_tab(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/** @param array<string, mixed> $s */
	private static function render_general_tab( array $s ): void {
		$k = Options::OPTION_KEY;
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Enable NexSale', 'nexsale' ); ?></th>
				<td><label><input type="checkbox" name="<?php echo esc_attr( $k ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> /> <?php esc_html_e( 'Enable [nexsale] shortcodes on frontend', 'nexsale' ); ?></label></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Default Limit', 'nexsale' ); ?></th>
				<td><input type="number" min="1" max="100" name="<?php echo esc_attr( $k ); ?>[default_limit]" value="<?php echo esc_attr( (string) $s['default_limit'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Default Columns', 'nexsale' ); ?></th>
				<td><input type="number" min="1" max="6" name="<?php echo esc_attr( $k ); ?>[default_columns]" value="<?php echo esc_attr( (string) $s['default_columns'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Default Layout', 'nexsale' ); ?></th>
				<td>
					<select name="<?php echo esc_attr( $k ); ?>[default_layout]">
						<option value="grid" <?php selected( $s['default_layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'nexsale' ); ?></option>
						<option value="carousel" <?php selected( $s['default_layout'], 'carousel' ); ?>><?php esc_html_e( 'Carousel', 'nexsale' ); ?></option>
						<option value="list" <?php selected( $s['default_layout'], 'list' ); ?>><?php esc_html_e( 'List', 'nexsale' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Default Ordering', 'nexsale' ); ?></th>
				<td>
					<select name="<?php echo esc_attr( $k ); ?>[default_orderby]">
						<option value="date" <?php selected( $s['default_orderby'], 'date' ); ?>><?php esc_html_e( 'Date', 'nexsale' ); ?></option>
						<option value="price" <?php selected( $s['default_orderby'], 'price' ); ?>><?php esc_html_e( 'Price', 'nexsale' ); ?></option>
						<option value="popularity" <?php selected( $s['default_orderby'], 'popularity' ); ?>><?php esc_html_e( 'Popularity', 'nexsale' ); ?></option>
						<option value="rating" <?php selected( $s['default_orderby'], 'rating' ); ?>><?php esc_html_e( 'Rating', 'nexsale' ); ?></option>
						<option value="discount" <?php selected( $s['default_orderby'], 'discount' ); ?>><?php esc_html_e( 'Discount %', 'nexsale' ); ?></option>
					</select>
					<select name="<?php echo esc_attr( $k ); ?>[default_order]">
						<option value="DESC" <?php selected( $s['default_order'], 'DESC' ); ?>>DESC</option>
						<option value="ASC" <?php selected( $s['default_order'], 'ASC' ); ?>>ASC</option>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Default Stock Filter', 'nexsale' ); ?></th>
				<td>
					<select name="<?php echo esc_attr( $k ); ?>[default_stock_status]">
						<option value="instock" <?php selected( $s['default_stock_status'], 'instock' ); ?>><?php esc_html_e( 'In Stock Only', 'nexsale' ); ?></option>
						<option value="all" <?php selected( $s['default_stock_status'], 'all' ); ?>><?php esc_html_e( 'All Products', 'nexsale' ); ?></option>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	/** @param array<string, mixed> $s */
	private static function render_customize_tab( array $s ): void {
		?>
		<div class="nexsale-customize-grid">
			<div class="nexsale-customize-controls">
				<div class="ns-subtabs" role="tablist">
					<button type="button" class="ns-subtab-btn is-active" data-subtab="elements"><?php esc_html_e( '1. Product Card Elements', 'nexsale' ); ?></button>
					<button type="button" class="ns-subtab-btn" data-subtab="badge"><?php esc_html_e( '2. Sale Badge', 'nexsale' ); ?></button>
					<button type="button" class="ns-subtab-btn" data-subtab="layout"><?php esc_html_e( '3. Layout & Colors', 'nexsale' ); ?></button>
				</div>
				<div class="ns-subtab-panel ns-prop-group" data-subtab="elements">
					<?php self::render_card_tab( $s ); ?>
				</div>
				<div class="ns-subtab-panel ns-prop-group" data-subtab="badge" hidden>
					<?php self::render_badge_tab( $s ); ?>
				</div>
				<div class="ns-subtab-panel ns-prop-group" data-subtab="layout" hidden>
					<?php self::render_layout_tab( $s ); ?>
				</div>
			</div>
			<div class="nexsale-customize-preview">
				<div class="nexsale-preview-box">
					<h3><?php esc_html_e( 'Live Product Card Preview', 'nexsale' ); ?></h3>
					<div id="ns-live-preview-wrap" class="nexsale-wrapper nexsale-hover-lift" style="margin:0;">
						<article id="ns-live-preview-card" class="nexsale-card">
							<h3 class="nexsale-title nexsale-title-above" id="ns-prev-title-above" style="display:none;">
								<a href="#" onclick="return false;"><?php esc_html_e( 'Wireless Noise-Canceling Headphones', 'nexsale' ); ?></a>
							</h3>
							<div class="nexsale-media nexsale-img-hover-zoom" id="ns-prev-media">
								<span class="nexsale-badge nexsale-badge-pill nexsale-pos-top-left" id="ns-prev-badge">25% OFF</span>
								<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#e5e7eb;color:#6b7280;font-weight:600;">
									<?php esc_html_e( 'Product Image', 'nexsale' ); ?>
								</div>
							</div>
							<div class="nexsale-body">
								<div class="nexsale-cats" id="ns-prev-cats"><?php esc_html_e( 'Electronics', 'nexsale' ); ?></div>
								<h3 class="nexsale-title" id="ns-prev-title-below">
									<a href="#" onclick="return false;"><?php esc_html_e( 'Wireless Noise-Canceling Headphones', 'nexsale' ); ?></a>
								</h3>
								<div class="nexsale-sku" id="ns-prev-sku"><?php esc_html_e( 'SKU: NX-1042', 'nexsale' ); ?></div>
								<div class="nexsale-rating" id="ns-prev-rating">★★★★★</div>
								<div class="nexsale-price" id="ns-prev-price">
									<del>$199.00</del> <ins>$149.00</ins>
								</div>
								<div class="nexsale-stock nexsale-stock-instock" id="ns-prev-stock"><?php esc_html_e( 'In Stock', 'nexsale' ); ?></div>
								<div class="nexsale-actions">
									<button type="button" class="nexsale-btn" id="ns-prev-btn"><?php esc_html_e( 'Add to cart', 'nexsale' ); ?></button>
									<a href="#" onclick="return false;" class="nexsale-btn nexsale-btn-outline" id="ns-prev-view"><?php esc_html_e( 'View Product', 'nexsale' ); ?></a>
								</div>
							</div>
						</article>
					</div>
					<div style="margin-top:14px;">
						<button type="submit" class="button button-primary" style="width:100%;height:36px;font-size:13px;"><?php esc_html_e( 'Save Changes', 'nexsale' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/** @param array<string, mixed> $s */
	private static function render_card_tab( array $s ): void {
		$k      = Options::OPTION_KEY;
		$fields = array(
			'show_image'           => __( 'Show Product Image', 'nexsale' ),
			'show_secondary_image' => __( 'Show Secondary Image on Hover', 'nexsale' ),
			'show_title'           => __( 'Show Product Title', 'nexsale' ),
			'show_price'           => __( 'Show Price', 'nexsale' ),
			'show_rating'          => __( 'Show Rating', 'nexsale' ),
			'show_badge'           => __( 'Show Sale Badge', 'nexsale' ),
			'show_button'          => __( 'Show Add to Cart Button', 'nexsale' ),
			'show_view_button'     => __( 'Show View Product Button', 'nexsale' ),
			'show_stock_status'    => __( 'Show Stock Status', 'nexsale' ),
			'show_category'        => __( 'Show Category', 'nexsale' ),
			'show_sku'             => __( 'Show SKU', 'nexsale' ),
		);
		echo '<table class="form-table">';
		foreach ( $fields as $key => $label ) {
			printf(
				'<tr><th>%s</th><td><input type="checkbox" name="%s[%s]" value="1" %s /></td></tr>',
				esc_html( $label ),
				esc_attr( $k ),
				esc_attr( $key ),
				checked( ! empty( $s[ $key ] ), true, false )
			);
		}
		echo '</table>';
	}

	/** @param array<string, mixed> $s */
	private static function render_badge_tab( array $s ): void {
		$k      = Options::OPTION_KEY;
		$styles = array(
			'sale'          => 'SALE',
			'minus_percent' => '-20%',
			'percent_off'   => '20% OFF',
			'save_percent'  => 'SAVE 20%',
			'custom'        => __( 'Custom Text ({discount})', 'nexsale' ),
			'ribbon'        => __( 'Ribbon Style', 'nexsale' ),
			'circle'        => __( 'Circle Badge', 'nexsale' ),
			'corner'        => __( 'Corner Badge', 'nexsale' ),
		);
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Badge Style', 'nexsale' ); ?></th>
				<td>
					<select name="<?php echo esc_attr( $k ); ?>[badge_style]">
						<?php foreach ( $styles as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['badge_style'], $val ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Custom Badge Text', 'nexsale' ); ?></th>
				<td><input type="text" name="<?php echo esc_attr( $k ); ?>[badge_text]" value="<?php echo esc_attr( (string) $s['badge_text'] ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Badge Background', 'nexsale' ); ?></th>
				<td><input type="color" name="<?php echo esc_attr( $k ); ?>[badge_bg_color]" value="<?php echo esc_attr( (string) $s['badge_bg_color'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Badge Text Color', 'nexsale' ); ?></th>
				<td><input type="color" name="<?php echo esc_attr( $k ); ?>[badge_text_color]" value="<?php echo esc_attr( (string) $s['badge_text_color'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Badge Font Size (px)', 'nexsale' ); ?></th>
				<td><input type="number" min="9" max="24" name="<?php echo esc_attr( $k ); ?>[badge_font_size]" value="<?php echo esc_attr( (string) $s['badge_font_size'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Position', 'nexsale' ); ?></th>
				<td>
					<select name="<?php echo esc_attr( $k ); ?>[badge_position]">
						<option value="top-left" <?php selected( $s['badge_position'], 'top-left' ); ?>>Top Left</option>
						<option value="top-right" <?php selected( $s['badge_position'], 'top-right' ); ?>>Top Right</option>
						<option value="bottom-left" <?php selected( $s['badge_position'], 'bottom-left' ); ?>>Bottom Left</option>
						<option value="bottom-right" <?php selected( $s['badge_position'], 'bottom-right' ); ?>>Bottom Right</option>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	/** @param array<string, mixed> $s */
	private static function render_layout_tab( array $s ): void {
		$k = Options::OPTION_KEY;
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Tablet / Mobile Columns', 'nexsale' ); ?></th>
				<td>
					Tablet: <input type="number" min="1" max="6" name="<?php echo esc_attr( $k ); ?>[columns_tablet]" value="<?php echo esc_attr( (string) $s['columns_tablet'] ); ?>" style="width:70px;" />
					Mobile: <input type="number" min="1" max="4" name="<?php echo esc_attr( $k ); ?>[columns_mobile]" value="<?php echo esc_attr( (string) $s['columns_mobile'] ); ?>" style="width:70px;" />
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Card Radius / Padding / Gap (px)', 'nexsale' ); ?></th>
				<td>
					Radius: <input type="number" min="0" max="40" name="<?php echo esc_attr( $k ); ?>[card_border_radius]" value="<?php echo esc_attr( (string) $s['card_border_radius'] ); ?>" style="width:70px;" />
					Padding: <input type="number" min="0" max="40" name="<?php echo esc_attr( $k ); ?>[card_padding]" value="<?php echo esc_attr( (string) $s['card_padding'] ); ?>" style="width:70px;" />
					Gap: <input type="number" min="0" max="60" name="<?php echo esc_attr( $k ); ?>[card_gap]" value="<?php echo esc_attr( (string) $s['card_gap'] ); ?>" style="width:70px;" />
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Title Settings', 'nexsale' ); ?></th>
				<td>
					<?php esc_html_e( 'Font Size (px):', 'nexsale' ); ?>
					<input type="number" min="10" max="36" name="<?php echo esc_attr( $k ); ?>[title_size]" value="<?php echo esc_attr( (string) $s['title_size'] ); ?>" style="width:70px;" />
					&nbsp;
					<?php esc_html_e( 'Align:', 'nexsale' ); ?>
					<select name="<?php echo esc_attr( $k ); ?>[title_align]">
						<option value="left" <?php selected( $s['title_align'] ?? 'left', 'left' ); ?>><?php esc_html_e( 'Left', 'nexsale' ); ?></option>
						<option value="center" <?php selected( $s['title_align'] ?? 'left', 'center' ); ?>><?php esc_html_e( 'Center', 'nexsale' ); ?></option>
						<option value="right" <?php selected( $s['title_align'] ?? 'left', 'right' ); ?>><?php esc_html_e( 'Right', 'nexsale' ); ?></option>
					</select>
					&nbsp;
					<?php esc_html_e( 'Position:', 'nexsale' ); ?>
					<select name="<?php echo esc_attr( $k ); ?>[title_place]">
						<option value="below" <?php selected( $s['title_place'] ?? 'below', 'below' ); ?>><?php esc_html_e( 'Below Product Image', 'nexsale' ); ?></option>
						<option value="above" <?php selected( $s['title_place'] ?? 'below', 'above' ); ?>><?php esc_html_e( 'Above Product Image', 'nexsale' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Colors', 'nexsale' ); ?></th>
				<td class="nexsale-color-grid">
					<label>Card BG <input type="color" name="<?php echo esc_attr( $k ); ?>[card_bg_color]" value="<?php echo esc_attr( (string) $s['card_bg_color'] ); ?>" /></label>
					<label>Title <input type="color" name="<?php echo esc_attr( $k ); ?>[title_color]" value="<?php echo esc_attr( (string) $s['title_color'] ); ?>" /></label>
					<label>Regular Price <input type="color" name="<?php echo esc_attr( $k ); ?>[regular_price_color]" value="<?php echo esc_attr( (string) $s['regular_price_color'] ); ?>" /></label>
					<label>Sale Price <input type="color" name="<?php echo esc_attr( $k ); ?>[sale_price_color]" value="<?php echo esc_attr( (string) $s['sale_price_color'] ); ?>" /></label>
					<label>Button BG <input type="color" name="<?php echo esc_attr( $k ); ?>[button_bg_color]" value="<?php echo esc_attr( (string) $s['button_bg_color'] ); ?>" /></label>
					<label>Button Hover <input type="color" name="<?php echo esc_attr( $k ); ?>[button_hover_color]" value="<?php echo esc_attr( (string) $s['button_hover_color'] ); ?>" /></label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Custom CSS', 'nexsale' ); ?></th>
				<td><textarea name="<?php echo esc_attr( $k ); ?>[custom_css]" rows="5" class="large-text code"><?php echo esc_textarea( (string) $s['custom_css'] ); ?></textarea></td>
			</tr>
		</table>
		<?php
	}

	/** @param array<string, mixed> $s */
	private static function render_performance_tab( array $s ): void {
		$k = Options::OPTION_KEY;
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Enable Transient Caching', 'nexsale' ); ?></th>
				<td><input type="checkbox" name="<?php echo esc_attr( $k ); ?>[enable_cache]" value="1" <?php checked( ! empty( $s['enable_cache'] ) ); ?> /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Cache Expiration (seconds)', 'nexsale' ); ?></th>
				<td><input type="number" min="60" max="86400" name="<?php echo esc_attr( $k ); ?>[cache_expiration]" value="<?php echo esc_attr( (string) $s['cache_expiration'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'AJAX Add to Cart', 'nexsale' ); ?></th>
				<td><input type="checkbox" name="<?php echo esc_attr( $k ); ?>[enable_ajax_cart]" value="1" <?php checked( ! empty( $s['enable_ajax_cart'] ) ); ?> /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Native Image Lazy Loading', 'nexsale' ); ?></th>
				<td><input type="checkbox" name="<?php echo esc_attr( $k ); ?>[enable_lazy_load]" value="1" <?php checked( ! empty( $s['enable_lazy_load'] ) ); ?> /></td>
			</tr>
		</table>
		<?php
	}

	private static function render_generator_tab(): void {
		$cats    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		$presets = Options::get_presets();
		?>
		<div class="ns-gen-header">
			<div>
				<h2 style="margin:0;"><?php esc_html_e( 'Shortcode Presets & Generator', 'nexsale' ); ?></h2>
				<p class="description" style="margin:4px 0 0;"><?php esc_html_e( 'Create reusable [nexsale id="..."] presets. Update anytime without re-opening Elementor.', 'nexsale' ); ?></p>
			</div>
			<button type="button" class="button button-primary ns-icon-btn" id="ns-open-add-preset">
				<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add Preset', 'nexsale' ); ?>
			</button>
		</div>

		<div id="ns-presets-list" class="ns-presets-cards">
			<?php if ( empty( $presets ) ) : ?>
				<div class="ns-empty-presets">
					<p><?php esc_html_e( 'No presets saved yet. Click "+ Add Preset" to create your first reusable shortcode.', 'nexsale' ); ?></p>
				</div>
			<?php else : ?>
				<?php foreach ( $presets as $pid => $patts ) : ?>
					<?php
					$layout_label = ucfirst( (string) ( $patts['layout'] ?? 'grid' ) );
					$limit_val    = (string) ( $patts['limit'] ?? '8' );
					$cols_val     = (string) ( $patts['columns'] ?? '4' );
					?>
					<div class="ns-preset-card" data-preset-id="<?php echo esc_attr( $pid ); ?>" data-atts="<?php echo esc_attr( wp_json_encode( $patts ) ?: '{}' ); ?>">
						<div class="ns-preset-card-header">
							<div class="ns-preset-card-title">
								<strong><?php echo esc_html( $pid ); ?></strong>
								<code class="ns-preset-code">[nexsale id="<?php echo esc_html( $pid ); ?>"]</code>
								<span class="ns-preset-meta"><?php echo esc_html( sprintf( '%s • %s cols • %s items', $layout_label, $cols_val, $limit_val ) ); ?></span>
							</div>
							<div class="ns-preset-card-actions">
								<button type="button" class="button button-small ns-icon-btn ns-preset-copy" data-shortcode='[nexsale id="<?php echo esc_attr( $pid ); ?>"]'>
									<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy', 'nexsale' ); ?>
								</button>
								<button type="button" class="button button-small ns-icon-btn ns-preset-edit-toggle">
									<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit', 'nexsale' ); ?>
								</button>
								<button type="button" class="button button-small ns-icon-btn ns-btn-danger ns-preset-delete" data-id="<?php echo esc_attr( $pid ); ?>">
									<span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Delete', 'nexsale' ); ?>
								</button>
							</div>
						</div>
						<div class="ns-preset-card-body" hidden>
							<div class="ns-inline-editor-mount"></div>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<!-- Modal Popup for Adding New Preset -->
		<div id="ns-preset-modal" class="ns-modal-backdrop" hidden>
			<div class="ns-modal" role="dialog" aria-modal="true" aria-labelledby="ns-modal-title">
				<div class="ns-modal-header">
					<h2 id="ns-modal-title" style="margin:0;"><?php esc_html_e( 'Create New Shortcode Preset', 'nexsale' ); ?></h2>
					<button type="button" class="ns-modal-close" id="ns-modal-close" aria-label="<?php esc_attr_e( 'Close', 'nexsale' ); ?>">&times;</button>
				</div>
				<div class="ns-modal-body">
					<div id="ns-property-editor-template">
						<div class="ns-prop-group">
							<h4><?php esc_html_e( '1. Preset Identity', 'nexsale' ); ?></h4>
							<div class="ns-prop-row">
								<label for="ns-gen-preset-id"><?php esc_html_e( 'Preset ID Name', 'nexsale' ); ?></label>
								<input type="text" id="ns-gen-preset-id" placeholder="home-deals" class="regular-text" />
							</div>
						</div>

						<div class="ns-prop-group">
							<h4><?php esc_html_e( '2. Layout & Display', 'nexsale' ); ?></h4>
							<div class="ns-prop-grid">
								<div class="ns-prop-row">
									<label for="ns-gen-title"><?php esc_html_e( 'Section Title', 'nexsale' ); ?></label>
									<input type="text" id="ns-gen-title" placeholder="Special Offers" />
								</div>
								<div class="ns-prop-row">
									<label for="ns-gen-layout"><?php esc_html_e( 'Layout', 'nexsale' ); ?></label>
									<select id="ns-gen-layout">
										<option value="grid">Grid</option>
										<option value="carousel">Carousel</option>
										<option value="list">List</option>
									</select>
								</div>
								<div class="ns-prop-row">
									<label for="ns-gen-columns"><?php esc_html_e( 'Columns', 'nexsale' ); ?></label>
									<input type="number" id="ns-gen-columns" value="4" min="1" max="6" />
								</div>
								<div class="ns-prop-row">
									<label for="ns-gen-limit"><?php esc_html_e( 'Limit', 'nexsale' ); ?></label>
									<input type="number" id="ns-gen-limit" value="8" min="1" max="100" />
								</div>
							</div>
						</div>

						<div class="ns-prop-group">
							<h4><?php esc_html_e( '3. Filtering & Sorting', 'nexsale' ); ?></h4>
							<div class="ns-prop-grid">
								<div class="ns-prop-row">
									<label for="ns-gen-cat-mode"><?php esc_html_e( 'Category Mode', 'nexsale' ); ?></label>
									<select id="ns-gen-cat-mode">
										<option value="include"><?php esc_html_e( 'Include Categories', 'nexsale' ); ?></option>
										<option value="exclude"><?php esc_html_e( 'Exclude Categories', 'nexsale' ); ?></option>
									</select>
								</div>
								<div class="ns-prop-row">
									<label for="ns-gen-min-discount"><?php esc_html_e( 'Min Discount (%)', 'nexsale' ); ?></label>
									<input type="number" id="ns-gen-min-discount" value="0" min="0" max="99" />
								</div>
								<div class="ns-prop-row">
									<label for="ns-gen-orderby"><?php esc_html_e( 'Order By', 'nexsale' ); ?></label>
									<select id="ns-gen-orderby">
										<option value="date">Date</option>
										<option value="discount">Discount %</option>
										<option value="price">Price</option>
										<option value="popularity">Popularity</option>
										<option value="rating">Rating</option>
									</select>
								</div>
								<div class="ns-prop-row">
									<label for="ns-gen-order"><?php esc_html_e( 'Order', 'nexsale' ); ?></label>
									<select id="ns-gen-order">
										<option value="DESC">DESC</option>
										<option value="ASC">ASC</option>
									</select>
								</div>
							</div>
							<div class="ns-prop-row" style="margin-top:8px;">
								<label for="ns-gen-cat-search"><?php esc_html_e( 'Select Categories', 'nexsale' ); ?></label>
								<input type="text" id="ns-gen-cat-search" placeholder="<?php esc_attr_e( 'Search categories...', 'nexsale' ); ?>" style="margin-bottom:6px;" />
								<div id="ns-gen-category" class="ns-cat-checklist">
									<?php
									if ( ! is_wp_error( $cats ) && ! empty( $cats ) ) {
										foreach ( $cats as $cat ) {
											printf(
												'<label class="ns-cat-item"><input type="checkbox" value="%s" /> <span>%s</span></label>',
												esc_attr( $cat->slug ),
												esc_html( $cat->name )
											);
										}
									} else {
										echo '<span class="description">' . esc_html__( 'No categories found.', 'nexsale' ) . '</span>';
									}
									?>
								</div>
							</div>
						</div>

						<div class="ns-prop-group">
							<h4><?php esc_html_e( '4. Elements & Badge', 'nexsale' ); ?></h4>
							<div class="ns-prop-checks">
								<label><input type="checkbox" id="ns-gen-rating" checked /> <?php esc_html_e( 'Rating', 'nexsale' ); ?></label>
								<label><input type="checkbox" id="ns-gen-badge" checked /> <?php esc_html_e( 'Sale Badge', 'nexsale' ); ?></label>
								<label><input type="checkbox" id="ns-gen-button" checked /> <?php esc_html_e( 'Add to Cart', 'nexsale' ); ?></label>
								<label><input type="checkbox" id="ns-gen-pagination" /> <?php esc_html_e( 'Pagination', 'nexsale' ); ?></label>
							</div>
							<div class="ns-prop-row" style="margin-top:8px;">
								<label for="ns-gen-badge-text"><?php esc_html_e( 'Custom Badge Text', 'nexsale' ); ?></label>
								<input type="text" id="ns-gen-badge-text" placeholder="SAVE {discount}%" />
							</div>
						</div>

						<div class="ns-prop-preview">
							<code id="ns-gen-code">[nexsale limit="8" columns="4"]</code>
							<button type="button" class="button button-small ns-icon-btn" id="ns-gen-copy">
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy', 'nexsale' ); ?>
							</button>
						</div>
					</div>
				</div>
				<div class="ns-modal-footer">
					<button type="button" class="button" id="ns-modal-cancel"><?php esc_html_e( 'Cancel', 'nexsale' ); ?></button>
					<button type="button" class="button button-primary ns-icon-btn" id="ns-gen-save-preset">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Preset', 'nexsale' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/** @param array<string, mixed> $s */
	private static function render_tools_tab( array $s ): void {
		?>
		<div class="nexsale-tools">
			<h3><?php esc_html_e( 'Cache & Settings Actions', 'nexsale' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;margin-bottom:20px;">
				<input type="hidden" name="action" value="nexsale_tool_action" />
				<?php wp_nonce_field( 'nexsale_tools_nonce', 'nexsale_nonce' ); ?>
				<button type="submit" name="tool_action" value="clear_cache" class="button"><?php esc_html_e( 'Clear NexSale Cache', 'nexsale' ); ?></button>
				<button type="submit" name="tool_action" value="reset_settings" class="button" onclick="return confirm('Reset all NexSale settings?');"><?php esc_html_e( 'Reset Plugin Settings', 'nexsale' ); ?></button>
			</form>

			<h3><?php esc_html_e( 'Compatibility Diagnostics', 'nexsale' ); ?></h3>
			<table class="widefat striped" style="max-width:600px;margin-bottom:20px;">
				<tbody>
					<tr><th>NexSale Version</th><td><?php echo esc_html( NEXSALE_VERSION ); ?></td></tr>
					<tr><th>WordPress Version</th><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
					<tr><th>WooCommerce Version</th><td><?php echo esc_html( defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A' ); ?></td></tr>
					<tr><th>PHP Version</th><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
					<tr><th>Object Cache (Redis/Memcached)</th><td><?php echo wp_using_ext_object_cache() ? esc_html__( 'Active', 'nexsale' ) : esc_html__( 'Not Active (Using DB Transients)', 'nexsale' ); ?></td></tr>
				</tbody>
			</table>

			<h3><?php esc_html_e( 'Export / Import Settings (JSON)', 'nexsale' ); ?></h3>
			<textarea readonly rows="4" class="large-text code"><?php echo esc_textarea( wp_json_encode( $s, JSON_PRETTY_PRINT ) ?: '{}' ); ?></textarea>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
				<input type="hidden" name="action" value="nexsale_tool_action" />
				<?php wp_nonce_field( 'nexsale_tools_nonce', 'nexsale_nonce' ); ?>
				<textarea name="import_json" rows="4" class="large-text code" placeholder="<?php esc_attr_e( 'Paste exported JSON here to import...', 'nexsale' ); ?>"></textarea>
				<p><button type="submit" name="tool_action" value="import_settings" class="button button-primary"><?php esc_html_e( 'Import Settings', 'nexsale' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	private static function render_about_tab(): void {
		?>
		<div class="nexsale-about" style="max-width:720px;">
			<h2><?php echo esc_html( sprintf( 'NexSale v%s', NEXSALE_VERSION ) ); ?></h2>
			<p class="description"><?php esc_html_e( 'Free & Open-Source WooCommerce On-Sale Products Showcase Plugin.', 'nexsale' ); ?></p>

			<table class="widefat striped" style="margin:16px 0;">
				<tbody>
					<tr><th><?php esc_html_e( 'Plugin Name', 'nexsale' ); ?></th><td>NexSale</td></tr>
					<tr><th><?php esc_html_e( 'Version', 'nexsale' ); ?></th><td><?php echo esc_html( NEXSALE_VERSION ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Developer', 'nexsale' ); ?></th><td>H.G Akila Madhushanka</td></tr>
					<tr><th><?php esc_html_e( 'Portfolio', 'nexsale' ); ?></th><td><a href="https://akilama471.github.io" target="_blank" rel="noopener noreferrer">akilama471.github.io</a></td></tr>
					<tr><th><?php esc_html_e( 'GitHub', 'nexsale' ); ?></th><td><a href="https://github.com/akilama471" target="_blank" rel="noopener noreferrer">https://github.com/akilama471</a></td></tr>
					<tr><th><?php esc_html_e( 'Email', 'nexsale' ); ?></th><td><a href="mailto:developer.akila5@gmail.com">developer.akila5@gmail.com</a></td></tr>
					<tr><th><?php esc_html_e( 'Organization', 'nexsale' ); ?></th><td>Nextgenware</td></tr>
					<tr><th><?php esc_html_e( 'Organization Website', 'nexsale' ); ?></th><td><a href="https://nextgenware.lk" target="_blank" rel="noopener noreferrer">https://nextgenware.lk</a></td></tr>
					<tr><th><?php esc_html_e( 'License', 'nexsale' ); ?></th><td>GNU GPLv3</td></tr>
				</tbody>
			</table>

			<h3><?php esc_html_e( 'Why This Plugin Was Created', 'nexsale' ); ?></h3>
			<p><?php esc_html_e( 'I wanted to create a 100% free and open-source plugin that gives anyone the features of premium/pro WooCommerce plugins—without paywalls, bloat, or performance compromises.', 'nexsale' ); ?></p>
		</div>
		<?php
	}
}
