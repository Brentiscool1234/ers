<?php
/**
 * Main plugin orchestrator.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Plugin
 *
 * Wires all the sub-components together.
 */
final class ERS_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var ERS_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Component instances, keyed by name.
	 *
	 * @var array
	 */
	private $components = array();

	/**
	 * Get the singleton instance.
	 *
	 * @return ERS_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	/**
	 * Private constructor (use ::instance()).
	 */
	private function __construct() {}

	/**
	 * Load text domain and instantiate components.
	 */
	private function init() {
		load_plugin_textdomain( 'ers', false, dirname( ERS_PLUGIN_BASENAME ) . '/languages' );

		// Core data + routing.
		$this->components['post_types'] = new ERS_Post_Types();
		$this->components['templates']  = new ERS_Templates();

		// Store logic.
		$this->components['cart']      = new ERS_Cart();
		$this->components['shortcodes'] = new ERS_Shortcodes();
		$this->components['ajax']      = new ERS_Ajax();
		$this->components['checkout']  = new ERS_Checkout();
		$this->components['assets']    = new ERS_Assets();

		// Admin.
		if ( is_admin() ) {
			$this->components['settings'] = new ERS_Settings();
			$this->components['admin']    = new ERS_Admin();
		}

		// Elementor integration. The class only binds to elementor/* hooks,
		// which fire exclusively when Elementor itself is active, so it is
		// safe to instantiate unconditionally.
		$this->components['elementor'] = new ERS_Elementor();

		do_action( 'ers_loaded', $this );
	}

	/**
	 * Fetch a component instance.
	 *
	 * @param string $key Component key.
	 * @return mixed|null
	 */
	public function get( $key ) {
		return isset( $this->components[ $key ] ) ? $this->components[ $key ] : null;
	}

	/**
	 * Convenience accessor for the cart component.
	 *
	 * @return ERS_Cart
	 */
	public function cart() {
		return $this->components['cart'];
	}
}
