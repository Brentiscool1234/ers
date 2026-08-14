<?php
/**
 * The rental cart.
 *
 * Cart contents are stored in a PHP session so they survive across page loads
 * and AJAX requests for both guests and logged-in visitors. Each line captures
 * the product, quantity, and the rental date range, from which the billable
 * duration (and therefore the price) is derived.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Cart
 */
class ERS_Cart {

	const SESSION_KEY = 'ers_cart';

	/**
	 * In-memory copy of the cart lines.
	 *
	 * @var array
	 */
	protected $items = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'maybe_start_session' ), 1 );
		add_action( 'init', array( $this, 'load' ), 2 );
	}

	/**
	 * Start a PHP session if one is not already running.
	 */
	public function maybe_start_session() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		if ( PHP_SESSION_NONE === session_status() && ! headers_sent() ) {
			session_start();
		}
	}

	/**
	 * Load the cart from the session.
	 */
	public function load() {
		if ( isset( $_SESSION[ self::SESSION_KEY ] ) && is_array( $_SESSION[ self::SESSION_KEY ] ) ) {
			$this->items = $_SESSION[ self::SESSION_KEY ];
		}
	}

	/**
	 * Persist the cart back to the session.
	 */
	protected function save() {
		if ( PHP_SESSION_ACTIVE === session_status() ) {
			$_SESSION[ self::SESSION_KEY ] = $this->items;
		}
	}

	/**
	 * Build a stable line key from product + dates.
	 *
	 * @param int    $product_id Product.
	 * @param string $start      Start date.
	 * @param string $end        End date.
	 * @return string
	 */
	protected function make_key( $product_id, $start, $end ) {
		return md5( $product_id . '|' . $start . '|' . $end );
	}

	/**
	 * Compute the billable duration for a product over a date range.
	 *
	 * @param ERS_Product $product Product.
	 * @param string      $start   Start date (Y-m-d).
	 * @param string      $end     End date (Y-m-d).
	 * @return int
	 */
	public function calc_duration( $product, $start, $end ) {
		$unit = $product->get_rate_unit();
		if ( 'event' === $unit ) {
			return 1;
		}

		$days = 1;
		if ( $start && $end ) {
			$s = strtotime( $start );
			$e = strtotime( $end );
			if ( $s && $e && $e >= $s ) {
				$days = (int) floor( ( $e - $s ) / DAY_IN_SECONDS ) + 1; // Inclusive.
			}
		}

		switch ( $unit ) {
			case 'week':
				$duration = (int) ceil( $days / 7 );
				break;
			case 'hour':
				$duration = max( 1, $days ); // No time picker in the base build.
				break;
			case 'day':
			default:
				$duration = $days;
				break;
		}

		return max( $product->get_min_duration(), $duration );
	}

	/**
	 * Add an item to the cart.
	 *
	 * @param int    $product_id Product ID.
	 * @param int    $qty        Quantity.
	 * @param string $start      Start date.
	 * @param string $end        End date.
	 * @return array|WP_Error Result with the line key, or error.
	 */
	public function add( $product_id, $qty = 1, $start = '', $end = '' ) {
		$product = ERS_Product::get( $product_id );
		if ( ! $product ) {
			return new WP_Error( 'ers_invalid_product', __( 'That product could not be found.', 'ers' ) );
		}

		$qty = max( 1, absint( $qty ) );

		if ( 'yes' === ERS_Settings::get( 'require_dates', 'yes' ) && 'event' !== $product->get_rate_unit() ) {
			if ( ! $start || ! $end ) {
				return new WP_Error( 'ers_dates_required', __( 'Please choose your rental dates.', 'ers' ) );
			}
			if ( strtotime( $end ) < strtotime( $start ) ) {
				return new WP_Error( 'ers_bad_dates', __( 'The return date must be on or after the start date.', 'ers' ) );
			}
		}

		if ( ! $product->is_available( $qty ) ) {
			return new WP_Error( 'ers_out_of_stock', __( 'Not enough inventory available for that quantity.', 'ers' ) );
		}

		$key = $this->make_key( $product_id, $start, $end );

		if ( isset( $this->items[ $key ] ) ) {
			$this->items[ $key ]['qty'] += $qty;
		} else {
			$this->items[ $key ] = array(
				'key'        => $key,
				'product_id' => $product->id,
				'qty'        => $qty,
				'start'      => sanitize_text_field( $start ),
				'end'        => sanitize_text_field( $end ),
			);
		}

		$this->save();

		do_action( 'ers_cart_item_added', $key, $this->items[ $key ], $this );

		return array( 'key' => $key );
	}

	/**
	 * Update the quantity of a line.
	 *
	 * @param string $key Line key.
	 * @param int    $qty New quantity.
	 * @return bool
	 */
	public function set_qty( $key, $qty ) {
		if ( ! isset( $this->items[ $key ] ) ) {
			return false;
		}
		$qty = absint( $qty );
		if ( $qty <= 0 ) {
			return $this->remove( $key );
		}
		$this->items[ $key ]['qty'] = $qty;
		$this->save();
		return true;
	}

	/**
	 * Remove a line.
	 *
	 * @param string $key Line key.
	 * @return bool
	 */
	public function remove( $key ) {
		if ( isset( $this->items[ $key ] ) ) {
			unset( $this->items[ $key ] );
			$this->save();
			return true;
		}
		return false;
	}

	/**
	 * Empty the cart.
	 */
	public function clear() {
		$this->items = array();
		$this->save();
	}

	/**
	 * Raw cart lines.
	 *
	 * @return array
	 */
	public function get_raw_items() {
		return $this->items;
	}

	/**
	 * Cart lines hydrated with product objects + computed totals.
	 *
	 * @return array
	 */
	public function get_items() {
		$out = array();
		foreach ( $this->items as $key => $item ) {
			$product = ERS_Product::get( $item['product_id'] );
			if ( ! $product ) {
				continue;
			}
			$duration   = $this->calc_duration( $product, $item['start'], $item['end'] );
			$unit_price = $product->get_price();
			$line_rent  = $unit_price * $item['qty'] * $duration;
			$line_dep   = $product->get_deposit() * $item['qty'];

			$out[ $key ] = array_merge(
				$item,
				array(
					'product'    => $product,
					'name'       => $product->get_name(),
					'unit_price' => $unit_price,
					'duration'   => $duration,
					'rate_unit'  => $product->get_rate_unit(),
					'deposit'    => $line_dep,
					'line_total' => $line_rent,
				)
			);
		}
		return $out;
	}

	/**
	 * Total number of individual items in the cart.
	 *
	 * @return int
	 */
	public function get_count() {
		$count = 0;
		foreach ( $this->items as $item ) {
			$count += (int) $item['qty'];
		}
		return $count;
	}

	/**
	 * Is the cart empty?
	 *
	 * @return bool
	 */
	public function is_empty() {
		return empty( $this->items );
	}

	/**
	 * Compute cart totals.
	 *
	 * @return array
	 */
	public function get_totals() {
		$subtotal = 0.0;
		$deposit  = 0.0;
		foreach ( $this->get_items() as $item ) {
			$subtotal += $item['line_total'];
			$deposit  += $item['deposit'];
		}

		$tax_percent = (float) ERS_Settings::get( 'tax_percent', 0 );
		$tax         = $subtotal * ( $tax_percent / 100 );
		$total       = $subtotal + $tax + $deposit;

		$totals = array(
			'subtotal' => round( $subtotal, 2 ),
			'tax'      => round( $tax, 2 ),
			'deposit'  => round( $deposit, 2 ),
			'total'    => round( $total, 2 ),
		);

		return apply_filters( 'ers_cart_totals', $totals, $this );
	}

	/**
	 * Cart page URL.
	 *
	 * @return string
	 */
	public function get_cart_url() {
		$id = absint( ERS_Settings::get( 'cart_page_id', 0 ) );
		return $id ? get_permalink( $id ) : home_url( '/' );
	}

	/**
	 * Checkout page URL.
	 *
	 * @return string
	 */
	public function get_checkout_url() {
		$id = absint( ERS_Settings::get( 'checkout_page_id', 0 ) );
		return $id ? get_permalink( $id ) : home_url( '/' );
	}
}
