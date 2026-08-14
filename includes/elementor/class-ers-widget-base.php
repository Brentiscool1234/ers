<?php
/**
 * Shared base class for ERS Elementor widgets.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Class ERS_Widget_Base
 */
abstract class ERS_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Widget category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'ers' );
	}

	/**
	 * Keywords for the widget search.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'rental', 'party', 'ers', 'shop', 'store', 'cart' );
	}
}
