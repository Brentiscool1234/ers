<?php
/**
 * Minimal Stripe REST client.
 *
 * Talks to the Stripe API directly over HTTPS using wp_remote_post so the
 * plugin has zero Composer dependencies. Only the endpoints we need
 * (PaymentIntents create/retrieve) are implemented.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Stripe_Gateway
 */
class ERS_Stripe_Gateway {

	const API_BASE = 'https://api.stripe.com/v1';

	/**
	 * Secret API key.
	 *
	 * @var string
	 */
	protected $secret_key;

	/**
	 * Constructor.
	 *
	 * @param string $secret_key Stripe secret key. Defaults to the configured key.
	 */
	public function __construct( $secret_key = '' ) {
		$this->secret_key = $secret_key ? $secret_key : ERS_Settings::stripe_secret_key();
	}

	/**
	 * Whether the gateway is configured with keys.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return ! empty( $this->secret_key ) && ! empty( ERS_Settings::stripe_publishable_key() );
	}

	/**
	 * Perform a Stripe API request.
	 *
	 * @param string $method   HTTP method.
	 * @param string $endpoint Endpoint path (e.g. /payment_intents).
	 * @param array  $body     Request body (form-encoded).
	 * @return array|WP_Error
	 */
	protected function request( $method, $endpoint, $body = array() ) {
		if ( empty( $this->secret_key ) ) {
			return new WP_Error( 'ers_stripe_no_key', __( 'Stripe is not configured. Please add your API keys in Party Rental → Settings.', 'ers' ) );
		}

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 45,
			'headers' => array(
				'Authorization'   => 'Bearer ' . $this->secret_key,
				'Content-Type'    => 'application/x-www-form-urlencoded',
				'Stripe-Version'  => '2023-10-16',
			),
		);

		if ( ! empty( $body ) ) {
			$args['body'] = $this->build_query( $body );
		}

		$response = wp_remote_request( self::API_BASE . $endpoint, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 200 && $code < 300 ) {
			return is_array( $data ) ? $data : array();
		}

		$message = isset( $data['error']['message'] ) ? $data['error']['message'] : __( 'Payment could not be processed. Please try again.', 'ers' );
		return new WP_Error( 'ers_stripe_error', $message, array( 'status' => $code ) );
	}

	/**
	 * Build a nested form-encoded query string (Stripe expects bracketed keys).
	 *
	 * @param array  $data   Data.
	 * @param string $prefix Key prefix (used in recursion).
	 * @return string
	 */
	protected function build_query( $data, $prefix = '' ) {
		$pairs = array();
		foreach ( $data as $key => $value ) {
			$full_key = $prefix ? $prefix . '[' . $key . ']' : $key;
			if ( is_array( $value ) ) {
				$pairs[] = $this->build_query( $value, $full_key );
			} else {
				$pairs[] = rawurlencode( $full_key ) . '=' . rawurlencode( $value );
			}
		}
		return implode( '&', array_filter( $pairs ) );
	}

	/**
	 * Create a PaymentIntent.
	 *
	 * @param int    $amount_cents Amount in the smallest currency unit.
	 * @param string $currency     Currency code.
	 * @param array  $metadata     Metadata to attach.
	 * @param string $description  Description.
	 * @return array|WP_Error
	 */
	public function create_payment_intent( $amount_cents, $currency, $metadata = array(), $description = '' ) {
		$body = array(
			'amount'                    => (int) $amount_cents,
			'currency'                  => strtolower( $currency ),
			'automatic_payment_methods' => array( 'enabled' => 'true' ),
		);
		if ( $description ) {
			$body['description'] = $description;
		}
		if ( ! empty( $metadata ) ) {
			$body['metadata'] = $metadata;
		}
		return $this->request( 'POST', '/payment_intents', $body );
	}

	/**
	 * Retrieve a PaymentIntent by ID.
	 *
	 * @param string $intent_id Intent ID.
	 * @return array|WP_Error
	 */
	public function retrieve_payment_intent( $intent_id ) {
		$intent_id = sanitize_text_field( $intent_id );
		return $this->request( 'GET', '/payment_intents/' . rawurlencode( $intent_id ) );
	}
}
