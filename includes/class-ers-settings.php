<?php
/**
 * Settings: admin UI + static option accessors.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Settings
 */
class ERS_Settings {

	const OPTION_KEY = 'ers_settings';

	/**
	 * Hook into admin.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'test_mode'             => 'yes',
			'stripe_test_pk'        => '',
			'stripe_test_sk'        => '',
			'stripe_live_pk'        => '',
			'stripe_live_sk'        => '',
			'currency'              => 'USD',
			'currency_symbol'       => '$',
			'price_suffix'          => '/ day',
			'require_dates'         => 'yes',
			'deposit_enabled'       => 'no',
			'deposit_percent'       => 25,
			'tax_percent'           => 0,
			'cart_page_id'          => 0,
			'checkout_page_id'      => 0,
			'thank_you_page_id'     => 0,
			'shop_page_id'          => 0,
		);
	}

	/**
	 * Get the full settings array merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		if ( isset( $all[ $key ] ) && '' !== $all[ $key ] ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Are we in Stripe test mode?
	 *
	 * @return bool
	 */
	public static function is_test_mode() {
		return 'yes' === self::get( 'test_mode', 'yes' );
	}

	/**
	 * Active publishable key based on mode.
	 *
	 * @return string
	 */
	public static function stripe_publishable_key() {
		return self::is_test_mode() ? self::get( 'stripe_test_pk', '' ) : self::get( 'stripe_live_pk', '' );
	}

	/**
	 * Active secret key based on mode.
	 *
	 * @return string
	 */
	public static function stripe_secret_key() {
		return self::is_test_mode() ? self::get( 'stripe_test_sk', '' ) : self::get( 'stripe_live_sk', '' );
	}

	/**
	 * Register the settings screen as a submenu under the Party Rental
	 * (product) menu created by the custom post type.
	 */
	public function register_menu() {
		add_submenu_page(
			'edit.php?post_type=' . ERS_Post_Types::PRODUCT,
			__( 'Settings', 'ers' ),
			__( 'Settings', 'ers' ),
			'manage_options',
			'ers-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * URL of the settings screen.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'edit.php?post_type=' . ERS_Post_Types::PRODUCT . '&page=ers-settings' );
	}

	/**
	 * Register the setting + sanitize callback.
	 */
	public function register_settings() {
		register_setting(
			'ers_settings_group',
			self::OPTION_KEY,
			array( $this, 'sanitize' )
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$out = self::all();

		$out['test_mode']       = ( isset( $input['test_mode'] ) && 'yes' === $input['test_mode'] ) ? 'yes' : 'no';
		$out['require_dates']   = ( isset( $input['require_dates'] ) && 'yes' === $input['require_dates'] ) ? 'yes' : 'no';
		$out['deposit_enabled'] = ( isset( $input['deposit_enabled'] ) && 'yes' === $input['deposit_enabled'] ) ? 'yes' : 'no';

		foreach ( array( 'stripe_test_pk', 'stripe_test_sk', 'stripe_live_pk', 'stripe_live_sk' ) as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$out[ $k ] = sanitize_text_field( trim( $input[ $k ] ) );
			}
		}

		$out['currency']        = isset( $input['currency'] ) ? strtoupper( sanitize_text_field( $input['currency'] ) ) : 'USD';
		$out['currency_symbol'] = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : '$';
		$out['price_suffix']    = isset( $input['price_suffix'] ) ? sanitize_text_field( $input['price_suffix'] ) : '';
		$out['deposit_percent'] = isset( $input['deposit_percent'] ) ? max( 0, min( 100, floatval( $input['deposit_percent'] ) ) ) : 0;
		$out['tax_percent']     = isset( $input['tax_percent'] ) ? max( 0, floatval( $input['tax_percent'] ) ) : 0;

		foreach ( array( 'cart_page_id', 'checkout_page_id', 'thank_you_page_id', 'shop_page_id' ) as $k ) {
			$out[ $k ] = isset( $input[ $k ] ) ? absint( $input[ $k ] ) : 0;
		}

		return $out;
	}

	/**
	 * Render the settings screen.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::all();
		require ERS_PLUGIN_DIR . 'templates/admin/settings-page.php';
	}
}
