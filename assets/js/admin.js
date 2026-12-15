/* New Post Alerts – admin */
( function () {
	'use strict';

	var cfg = window.AFPPAdmin || {};
	var i18n = cfg.i18n || {};

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data || {} ).forEach( function ( k ) { body.append( k, data[ k ] ); } );
		return fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}

	function fmt( str, args ) {
		var i = 0;
		return String( str ).replace( /%(\d)\$s/g, function ( m, n ) { return args[ n - 1 ]; } ).replace( /%s/g, function () { return args[ i++ ]; } );
	}

	/* WhatsApp provider picker: show the chosen provider's fields */
	document.addEventListener( 'change', function ( e ) {
		if ( ! e.target.matches || ! e.target.matches( '[data-afpp-provider-pick]' ) ) { return; }
		document.querySelectorAll( '[data-afpp-provider]' ).forEach( function ( box ) {
			box.hidden = box.getAttribute( 'data-afpp-provider' ) !== e.target.value;
		} );
	} );

	/* Small screens: give every table cell its column name (shown as a label in card view) */
	function labelTables( root ) {
		( root || document ).querySelectorAll( '.afpp-admin table.afpp-table, .afpp-admin table.afpp-maker' ).forEach( function ( t ) {
			var heads = [];
			t.querySelectorAll( 'thead th' ).forEach( function ( th ) { heads.push( th.textContent.trim() ); } );
			t.querySelectorAll( 'tbody tr' ).forEach( function ( tr ) {
				Array.prototype.forEach.call( tr.children, function ( td, i ) {
					if ( heads[ i ] && ! td.hasAttribute( 'data-label' ) ) { td.setAttribute( 'data-label', heads[ i ] ); }
				} );
			} );
		} );
	}
	labelTables();
	/* Swipeable tabs: keep the open tab in view */
	var activeTab = document.querySelector( '.afpp-nav__item.is-active' );
	if ( activeTab && activeTab.scrollIntoView && window.matchMedia( '(max-width: 782px)' ).matches ) {
		activeTab.parentNode.scrollLeft = activeTab.offsetLeft - 12;
	}

	/* Setup guide: create the message templates through the provider's API */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-afpp-make]' );
		if ( ! btn ) { return; }
		var box = document.getElementById( 'afpp-maker' );
		var keys = [];
		box.querySelectorAll( 'input[name="afpp_make_keys"]:checked' ).forEach( function ( c ) { keys.push( c.value ); } );
		box.classList.add( 'is-busy' );
		btn.textContent = i18n.working || 'Working…';
		post( 'afpp_templates', { op: btn.getAttribute( 'data-afpp-make' ), keys: keys.join( ',' ) } ).then( function ( r ) {
			box.classList.remove( 'is-busy' );
			if ( r && r.success ) { box.innerHTML = r.data.html; labelTables( box ); } else { box.insertAdjacentHTML( 'afterbegin', '<p class="afpp-note">' + ( ( r && r.data && r.data.message ) || 'Error' ) + '</p>' ); }
		} ).catch( function () { box.classList.remove( 'is-busy' ); } );
	} );

	/* Copy buttons */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-afpp-copy]' );
		if ( ! btn ) { return; }
		var text = btn.getAttribute( 'data-afpp-copy' );
		var done = function () {
			var old = btn.textContent;
			btn.textContent = i18n.copied || 'Copied';
			setTimeout( function () { btn.textContent = old; }, 1400 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			document.execCommand( 'copy' );
			ta.remove();
			done();
		}
	} );

	/* Select all */
	document.addEventListener( 'change', function ( e ) {
		if ( ! e.target.matches( '[data-afpp-checkall]' ) ) { return; }
		e.target.closest( 'table' ).querySelectorAll( 'tbody input[type="checkbox"]' ).forEach( function ( c ) { c.checked = e.target.checked; } );
	} );

	/* Send test */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-afpp-test]' );
		if ( ! btn ) { return; }
		var wrap = btn.closest( '.afpp-test' );
		var out = wrap.querySelector( '[data-afpp-test-result]' );
		btn.disabled = true;
		post( 'afpp_send_test', { phone: wrap.querySelector( '[data-afpp-test-phone]' ).value } ).then( function ( res ) {
			btn.disabled = false;
			out.hidden = false;
			out.classList.toggle( 'is-error', ! res.success );
			out.textContent = ( res.data && res.data.message ) || i18n.network;
		} ).catch( function () {
			btn.disabled = false;
			out.hidden = false;
			out.classList.add( 'is-error' );
			out.textContent = i18n.network;
		} );
	} );

	/* Post editor: send + progress */
	function track( box, id ) {
		var bar = box.querySelector( '.afpp-progress__bar span' );
		var text = box.querySelector( '.afpp-progress__text' );
		box.querySelector( '.afpp-progress' ).hidden = false;
		var paint = function ( p ) {
			bar.style.width = p.percent + '%';
			var finished = p.status === 'done' || p.status === 'cancelled';
			text.textContent = fmt( i18n.progress, [ p.sent + p.failed + p.skipped, p.total, p.sent, p.failed ] ) + ( finished ? ' · ' + i18n.done : '' );
			if ( finished ) {
				// Let the author send again later (it will ask to confirm a re-send).
				var btn = box.querySelector( '.afpp-send-post' );
				if ( btn ) {
					btn.disabled = false;
					btn.textContent = btn.dataset.label || btn.textContent;
				}
			}
		};
		var step = function () {
			post( 'afpp_process_now', { id: id } ).then( function ( res ) {
				if ( ! res.success ) { text.textContent = res.data && res.data.message ? res.data.message : i18n.network; return; }
				paint( res.data );
				if ( res.data.status === 'queued' || res.data.status === 'sending' ) { setTimeout( step, 2500 ); }
			} ).catch( function () { setTimeout( step, 5000 ); } );
		};
		return { paint: paint, step: step };
	}

	/*
	 * Two-click confirmation on the page itself. Pop-up confirm() boxes are blocked
	 * in some browsers and embedded views, which made the button look dead.
	 * Returns true on the second click within 5 seconds.
	 */
	function confirmed( el, text ) {
		if ( el.dataset.afppArmed === '1' ) {
			delete el.dataset.afppArmed;
			clearTimeout( el._afppTimer );
			el.classList.remove( 'is-armed' );
			return true;
		}
		el.dataset.afppArmed = '1';
		el.dataset.label = el.dataset.label || el.textContent;
		el.textContent = text;
		el.classList.add( 'is-armed' );
		el._afppTimer = setTimeout( function () {
			delete el.dataset.afppArmed;
			el.classList.remove( 'is-armed' );
			el.textContent = el.dataset.label;
		}, 5000 );
		return false;
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.afpp-send-post' );
		if ( ! btn ) { return; }
		e.preventDefault();
		var box = btn.closest( '.afpp-metabox' );
		if ( ! confirmed( btn, btn.dataset.sent === '1' ? i18n.confirmResend : i18n.confirmSend ) ) { return; }
		btn.disabled = true;
		btn.textContent = i18n.sending;
		var extra = {};
		box.querySelectorAll( '[data-afpp-extra]' ).forEach( function ( el ) {
			extra[ el.name ] = el.type === 'checkbox' ? ( el.checked ? '1' : '0' ) : el.value;
		} );
		extra.post_id = box.dataset.post;
		var showError = function ( text ) {
			btn.disabled = false;
			btn.textContent = btn.dataset.label || 'Send on WhatsApp';
			var note = box.querySelector( '.afpp-metabox__error' );
			if ( ! note ) {
				note = document.createElement( 'p' );
				note.className = 'afpp-error afpp-metabox__error';
				btn.insertAdjacentElement( 'afterend', note );
			}
			note.textContent = text;
		};
		var oldNote = box.querySelector( '.afpp-metabox__error' );
		if ( oldNote ) { oldNote.remove(); }

		post( 'afpp_create_broadcast', extra ).then( function ( res ) {
			if ( ! res.success ) {
				showError( res.data && res.data.message ? res.data.message : i18n.network );
				return;
			}
			btn.dataset.sent = '1';
			var t = track( box, res.data.id );
			t.paint( res.data );
			if ( res.data.status !== 'done' ) { setTimeout( t.step, 1500 ); }
		} ).catch( function () {
			showError( i18n.network );
		} );
	} );

	/* Broadcasts tab: keep open broadcasts moving while the page is open */
	document.querySelectorAll( 'tr[data-afpp-broadcast]' ).forEach( function ( row ) {
		var id = row.getAttribute( 'data-afpp-broadcast' );
		if ( ! id ) { return; }
		var tick = function () {
			post( 'afpp_process_now', { id: id } ).then( function ( res ) {
				if ( ! res.success ) { return; }
				row.querySelector( '[data-afpp-sent]' ).textContent = res.data.sent;
				row.querySelector( '[data-afpp-failed]' ).textContent = res.data.failed;
				if ( res.data.status === 'queued' || res.data.status === 'sending' ) { setTimeout( tick, 3000 ); } else { window.location.reload(); }
			} );
		};
		setTimeout( tick, 1500 );
	} );

	document.addEventListener( 'click', function ( e ) {
		var stop = e.target.closest( '[data-afpp-cancel]' );
		if ( stop && ! confirmed( stop, i18n.confirmCancel ) ) { e.preventDefault(); }
	} );
} )();
