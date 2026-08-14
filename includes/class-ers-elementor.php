<?php
/**
 * Elementor integration loader.
 *
 * Registers a dedicated "Party Rental" widget category and a set of widgets
 * that reuse the plugin's shortcode render callbacks. Every method here binds
 * only to `elementor/*` hooks, which fire exclusively when Elementor is
 * active, so the class is inert on sites without Elementor.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Elementor
 */
class ERS_Elementor {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	/**
	 * Register the widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Manager.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'ers',
			array(
				'title' => __( 'Party Rental', 'ers' ),
				'icon'  => 'eicon-cart',
			)
		);
	}

	/**
	 * Register the widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Manager.
	 */
	public function register_widgets( $widgets_manager ) {
		require_once ERS_PLUGIN_DIR . 'includes/elementor/class-ers-widget-base.php';
		require_once ERS_PLUGIN_DIR . 'includes/elementor/class-ers-widget-products.php';
		require_once ERS_PLUGIN_DIR . 'includes/elementor/class-ers-widget-categories.php';
		require_once ERS_PLUGIN_DIR . 'includes/elementor/class-ers-widget-add-to-cart.php';
		require_once ERS_PLUGIN_DIR . 'includes/elementor/class-ers-widget-cart-icon.php';

		$widgets_manager->register( new ERS_Widget_Products() );
		$widgets_manager->register( new ERS_Widget_Categories() );
		$widgets_manager->register( new ERS_Widget_Add_To_Cart() );
		$widgets_manager->register( new ERS_Widget_Cart_Icon() );
	}
}
