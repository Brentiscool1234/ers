<?php
/**
 * Elementor widget: Rental Products grid.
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
 * Class ERS_Widget_Products
 */
class ERS_Widget_Products extends ERS_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ers_products';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Rental Products', 'ers' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products-grid';
	}

	/**
	 * Register controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'content',
			array(
				'label' => __( 'Products', 'ers' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Number of products', 'ers' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 12,
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'ers' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
			)
		);

		$this->add_control(
			'category',
			array(
				'label'       => __( 'Category', 'ers' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_category_options(),
				'label_block' => true,
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order by', 'ers' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'       => __( 'Newest', 'ers' ),
					'title'      => __( 'Title', 'ers' ),
					'menu_order' => __( 'Manual (menu order)', 'ers' ),
					'rand'       => __( 'Random', 'ers' ),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Category term options for the SELECT2 control.
	 *
	 * @return array
	 */
	protected function get_category_options() {
		$options = array();
		$terms   = get_terms(
			array(
				'taxonomy'   => ERS_Post_Types::CATEGORY,
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}
		return $options;
	}

	/**
	 * Render.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$category = '';
		if ( ! empty( $settings['category'] ) ) {
			$category = is_array( $settings['category'] ) ? implode( ',', $settings['category'] ) : $settings['category'];
		}

		echo do_shortcode(
			sprintf(
				'[ers_products count="%d" columns="%s" category="%s" orderby="%s"]',
				absint( $settings['count'] ),
				esc_attr( $settings['columns'] ),
				esc_attr( $category ),
				esc_attr( $settings['orderby'] )
			)
		);
	}
}
