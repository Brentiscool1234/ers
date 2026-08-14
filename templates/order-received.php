<?php
/**
 * Order confirmation / thank-you view.
 *
 * Expected var: $order_id (int).
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order_id = isset( $order_id ) ? absint( $order_id ) : 0;
if ( ! $order_id ) {
	return;
}

$number   = get_post_meta( $order_id, '_ers_order_number', true );
$name     = get_post_meta( $order_id, '_ers_customer_name', true );
$email    = get_post_meta( $order_id, '_ers_customer_email', true );
$total    = (float) get_post_meta( $order_id, '_ers_total', true );
$items    = get_post_meta( $order_id, '_ers_items', true );
$items    = is_array( $items ) ? $items : array();
?>
<div class="ers-store ers-order-received">
	<div class="ers-order-received-head">
		<span class="ers-order-check" aria-hidden="true">&#10004;</span>
		<h1><?php esc_html_e( 'Thank you! Your booking is confirmed.', 'ers' ); ?></h1>
		<p>
			<?php
			printf(
				/* translators: %s: customer first name */
				esc_html__( 'A confirmation email is on its way to %s.', 'ers' ),
				esc_html( $email )
			);
			?>
		</p>
	</div>

	<div class="ers-order-summary-box">
		<div class="ers-order-meta">
			<div>
				<span class="ers-label"><?php esc_html_e( 'Order number', 'ers' ); ?></span>
				<strong><?php echo esc_html( $number ); ?></strong>
			</div>
			<div>
				<span class="ers-label"><?php esc_html_e( 'Name', 'ers' ); ?></span>
				<strong><?php echo esc_html( $name ); ?></strong>
			</div>
			<div>
				<span class="ers-label"><?php esc_html_e( 'Total paid', 'ers' ); ?></span>
				<strong><?php echo wp_kses_post( ERS_Formatting::price( $total ) ); ?></strong>
			</div>
		</div>

		<table class="ers-order-items">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Item', 'ers' ); ?></th>
					<th><?php esc_html_e( 'Rental period', 'ers' ); ?></th>
					<th><?php esc_html_e( 'Qty', 'ers' ); ?></th>
					<th><?php esc_html_e( 'Total', 'ers' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $items as $line ) : ?>
					<tr>
						<td><?php echo esc_html( $line['name'] ); ?></td>
						<td>
							<?php echo $line['start'] ? esc_html( $line['start'] . ' → ' . $line['end'] ) : esc_html__( 'Flat rate', 'ers' ); ?>
						</td>
						<td><?php echo esc_html( $line['qty'] ); ?></td>
						<td><?php echo wp_kses_post( ERS_Formatting::price( $line['line_total'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php
	$shop_id = absint( ERS_Settings::get( 'shop_page_id', 0 ) );
	if ( $shop_id ) :
		?>
		<a class="ers-btn ers-btn-primary" href="<?php echo esc_url( get_permalink( $shop_id ) ); ?>">
			<?php esc_html_e( 'Continue browsing', 'ers' ); ?>
		</a>
	<?php endif; ?>
</div>
