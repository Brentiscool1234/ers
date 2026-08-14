<?php
/**
 * Custom post types, taxonomy, and product meta.
 *
 * Registering the `ers_product` post type with `has_archive` and a public
 * rewrite means WordPress automatically routes a URL — a "page" — for every
 * product and for the shop archive. The `ers_product_cat` taxonomy does the
 * same for every category term. That is how a page appears the moment you
 * publish a product or add a category.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Post_Types
 */
class ERS_Post_Types {

	const PRODUCT   = 'ers_product';
	const CATEGORY  = 'ers_product_cat';
	const TAG       = 'ers_product_tag';
	const ORDER     = 'ers_order';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_taxonomies' ), 5 );
		add_action( 'init', array( $this, 'register_post_types' ), 6 );

		// Product meta box (price, sku, stock, rental terms).
		add_action( 'add_meta_boxes', array( $this, 'add_product_meta_box' ) );
		add_action( 'save_post_' . self::PRODUCT, array( $this, 'save_product_meta' ), 10, 2 );

		// Order admin columns.
		add_filter( 'manage_' . self::ORDER . '_posts_columns', array( $this, 'order_columns' ) );
		add_action( 'manage_' . self::ORDER . '_posts_custom_column', array( $this, 'order_column_content' ), 10, 2 );

