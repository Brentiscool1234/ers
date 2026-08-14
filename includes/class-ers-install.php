<?php
/**
 * Activation installer.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Install
 */
class ERS_Install {

	/**
	 * Run on plugin activation.
	 */
	public static function activate() {
		// Ensure CPTs/taxonomies exist so rewrite rules are generated.
		$post_types = new ERS_Post_Types();
		$post_types->register_taxonomies();
		$post_types->register_post_types();

		self::create_pages();

		flush_rewrite_rules();
	}

	/**
	 * Create the store pages (cart, checkout, thank you, shop) and store their
	 * IDs in settings, if they do not already exist.
	 */
	protected static function create_pages() {
		$settings = ERS_Settings::all();

		$pages = array(
			'cart_page_id'      => array(
				'title'   => __( 'Cart', 'ers' ),
				'content' => '<!-- wp:shortcode -->[ers_cart]<!-- /wp:shortcode -->',
			),
			'checkout_page_id'  => array(
				'title'   => __( 'Checkout', 'ers' ),
				'content' => '<!-- wp:shortcode -->[ers_checkout]<!-- /wp:shortcode -->',
			),
			'thank_you_page_id' => array(
				'title'   => __( 'Order Received', 'ers' ),
				'content' => '<!-- wp:shortcode -->[ers_checkout]<!-- /wp:shortcode -->',
			),
			'shop_page_id'      => array(
				'title'   => __( 'Rentals', 'ers' ),
				'content' => '<!-- wp:shortcode -->[ers_products count="24" columns="3"]<!-- /wp:shortcode -->',
			),
		);

		foreach ( $pages as $key => $data ) {
			// Skip if a valid page is already stored.
			if ( ! empty( $settings[ $key ] ) && get_post( $settings[ $key ] ) ) {
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_title'   => $data['title'],
					'post_content' => $data['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);

			if ( $page_id && ! is_wp_error( $page_id ) ) {
				$settings[ $key ] = $page_id;
			}
		}

		update_option( ERS_Settings::OPTION_KEY, $settings );
	}
}
