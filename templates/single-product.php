<?php
/**
 * Single rental product template.
 *
 * Layout mirrors a typical party-rental product page: an image gallery on the
 * left and an info panel on the right with a "Book Now" button, feature
 * highlights, a "Starting at" price and a prominent call to action.
 *
 * Override by copying to: your-theme/ers/single-product.php
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$product = ERS_Product::get( get_the_ID() );
	if ( ! $product ) {
		continue;
	}

	// Collect gallery images: featured image first, then the Product Gallery.
	$gallery_ids = array();
	if ( has_post_thumbnail() ) {
		$gallery_ids[] = get_post_thumbnail_id();
	}

	$saved_gallery = get_post_meta( get_the_ID(), '_ers_gallery', true );
	if ( $saved_gallery ) {
		// Images explicitly chosen in the Product Gallery box.
		foreach ( array_map( 'absint', explode( ',', $saved_gallery ) ) as $gid ) {
			if ( $gid && ! in_array( $gid, $gallery_ids, true ) ) {
				$gallery_ids[] = $gid;
			}
		}
	} else {
		// Fallback: any images attached to the product.
		$attached = get_children(
			array(
				'post_parent'    => get_the_ID(),
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'numberposts'    => 8,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
			)
		);
		foreach ( (array) $attached as $att ) {
			if ( ! in_array( $att->ID, $gallery_ids, true ) ) {
				$gallery_ids[] = $att->ID;
			}
		}
	}
	$main_id = $gallery_ids ? $gallery_ids[0] : 0;

	// Highlights: allow a stored list, else fall back to nothing.
	$highlights = get_post_meta( get_the_ID(), '_ers_highlights', true );
	$highlights = $highlights ? array_filter( array_map( 'trim', explode( "\n", $highlights ) ) ) : array();
	?>
	<div class="ers-store ers-single-product">
		<div class="ers-container">
			<nav class="ers-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'ers' ); ?>">
				<?php
				$shop_id = absint( ERS_Settings::get( 'shop_page_id', 0 ) );
				if ( $shop_id ) {
					printf( '<a href="%s">%s</a> <span>/</span> ', esc_url( get_permalink( $shop_id ) ), esc_html__( 'Rentals', 'ers' ) );
				}
				$terms = get_the_terms( get_the_ID(), ERS_Post_Types::CATEGORY );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$term = array_shift( $terms );
					printf( '<a href="%s">%s</a> <span>/</span> ', esc_url( get_term_link( $term ) ), esc_html( $term->name ) );
				}
				?>
				<span class="ers-breadcrumb-current"><?php the_title(); ?></span>
			</nav>

			<div class="ers-product-layout">

				<div class="ers-product-gallery">
					<div class="ers-gallery-main">
						<?php
						if ( $main_id ) {
							echo wp_get_attachment_image( $main_id, 'large', false, array( 'class' => 'ers-gallery-main-img', 'id' => 'ers-gallery-main-img' ) );
						} else {
							echo '<span class="ers-product-image--placeholder" aria-hidden="true"></span>';
						}
						?>
					</div>
					<?php if ( count( $gallery_ids ) > 1 ) : ?>
						<div class="ers-gallery-thumbs">
							<?php foreach ( $gallery_ids as $i => $gid ) : ?>
								<button type="button"
									class="ers-gallery-thumb <?php echo 0 === $i ? 'is-active' : ''; ?>"
									data-full="<?php echo esc_url( wp_get_attachment_image_url( $gid, 'large' ) ); ?>"
									aria-label="<?php esc_attr_e( 'View image', 'ers' ); ?>">
									<?php echo wp_get_attachment_image( $gid, 'thumbnail' ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="ers-product-summary">

					<div class="ers-summary-actions-top">
						<a href="#ers-more-info" class="ers-btn ers-btn-outline"><?php esc_html_e( 'View More Info', 'ers' ); ?></a>
						<a href="#ers-book" class="ers-btn ers-btn-link"><?php esc_html_e( 'Book Now', 'ers' ); ?> &rarr;</a>
					</div>

					<h1 class="ers-product-title"><?php the_title(); ?></h1>

					<?php if ( $highlights ) : ?>
						<ul class="ers-product-highlights">
							<?php
							foreach ( $highlights as $line ) :
								// Support a "Bold label: description" format like the reference layout.
								if ( false !== strpos( $line, ':' ) ) {
									list( $label, $rest ) = array_map( 'trim', explode( ':', $line, 2 ) );
									$html = '<strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $rest );
								} else {
									$html = esc_html( $line );
								}
								?>
								<li><?php echo wp_kses_post( $html ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<div class="ers-product-shortdesc"><?php the_excerpt(); ?></div>
					<?php endif; ?>

					<?php
					/**
					 * Reassurance / trust badge. Filterable so themes can change or remove it.
					 */
					$badge = apply_filters(
						'ers_product_trust_badge',
						array(
							'title' => __( 'Cleaned & Sanitized', 'ers' ),
							'text'  => __( 'We clean and sanitize every unit before and after delivery.', 'ers' ),
						),
						$product
					);
					if ( $badge && ! empty( $badge['title'] ) ) :
						?>
						<div class="ers-trust-badge">
							<span class="ers-trust-badge-icon" aria-hidden="true">&#10004;</span>
							<div>
								<strong><?php echo esc_html( $badge['title'] ); ?></strong>
								<p><?php echo esc_html( $badge['text'] ); ?></p>
							</div>
						</div>
					<?php endif; ?>

					<div class="ers-product-price-row">
						<span class="ers-price-label ers-price-label--starting">
							<span class="ers-price-star" aria-hidden="true">&#9733;</span>
							<?php esc_html_e( 'Starting at', 'ers' ); ?>
						</span>
						<span class="ers-product-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
						<?php if ( $product->get_deposit() > 0 ) : ?>
							<span class="ers-price-note">
								<?php
								printf(
									/* translators: %s: deposit amount */
									esc_html__( '+ %s refundable deposit', 'ers' ),
									esc_html( wp_strip_all_tags( ERS_Formatting::price( $product->get_deposit() ) ) )
								);
								?>
							</span>
						<?php endif; ?>
						<?php
						// Small print under the price (e.g. "Restrictions may apply"). Filterable.
						$restrictions = apply_filters( 'ers_product_price_note', __( '*Restrictions may apply', 'ers' ), $product );
						if ( $restrictions ) :
							?>
							<span class="ers-price-restrictions"><?php echo esc_html( $restrictions ); ?></span>
						<?php endif; ?>
					</div>

					<div id="ers-book" class="ers-product-booking">
						<?php
						ERS_Templates::part(
							'form-add-to-cart.php',
							array(
								'product'  => $product,
								'book_now' => true,
								'show_qty' => true,
								'label'    => __( 'Add to Cart', 'ers' ),
							)
						);
						?>
					</div>

				</div><!-- .ers-product-summary -->
			</div><!-- .ers-product-layout -->

			<div id="ers-more-info" class="ers-product-details">
				<h2><?php esc_html_e( 'Details', 'ers' ); ?></h2>
				<div class="ers-product-content">
					<?php the_content(); ?>
				</div>

				<?php
				$sku = $product->get_sku();
				if ( $sku ) :
					?>
					<p class="ers-product-sku"><?php esc_html_e( 'SKU:', 'ers' ); ?> <span><?php echo esc_html( $sku ); ?></span></p>
				<?php endif; ?>
			</div>

			<?php
			// Related products from the same category.
			$terms = get_the_terms( get_the_ID(), ERS_Post_Types::CATEGORY );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$slug = array_shift( $terms )->slug;
				$related = do_shortcode( sprintf( '[ers_products count="4" columns="4" category="%s"]', esc_attr( $slug ) ) );
				if ( false === strpos( $related, 'ers-empty' ) ) {
					echo '<div class="ers-related"><h2>' . esc_html__( 'You may also like', 'ers' ) . '</h2>' . $related . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			?>
		</div>
	</div>
	<?php
endwhile;

get_footer();
