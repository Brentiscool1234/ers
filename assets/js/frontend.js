/**
 * ERS Party Rental – front-end cart interactions.
 *
 * Progressive enhancement: forms still submit product data via AJAX, and the
 * cart icon count updates live. No framework dependencies.
 */
( function () {
	'use strict';

	if ( typeof window.ERS === 'undefined' ) {
		return;
	}

	/**
	 * POST helper against admin-ajax.
	 *
	 * @param {string} action Ajax action.
	 * @param {Object} data   Payload.
	 * @return {Promise<Object>} Parsed JSON.
	 */
	function post( action, data ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', window.ERS.nonce );
		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );

		return fetch( window.ERS.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
		} ).then( function ( res ) {
			return res.json();
		} );
	}

	/**
	 * Update every cart-count badge on the page.
	 *
	 * @param {number} count Item count.
	 */
	function updateCount( count ) {
		document.querySelectorAll( '.ers-cart-count, [data-ers-cart-count]' ).forEach( function ( el ) {
			el.textContent = count;
			el.classList.toggle( 'is-empty', ! count );
		} );
	}

	/**
	 * Show a short feedback message inside a form.
	 *
	 * @param {HTMLElement} form    Form element.
	 * @param {string}      message Message.
	 * @param {boolean}     isError Error styling.
	 */
	function feedback( form, message, isError ) {
		var el = form.querySelector( '.ers-form-feedback' );
		if ( ! el ) {
			return;
		}
		el.textContent = message;
		el.classList.toggle( 'is-error', !! isError );
		el.classList.toggle( 'is-success', ! isError );
	}

	/**
	 * Handle add-to-cart / book-now submissions.
	 *
	 * @param {HTMLElement} form    The form.
	 * @param {string}      intent  'add' or 'checkout'.
	 * @param {HTMLElement} button  The clicked button.
	 */
	function submitCart( form, intent, button ) {
		var productId = form.getAttribute( 'data-product' );
		var qtyEl = form.querySelector( '.ers-qty' );
		var startEl = form.querySelector( '.ers-date-start' );
		var endEl = form.querySelector( '.ers-date-end' );

		// Native validation for required date fields.
		if ( ( startEl && ! startEl.value ) || ( endEl && ! endEl.value ) ) {
			if ( form.reportValidity ) {
				form.reportValidity();
			}
			return;
		}

		var originalLabel = button ? button.textContent : '';
		if ( button ) {
			button.disabled = true;
			button.textContent = window.ERS.i18n.adding;
		}

		post( 'ers_add_to_cart', {
			product_id: productId,
			qty: qtyEl ? qtyEl.value : 1,
			start: startEl ? startEl.value : '',
			end: endEl ? endEl.value : '',
			redirect: intent === 'checkout' ? 'checkout' : '',
		} ).then( function ( res ) {
			if ( button ) {
				button.disabled = false;
				button.textContent = originalLabel;
			}
			if ( ! res || ! res.success ) {
				feedback( form, res && res.data ? res.data.message : window.ERS.i18n.error, true );
				return;
			}
			updateCount( res.data.count );
			if ( res.data.redirect_url ) {
				window.location.href = res.data.redirect_url;
				return;
			}
			feedback( form, res.data.message || window.ERS.i18n.added, false );
			document.dispatchEvent( new CustomEvent( 'ers:added', { detail: res.data } ) );
		} ).catch( function () {
			if ( button ) {
				button.disabled = false;
				button.textContent = originalLabel;
			}
			feedback( form, window.ERS.i18n.error, true );
		} );
	}

	/**
	 * Wire up the page.
	 */
	function init() {
		// Add to cart forms.
		document.addEventListener( 'submit', function ( e ) {
			var form = e.target.closest( '.ers-add-to-cart-form' );
			if ( ! form ) {
				return;
			}
			e.preventDefault();
			submitCart( form, 'add', form.querySelector( '.ers-add-to-cart-btn' ) );
		} );

		// Book Now buttons.
		document.addEventListener( 'click', function ( e ) {
			var bookBtn = e.target.closest( '.ers-book-now-btn' );
			if ( bookBtn ) {
				e.preventDefault();
				var form = bookBtn.closest( '.ers-add-to-cart-form' );
				if ( form ) {
					submitCart( form, 'checkout', bookBtn );
				}
				return;
			}

			// Remove line from cart.
			var removeBtn = e.target.closest( '.ers-cart-remove' );
			if ( removeBtn ) {
				e.preventDefault();
				removeBtn.disabled = true;
				post( 'ers_remove_from_cart', { key: removeBtn.getAttribute( 'data-key' ) } ).then( function ( res ) {
					if ( res && res.success ) {
						updateCount( res.data.count );
						window.location.reload();
					}
				} );
			}
		} );

		// Cart quantity changes.
		document.addEventListener( 'change', function ( e ) {
			var qty = e.target.closest( '.ers-cart-qty' );
			if ( ! qty ) {
				return;
			}
			qty.disabled = true;
			post( 'ers_update_qty', { key: qty.getAttribute( 'data-key' ), qty: qty.value } ).then( function ( res ) {
				if ( res && res.success ) {
					updateCount( res.data.count );
				}
				window.location.reload();
			} );
		} );

		// Keep start/return date pickers in sync.
		document.addEventListener( 'change', function ( e ) {
			var start = e.target.closest( '.ers-date-start' );
			if ( ! start ) {
				return;
			}
			var form = start.closest( '.ers-add-to-cart-form' );
			var end = form ? form.querySelector( '.ers-date-end' ) : null;
			if ( end ) {
				end.min = start.value;
				if ( end.value && end.value < start.value ) {
					end.value = start.value;
				}
			}
		} );

		// Product gallery thumbnails.
		document.addEventListener( 'click', function ( e ) {
			var thumb = e.target.closest( '.ers-gallery-thumb' );
			if ( ! thumb ) {
				return;
			}
			var main = document.getElementById( 'ers-gallery-main-img' );
			var full = thumb.getAttribute( 'data-full' );
			if ( main && full ) {
				main.src = full;
				if ( main.srcset ) {
					main.removeAttribute( 'srcset' );
				}
			}
			document.querySelectorAll( '.ers-gallery-thumb' ).forEach( function ( t ) {
				t.classList.remove( 'is-active' );
			} );
			thumb.classList.add( 'is-active' );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
