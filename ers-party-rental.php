<?php
/**
 * Plugin Name:       ERS – Party Rental
 * Plugin URI:        https://github.com/Brentiscool1234/ers
 * Description:        A complete party & event rental store for WordPress: rental products, categories, cart, Stripe checkout, and Elementor widgets. Automatically creates a page for every product and every category.
 * Version:           1.0.0
 * Author:            ERS
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ers
 * Requires PHP:      7.4
 * Requires at least: 5.8
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

/**
 * Core constants.
 */
define( 'ERS_VERSION', '1.0.0' );
define( 'ERS_PLUGIN_FILE', __FILE__ );
define( 'ERS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ERS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ERS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Simple PSR-ish autoloader for the ERS_ prefixed classes.
 *
 * @param string $class Class name being requested.
 */
spl_autoload_register(
	function ( $class ) {
		if ( 0 !== strpos( $class, 'ERS_' ) ) {
			return;
		}
		// ERS_Stripe_Gateway -> class-ers-stripe-gateway.php
		$filename = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

		$candidates = array(
			ERS_PLUGIN_DIR . 'includes/' . $filename,
			ERS_PLUGIN_DIR . 'includes/elementor/' . $filename,
		);
		foreach ( $candidates as $file ) {
			if ( file_exists( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);

require_once ERS_PLUGIN_DIR . 'includes/class-ers-plugin.php';

/**
 * Accessor for the main plugin instance.
 *
 * @return ERS_Plugin
 */
function ers_plugin() {
	return ERS_Plugin::instance();
}

// Kick everything off once all plugins are available.
add_action( 'plugins_loaded', array( 'ERS_Plugin', 'instance' ), 5 );

/**
 * Activation: register rewrite rules, create default pages, flush.
 */
function ers_activate() {
	require_once ERS_PLUGIN_DIR . 'includes/class-ers-install.php';
	ERS_Install::activate();
}
register_activation_hook( __FILE__, 'ers_activate' );

/**
 * Deactivation: flush rewrite rules.
 */
function ers_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ers_deactivate' );
