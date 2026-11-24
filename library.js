( function() {
	'use strict';

	const root = document.querySelector( '.meiku-library' );
	if ( ! root ) {
		return;
	}
	const { __ } = wp.i18n;
	const previews = root.querySelectorAll( '[data-chart-spec]' );

	root.querySelectorAll( '[data-maker-link]' ).forEach( ( link ) => {
		const preview = link.closest( '.meiku-library-detail' ).querySelector( '[data-chart-spec]' );
		const { href } = window.meikuChartsPaste.makerLink( preview.dataset.chartSpec );
		if ( href ) {
			link.href = href;
			link.hidden = false;
		}
	} );

	function chartMarkup( preview ) {
		const chart = document.createElement( 'live-chart' );
		const data = document.createElement( 'script' );
		data.type = 'application/json';
		data.textContent = preview.dataset.chartSpec;
		chart.append( data );
		return chart;
	}

	function copyWithField( text ) {
		const doc = root.ownerDocument;
		const previousFocus = doc.activeElement;
		const field = doc.createElement( 'textarea' );
		field.className = 'meiku-library-copy-field';
		field.value = text;
		field.readOnly = true;
		field.tabIndex = -1;
		doc.body.append( field );
		try {
			field.focus( { preventScroll: true } );
			field.select();
			return doc.execCommand( 'copy' );
		} catch {
			return false;
		} finally {
			field.remove();
			previousFocus?.focus( { preventScroll: true } );
		}
	}

	async function copyText( text ) {
		let timer;
		try {
			if ( navigator.clipboard?.writeText ) {
				const deadline = new Promise( ( resolve, reject ) => {
					timer = window.setTimeout( reject, 1500 );
				} );
				await Promise.race( [ navigator.clipboard.writeText( text ), deadline ] );
				return true;
			}
		} catch {
			// A browser may deny the request or leave its promise pending.
		} finally {
			window.clearTimeout( timer );
		}
		return copyWithField( text );
	}

	const anchor = window.location.hash.slice( 1 );
	if ( anchor.startsWith( 'meiku-item-' ) ) {
		document.getElementById( anchor )?.focus();
	} else if ( root.hasAttribute( 'data-mobile-detail' ) ) {
		root.querySelector( '#meiku-preview-title' )?.focus();
	}

	if ( previews.length && typeof IntersectionObserver !== 'undefined' ) {
		const observer = new IntersectionObserver( function( entries ) {
			for ( const { target, isIntersecting } of entries ) {
				if ( isIntersecting ) {
					target.append( chartMarkup( target ) );
					observer.unobserve( target );
				}
			}
		} );
		previews.forEach( ( preview ) => observer.observe( preview ) );
	}

	root.querySelectorAll( '[data-expand-places]' ).forEach( ( button ) => {
		button.addEventListener( 'click', function() {
			button.closest( 'details' ).open = false;
			const places = document.getElementById( button.dataset.expandPlaces );
			places.open = true;
			places.querySelector( 'summary' ).focus();
		} );
	} );

	const status = root.querySelector( '[data-library-status]' );
	root.querySelectorAll( '[data-copy-embed]' ).forEach( ( button ) => {
		button.addEventListener( 'click', async function() {
			const preview = button.closest( '.meiku-library-detail' ).querySelector( '[data-chart-spec]' );
			status.textContent = '';
			const embed = JSON.parse( preview.dataset.chartEmbed || 'null' );
			const copied = typeof embed === 'string' && await copyText( embed );
			button.textContent = copied ? __( 'Copied', 'meiku-charts' ) : __( 'Copy failed', 'meiku-charts' );
			status.textContent = copied ? __( 'Embed code copied.', 'meiku-charts' ) : __( 'Could not copy the embed code.', 'meiku-charts' );
		} );
		// The menu can open while this footer script is still downloading.
		button.disabled = false;
	} );

	root.addEventListener( 'click', function( event ) {
		for ( const menu of root.querySelectorAll( '.meiku-library-actions details[open]' ) ) {
			if ( ! menu.contains( event.target ) ) {
				menu.open = false;
			}
		}
	} );

	root.addEventListener( 'keydown', function( event ) {
		const menu = event.target.closest( '.meiku-library-actions details[open]' );
		if ( menu && event.key === 'Escape' ) {
			event.preventDefault();
			event.stopPropagation();
			menu.open = false;
			menu.querySelector( 'summary' ).focus();
		}
	} );
}() );
