<?php
/**
 * Settings admin page.
 *
 * Expected var: $s (array) — the current settings.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = isset( $s ) && is_array( $s ) ? $s : ERS_Settings::all();

/**
 * Helper to build a page dropdown.
 *
 * @param string $name     Field name.
 * @param int    $selected Selected page ID.
 */
$page_select = function ( $name, $selected ) {
	wp_dropdown_pages(
		array(
			'name'              => 'ers_settings[' . $name . ']',
			'selected'          => absint( $selected ),
			'show_option_none'  => __( '— Select —', 'ers' ),
			'option_none_value' => 0,
		)
	);
};
?>
<div class="wrap ers-settings-wrap">
	<h1><?php esc_html_e( 'Party Rental Settings', 'ers' ); ?></h1>

	<form method="post" action="options.php">
		<?php settings_fields( 'ers_settings_group' ); ?>

		<h2 class="title"><?php esc_html_e( 'Payments (Stripe)', 'ers' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Test mode', 'ers' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="ers_settings[test_mode]" value="yes" <?php checked( 'yes', $s['test_mode'] ); ?> />
						<?php esc_html_e( 'Use Stripe test keys (no real charges).', 'ers' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="stripe_test_pk"><?php esc_html_e( 'Test Publishable Key', 'ers' ); ?></label></th>
				<td><input type="text" id="stripe_test_pk" class="regular-text code" name="ers_settings[stripe_test_pk]" value="<?php echo esc_attr( $s['stripe_test_pk'] ); ?>" placeholder="pk_test_…" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="stripe_test_sk"><?php esc_html_e( 'Test Secret Key', 'ers' ); ?></label></th>
				<td><input type="password" id="stripe_test_sk" class="regular-text code" name="ers_settings[stripe_test_sk]" value="<?php echo esc_attr( $s['stripe_test_sk'] ); ?>" placeholder="sk_test_…" autocomplete="off" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="stripe_live_pk"><?php esc_html_e( 'Live Publishable Key', 'ers' ); ?></label></th>
				<td><input type="text" id="stripe_live_pk" class="regular-text code" name="ers_settings[stripe_live_pk]" value="<?php echo esc_attr( $s['stripe_live_pk'] ); ?>" placeholder="pk_live_…" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="stripe_live_sk"><?php esc_html_e( 'Live Secret Key', 'ers' ); ?></label></th>
				<td><input type="password" id="stripe_live_sk" class="regular-text code" name="ers_settings[stripe_live_sk]" value="<?php echo esc_attr( $s['stripe_live_sk'] ); ?>" placeholder="sk_live_…" autocomplete="off" /></td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Store', 'ers' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="currency"><?php esc_html_e( 'Currency code', 'ers' ); ?></label></th>
				<td><input type="text" id="currency" class="small-text" name="ers_settings[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" maxlength="3" /> <span class="description"><?php esc_html_e( 'e.g. USD, CAD, GBP, EUR', 'ers' ); ?></span></td>
			</tr>
			<tr>
				<th scope="row"><label for="currency_symbol"><?php esc_html_e( 'Currency symbol', 'ers' ); ?></label></th>
				<td><input type="text" id="currency_symbol" class="small-text" name="ers_settings[currency_symbol]" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Require rental dates', 'ers' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="ers_settings[require_dates]" value="yes" <?php checked( 'yes', $s['require_dates'] ); ?> />
						<?php esc_html_e( 'Ask customers to choose start & return dates before adding to cart.', 'ers' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="tax_percent"><?php esc_html_e( 'Tax rate (%)', 'ers' ); ?></label></th>
				<td><input type="number" step="0.01" min="0" id="tax_percent" class="small-text" name="ers_settings[tax_percent]" value="<?php echo esc_attr( $s['tax_percent'] ); ?>" /></td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Pages', 'ers' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Shop page', 'ers' ); ?></th>
				<td><?php $page_select( 'shop_page_id', $s['shop_page_id'] ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Cart page', 'ers' ); ?></th>
				<td><?php $page_select( 'cart_page_id', $s['cart_page_id'] ); ?> <span class="description"><?php esc_html_e( 'Must contain the [ers_cart] shortcode.', 'ers' ); ?></span></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Checkout page', 'ers' ); ?></th>
				<td><?php $page_select( 'checkout_page_id', $s['checkout_page_id'] ); ?> <span class="description"><?php esc_html_e( 'Must contain the [ers_checkout] shortcode.', 'ers' ); ?></span></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Thank-you page', 'ers' ); ?></th>
				<td><?php $page_select( 'thank_you_page_id', $s['thank_you_page_id'] ); ?></td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>

	<div class="ers-settings-help card" style="max-width:100%;padding:12px 18px;">
		<h2><?php esc_html_e( 'Quick start', 'ers' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Add your Stripe keys above and save.', 'ers' ); ?></li>
			<li><?php esc_html_e( 'Create rental products under Party Rental → Add New. A public page is created automatically for each product.', 'ers' ); ?></li>
			<li><?php esc_html_e( 'Add categories under Party Rental → Categories. Each category also gets its own page automatically.', 'ers' ); ?></li>
			<li><?php esc_html_e( 'Place the cart icon anywhere with the [ers_cart_icon] shortcode or the Elementor “Cart Icon” widget.', 'ers' ); ?></li>
		</ol>
		<h3><?php esc_html_e( 'Shortcodes', 'ers' ); ?></h3>
		<ul>
			<li><code>[ers_products count="12" columns="3" category="tents"]</code></li>
			<li><code>[ers_categories columns="3"]</code></li>
			<li><code>[ers_add_to_cart id="123"]</code></li>
			<li><code>[ers_cart_icon]</code> · <code>[ers_cart]</code> · <code>[ers_checkout]</code></li>
		</ul>
	</div>
</div>
