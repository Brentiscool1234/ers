<?php
/**
 * Shortcodes. These double as the render callbacks used by the Elementor
 * widgets, so all store UI has a single source of truth.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Shortcodes
 */
class ERS_Shortcodes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'ers_products', array( $this, 'products' ) );
		add_shortcode( 'ers_categories', array( $this, 'categories' ) );
		add_shortcode( 'ers_add_to_cart', array( $this, 'add_to_cart' ) );
		add_shortcode( 'ers_cart_icon', array( $this, 'cart_icon' ) );
		add_shortcode( 'ers_cart', array( $this, 'cart' ) );
		add_shortcode( 'ers_checkout', array( $this, 'checkout' ) );
	}

	/**
	 * Grid of rental products.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function products( $atts ) {
		$atts = shortcode_atts(
			array(
				'count'    => 12,
				'columns'  => 3,
				'category' => '',
				'tag'      => '',
				'orderby'  => 'date',
				'order'    => 'DESC',
				'ids'      => '',
			),
			$atts,
			'ers_products'
		);

		$args = array(
			'post_type'      => ERS_Post_Types::PRODUCT,
			'posts_per_page' => intval( $atts['count'] ),
			'orderby'        => sanitize_key( $atts['orderby'] ),
			'order'          => ( 'ASC' === strtoupper( $atts['order'] ) ) ? 'ASC' : 'DESC',
			'post_status'    => 'publish',
		);

		if ( ! empty( $atts['ids'] ) ) {
			$args['post__in'] = array_map( 'absint', explode( ',', $atts['ids'] ) );
			$args['orderby']  = 'post__in';
		}

		$tax_query = array();
		if ( ! empty( $atts['category'] ) ) {
			$tax_query[] = array(
				'taxonomy' => ERS_Post_Types::CATEGORY,
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', explode( ',', $atts['category'] ) ),
			);
		}
		if ( ! empty( $atts['tag'] ) ) {
			$tax_query[] = array(
				'taxonomy' => ERS_Post_Types::TAG,
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', explode( ',', $atts['tag'] ) ),
			);
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$query   = new WP_Query( $args );
		$columns = max( 1, min( 6, intval( $atts['columns'] ) ) );

		ob_start();
		if ( $query->have_posts() ) {
			echo '<div class="ers-products ers-columns-' . esc_attr( $columns ) . '">';
			while ( $query->have_posts() ) {
				$query->the_post();
				ERS_Templates::part( 'content-product-card.php', array( 'product' => ERS_Product::get( get_the_ID() ) ) );
			}
			echo '</div>';
		} else {
			echo '<p class="ers-empty">' . esc_html__( 'No rental products found.', 'ers' ) . '</p>';
		}
		wp_reset_postdata();

		return ob_get_clean();
	}

	/**
	 * Grid of rental categories.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function categories( $atts ) {
		$atts = shortcode_atts(
			array(
				'columns'    => 3,
				'hide_empty' => 'yes',
				'parent'     => '',
				'count'      => 0,
			),
			$atts,
			'ers_categories'
		);

		$args = array(
			'taxonomy'   => ERS_Post_Types::CATEGORY,
			'hide_empty' => ( 'yes' === $atts['hide_empty'] ),
			'number'     => intval( $atts['count'] ),
		);
		if ( '' !== $atts['parent'] ) {
			$args['parent'] = absint( $atts['parent'] );
		}

		$terms   = get_terms( $args );
		$columns = max( 1, min( 6, intval( $atts['columns'] ) ) );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '<p class="ers-empty">' . esc_html__( 'No categories found.', 'ers' ) . '</p>';
		}

		ob_start();
		echo '<div class="ers-categories ers-columns-' . esc_attr( $columns ) . '">';
		foreach ( $terms as $term ) {
			ERS_Templates::part( 'content-category-card.php', array( 'term' => $term ) );
		}
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Add-to-cart (and Book Now) form for a single product.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function add_to_cart( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'        => get_the_ID(),
				'book_now'  => 'yes',
				'show_qty'  => 'yes',
				'label'     => __( 'Add to Cart', 'ers' ),
			),
			$atts,
			'ers_add_to_cart'
		);

		$product = ERS_Product::get( $atts['id'] );
		if ( ! $product ) {
			return '';
		}

		ob_start();
		ERS_Templates::part(
			'form-add-to-cart.php',
			array(
				'product'  => $product,
				'book_now' => ( 'yes' === $atts['book_now'] ),
				'show_qty' => ( 'yes' === $atts['show_qty'] ),
				'label'    => $atts['label'],
			)
		);
		return ob_get_clean();
	}

	/**
	 * The cart icon (with live count) linking to the cart page.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function cart_icon( $atts ) {
		$atts = shortcode_atts(
			array(
				'show_total' => 'no',
			),
			$atts,
			'ers_cart_icon'
		);

		$cart = ers_plugin()->cart();
		ob_start();
		ERS_Templates::part(
			'cart-icon.php',
			array(
				'cart'       => $cart,
				'show_total' => ( 'yes' === $atts['show_total'] ),
			)
		);
		return ob_get_clean();
	}

	/**
	 * The full cart page.
	 *
	 * @return string
	 */
	public function cart() {
		ob_start();
		ERS_Templates::part( 'cart.php', array( 'cart' => ers_plugin()->cart() ) );
		return ob_get_clean();
	}

	/**
	 * The checkout page.
	 *
	 * @return string
	 */
	public function checkout() {
		ob_start();
		ers_plugin()->get( 'checkout' )->render();
		return ob_get_clean();
	}
}
