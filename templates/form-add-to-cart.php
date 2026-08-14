<?php
/**
 * Add to cart + Book Now form.
 *
 * Expected vars: $product (ERS_Product), $book_now (bool), $show_qty (bool), $label (string).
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
$book_now      = isset( $book_now ) ? (bool) $book_now : true;
$show_qty      = isset( $show_qty ) ? (bool) $show_qty : true;
$label         = isset( $label ) ? $label : __( 'Add to Cart', 'ers' );
$needs_dates   = ( 'yes' === ERS_Settings::get( 'require_dates', 'yes' ) ) && ( 'event' !== $product->get_rate_unit() );
$available     = $product->is_available( 1 );
$today         = current_time( 'Y-m-d' );
?>
<form class="ers-add-to-cart-form" data-product="<?php echo esc_attr( $product->id ); ?>">
	<?php if ( ! $available ) : ?>
		<p class="ers-stock ers-out-of-stock"><?php esc_html_e( 'Currently unavailable', 'ers' ); ?></p>
	<?php else : ?>

		<?php if ( $needs_dates ) : ?>
			<div class="ers-date-fields">
				<label class="ers-field">
					<span><?php esc_html_e( 'Start date', 'ers' ); ?></span>
					<input type="date" name="ers_start" class="ers-input ers-date-start" min="<?php echo esc_attr( $today ); ?>" required />
				</label>
				<label class="ers-field">
					<span><?php esc_html_e( 'Return date', 'ers' ); ?></span>
					<input type="date" name="ers_end" class="ers-input ers-date-end" min="<?php echo esc_attr( $today ); ?>" required />
				</label>
			</div>
		<?php endif; ?>

		<div class="ers-booking-controls">
			<?php if ( $show_qty ) : ?>
				<label class="ers-field ers-qty-field">
					<span class="screen-reader-text"><?php esc_html_e( 'Quantity', 'ers' ); ?></span>
					<input type="number" name="ers_qty" class="ers-input ers-qty" value="1" min="1" step="1"
						<?php echo ( null !== $product->get_stock() ) ? 'max="' . esc_attr( $product->get_stock() ) . '"' : ''; ?> />
				</label>
			<?php endif; ?>

			<button type="submit" class="ers-btn ers-btn-primary ers-add-to-cart-btn" data-action="add">
				<?php echo esc_html( $label ); ?>
			</button>
		</div>

		<?php if ( $book_now ) : ?>
			<button type="button" class="ers-btn ers-btn-cta ers-book-now-btn" data-action="checkout">
				<?php esc_html_e( 'Book Now', 'ers' ); ?>
			</button>
		<?php endif; ?>

		<p class="ers-form-feedback" role="status" aria-live="polite"></p>
	<?php endif; ?>
</form>
