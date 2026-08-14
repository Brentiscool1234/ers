<?php
/**
 * Miscellaneous admin UI: order detail metabox, product columns, notices.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Admin
 */
class ERS_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'order_meta_boxes' ) );
		add_filter( 'manage_' . ERS_Post_Types::PRODUCT . '_posts_columns', array( $this, 'product_columns' ) );
		add_action( 'manage_' . ERS_Post_Types::PRODUCT . '_posts_custom_column', array( $this, 'product_column_content' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'setup_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	/**
	 * Register the order detail meta box.
	 */
	public function order_meta_boxes() {
		add_meta_box(
			'ers_order_detail',
			__( 'Order Details', 'ers' ),
			array( $this, 'render_order_detail' ),
			ERS_Post_Types::ORDER,
			'normal',
			'high'
		);
	}

	/**
	 * Render order details.
	 *
	 * @param WP_Post $post Order post.
	 */
	public function render_order_detail( $post ) {
		$billing = get_post_meta( $post->ID, '_ers_billing', true );
		$items   = get_post_meta( $post->ID, '_ers_items', true );
		$billing = is_array( $billing ) ? $billing : array();
		$items   = is_array( $items ) ? $items : array();
		require ERS_PLUGIN_DIR . 'templates/admin/order-detail.php';
	}

	/**
	 * Add a Price + Category column to the product list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function product_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$new['ers_price'] = __( 'Price', 'ers' );
				$new['ers_sku']   = __( 'SKU', 'ers' );
			}
			$new[ $key ] = $label;
		}
		return $new;
	}

	/**
	 * Render product column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product ID.
	 */
	public function product_column_content( $column, $post_id ) {
		$product = ERS_Product::get( $post_id );
		if ( ! $product ) {
			return;
		}
		if ( 'ers_price' === $column ) {
			echo wp_kses_post( $product->get_price_html() );
		} elseif ( 'ers_sku' === $column ) {
			echo esc_html( $product->get_sku() ? $product->get_sku() : '—' );
		}
	}

	/**
	 * Nudge the admin to configure Stripe if it is not set up yet.
	 */
	public function setup_notice() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		// Only on our own screens.
		$relevant = ( false !== strpos( $screen->id, 'ers' ) ) || ( isset( $screen->post_type ) && ERS_Post_Types::PRODUCT === $screen->post_type );
		if ( ! $relevant ) {
			return;
		}
		$gateway = new ERS_Stripe_Gateway();
		if ( $gateway->is_configured() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
			esc_html__( 'Party Rental:', 'ers' ),
			esc_html__( 'Add your Stripe API keys to start accepting online payments.', 'ers' ),
			esc_url( ERS_Settings::url() ),
			esc_html__( 'Open settings', 'ers' )
		);
	}

	/**
	 * Enqueue a tiny bit of admin CSS for order status badges.
	 *
	 * @param string $hook Current admin page.
	 */
	public function admin_assets( $hook ) {
		wp_register_style( 'ers-admin', false, array(), ERS_VERSION );
		wp_enqueue_style( 'ers-admin' );
		$css = '.ers-order-status{display:inline-block;padding:2px 8px;border-radius:3px;font-size:12px;background:#eee}.ers-order-status--paid{background:#d1f0d8;color:#0a6b2c}.ers-order-status--pending{background:#fff3cd;color:#7a5b00}.ers-order-detail table{width:100%;border-collapse:collapse}.ers-order-detail th,.ers-order-detail td{text-align:left;padding:8px;border-bottom:1px solid #eee}';
		wp_add_inline_style( 'ers-admin', $css );
	}
}
