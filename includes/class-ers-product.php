<?php
/**
 * Lightweight product model that wraps an ers_product post.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Product
 */
class ERS_Product {

	/**
	 * Post ID.
	 *
	 * @var int
	 */
	public $id;

	/**
	 * Post object.
	 *
	 * @var WP_Post|null
	 */
	protected $post;

	/**
	 * Constructor.
	 *
	 * @param int|WP_Post $product Post ID or object.
	 */
	public function __construct( $product ) {
		if ( $product instanceof WP_Post ) {
			$this->post = $product;
			$this->id   = $product->ID;
		} else {
			$this->id   = absint( $product );
			$this->post = get_post( $this->id );
		}
	}

	/**
	 * Factory helper returning null for invalid products.
	 *
	 * @param int|WP_Post $product Post ID or object.
	 * @return ERS_Product|null
	 */
	public static function get( $product ) {
		$p = new self( $product );
		if ( ! $p->exists() ) {
			return null;
		}
		return $p;
	}

	/**
	 * Whether this is a real, published rental product.
	 *
	 * @return bool
	 */
	public function exists() {
		return $this->post instanceof WP_Post && ERS_Post_Types::PRODUCT === $this->post->post_type;
	}

	/**
	 * Meta getter.
	 *
	 * @param string $key     Meta key (without leading underscore prefix handled here).
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	protected function meta( $key, $default = '' ) {
		$val = get_post_meta( $this->id, '_ers_' . $key, true );
		return ( '' === $val || false === $val ) ? $default : $val;
	}

	/**
	 * Product title.
	 *
	 * @return string
	 */
	public function get_name() {
		return get_the_title( $this->id );
	}

	/**
	 * Permalink.
	 *
	 * @return string
	 */
	public function get_url() {
		return get_permalink( $this->id );
	}

	/**
	 * The regular price.
	 *
	 * @return float
	 */
	public function get_regular_price() {
		return (float) $this->meta( 'price', 0 );
	}

	/**
	 * Sale price, if any.
	 *
	 * @return float
	 */
	public function get_sale_price() {
		return (float) $this->meta( 'sale_price', 0 );
	}

	/**
	 * Effective price (sale if set and lower, else regular).
	 *
	 * @return float
	 */
	public function get_price() {
		$regular = $this->get_regular_price();
		$sale    = $this->get_sale_price();
		if ( $sale > 0 && $sale < $regular ) {
			return $sale;
		}
		return $regular;
	}

	/**
	 * Is the product on sale?
	 *
	 * @return bool
	 */
	public function is_on_sale() {
		$sale = $this->get_sale_price();
		return $sale > 0 && $sale < $this->get_regular_price();
	}

	/**
	 * Unit the rate is charged per (day, hour, week, event).
	 *
	 * @return string
	 */
	public function get_rate_unit() {
		return $this->meta( 'rate_unit', 'day' );
	}

	/**
	 * Human label for the rate unit, e.g. "/ day".
	 *
	 * @return string
	 */
	public function get_rate_label() {
		$unit = $this->get_rate_unit();
		$map  = array(
			'day'   => __( '/ day', 'ers' ),
			'hour'  => __( '/ hour', 'ers' ),
			'week'  => __( '/ week', 'ers' ),
			'event' => __( '/ event', 'ers' ),
		);
		return isset( $map[ $unit ] ) ? $map[ $unit ] : '';
	}

	/**
	 * Minimum rental duration (in the rate unit).
	 *
	 * @return int
	 */
	public function get_min_duration() {
		return max( 1, (int) $this->meta( 'min_days', 1 ) );
	}

	/**
	 * Refundable deposit amount.
	 *
	 * @return float
	 */
	public function get_deposit() {
		return (float) $this->meta( 'deposit', 0 );
	}

	/**
	 * SKU.
	 *
	 * @return string
	 */
	public function get_sku() {
		return (string) $this->meta( 'sku', '' );
	}

	/**
	 * Inventory quantity. Null means unlimited.
	 *
	 * @return int|null
	 */
	public function get_stock() {
		$stock = get_post_meta( $this->id, '_ers_stock', true );
		return ( '' === $stock ) ? null : absint( $stock );
	}

	/**
	 * Is the product available to rent (in stock)?
	 *
	 * @param int $qty Quantity requested.
	 * @return bool
	 */
	public function is_available( $qty = 1 ) {
		$stock = $this->get_stock();
		if ( null === $stock ) {
			return true;
		}
		return $stock >= $qty;
	}

	/**
	 * Product image HTML.
	 *
	 * @param string $size Image size.
	 * @return string
	 */
	public function get_image( $size = 'medium' ) {
		if ( has_post_thumbnail( $this->id ) ) {
			return get_the_post_thumbnail( $this->id, $size, array( 'class' => 'ers-product-image' ) );
		}
		return '<span class="ers-product-image ers-product-image--placeholder" aria-hidden="true"></span>';
	}

	/**
	 * Formatted price HTML including sale markup and rate label.
	 *
	 * @return string
	 */
	public function get_price_html() {
		$label = $this->get_rate_label();
		if ( $this->is_on_sale() ) {
			$html = '<del>' . ERS_Formatting::price( $this->get_regular_price() ) . '</del> ';
			$html .= '<ins>' . ERS_Formatting::price( $this->get_sale_price() ) . '</ins>';
		} else {
			$html = ERS_Formatting::price( $this->get_price() );
		}
		if ( $label ) {
			$html .= ' <span class="ers-price-unit">' . esc_html( $label ) . '</span>';
		}
		return $html;
	}
}
