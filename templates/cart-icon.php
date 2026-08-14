<?php
/**
 * Cart icon with live item count.
 *
 * Expected vars: $cart (ERS_Cart), $show_total (bool).
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var ERS_Cart $cart */
if ( empty( $cart ) || ! $cart instanceof ERS_Cart ) {
	return;
}
$show_total = ! empty( $show_total );
$count      = $cart->get_count();
$url        = $cart->get_cart_url();
?>
<a class="ers-cart-icon" href="<?php echo esc_url( $url ); ?>" aria-label="<?php esc_attr_e( 'View cart', 'ers' ); ?>">
	<span class="ers-cart-icon-svg" aria-hidden="true">
		<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
			<circle cx="9" cy="21" r="1"></circle>
			<circle cx="20" cy="21" r="1"></circle>
			<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
		</svg>
	</span>
	<span class="ers-cart-count" data-ers-cart-count><?php echo esc_html( $count ); ?></span>
	<?php if ( $show_total ) : ?>
		<span class="ers-cart-icon-total"><?php echo wp_kses_post( ERS_Formatting::price( $cart->get_totals()['total'] ) ); ?></span>
	<?php endif; ?>
</a>
