<?php
/**
 * Rental products archive (shop + category + tag archives).
 *
 * Override by copying to: your-theme/ers/archive-product.php
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$is_tax = is_tax( ERS_Post_Types::CATEGORY ) || is_tax( ERS_Post_Types::TAG );
?>
<div class="ers-store ers-archive">
	<div class="ers-container">

		<header class="ers-archive-header">
			<h1 class="ers-archive-title">
				<?php
				if ( $is_tax ) {
					single_term_title();
				} else {
					post_type_archive_title();
				}
				?>
			</h1>
			<?php
			$desc = $is_tax ? term_description() : '';
			if ( $desc ) {
				echo '<div class="ers-archive-desc">' . wp_kses_post( $desc ) . '</div>';
			}
			?>
		</header>

		<div class="ers-archive-layout">

			<aside class="ers-archive-sidebar">
				<h2 class="ers-widget-title"><?php esc_html_e( 'Categories', 'ers' ); ?></h2>
				<ul class="ers-category-list">
					<?php
					$terms = get_terms(
						array(
							'taxonomy'   => ERS_Post_Types::CATEGORY,
							'hide_empty' => true,
						)
					);
					if ( ! is_wp_error( $terms ) && $terms ) {
						foreach ( $terms as $term ) {
							$current = ( is_tax( ERS_Post_Types::CATEGORY, $term->term_id ) ) ? ' class="is-active"' : '';
							printf(
								'<li%s><a href="%s">%s <span>(%d)</span></a></li>',
								$current, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								esc_url( get_term_link( $term ) ),
								esc_html( $term->name ),
								absint( $term->count )
							);
						}
					} else {
						echo '<li>' . esc_html__( 'No categories yet.', 'ers' ) . '</li>';
					}
					?>
				</ul>
			</aside>

			<main class="ers-archive-main">
				<?php if ( have_posts() ) : ?>
					<div class="ers-products ers-columns-3">
						<?php
						while ( have_posts() ) :
							the_post();
							ERS_Templates::part( 'content-product-card.php', array( 'product' => ERS_Product::get( get_the_ID() ) ) );
						endwhile;
						?>
					</div>

					<div class="ers-pagination">
						<?php
						echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							array(
								'prev_text' => __( '&larr; Previous', 'ers' ),
								'next_text' => __( 'Next &rarr;', 'ers' ),
							)
						);
						?>
					</div>
				<?php else : ?>
					<p class="ers-empty"><?php esc_html_e( 'No rental products found.', 'ers' ); ?></p>
				<?php endif; ?>
			</main>

		</div>
	</div>
</div>
<?php
get_footer();
