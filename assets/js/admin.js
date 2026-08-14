/**
 * ERS Party Rental – product editor helpers.
 *
 * Powers the Product Gallery picker: open the WordPress media library, pick
 * multiple images, drag to reorder, and remove. The selected attachment IDs
 * are kept in a hidden input as a comma-separated list.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $box = $( '.ers-gallery-metabox' );
		if ( ! $box.length ) {
			return;
		}

		var $list = $box.find( '.ers-gallery-list' );
		var $input = $box.find( '#ers_gallery' );
		var frame;

		/**
		 * Rebuild the hidden input from the current order of items.
		 */
		function sync() {
			var ids = $list.find( '.ers-gallery-item' ).map( function () {
				return $( this ).data( 'id' );
			} ).get();
			$input.val( ids.join( ',' ) );
		}

		/**
		 * Append an image to the list if not already present.
		 *
		 * @param {Object} attachment Media attachment model attributes.
		 */
		function addImage( attachment ) {
			if ( $list.find( '.ers-gallery-item[data-id="' + attachment.id + '"]' ).length ) {
				return;
			}
			var url = attachment.sizes && attachment.sizes.thumbnail
				? attachment.sizes.thumbnail.url
				: attachment.url;
			var $item = $(
				'<li class="ers-gallery-item" data-id="' + attachment.id + '">' +
					'<img src="' + url + '" alt="" />' +
					'<button type="button" class="ers-gallery-remove" aria-label="Remove image">&times;</button>' +
				'</li>'
			);
			$list.append( $item );
		}

		// Open the media frame.
		$box.on( 'click', '.ers-gallery-add', function ( e ) {
			e.preventDefault();

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: 'Select gallery images',
				button: { text: 'Add to gallery' },
				library: { type: 'image' },
				multiple: true,
			} );

			frame.on( 'select', function () {
				var selection = frame.state().get( 'selection' );
				selection.each( function ( attachment ) {
					addImage( attachment.toJSON() );
				} );
				sync();
			} );

			frame.open();
		} );

		// Remove an image.
		$box.on( 'click', '.ers-gallery-remove', function ( e ) {
			e.preventDefault();
			$( this ).closest( '.ers-gallery-item' ).remove();
			sync();
		} );

		// Drag to reorder.
		if ( $.fn.sortable ) {
			$list.sortable( {
				update: sync,
			} );
		}
	} );
} )( jQuery );
