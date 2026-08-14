<?php
/**
 * Uninstall cleanup.
 *
 * Removes plugin settings. Rental products, categories and orders are user
 * content and are intentionally left untouched.
 *
 * @package ERS
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'ers_settings' );
