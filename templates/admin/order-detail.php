<?php
/**
 * Order detail meta box content.
 *
 * Expected vars: $post (WP_Post), $billing (array), $items (array).
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$billing  = isset( $billing ) && is_array( $billing ) ? $billing : array();
$items    = isset( $items ) && is_array( $items ) ? $items : array();
$number   = get_post_meta( $post->ID, '_ers_order_number', true );
$status   = get_post_meta( $post->ID, '_ers_status', true );
$total    = (float) get_post_meta( $post->ID, '_ers_total', true );
$subtotal = (float) get_post_meta( $post->ID, '_ers_subtotal', true );
$tax      = (float) get_post_meta( $post->ID, '_ers_tax', true );
$deposit  = (float) get_post_meta( $post->ID, '_ers_deposit_total', true );
$intent   = get_post_meta( $post->ID, '_ers_stripe_intent', true );

$field = function ( $key ) use ( $billing ) {
	return isset( $billing[ $key ] ) ? $billing[ $key ] : '';
};
?>
<div class="ers-order-detail">
	<p>
		<strong><?php esc_html_e( 'Order:', 'ers' ); ?></strong> <?php echo esc_html( $number ); ?>
		&nbsp; <span class="ers-order-status ers-order-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( ucfirst( $status ? $status : 'pending' ) ); ?></span>
	</p>

	<h3><?php esc_html_e( 'Customer', 'ers' ); ?></h3>
	<table>
		<tr><th><?php esc_html_e( 'Name', 'ers' ); ?></th><td><?php echo esc_html( trim( $field( 'first_name' ) . ' ' . $field( 'last_name' ) ) ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Email', 'ers' ); ?></th><td><a href="mailto:<?php echo esc_attr( $field( 'email' ) ); ?>"><?php echo esc_html( $field( 'email' ) ); ?></a></td></tr>
		<tr><th><?php esc_html_e( 'Phone', 'ers' ); ?></th><td><?php echo esc_html( $field( 'phone' ) ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Address', 'ers' ); ?></th><td>
			<?php
			echo esc_html( trim( implode( ', ', array_filter( array( $field( 'address' ), $field( 'city' ), $field( 'state' ), $field( 'postcode' ) ) ) ) ) );
			?>
		</td></tr>
		<?php if ( $field( 'notes' ) ) : ?>
			<tr><th><?php esc_html_e( 'Notes', 'ers' ); ?></th><td><?php echo esc_html( $field( 'notes' ) ); ?></td></tr>
		<?php endif; ?>
	</table>

	<h3><?php esc_html_e( 'Items', 'ers' ); ?></h3>
	<table>
		<thead>
			<tr>
				<th><?php esc_html_e( 'Product', 'ers' ); ?></th>
				<th><?php esc_html_e( 'Period', 'ers' ); ?></th>
				<th><?php esc_html_e( 'Qty', 'ers' ); ?></th>
				<th><?php esc_html_e( 'Line total', 'ers' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $items as $line ) : ?>
				<tr>
					<td>
						<?php
						$link = get_edit_post_link( $line['product_id'] );
						if ( $link ) {
							printf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $line['name'] ) );
						} else {
							echo esc_html( $line['name'] );
						}
						?>
					</td>
					<td><?php echo $line['start'] ? esc_html( $line['start'] . ' → ' . $line['end'] ) : esc_html__( 'Flat', 'ers' ); ?></td>
					<td><?php echo esc_html( $line['qty'] ); ?></td>
					<td><?php echo wp_kses_post( ERS_Formatting::price( $line['line_total'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<h3><?php esc_html_e( 'Totals', 'ers' ); ?></h3>
	<table>
		<tr><th><?php esc_html_e( 'Subtotal', 'ers' ); ?></th><td><?php echo wp_kses_post( ERS_Formatting::price( $subtotal ) ); ?></td></tr>
		<?php if ( $tax > 0 ) : ?><tr><th><?php esc_html_e( 'Tax', 'ers' ); ?></th><td><?php echo wp_kses_post( ERS_Formatting::price( $tax ) ); ?></td></tr><?php endif; ?>
		<?php if ( $deposit > 0 ) : ?><tr><th><?php esc_html_e( 'Deposit', 'ers' ); ?></th><td><?php echo wp_kses_post( ERS_Formatting::price( $deposit ) ); ?></td></tr><?php endif; ?>
		<tr><th><?php esc_html_e( 'Total paid', 'ers' ); ?></th><td><strong><?php echo wp_kses_post( ERS_Formatting::price( $total ) ); ?></strong></td></tr>
	</table>

	<?php if ( $intent ) : ?>
		<p class="description"><?php esc_html_e( 'Stripe PaymentIntent:', 'ers' ); ?> <code><?php echo esc_html( $intent ); ?></code></p>
	<?php endif; ?>
</div>
