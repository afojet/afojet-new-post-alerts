/* New Post Alerts – subscribe form */
( function () {
	'use strict';

	var cfg = window.AFPP || {};
	var i18n = cfg.i18n || {};

	function post( action, data, retried ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce || '' );
		Object.keys( data ).forEach( function ( k ) {
			if ( Array.isArray( data[ k ] ) ) {
				data[ k ].forEach( function ( v ) { body.append( k + '[]', v ); } );
			} else {
				body.append( k, data[ k ] );
			}
		} );
		return fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} ).then( function ( res ) {
			// A cached page can carry an expired nonce: take the fresh one and retry once.
			if ( ! retried && res && ! res.success && res.data && res.data.code === 'stale_nonce' && res.data.nonce ) {
				cfg.nonce = res.data.nonce;
				return post( action, data, true );
			}
			return res;
		} );
	}

	function collect( form ) {
		var data = {};
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( ! el.name || el.disabled ) { return; }
			if ( ( el.type === 'checkbox' || el.type === 'radio' ) && ! el.checked ) { return; }
			var name = el.name.replace( /\[\]$/, '' );
			if ( /\[\]$/.test( el.name ) ) {
				data[ name ] = data[ name ] || [];
				data[ name ].push( el.value );
			} else {
				data[ name ] = el.value;
			}
		} );
		return data;
	}

	function show( form, text, isError ) {
		var msg = form.querySelector( '.afpp-msg' );
		msg.textContent = text;
		msg.classList.toggle( 'is-error', !! isError );
		msg.hidden = ! text;
	}

	function busy( btn, on ) {
		if ( on ) {
			btn.dataset.label = btn.textContent;
			btn.textContent = i18n.wait || '…';
			btn.disabled = true;
		} else {
			btn.textContent = btn.dataset.label || btn.textContent;
			btn.disabled = false;
		}
	}

	function handle( form, btn, action, data ) {
		busy( btn, true );
		show( form, '' );
		post( action, data ).then( function ( res ) {
			busy( btn, false );
			var d = res && res.data ? res.data : {};
			if ( ! res || ! res.success ) {
				show( form, d.message || i18n.network, true );
				return;
			}
			if ( d.step === 'verify' ) {
				form.querySelector( '[data-step="subscribe"]' ).hidden = true;
				form.querySelector( '[data-step="verify"]' ).hidden = false;
				form.querySelector( '[data-afpp-verify-text]' ).textContent = d.message;
				var code = form.querySelector( '[name="code"]' );
				if ( code ) { code.focus(); }
				return;
			}
			form.classList.add( 'is-done' );
			show( form, d.message );
		} ).catch( function () {
			busy( btn, false );
			show( form, i18n.network, true );
		} );
	}

	// WhatsApp / Email / Both: show only the fields for the chosen channel (hidden fields are not sent).
	function syncChannel( form ) {
		var picked = form.querySelector( '[data-afpp-channel]:checked' );
		if ( ! picked ) { return; }
		var c = picked.value;
		form.querySelectorAll( '[data-afpp-for]' ).forEach( function ( row ) {
			var on = c === 'both' || row.dataset.afppFor === c;
			row.hidden = ! on;
			row.querySelectorAll( 'input, select' ).forEach( function ( input ) { input.disabled = ! on; } );
		} );
	}
	document.querySelectorAll( '[data-afpp-form]' ).forEach( syncChannel );
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.matches && e.target.matches( '[data-afpp-channel]' ) ) {
			syncChannel( e.target.closest( '[data-afpp-form]' ) );
		}
		// Country picker: show the picked flag and code in front of the number.
		if ( e.target.matches && e.target.matches( '[data-afpp-cc]' ) ) {
			var opt = e.target.options[ e.target.selectedIndex ];
			var shown = e.target.parentNode.querySelector( '[data-afpp-cc-shown]' );
			if ( opt && shown ) { shown.textContent = opt.getAttribute( 'data-short' ); }
		}
	} );

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( '[data-afpp-form]' );
		if ( ! form ) { return; }
		e.preventDefault();
		if ( ! cfg.ajaxUrl ) { return; } // Admin preview.
		var data = collect( form );
		delete data.code;
		handle( form, form.querySelector( '[data-step="subscribe"] .afpp-btn' ), 'afpp_subscribe', data );
	} );

	document.addEventListener( 'click', function ( e ) {
		var verify = e.target.closest( '[data-afpp-verify]' );
		if ( verify ) {
			var form = verify.closest( '[data-afpp-form]' );
			var data = collect( form );
			handle( form, verify, 'afpp_verify', { phone: data.phone, cc: data.cc || '', code: data.code || '' } );
			return;
		}

		var modal = document.querySelector( '.afpp-modal' );
		if ( ! modal ) { return; }
		if ( e.target.closest( '[data-afpp-open]' ) ) {
			modal.hidden = false;
			var first = modal.querySelector( 'input[name="name"]' );
			if ( first ) { first.focus(); }
		} else if ( e.target.closest( '[data-afpp-close]' ) ) {
			modal.hidden = true;
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var modal = document.querySelector( '.afpp-modal' );
		if ( e.key === 'Escape' && modal && ! modal.hidden ) {
			modal.hidden = true;
		}
		if ( e.key === 'Enter' && e.target.name === 'code' ) {
			e.preventDefault();
			var btn = e.target.closest( '[data-afpp-form]' ).querySelector( '[data-afpp-verify]' );
			if ( btn ) { btn.click(); }
		}
	} );
} )();
