<?php
/**
 * NexSale shortcode wrapper template.
 *
 * @package NexSale
 * @var string               $instance_id
 * @var array<string, mixed> $atts
 * @var \WC_Product[]        $products
 * @var int                  $total
 * @var int                  $max_pages
 * @var int                  $page
 * @var array<string, mixed> $settings
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$layout  = in_array( $atts['layout'], array( 'grid', 'carousel', 'list' ), true ) ? $atts['layout'] : 'grid';
$columns = max( 1, min( 6, absint( $atts['columns'] ) ) );

$inline_vars = sprintf(
	'--nexsale-cols:%d;--nexsale-cols-tablet:%d;--nexsale-cols-mobile:%d;--nexsale-gap:%dpx;--nexsale-radius:%dpx;--nexsale-pad:%dpx;--nexsale-card-bg:%s;--nexsale-card-border:%s;--nexsale-card-shadow:%s;--nexsale-title-size:%dpx;--nexsale-title-color:%s;--nexsale-title-align:%s;--nexsale-reg-color:%s;--nexsale-sale-color:%s;--nexsale-badge-bg:%s;--nexsale-badge-color:%s;--nexsale-badge-size:%dpx;--nexsale-btn-bg:%s;--nexsale-btn-hover:%s;--nexsale-btn-color:%s;--nexsale-aspect:%s;--nexsale-fit:%s;--nexsale-align:%s;',
	$columns,
	max( 1, min( 6, absint( $settings['columns_tablet'] ?? 3 ) ) ),
	max( 1, min( 4, absint( $settings['columns_mobile'] ?? 2 ) ) ),
	absint( $settings['card_gap'] ?? 20 ),
	absint( $settings['card_border_radius'] ?? 8 ),
	absint( $settings['card_padding'] ?? 14 ),
	esc_attr( (string) ( $settings['card_bg_color'] ?? '#ffffff' ) ),
	esc_attr( (string) ( $settings['card_border'] ?? '1px solid #e5e7eb' ) ),
	esc_attr( (string) ( $settings['card_shadow'] ?? '0 2px 10px rgba(0,0,0,0.06)' ) ),
	absint( $settings['title_size'] ?? 15 ),
	esc_attr( (string) ( $settings['title_color'] ?? '#111827' ) ),
	esc_attr( (string) ( $settings['title_align'] ?? 'left' ) ),
	esc_attr( (string) ( $settings['regular_price_color'] ?? '#9ca3af' ) ),
	esc_attr( (string) ( $settings['sale_price_color'] ?? '#e63946' ) ),
	esc_attr( (string) ( $settings['badge_bg_color'] ?? '#e63946' ) ),
	esc_attr( (string) ( $settings['badge_text_color'] ?? '#ffffff' ) ),
	absint( $settings['badge_font_size'] ?? 12 ),
	esc_attr( (string) ( $settings['button_bg_color'] ?? '#111827' ) ),
	esc_attr( (string) ( $settings['button_hover_color'] ?? '#374151' ) ),
	esc_attr( (string) ( $settings['button_text_color'] ?? '#ffffff' ) ),
	esc_attr( (string) ( $settings['image_aspect_ratio'] ?? '1/1' ) ),
	esc_attr( (string) ( $settings['image_object_fit'] ?? 'cover' ) ),
	esc_attr( (string) ( $settings['text_align'] ?? 'left' ) )
);

$enable_pagination = filter_var( $atts['pagination'] ?? false, FILTER_VALIDATE_BOOLEAN );
?>
<div
	id="<?php echo esc_attr( $instance_id ); ?>"
	class="nexsale-wrapper nexsale-layout-<?php echo esc_attr( $layout ); ?> nexsale-hover-<?php echo esc_attr( (string) ( $settings['card_hover_animation'] ?? 'lift' ) ); ?>"
	style="<?php echo esc_attr( $inline_vars ); ?>"
	data-atts="<?php echo esc_attr( wp_json_encode( $atts ) ?: '{}' ); ?>"
	data-page="<?php echo esc_attr( (string) $page ); ?>"
	data-max-pages="<?php echo esc_attr( (string) $max_pages ); ?>"
>
	<?php if ( ! empty( $atts['title'] ) ) : ?>
		<div class="nexsale-header">
			<h2 class="nexsale-heading"><?php echo esc_html( (string) $atts['title'] ); ?></h2>
			<?php if ( 'carousel' === $layout && ! empty( $products ) ) : ?>
				<div class="nexsale-carousel-nav">
					<button type="button" class="nexsale-nav-btn nexsale-prev" aria-label="<?php esc_attr_e( 'Previous', 'nexsale' ); ?>">&#8249;</button>
					<button type="button" class="nexsale-nav-btn nexsale-next" aria-label="<?php esc_attr_e( 'Next', 'nexsale' ); ?>">&#8250;</button>
				</div>
			<?php endif; ?>
		</div>
	<?php elseif ( 'carousel' === $layout && ! empty( $products ) ) : ?>
		<div class="nexsale-header nexsale-header-nav-only">
			<div class="nexsale-carousel-nav">
				<button type="button" class="nexsale-nav-btn nexsale-prev" aria-label="<?php esc_attr_e( 'Previous', 'nexsale' ); ?>">&#8249;</button>
				<button type="button" class="nexsale-nav-btn nexsale-next" aria-label="<?php esc_attr_e( 'Next', 'nexsale' ); ?>">&#8250;</button>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( empty( $products ) ) : ?>
		<p class="nexsale-empty"><?php esc_html_e( 'No on-sale products found.', 'nexsale' ); ?></p>
	<?php else : ?>
		<div class="nexsale-track">
			<?php
			foreach ( $products as $product ) {
				\NexSale\Frontend\TemplateLoader::get_template(
					'product-card.php',
					array(
						'product'  => $product,
						'atts'     => $atts,
						'settings' => $settings,
					)
				);
			}
			?>
		</div>

		<?php if ( $enable_pagination && $max_pages > 1 && 'carousel' !== $layout ) : ?>
			<div class="nexsale-pagination">
				<button type="button" class="nexsale-load-more">
					<?php esc_html_e( 'Load More', 'nexsale' ); ?>
				</button>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
