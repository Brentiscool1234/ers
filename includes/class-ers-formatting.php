<?php
/**
 * Price / currency formatting helpers.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Formatting
 */
class ERS_Formatting {

	/**
	 * Format an amount as a currency string, e.g. "$120.00".
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function price( $amount ) {
		$symbol   = ERS_Settings::get( 'currency_symbol', '$' );
		$amount   = number_format( (float) $amount, 2, '.', ',' );
		$html     = $symbol . $amount;
		return apply_filters( 'ers_formatted_price', $html, $amount, $symbol );
	}

	/**
	 * Currency code, e.g. "usd" for Stripe.
	 *
	 * @return string
	 */
	public static function currency_code() {
		return strtolower( ERS_Settings::get( 'currency', 'USD' ) );
	}

	/**
	 * Convert a decimal amount to the smallest currency unit (cents) for Stripe.
	 *
	 * @param float $amount Amount.
	 * @return int
	 */
	public static function to_cents( $amount ) {
		return (int) round( ( (float) $amount ) * 100 );
	}
}
