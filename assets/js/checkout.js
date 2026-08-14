/**
 * ERS Party Rental – Stripe checkout.
 *
 * Flow:
 *   1. Collect billing fields.
 *   2. Create a PaymentIntent server-side (amount is computed from the cart,
 *      never trusted from the browser).
 *   3. Mount the Stripe Payment Element with the returned client secret.
 *   4. Confirm the payment, then record the order server-side.
 */
( function () {
	'use strict';

	if ( typeof window.ERS === 'undefined' ) {
		return;
	}

	var form = document.getElementById( 'ers-checkout-form' );
	if ( ! form ) {
		return;
	}

	var payButton = document.getElementById( 'ers-place-order' );
	var errorEl = form.querySelector( '.ers-checkout-error' );
	var paymentMount = document.getElementById( 'ers-payment-element' );

	var stripe = null;
	var elements = null;
	var clientSecret = null;
	var intentId = null;
	var mounted = false;

	/**
	 * POST helper.
	 *
	 * @param {string} action Ajax action.
	 * @param {Object} data   Payload.
	 * @return {Promise<Object>} JSON.
	 */
	function post( action, data ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', window.ERS.nonce );
		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] == null ? '' : data[ key ] );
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
	 * Read the billing fields into an object.
	 *
	 * @return {Object} Billing data.
	 */
	function billing() {
		var out = {};
		[ 'first_name', 'last_name', 'email', 'phone', 'address', 'city', 'state', 'postcode', 'notes' ].forEach( function ( name ) {
			var el = form.querySelector( '[name="' + name + '"]' );
			out[ name ] = el ? el.value : '';
		} );
		return out;
	}

	/**
	 * Display an error message.
	 *
	 * @param {string} msg Message.
	 */
	function showError( msg ) {
		if ( errorEl ) {
			errorEl.textContent = msg || window.ERS.i18n.error;
		}
	}

	/**
	 * Toggle the paying state on the button.
	 *
	 * @param {boolean} busy Busy?
	 */
	function setBusy( busy ) {
		if ( ! payButton ) {
			return;
		}
		payButton.disabled = busy;
		payButton.classList.toggle( 'is-busy', busy );
		var spinner = payButton.querySelector( '.ers-btn-spinner' );
		if ( spinner ) {
			spinner.hidden = ! busy;
		}
	}

	/**
	 * Lazily create the PaymentIntent and mount the Payment Element.
	 *
	 * @return {Promise<boolean>} Whether it is ready.
	 */
	function ensurePaymentElement() {
		if ( mounted ) {
			return Promise.resolve( true );
		}
		return post( 'ers_create_payment_intent', billing() ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				showError( res && res.data ? res.data.message : window.ERS.i18n.error );
				return false;
			}
			clientSecret = res.data.client_secret;
			intentId = res.data.intent_id;

			if ( typeof window.Stripe !== 'function' ) {
				showError( 'Stripe failed to load.' );
				return false;
			}
			stripe = window.Stripe( res.data.publishable_key );
			elements = stripe.elements( { clientSecret: clientSecret } );
			var paymentElement = elements.create( 'payment' );
			if ( paymentMount ) {
				paymentMount.innerHTML = '';
			}
			paymentElement.mount( '#ers-payment-element' );
			mounted = true;
			return true;
		} );
	}

	// Build the payment element as soon as the required contact fields are valid.
	var required = [ 'first_name', 'last_name', 'email', 'phone' ];
	required.forEach( function ( name ) {
		var el = form.querySelector( '[name="' + name + '"]' );
		if ( el ) {
			el.addEventListener( 'blur', function () {
				var ready = required.every( function ( n ) {
					var f = form.querySelector( '[name="' + n + '"]' );
					return f && f.value.trim() !== '';
				} );
				if ( ready && ! mounted ) {
					ensurePaymentElement();
				}
			} );
		}
	} );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		showError( '' );

		if ( ! form.checkValidity() ) {
			form.reportValidity();
			return;
		}

		setBusy( true );

		ensurePaymentElement().then( function ( ready ) {
			if ( ! ready ) {
				setBusy( false );
				return;
			}

			return stripe.confirmPayment( {
				elements: elements,
				redirect: 'if_required',
				confirmParams: {
					payment_method_data: {
						billing_details: {
							name: billing().first_name + ' ' + billing().last_name,
							email: billing().email,
							phone: billing().phone,
						},
					},
				},
			} ).then( function ( result ) {
				if ( result.error ) {
					showError( result.error.message );
					setBusy( false );
					return;
				}

				// Payment succeeded – record the order.
				var data = billing();
				data.intent_id = intentId;
				post( 'ers_place_order', data ).then( function ( res ) {
					if ( res && res.success && res.data.redirect_url ) {
						window.location.href = res.data.redirect_url;
					} else {
						showError( res && res.data ? res.data.message : window.ERS.i18n.error );
						setBusy( false );
					}
				} );
			} );
		} ).catch( function () {
			showError( window.ERS.i18n.error );
			setBusy( false );
		} );
	} );
} )();
