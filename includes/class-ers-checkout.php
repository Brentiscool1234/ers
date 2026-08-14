<?php
/**
 * Checkout controller: renders the checkout, creates Stripe PaymentIntents,
 * and records orders.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Checkout
 */
class ERS_Checkout {

	/**
	 * Cart accessor.
	 *
	 * @return ERS_Cart
	 */
	protected function cart() {
		return ers_plugin()->cart();
	}

	/**
	 * Render the checkout page.
	 */
	public function render() {
		$cart = $this->cart();

		if ( $cart->is_empty() ) {
			ERS_Templates::part( 'checkout-empty.php', array( 'cart' => $cart ) );
			return;
		}

		$gateway = new ERS_Stripe_Gateway();
		ERS_Templates::part(
			'checkout.php',
			array(
				'cart'       => $cart,
				'configured' => $gateway->is_configured(),
			)
		);
	}

	/**
	 * Collect + sanitize the billing fields from the request.
	 *
	 * @return array
	 */
	protected function get_billing_from_request() {
		$fields = array( 'first_name', 'last_name', 'email', 'phone', 'address', 'city', 'state', 'postcode', 'notes' );
		$billing = array();
		foreach ( $fields as $field ) {
			$raw = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
			if ( 'email' === $field ) {
				$billing[ $field ] = sanitize_email( $raw );
			} elseif ( 'notes' === $field ) {
				$billing[ $field ] = sanitize_textarea_field( $raw );
			} else {
				$billing[ $field ] = sanitize_text_field( $raw );
			}
		}
		return $billing;
	}

	/**
	 * Validate required billing fields.
	 *
	 * @param array $billing Billing data.
	 * @return true|WP_Error
	 */
	protected function validate_billing( $billing ) {
		if ( empty( $billing['first_name'] ) || empty( $billing['last_name'] ) ) {
			return new WP_Error( 'ers_name_required', __( 'Please enter your first and last name.', 'ers' ) );
		}
		if ( empty( $billing['email'] ) || ! is_email( $billing['email'] ) ) {
			return new WP_Error( 'ers_email_required', __( 'Please enter a valid email address.', 'ers' ) );
		}
		if ( empty( $billing['phone'] ) ) {
			return new WP_Error( 'ers_phone_required', __( 'Please enter a phone number so we can confirm your booking.', 'ers' ) );
		}
		return true;
	}

