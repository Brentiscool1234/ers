<?php
/**
 * Checkout page.
 *
 * Handles three states in one template:
 *  1. Order-received confirmation (when ?ers_order= is present).
 *  2. The checkout form + Stripe payment element.
 *  3. A notice if Stripe is not configured.
 *
 * Expected vars: $cart (ERS_Cart), $configured (bool).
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

// State 1: order confirmation.
$order_id = isset( $_GET['ers_order'] ) ? absint( $_GET['ers_order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( $order_id ) {
	$order = get_post( $order_id );
	$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $order && ERS_Post_Types::ORDER === $order->post_type && hash_equals( (string) get_post_meta( $order_id, '_ers_order_number', true ), $key ) ) {
		ERS_Templates::part( 'order-received.php', array( 'order_id' => $order_id ) );
		return;
	}
}

$items  = $cart->get_items();
$totals = $cart->get_totals();
?>
<div class="ers-store ers-checkout-page" data-ers-checkout>

	<h1 class="ers-checkout-title"><?php esc_html_e( 'Checkout', 'ers' ); ?></h1>

	<?php if ( ! $configured ) : ?>
		<div class="ers-notice ers-notice-warning">
			<?php esc_html_e( 'Online payment is not available at the moment. Please contact us to complete your booking.', 'ers' ); ?>
		</div>
	<?php endif; ?>

	<form id="ers-checkout-form" class="ers-checkout-layout" novalidate>

		<div class="ers-checkout-main">
			<section class="ers-checkout-section">
				<h2><?php esc_html_e( 'Your Details', 'ers' ); ?></h2>
				<div class="ers-field-grid">
					<label class="ers-field">
						<span><?php esc_html_e( 'First name', 'ers' ); ?> *</span>
						<input type="text" name="first_name" class="ers-input" required autocomplete="given-name" />
					</label>
					<label class="ers-field">
						<span><?php esc_html_e( 'Last name', 'ers' ); ?> *</span>
						<input type="text" name="last_name" class="ers-input" required autocomplete="family-name" />
					</label>
					<label class="ers-field">
						<span><?php esc_html_e( 'Email', 'ers' ); ?> *</span>
						<input type="email" name="email" class="ers-input" required autocomplete="email" />
					</label>
					<label class="ers-field">
						<span><?php esc_html_e( 'Phone', 'ers' ); ?> *</span>
						<input type="tel" name="phone" class="ers-input" required autocomplete="tel" />
					</label>
				</div>
			</section>

			<section class="ers-checkout-section">
				<h2><?php esc_html_e( 'Event / Delivery Address', 'ers' ); ?></h2>
				<div class="ers-field-grid">
					<label class="ers-field ers-field-full">
						<span><?php esc_html_e( 'Street address', 'ers' ); ?></span>
						<input type="text" name="address" class="ers-input" autocomplete="street-address" />
					</label>
					<label class="ers-field">
						<span><?php esc_html_e( 'City', 'ers' ); ?></span>
						<input type="text" name="city" class="ers-input" autocomplete="address-level2" />
					</label>
					<label class="ers-field">
						<span><?php esc_html_e( 'State', 'ers' ); ?></span>
						<input type="text" name="state" class="ers-input" autocomplete="address-level1" />
					</label>
					<label class="ers-field">
						<span><?php esc_html_e( 'ZIP / Postcode', 'ers' ); ?></span>
						<input type="text" name="postcode" class="ers-input" autocomplete="postal-code" />
					</label>
					<label class="ers-field ers-field-full">
						<span><?php esc_html_e( 'Notes for your event (optional)', 'ers' ); ?></span>
						<textarea name="notes" class="ers-input" rows="3"></textarea>
					</label>
				</div>
			</section>

			<section class="ers-checkout-section">
				<h2><?php esc_html_e( 'Payment', 'ers' ); ?></h2>
				<div id="ers-payment-element">
					<!-- Stripe Payment Element is mounted here. -->
					<div class="ers-payment-placeholder"><?php esc_html_e( 'Enter your details above to load secure payment.', 'ers' ); ?></div>
				</div>
				<p class="ers-secure-note">
					<?php esc_html_e( 'Payments are securely processed by Stripe. We never see your card details.', 'ers' ); ?>
				</p>
			</section>
		</div>

		<aside class="ers-checkout-summary">
			<h2><?php esc_html_e( 'Order Summary', 'ers' ); ?></h2>
			<ul class="ers-summary-items">
				<?php foreach ( $items as $item ) : ?>
					<li>
						<span class="ers-summary-item-name">
							<?php echo esc_html( $item['name'] ); ?>
							<em>&times; <?php echo esc_html( $item['qty'] ); ?></em>
							<?php if ( ! empty( $item['start'] ) ) : ?>
								<small><?php echo esc_html( $item['start'] . ' → ' . $item['end'] ); ?></small>
							<?php endif; ?>
						</span>
						<span class="ers-summary-item-price"><?php echo wp_kses_post( ERS_Formatting::price( $item['line_total'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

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
				<span><?php esc_html_e( 'Total due', 'ers' ); ?></span>
				<span><?php echo wp_kses_post( ERS_Formatting::price( $totals['total'] ) ); ?></span>
			</div>

			<button type="submit" id="ers-place-order" class="ers-btn ers-btn-cta ers-btn-block" <?php disabled( ! $configured ); ?>>
				<span class="ers-btn-text"><?php esc_html_e( 'Pay & Book Now', 'ers' ); ?></span>
				<span class="ers-btn-spinner" hidden></span>
			</button>

			<p class="ers-checkout-error" role="alert" aria-live="assertive"></p>
		</aside>
	</form>
</div>
