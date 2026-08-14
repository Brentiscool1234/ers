<?php
/**
 * Cart page (rendered by the [ers_cart] shortcode).
 *
 * Expected var: $cart (ERS_Cart).
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var ERS_Cart $cart */
if ( empty( $cart ) || ! $cart instanceof ERS_Cart ) {
	$cart = ers_plugin()->cart();
}

$items  = $cart->get_items();
$totals = $cart->get_totals();
?>
<div class="ers-store ers-cart-page" data-ers-cart>
	<?php if ( empty( $items ) ) : ?>
		<div class="ers-cart-empty">
			<p><?php esc_html_e( 'Your cart is currently empty.', 'ers' ); ?></p>
			<?php
			$shop_id = absint( ERS_Settings::get( 'shop_page_id', 0 ) );
			if ( $shop_id ) :
				?>
				<a class="ers-btn ers-btn-primary" href="<?php echo esc_url( get_permalink( $shop_id ) ); ?>">
					<?php esc_html_e( 'Browse rentals', 'ers' ); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="ers-cart-layout">
			<div class="ers-cart-items">
				<table class="ers-cart-table">
					<thead>
						<tr>
							<th class="ers-col-product"><?php esc_html_e( 'Item', 'ers' ); ?></th>
							<th class="ers-col-dates"><?php esc_html_e( 'Rental period', 'ers' ); ?></th>
							<th class="ers-col-price"><?php esc_html_e( 'Price', 'ers' ); ?></th>
							<th class="ers-col-qty"><?php esc_html_e( 'Qty', 'ers' ); ?></th>
							<th class="ers-col-total"><?php esc_html_e( 'Total', 'ers' ); ?></th>
							<th class="ers-col-remove"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'ers' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $items as $key => $item ) : ?>
							<tr class="ers-cart-row" data-key="<?php echo esc_attr( $key ); ?>">
								<td class="ers-col-product" data-label="<?php esc_attr_e( 'Item', 'ers' ); ?>">
									<a class="ers-cart-thumb" href="<?php echo esc_url( $item['product']->get_url() ); ?>">
										<?php echo $item['product']->get_image( 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</a>
									<a class="ers-cart-name" href="<?php echo esc_url( $item['product']->get_url() ); ?>">
										<?php echo esc_html( $item['name'] ); ?>
									</a>
								</td>
								<td class="ers-col-dates" data-label="<?php esc_attr_e( 'Rental period', 'ers' ); ?>">
									<?php if ( ! empty( $item['start'] ) && ! empty( $item['end'] ) ) : ?>
										<?php echo esc_html( $item['start'] . ' → ' . $item['end'] ); ?>
										<span class="ers-duration">
											<?php
											printf(
												/* translators: 1: duration number, 2: unit */
												esc_html__( '%1$d %2$s', 'ers' ),
												absint( $item['duration'] ),
												esc_html( $item['rate_unit'] . ( $item['duration'] > 1 ? 's' : '' ) )
											);
											?>
										</span>
									<?php else : ?>
										<?php esc_html_e( 'Flat rate', 'ers' ); ?>
									<?php endif; ?>
								</td>
								<td class="ers-col-price" data-label="<?php esc_attr_e( 'Price', 'ers' ); ?>">
									<?php echo wp_kses_post( ERS_Formatting::price( $item['unit_price'] ) ); ?>
								</td>
								<td class="ers-col-qty" data-label="<?php esc_attr_e( 'Qty', 'ers' ); ?>">
									<input type="number" class="ers-input ers-cart-qty" value="<?php echo esc_attr( $item['qty'] ); ?>" min="1" step="1" data-key="<?php echo esc_attr( $key ); ?>" />
								</td>
								<td class="ers-col-total" data-label="<?php esc_attr_e( 'Total', 'ers' ); ?>">
									<?php echo wp_kses_post( ERS_Formatting::price( $item['line_total'] ) ); ?>
								</td>
								<td class="ers-col-remove">
									<button type="button" class="ers-cart-remove" data-key="<?php echo esc_attr( $key ); ?>" aria-label="<?php esc_attr_e( 'Remove item', 'ers' ); ?>">&times;</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<aside class="ers-cart-summary">
				<h2><?php esc_html_e( 'Order Summary', 'ers' ); ?></h2>
				<div class="ers-summary-line">
					<span><?php esc_html_e( 'Subtotal', 'ers' ); ?></span>
					<span><?php echo wp_kses_post( ERS_Formatting::price( $totals['subtotal'] ) ); ?></span>
				</div>
				<?php if ( $totals['tax'] > 0 ) : ?>
					<div class="ers-summary-line">
						<span><?php esc_html_e( 'Tax', 'ers' ); ?></span>
						<span><?php echo wp_kses_post( ERS_Formatting::price( $totals['tax'] ) ); ?></span>
					</div>
				<?php endif; ?>
				<?php if ( $totals['deposit'] > 0 ) : ?>
					<div class="ers-summary-line">
						<span><?php esc_html_e( 'Refundable deposit', 'ers' ); ?></span>
						<span><?php echo wp_kses_post( ERS_Formatting::price( $totals['deposit'] ) ); ?></span>
					</div>
				<?php endif; ?>
				<div class="ers-summary-line ers-summary-total">
					<span><?php esc_html_e( 'Total', 'ers' ); ?></span>
					<span><?php echo wp_kses_post( ERS_Formatting::price( $totals['total'] ) ); ?></span>
				</div>
				<a class="ers-btn ers-btn-cta ers-btn-block" href="<?php echo esc_url( $cart->get_checkout_url() ); ?>">
					<?php esc_html_e( 'Proceed to Checkout', 'ers' ); ?>
				</a>
			</aside>
		</div>
	<?php endif; ?>
</div>
