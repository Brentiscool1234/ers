<?php
/**
 * Category card used in grids.
 *
 * Expected var: $term (WP_Term).
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var WP_Term $term */
if ( empty( $term ) || ! $term instanceof WP_Term ) {
	return;
}
$link  = get_term_link( $term );
$thumb = get_term_meta( $term->term_id, '_ers_category_image', true );
?>
<article class="ers-category-card">
	<a class="ers-category-card-media" href="<?php echo esc_url( $link ); ?>">
		<?php if ( $thumb ) : ?>
			<img src="<?php echo esc_url( wp_get_attachment_image_url( $thumb, 'medium_large' ) ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" />
		<?php else : ?>
			<span class="ers-product-image--placeholder" aria-hidden="true"></span>
		<?php endif; ?>
	</a>
	<div class="ers-category-card-body">
		<h3 class="ers-category-card-title">
			<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $term->name ); ?></a>
		</h3>
		<span class="ers-category-count">
			<?php
			printf(
				/* translators: %d: number of products */
				esc_html( _n( '%d item', '%d items', $term->count, 'ers' ) ),
				absint( $term->count )
			);
			?>
		</span>
	</div>
</article>
