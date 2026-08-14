<?php
/**
 * AJAX endpoints for cart + checkout.
 *
 * All endpoints are registered for both logged-in (wp_ajax_) and guest
 * (wp_ajax_nopriv_) visitors and protected by a nonce.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Ajax
 */
class ERS_Ajax {

	/**
	 * Map of action => callback.
	 *
	 * @var array
	 */
	private $actions = array(
		'ers_add_to_cart'          => 'add_to_cart',
		'ers_remove_from_cart'     => 'remove_from_cart',
		'ers_update_qty'           => 'update_qty',
		'ers_get_cart'             => 'get_cart',
		'ers_create_payment_intent' => 'create_payment_intent',
		'ers_place_order'          => 'place_order',
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		foreach ( $this->actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, $method ) );
		}
	}

	/**
	 * Verify the request nonce, dying with JSON on failure.
	 */
	protected function verify() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ers_ajax' ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Please refresh the page and try again.', 'ers' ) ), 403 );
		}
	}

	/**
	 * The cart component.
	 *
	 * @return ERS_Cart
	 */
	protected function cart() {
		return ers_plugin()->cart();
	}

	/**
	 * Standard cart-state payload returned after mutations.
	 *
	 * @param array $extra Extra keys to merge.
	 * @return array
	 */
	protected function cart_response( $extra = array() ) {
		$cart = $this->cart();
		return array_merge(
			array(
				'count'          => $cart->get_count(),
				'totals'         => $cart->get_totals(),
				'total_html'     => ERS_Formatting::price( $cart->get_totals()['total'] ),
				'cart_url'       => $cart->get_cart_url(),
				'checkout_url'   => $cart->get_checkout_url(),
				'fragments'      => array(
					'.ers-cart-count' => (string) $cart->get_count(),
				),
			),
			$extra
		);
	}

	/**
	 * Add to cart.
	 */
	public function add_to_cart() {
		$this->verify();

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$qty        = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1;
		$start      = isset( $_POST['start'] ) ? sanitize_text_field( wp_unslash( $_POST['start'] ) ) : '';
		$end        = isset( $_POST['end'] ) ? sanitize_text_field( wp_unslash( $_POST['end'] ) ) : '';
		$redirect   = isset( $_POST['redirect'] ) ? sanitize_text_field( wp_unslash( $_POST['redirect'] ) ) : '';

		$result = $this->cart()->add( $product_id, $qty, $start, $end );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$extra = array(
			'message' => __( 'Added to your cart.', 'ers' ),
			'key'     => $result['key'],
		);

		// "Book Now" asks to go straight to checkout.
		if ( 'checkout' === $redirect ) {
			$extra['redirect_url'] = $this->cart()->get_checkout_url();
		}

		wp_send_json_success( $this->cart_response( $extra ) );
	}

	/**
	 * Remove from cart.
	 */
	public function remove_from_cart() {
		$this->verify();
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$this->cart()->remove( $key );
		wp_send_json_success( $this->cart_response( array( 'message' => __( 'Item removed.', 'ers' ) ) ) );
	}

	/**
	 * Update line quantity.
	 */
	public function update_qty() {
		$this->verify();
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$qty = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1;
		$this->cart()->set_qty( $key, $qty );
		wp_send_json_success( $this->cart_response() );
	}

	/**
	 * Return current cart state.
	 */
	public function get_cart() {
		$this->verify();
		wp_send_json_success( $this->cart_response() );
	}

	/**
	 * Create a Stripe PaymentIntent for the current cart.
	 */
	public function create_payment_intent() {
		$this->verify();
		ers_plugin()->get( 'checkout' )->ajax_create_payment_intent();
	}

	/**
	 * Finalize the order once payment succeeds.
	 */
	public function place_order() {
		$this->verify();
		ers_plugin()->get( 'checkout' )->ajax_place_order();
	}
}