		// Category image field.
		add_action( self::CATEGORY . '_add_form_fields', array( $this, 'category_add_image_field' ) );
		add_action( self::CATEGORY . '_edit_form_fields', array( $this, 'category_edit_image_field' ), 10, 2 );
		add_action( 'created_' . self::CATEGORY, array( $this, 'save_category_image' ) );
		add_action( 'edited_' . self::CATEGORY, array( $this, 'save_category_image' ) );
	}

	/**
	 * Register product category + tag taxonomies.
	 */
	public function register_taxonomies() {
		$cat_labels = array(
			'name'              => __( 'Rental Categories', 'ers' ),
			'singular_name'     => __( 'Rental Category', 'ers' ),
			'search_items'      => __( 'Search Categories', 'ers' ),
			'all_items'         => __( 'All Categories', 'ers' ),
			'parent_item'       => __( 'Parent Category', 'ers' ),
			'parent_item_colon' => __( 'Parent Category:', 'ers' ),
			'edit_item'         => __( 'Edit Category', 'ers' ),
			'update_item'       => __( 'Update Category', 'ers' ),
			'add_new_item'      => __( 'Add New Category', 'ers' ),
			'new_item_name'     => __( 'New Category Name', 'ers' ),
			'menu_name'         => __( 'Categories', 'ers' ),
		);

		register_taxonomy(
			self::CATEGORY,
			array( self::PRODUCT ),
			array(
				'hierarchical'      => true,
				'labels'            => $cat_labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'         => 'rental-category',
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);

		register_taxonomy(
			self::TAG,
			array( self::PRODUCT ),
			array(
				'hierarchical'      => false,
				'labels'            => array(
					'name'          => __( 'Rental Tags', 'ers' ),
					'singular_name' => __( 'Rental Tag', 'ers' ),
					'menu_name'     => __( 'Tags', 'ers' ),
				),
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'       => 'rental-tag',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Register the product + order post types.
	 */
	public function register_post_types() {
		$product_labels = array(
			'name'                  => __( 'Rental Products', 'ers' ),
			'singular_name'         => __( 'Rental Product', 'ers' ),
			'menu_name'             => __( 'Party Rental', 'ers' ),
			'add_new'               => __( 'Add New', 'ers' ),
			'add_new_item'          => __( 'Add New Product', 'ers' ),
			'edit_item'             => __( 'Edit Product', 'ers' ),
			'new_item'              => __( 'New Product', 'ers' ),
			'view_item'             => __( 'View Product', 'ers' ),
			'view_items'            => __( 'View Products', 'ers' ),
			'search_items'          => __( 'Search Products', 'ers' ),
			'not_found'             => __( 'No products found', 'ers' ),
			'not_found_in_trash'    => __( 'No products found in Trash', 'ers' ),
			'all_items'             => __( 'All Products', 'ers' ),
			'featured_image'        => __( 'Product Image', 'ers' ),
			'set_featured_image'    => __( 'Set product image', 'ers' ),
			'remove_featured_image' => __( 'Remove product image', 'ers' ),
		);

		register_post_type(
			self::PRODUCT,
			array(
				'labels'       => $product_labels,
				'public'       => true,
				'has_archive'  => 'rentals',
				'menu_icon'    => 'dashicons-tickets-alt',
				'menu_position' => 56,
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'page-attributes' ),
				'taxonomies'   => array( self::CATEGORY, self::TAG ),
				'rewrite'      => array(
					'slug'       => 'rental',
					'with_front' => false,
				),
			)
		);

		register_post_type(
			self::ORDER,
			array(
				'labels'       => array(
					'name'          => __( 'Rental Orders', 'ers' ),
					'singular_name' => __( 'Rental Order', 'ers' ),
					'menu_name'     => __( 'Orders', 'ers' ),
					'edit_item'     => __( 'View Order', 'ers' ),
					'all_items'     => __( 'Orders', 'ers' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'edit.php?post_type=' . self::PRODUCT,
				'menu_icon'    => 'dashicons-cart',
				'supports'     => array( 'title' ),
				'capability_type' => 'post',
				'capabilities' => array(
					'create_posts' => 'do_not_allow',
				),
				'map_meta_cap' => true,
			)
		);
	}

	/**
	 * Add the product details meta box.
	 */
	public function add_product_meta_box() {
		add_meta_box(
			'ers_product_details',
			__( 'Rental Details', 'ers' ),
			array( $this, 'render_product_meta_box' ),
			self::PRODUCT,
			'side',
			'high'
		);

		add_meta_box(
			'ers_product_gallery',
			__( 'Product Gallery', 'ers' ),
			array( $this, 'render_gallery_meta_box' ),
			self::PRODUCT,
			'side',
			'default'
		);
	}

	/**
	 * Render the Product Gallery picker.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_gallery_meta_box( $post ) {
		$ids = get_post_meta( $post->ID, '_ers_gallery', true );
		$ids = $ids ? array_filter( array_map( 'absint', explode( ',', $ids ) ) ) : array();
		?>
		<div class="ers-gallery-metabox">
			<p class="description"><?php esc_html_e( 'These images show as thumbnails in the gallery on the product page. Drag to reorder.', 'ers' ); ?></p>
			<ul class="ers-gallery-list">
				<?php foreach ( $ids as $id ) : ?>
					<?php $img = wp_get_attachment_image( $id, 'thumbnail' ); ?>
					<?php if ( $img ) : ?>
						<li class="ers-gallery-item" data-id="<?php echo esc_attr( $id ); ?>">
							<?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<button type="button" class="ers-gallery-remove" aria-label="<?php esc_attr_e( 'Remove image', 'ers' ); ?>">&times;</button>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" id="ers_gallery" name="ers_gallery" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
			<button type="button" class="button ers-gallery-add"><?php esc_html_e( 'Add gallery images', 'ers' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render the product meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_product_meta_box( $post ) {
		wp_nonce_field( 'ers_save_product', 'ers_product_nonce' );
		$price     = get_post_meta( $post->ID, '_ers_price', true );
		$sale      = get_post_meta( $post->ID, '_ers_sale_price', true );
		$sku       = get_post_meta( $post->ID, '_ers_sku', true );
		$stock     = get_post_meta( $post->ID, '_ers_stock', true );
		$rate_unit = get_post_meta( $post->ID, '_ers_rate_unit', true );
		$min_days  = get_post_meta( $post->ID, '_ers_min_days', true );
		$deposit   = get_post_meta( $post->ID, '_ers_deposit', true );

		$rate_unit = $rate_unit ? $rate_unit : 'day';
		$symbol    = ERS_Settings::get( 'currency_symbol', '$' );
		?>
		<p>
			<label for="ers_price"><strong><?php esc_html_e( 'Rental Price', 'ers' ); ?></strong> (<?php echo esc_html( $symbol ); ?>)</label>
			<input type="number" step="0.01" min="0" id="ers_price" name="ers_price" value="<?php echo esc_attr( $price ); ?>" class="widefat" />
		</p>
		<p>
			<label for="ers_sale_price"><?php esc_html_e( 'Sale Price (optional)', 'ers' ); ?></label>
			<input type="number" step="0.01" min="0" id="ers_sale_price" name="ers_sale_price" value="<?php echo esc_attr( $sale ); ?>" class="widefat" />
		</p>
		<p>
			<label for="ers_rate_unit"><?php esc_html_e( 'Charged Per', 'ers' ); ?></label>
			<select id="ers_rate_unit" name="ers_rate_unit" class="widefat">
				<?php
				$units = array(
					'day'   => __( 'Day', 'ers' ),
					'hour'  => __( 'Hour', 'ers' ),
					'week'  => __( 'Week', 'ers' ),
					'event' => __( 'Event (flat)', 'ers' ),
				);
				foreach ( $units as $val => $label ) {
					printf(
						'<option value="%s" %s>%s</option>',
						esc_attr( $val ),
						selected( $rate_unit, $val, false ),
						esc_html( $label )
					);
				}
				?>
			</select>
		</p>
		<p>
			<label for="ers_min_days"><?php esc_html_e( 'Minimum Rental Duration', 'ers' ); ?></label>
			<input type="number" step="1" min="1" id="ers_min_days" name="ers_min_days" value="<?php echo esc_attr( $min_days ? $min_days : 1 ); ?>" class="widefat" />
		</p>
		<p>
			<label for="ers_deposit"><?php esc_html_e( 'Refundable Deposit (optional)', 'ers' ); ?></label>
			<input type="number" step="0.01" min="0" id="ers_deposit" name="ers_deposit" value="<?php echo esc_attr( $deposit ); ?>" class="widefat" />
		</p>
		<hr />
		<p>
			<label for="ers_sku"><?php esc_html_e( 'SKU', 'ers' ); ?></label>
			<input type="text" id="ers_sku" name="ers_sku" value="<?php echo esc_attr( $sku ); ?>" class="widefat" />
		</p>
		<p>
			<label for="ers_stock"><?php esc_html_e( 'Quantity in Inventory', 'ers' ); ?></label>
			<input type="number" step="1" min="0" id="ers_stock" name="ers_stock" value="<?php echo esc_attr( '' === $stock ? '' : $stock ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Leave empty for unlimited', 'ers' ); ?>" />
		</p>
		<hr />
		<p>
			<label for="ers_highlights"><strong><?php esc_html_e( 'Feature Highlights', 'ers' ); ?></strong></label>
			<textarea id="ers_highlights" name="ers_highlights" rows="4" class="widefat" placeholder="<?php esc_attr_e( 'One bullet per line', 'ers' ); ?>"><?php echo esc_textarea( get_post_meta( $post->ID, '_ers_highlights', true ) ); ?></textarea>
			<span class="description"><?php esc_html_e( 'Shown as a checked bullet list on the product page. One item per line.', 'ers' ); ?></span>
		</p>
		<?php
	}

	/**
	 * Persist product meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_product_meta( $post_id, $post ) {
		if ( ! isset( $_POST['ers_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ers_product_nonce'] ) ), 'ers_save_product' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'_ers_price'      => 'ers_price',
			'_ers_sale_price' => 'ers_sale_price',
			'_ers_deposit'    => 'ers_deposit',
		);
		foreach ( $fields as $meta_key => $post_key ) {
			if ( isset( $_POST[ $post_key ] ) && '' !== $_POST[ $post_key ] ) {
				update_post_meta( $post_id, $meta_key, round( floatval( wp_unslash( $_POST[ $post_key ] ) ), 2 ) );
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}

		update_post_meta( $post_id, '_ers_rate_unit', isset( $_POST['ers_rate_unit'] ) ? sanitize_text_field( wp_unslash( $_POST['ers_rate_unit'] ) ) : 'day' );
		update_post_meta( $post_id, '_ers_min_days', isset( $_POST['ers_min_days'] ) ? max( 1, absint( wp_unslash( $_POST['ers_min_days'] ) ) ) : 1 );
		update_post_meta( $post_id, '_ers_sku', isset( $_POST['ers_sku'] ) ? sanitize_text_field( wp_unslash( $_POST['ers_sku'] ) ) : '' );

		if ( isset( $_POST['ers_stock'] ) && '' !== $_POST['ers_stock'] ) {
			update_post_meta( $post_id, '_ers_stock', absint( wp_unslash( $_POST['ers_stock'] ) ) );
		} else {
			delete_post_meta( $post_id, '_ers_stock' );
		}

		if ( isset( $_POST['ers_highlights'] ) ) {
			update_post_meta( $post_id, '_ers_highlights', sanitize_textarea_field( wp_unslash( $_POST['ers_highlights'] ) ) );
		}

		if ( isset( $_POST['ers_gallery'] ) ) {
			$gallery = array_filter( array_map( 'absint', explode( ',', wp_unslash( $_POST['ers_gallery'] ) ) ) );
			if ( $gallery ) {
				update_post_meta( $post_id, '_ers_gallery', implode( ',', $gallery ) );
			} else {
				delete_post_meta( $post_id, '_ers_gallery' );
			}
		}
	}

	/**
	 * "Add category" image field.
	 */
	public function category_add_image_field() {
		wp_nonce_field( 'ers_save_category', 'ers_category_nonce' );
		?>
		<div class="form-field">
			<label for="ers_category_image"><?php esc_html_e( 'Image Attachment ID', 'ers' ); ?></label>
			<input type="number" name="ers_category_image" id="ers_category_image" value="" />
			<p><?php esc_html_e( 'Media Library attachment ID for the category thumbnail (optional).', 'ers' ); ?></p>
		</div>
		<?php
	}

	/**
	 * "Edit category" image field.
	 *
	 * @param WP_Term $term Term.
	 */
	public function category_edit_image_field( $term ) {
		wp_nonce_field( 'ers_save_category', 'ers_category_nonce' );
		$image = get_term_meta( $term->term_id, '_ers_category_image', true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="ers_category_image"><?php esc_html_e( 'Image Attachment ID', 'ers' ); ?></label></th>
			<td>
				<input type="number" name="ers_category_image" id="ers_category_image" value="<?php echo esc_attr( $image ); ?>" />
				<p class="description"><?php esc_html_e( 'Media Library attachment ID for the category thumbnail (optional).', 'ers' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the category image meta.
	 *
	 * @param int $term_id Term ID.
	 */
	public function save_category_image( $term_id ) {
		if ( ! isset( $_POST['ers_category_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ers_category_nonce'] ) ), 'ers_save_category' ) ) {
			return;
		}
		if ( isset( $_POST['ers_category_image'] ) && '' !== $_POST['ers_category_image'] ) {
			update_term_meta( $term_id, '_ers_category_image', absint( wp_unslash( $_POST['ers_category_image'] ) ) );
		} else {
			delete_term_meta( $term_id, '_ers_category_image' );
		}
	}

	/**
	 * Order list columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function order_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['ers_customer'] = __( 'Customer', 'ers' );
				$new['ers_total']    = __( 'Total', 'ers' );
				$new['ers_status']   = __( 'Status', 'ers' );
			}
		}
		return $new;
	}

	/**
	 * Order list column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Order ID.
	 */
	public function order_column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'ers_customer':
				echo esc_html( get_post_meta( $post_id, '_ers_customer_name', true ) . ' — ' . get_post_meta( $post_id, '_ers_customer_email', true ) );
				break;
			case 'ers_total':
				echo esc_html( ERS_Formatting::price( (float) get_post_meta( $post_id, '_ers_total', true ) ) );
				break;
			case 'ers_status':
				$status = get_post_meta( $post_id, '_ers_status', true );
				echo '<span class="ers-order-status ers-order-status--' . esc_attr( $status ) . '">' . esc_html( ucfirst( $status ? $status : 'pending' ) ) . '</span>';
				break;
		}
	}
}
