<?php
/**
 * Elementor widget: Add to Cart / Book Now.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'ERS_Widget_Base' ) ) {
	return;
}

/**
 * Class ERS_Widget_Add_To_Cart
 */
class ERS_Widget_Add_To_Cart extends ERS_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ers_add_to_cart';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Add to Cart / Book Now', 'ers' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart-medium';
	}

	/**
	 * Register controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'content',
			array(
				'label' => __( 'Add to Cart', 'ers' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product', 'ers' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'options'     => $this->get_product_options(),
				'description' => __( 'Leave empty to use the current product on single product pages.', 'ers' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'book_now',
			array(
				'label'        => __( 'Show "Book Now" button', 'ers' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_qty',
			array(
				'label'        => __( 'Show quantity field', 'ers' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Product options for the control.
	 *
	 * @return array
	 */
	protected function get_product_options() {
		$options  = array( '' => __( '— Current product —', 'ers' ) );
		$products = get_posts(
			array(
				'post_type'      => ERS_Post_Types::PRODUCT,
				'posts_per_page' => 100,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		foreach ( $products as $product ) {
			$options[ $product->ID ] = $product->post_title;
		}
		return $options;
	}

	/**
	 * Render.
	 */
	protected function render() {
		$settings   = $this->get_settings_for_display();
		$product_id = ! empty( $settings['product_id'] ) ? absint( $settings['product_id'] ) : get_the_ID();

		echo do_shortcode(
			sprintf(
				'[ers_add_to_cart id="%d" book_now="%s" show_qty="%s"]',
				$product_id,
				( 'yes' === $settings['book_now'] ) ? 'yes' : 'no',
				( 'yes' === $settings['show_qty'] ) ? 'yes' : 'no'
			)
		);
	}
}
