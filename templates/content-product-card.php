<?php
/**
 * Product card used in grids.
 *
 * Expected var: $product (ERS_Product).
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var ERS_Product $product */
if ( empty( $product ) || ! $product instanceof ERS_Product ) {
	return;
}
$url = $product->get_url();
?>
<article class="ers-product-card">
	<a class="ers-product-card-media" href="<?php echo esc_url( $url ); ?>">
		<?php echo $product->get_image( 'medium_large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $product->is_on_sale() ) : ?>
			<span class="ers-badge ers-badge-sale"><?php esc_html_e( 'Sale', 'ers' ); ?></span>
		<?php endif; ?>
	</a>
	<div class="ers-product-card-body">
		<h3 class="ers-product-card-title">
			<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
		</h3>
		<div class="ers-product-card-price">
			<span class="ers-price-label"><?php esc_html_e( 'From', 'ers' ); ?></span>
			<?php echo wp_kses_post( $product->get_price_html() ); ?>
		</div>
		<a href="<?php echo esc_url( $url ); ?>" class="ers-btn ers-btn-primary ers-btn-block">
			<?php esc_html_e( 'View & Book', 'ers' ); ?>
		</a>
	</div>
</article>
