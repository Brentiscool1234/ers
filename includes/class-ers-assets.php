<?php
/**
 * Frontend asset registration + JS config.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Assets
 */
class ERS_Assets {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register (but not necessarily enqueue) all handles.
	 */
	public function register() {
		wp_register_style( 'ers-frontend', ERS_PLUGIN_URL . 'assets/css/frontend.css', array(), ERS_VERSION );

		wp_register_script( 'ers-stripe-js', 'https://js.stripe.com/v3/', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

		wp_register_script( 'ers-frontend', ERS_PLUGIN_URL . 'assets/js/frontend.js', array(), ERS_VERSION, true );

		wp_register_script( 'ers-checkout', ERS_PLUGIN_URL . 'assets/js/checkout.js', array( 'ers-stripe-js' ), ERS_VERSION, true );
	}

	/**
	 * Enqueue on the frontend.
	 */
	public function enqueue() {
		wp_enqueue_style( 'ers-frontend' );
		wp_enqueue_script( 'ers-frontend' );

		wp_localize_script(
			'ers-frontend',
			'ERS',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'ers_ajax' ),
				'cartUrl'  => ers_plugin()->cart()->get_cart_url(),
				'checkoutUrl' => ers_plugin()->cart()->get_checkout_url(),
				'i18n'     => array(
					'added'     => __( 'Added to cart', 'ers' ),
					'adding'    => __( 'Adding…', 'ers' ),
					'addToCart' => __( 'Add to Cart', 'ers' ),
					'error'     => __( 'Something went wrong. Please try again.', 'ers' ),
				),
			)
		);

		// Load Stripe + checkout JS only on the checkout page.
		if ( $this->is_checkout_page() ) {
			wp_enqueue_script( 'ers-stripe-js' );
			wp_enqueue_script( 'ers-checkout' );
		}
	}

	/**
	 * Are we on the configured checkout page?
	 *
	 * @return bool
	 */
	protected function is_checkout_page() {
		$checkout_id = absint( ERS_Settings::get( 'checkout_page_id', 0 ) );
		if ( $checkout_id && is_page( $checkout_id ) ) {
			return true;
		}
		// Fallback: any page containing the checkout shortcode.
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && has_shortcode( $post->post_content, 'ers_checkout' ) ) {
				return true;
			}
		}
		return false;
	}
}
