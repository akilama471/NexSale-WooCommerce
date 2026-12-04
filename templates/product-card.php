<?php
/**
 * Reusable NexSale product card template.
 *
 * @package NexSale
 * @var \WC_Product          $product
 * @var array<string, mixed> $atts
 * @var array<string, mixed> $settings
 */

declare(strict_types=1);

use NexSale\Query\DiscountCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product_id  = $product->get_id();
$permalink   = $product->get_permalink();
$discount    = DiscountCalculator::get_discount_percentage( $product );
$badge_style = (string) ( $settings['badge_style'] ?? 'percent_off' );
$custom_text = ! empty( $atts['badge'] ) ? (string) $atts['badge'] : (string) ( $settings['badge_text'] ?? 'SAVE {discount}%' );
if ( ! empty( $atts['badge'] ) ) {
	$badge_style = 'custom';
}
$badge_text = DiscountCalculator::format_badge_text( $discount, $badge_style, $custom_text );

$show_image  = filter_var( $atts['show_image'] ?? true, FILTER_VALIDATE_BOOLEAN );
$show_title  = filter_var( $atts['show_title'] ?? true, FILTER_VALIDATE_BOOLEAN );
$show_price  = filter_var( $atts['show_price'] ?? true, FILTER_VALIDATE_BOOLEAN );
$show_rating = filter_var( $atts['show_rating'] ?? true, FILTER_VALIDATE_BOOLEAN );
$show_badge  = filter_var( $atts['show_badge'] ?? true, FILTER_VALIDATE_BOOLEAN );
$show_button = filter_var( $atts['show_button'] ?? true, FILTER_VALIDATE_BOOLEAN );

$badge_pos   = (string) ( $settings['badge_position'] ?? 'top-left' );
$badge_shape = in_array( $badge_style, array( 'ribbon', 'circle', 'corner' ), true ) ? 'nexsale-badge-' . $badge_style : 'nexsale-badge-pill';
$title_place = (string) ( $settings['title_place'] ?? 'below' );
?>
<article class="nexsale-card" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
	<?php if ( $show_title && 'above' === $title_place ) : ?>
		<h3 class="nexsale-title nexsale-title-above">
			<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
		</h3>
	<?php endif; ?>

	<?php if ( $show_image ) : ?>
		<div class="nexsale-media nexsale-img-hover-<?php echo esc_attr( (string) ( $settings['image_hover_effect'] ?? 'zoom' ) ); ?>">
			<?php if ( $show_badge && $discount > 0 && '' !== $badge_text ) : ?>
				<span class="nexsale-badge <?php echo esc_attr( $badge_shape ); ?> nexsale-pos-<?php echo esc_attr( $badge_pos ); ?>">
					<?php echo esc_html( $badge_text ); ?>
				</span>
			<?php endif; ?>

			<a href="<?php echo esc_url( $permalink ); ?>" class="nexsale-thumb-link">
				<?php
				$img_id = $product->get_image_id();
				$attrs  = array( 'class' => 'nexsale-img-primary' );
				if ( ! empty( $settings['enable_lazy_load'] ) ) {
					$attrs['loading'] = 'lazy';
				}
				if ( $img_id ) {
					echo wp_get_attachment_image( (int) $img_id, 'woocommerce_thumbnail', false, $attrs );
				} else {
					echo wp_kses_post( wc_placeholder_img( 'woocommerce_thumbnail', $attrs ) );
				}

				if ( ! empty( $settings['show_secondary_image'] ) ) {
					$gallery_ids = $product->get_gallery_image_ids();
					if ( ! empty( $gallery_ids ) ) {
						$sec_attrs = array( 'class' => 'nexsale-img-secondary', 'loading' => 'lazy' );
						echo wp_get_attachment_image( (int) $gallery_ids[0], 'woocommerce_thumbnail', false, $sec_attrs );
					}
				}
				?>
			</a>
		</div>
	<?php endif; ?>

	<div class="nexsale-body">
		<?php if ( ! empty( $settings['show_category'] ) ) : ?>
			<div class="nexsale-cats">
				<?php echo wp_kses_post( wc_get_product_category_list( $product_id, ', ' ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $show_title && 'above' !== $title_place ) : ?>
			<h3 class="nexsale-title">
				<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
			</h3>
		<?php endif; ?>

		<?php if ( ! empty( $settings['show_sku'] ) && $product->get_sku() ) : ?>
			<div class="nexsale-sku">
				<?php echo esc_html( sprintf( /* translators: %s: SKU */ __( 'SKU: %s', 'nexsale' ), $product->get_sku() ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $show_rating && wc_review_ratings_enabled() && $product->get_average_rating() > 0 ) : ?>
			<div class="nexsale-rating" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %s out of 5', 'nexsale' ), (string) $product->get_average_rating() ) ); ?>">
				<?php echo wp_kses_post( wc_get_rating_html( (float) $product->get_average_rating(), $product->get_rating_count() ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $show_price ) : ?>
			<div class="nexsale-price">
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $settings['show_stock_status'] ) ) : ?>
			<div class="nexsale-stock nexsale-stock-<?php echo esc_attr( $product->get_stock_status() ); ?>">
				<?php echo $product->is_in_stock() ? esc_html__( 'In Stock', 'nexsale' ) : esc_html__( 'Out of Stock', 'nexsale' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $show_button || ! empty( $settings['show_view_button'] ) ) : ?>
			<div class="nexsale-actions">
				<?php if ( $show_button ) : ?>
					<?php
					$supports_ajax = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && ! empty( $settings['enable_ajax_cart'] );
					if ( $supports_ajax ) :
						?>
						<button type="button" class="nexsale-btn nexsale-ajax-add" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
							<?php echo esc_html( $product->add_to_cart_text() ); ?>
						</button>
					<?php else : ?>
						<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" class="nexsale-btn">
							<?php echo esc_html( $product->add_to_cart_text() ); ?>
						</a>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( ! empty( $settings['show_view_button'] ) ) : ?>
					<a href="<?php echo esc_url( $permalink ); ?>" class="nexsale-btn nexsale-btn-outline">
						<?php esc_html_e( 'View Product', 'nexsale' ); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</article>
