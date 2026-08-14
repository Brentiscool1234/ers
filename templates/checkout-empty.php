<?php
/**
 * Empty-cart state shown on the checkout page.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$shop_id = absint( ERS_Settings::get( 'shop_page_id', 0 ) );
?>
<div class="ers-store ers-checkout-empty">
	<h1><?php esc_html_e( 'Checkout', 'ers' ); ?></h1>
	<p><?php esc_html_e( 'Your cart is empty, so there is nothing to check out yet.', 'ers' ); ?></p>
	<?php if ( $shop_id ) : ?>
		<a class="ers-btn ers-btn-primary" href="<?php echo esc_url( get_permalink( $shop_id ) ); ?>">
			<?php esc_html_e( 'Browse rentals', 'ers' ); ?>
		</a>
	<?php endif; ?>
</div>