	/**
	 * AJAX: create a Stripe PaymentIntent for the current cart.
	 */
	public function ajax_create_payment_intent() {
		$cart = $this->cart();

		if ( $cart->is_empty() ) {
			wp_send_json_error( array( 'message' => __( 'Your cart is empty.', 'ers' ) ) );
		}

		$billing  = $this->get_billing_from_request();
		$validated = $this->validate_billing( $billing );
		if ( is_wp_error( $validated ) ) {
			wp_send_json_error( array( 'message' => $validated->get_error_message() ) );
		}

		$gateway = new ERS_Stripe_Gateway();
		if ( ! $gateway->is_configured() ) {
			wp_send_json_error( array( 'message' => __( 'Online payments are not available yet. Please contact us to book.', 'ers' ) ) );
		}

		$totals = $cart->get_totals();
		$cents  = ERS_Formatting::to_cents( $totals['total'] );

		if ( $cents < 1 ) {
			wp_send_json_error( array( 'message' => __( 'The order total is invalid.', 'ers' ) ) );
		}

		$intent = $gateway->create_payment_intent(
			$cents,
			ERS_Formatting::currency_code(),
			array(
				'ers_customer' => $billing['first_name'] . ' ' . $billing['last_name'],
				'ers_email'    => $billing['email'],
				'ers_items'    => (string) $cart->get_count(),
			),
			sprintf(
				/* translators: %s: site name */
				__( 'Rental order from %s', 'ers' ),
				get_bloginfo( 'name' )
			)
		);

		if ( is_wp_error( $intent ) ) {
			wp_send_json_error( array( 'message' => $intent->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'client_secret'   => $intent['client_secret'],
				'intent_id'       => $intent['id'],
				'publishable_key' => ERS_Settings::stripe_publishable_key(),
			)
		);
	}

	/**
	 * AJAX: record the order after Stripe confirms payment.
	 */
	public function ajax_place_order() {
		$cart = $this->cart();

		if ( $cart->is_empty() ) {
			wp_send_json_error( array( 'message' => __( 'Your cart is empty.', 'ers' ) ) );
		}

		$intent_id = isset( $_POST['intent_id'] ) ? sanitize_text_field( wp_unslash( $_POST['intent_id'] ) ) : '';
		if ( ! $intent_id ) {
			wp_send_json_error( array( 'message' => __( 'Missing payment reference.', 'ers' ) ) );
		}

		$billing  = $this->get_billing_from_request();
		$validated = $this->validate_billing( $billing );
		if ( is_wp_error( $validated ) ) {
			wp_send_json_error( array( 'message' => $validated->get_error_message() ) );
		}

		// Verify the payment actually succeeded with Stripe.
		$gateway = new ERS_Stripe_Gateway();
		$intent  = $gateway->retrieve_payment_intent( $intent_id );
		if ( is_wp_error( $intent ) ) {
			wp_send_json_error( array( 'message' => $intent->get_error_message() ) );
		}
		if ( empty( $intent['status'] ) || 'succeeded' !== $intent['status'] ) {
			wp_send_json_error( array( 'message' => __( 'Payment has not been completed.', 'ers' ) ) );
		}

		// Idempotency: if this payment already produced an order, reuse it.
		$existing = $this->find_order_by_intent( $intent['id'] );
		if ( $existing ) {
			$cart->clear();
			wp_send_json_success(
				array(
					'order_id'     => $existing,
					'redirect_url' => $this->get_thank_you_url( $existing ),
				)
			);
		}

		$order_id = $this->create_order( $billing, $intent );
		if ( is_wp_error( $order_id ) ) {
			wp_send_json_error( array( 'message' => $order_id->get_error_message() ) );
		}

		// Success: empty the cart and hand back the confirmation URL.
		$cart->clear();

		wp_send_json_success(
			array(
				'order_id'     => $order_id,
				'redirect_url' => $this->get_thank_you_url( $order_id ),
			)
		);
	}

	/**
	 * Create an ers_order post from the cart + billing + Stripe intent.
	 *
	 * @param array $billing Billing data.
	 * @param array $intent  Stripe PaymentIntent.
	 * @return int|WP_Error
	 */
	protected function create_order( $billing, $intent ) {
		$cart   = $this->cart();
		$totals = $cart->get_totals();

		$order_number = 'R' . gmdate( 'Ymd' ) . '-' . strtoupper( wp_generate_password( 5, false, false ) );

		$order_id = wp_insert_post(
			array(
				'post_type'   => ERS_Post_Types::ORDER,
				'post_status' => 'publish',
				'post_title'  => sprintf(
					/* translators: 1: order number, 2: customer name */
					__( 'Order %1$s — %2$s', 'ers' ),
					$order_number,
					$billing['first_name'] . ' ' . $billing['last_name']
				),
			),
			true
		);

		if ( is_wp_error( $order_id ) ) {
			return $order_id;
		}

		// Snapshot line items so the order is immutable even if products change.
		$lines = array();
		foreach ( $cart->get_items() as $item ) {
			$lines[] = array(
				'product_id' => $item['product_id'],
				'name'       => $item['name'],
				'qty'        => $item['qty'],
				'start'      => $item['start'],
				'end'        => $item['end'],
				'duration'   => $item['duration'],
				'rate_unit'  => $item['rate_unit'],
				'unit_price' => $item['unit_price'],
				'deposit'    => $item['deposit'],
				'line_total' => $item['line_total'],
			);
		}

		$meta = array(
			'_ers_order_number'   => $order_number,
			'_ers_status'         => 'paid',
			'_ers_customer_name'  => $billing['first_name'] . ' ' . $billing['last_name'],
			'_ers_customer_email' => $billing['email'],
			'_ers_customer_phone' => $billing['phone'],
			'_ers_billing'        => $billing,
			'_ers_items'          => $lines,
			'_ers_subtotal'       => $totals['subtotal'],
			'_ers_tax'            => $totals['tax'],
			'_ers_deposit_total'  => $totals['deposit'],
			'_ers_total'          => isset( $intent['amount'] ) ? ( $intent['amount'] / 100 ) : $totals['total'],
			'_ers_currency'       => ERS_Formatting::currency_code(),
			'_ers_stripe_intent'  => $intent['id'],
			'_ers_paid_at'        => current_time( 'mysql' ),
		);
		foreach ( $meta as $key => $value ) {
			update_post_meta( $order_id, $key, $value );
		}

		do_action( 'ers_order_created', $order_id, $billing, $lines, $intent );

		$this->send_emails( $order_id, $billing, $order_number );

		return $order_id;
	}

	/**
	 * Send confirmation emails to the customer and the store admin.
	 *
	 * @param int    $order_id     Order ID.
	 * @param array  $billing      Billing data.
	 * @param string $order_number Order number.
	 */
	protected function send_emails( $order_id, $billing, $order_number ) {
		$total   = ERS_Formatting::price( (float) get_post_meta( $order_id, '_ers_total', true ) );
		$blog    = get_bloginfo( 'name' );
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		// Customer.
		$subject = sprintf( __( 'Your rental order %s is confirmed', 'ers' ), $order_number );
		$body    = sprintf(
			'<p>%s</p><p>%s <strong>%s</strong></p><p>%s <strong>%s</strong></p>',
			esc_html__( 'Thank you for your booking! We have received your payment and your order is confirmed.', 'ers' ),
			esc_html__( 'Order number:', 'ers' ),
			esc_html( $order_number ),
			esc_html__( 'Total paid:', 'ers' ),
			esc_html( wp_strip_all_tags( $total ) )
		);
		if ( $billing['email'] ) {
			wp_mail( $billing['email'], $subject, $body, $headers );
		}

		// Admin.
		$admin_subject = sprintf( __( '[%1$s] New rental order %2$s', 'ers' ), $blog, $order_number );
		$admin_body    = sprintf(
			'<p>%s</p><p>%s %s (%s, %s)</p><p><a href="%s">%s</a></p>',
			esc_html__( 'A new rental order has been placed and paid.', 'ers' ),
			esc_html__( 'Customer:', 'ers' ),
			esc_html( $billing['first_name'] . ' ' . $billing['last_name'] ),
			esc_html( $billing['email'] ),
			esc_html( $billing['phone'] ),
			esc_url( get_edit_post_link( $order_id, 'raw' ) ),
			esc_html__( 'View order in dashboard', 'ers' )
		);
		wp_mail( get_option( 'admin_email' ), $admin_subject, $admin_body, $headers );
	}

	/**
	 * Find an existing order created from a given Stripe PaymentIntent.
	 *
	 * @param string $intent_id Intent ID.
	 * @return int Order ID or 0.
	 */
	protected function find_order_by_intent( $intent_id ) {
		$found = get_posts(
			array(
				'post_type'      => ERS_Post_Types::ORDER,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_ers_stripe_intent', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => sanitize_text_field( $intent_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Build the thank-you URL for an order.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	public function get_thank_you_url( $order_id ) {
		$page_id = absint( ERS_Settings::get( 'thank_you_page_id', 0 ) );
		$base    = $page_id ? get_permalink( $page_id ) : $this->cart()->get_checkout_url();
		return add_query_arg(
			array(
				'ers_order' => $order_id,
				'key'       => get_post_meta( $order_id, '_ers_order_number', true ),
			),
			$base
		);
	}
}
