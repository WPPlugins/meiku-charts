( function() {
	'use strict';

	const root = document.querySelector( '.meiku-library' );
	if ( ! root ) {
		return;
	}
	const { __ } = wp.i18n;
	let observer;

	function chartMarkup( preview ) {
		// Preview the same server-validated element as Copy embed, including its site key and fallback table.
		const template = document.createElement( 'template' );
		template.innerHTML = JSON.parse( preview.dataset.chartEmbed );
		const chart = template.content.firstElementChild;
		chart.addEventListener( 'meiku-live-update', ( event ) => {
			const at = event.detail.updatedAt;
			const date = new Date( at );
			if ( ! Number.isSafeInteger( at ) || at <= 0 || ! Number.isFinite( date.getTime() ) ) {
				return;
			}
			for ( const time of root.querySelectorAll( '[data-meiku-live-time]' ) ) {
				if ( time.dataset.meikuLiveTime === chart.getAttribute( 'src' ) && at >= Number( time.dataset.at ) ) {
					time.hidden = false;
					time.dataset.at = String( at );
					time.dateTime = date.toISOString();
					time.textContent = ' · ' + date.toLocaleString( document.documentElement.lang || undefined );
				}
			}
		} );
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

	function setupPreviews() {
		observer?.disconnect();
		root.querySelectorAll( '[data-maker-link]' ).forEach( ( link ) => {
			const preview = link.closest( '.meiku-library-detail' ).querySelector( '[data-chart-spec]' );
			const edit = link.closest( '.meiku-library-detail' ).querySelector( '[data-return-open]' );
			const { href } = window.meikuChartsPaste.makerLink( preview.dataset.chartSpec, Boolean( edit ) );
			if ( edit ) {
				edit.hidden = ! href;
				link.hidden = true;
			} else if ( href ) {
				link.href = href;
				link.hidden = false;
			}
		} );
		const previews = root.querySelectorAll( '[data-chart-spec]' );
		if ( ! previews.length || typeof IntersectionObserver === 'undefined' ) {
			return;
		}
		observer = new IntersectionObserver( function( entries ) {
			for ( const { target, isIntersecting } of entries ) {
				if ( isIntersecting ) {
					observer.unobserve( target );
					const render = () => {
						if ( target.isConnected ) {
							target.append( chartMarkup( target ) );
						}
					};
					if ( window.requestIdleCallback ) {
						window.requestIdleCallback( render, { timeout: 300 } );
					} else {
						window.setTimeout( render, 0 );
					}
				}
			}
		} );
		previews.forEach( ( preview ) => observer.observe( preview ) );
	}

	const status = root.querySelector( '[data-library-status]' );
	let timer;
	let request;

	function formUrl( form ) {
		const url = new URL( form.action );
		url.search = new URLSearchParams( new FormData( form ) ).toString();
		return url;
	}

	async function search( form, url = formUrl( form ) ) {
		const job = new AbortController();
		request = job;
		try {
			const response = await fetch( url, { signal: job.signal, credentials: 'same-origin' } );
			if ( ! response.ok || response.redirected ) {
				throw new Error();
			}
			const html = await response.text();
			if ( job.signal.aborted ) {
				return;
			}
			const next = new DOMParser().parseFromString( html, 'text/html' ).querySelector( '.meiku-library-grid' );
			if ( ! next ) {
				window.location.assign( url );
				return;
			}
			const input = form.querySelector( 'input[type="search"]' );
			const focused = input.ownerDocument.activeElement === input;
			const selection = [ input.selectionStart, input.selectionEnd ];
			root.toggleAttribute( 'data-mobile-detail', !! next.closest( '.meiku-library[data-mobile-detail]' ) );
			root.querySelector( '.meiku-library-grid' ).replaceWith( next );
			window.history.replaceState( null, '', url );
			if ( focused ) {
				const current = next.querySelector( 'input[type="search"]' );
				current.focus( { preventScroll: true } );
				current.setSelectionRange( ...selection );
			}
			status.textContent = next.querySelector( '.meiku-library-count, .meiku-library-results h2' )?.textContent.trim() || '';
			initialize();
		} catch ( error ) {
			if ( ! job.signal.aborted ) {
				window.location.assign( url );
			}
		}
	}

	window.addEventListener( 'meiku-library-updated', ( event ) => {
		request?.abort();
		const form = root.querySelector( '.meiku-library-search' );
		if ( form ) {
			const url = new URL( location.href );
			url.searchParams.set( 'chart_item', event.detail );
			search( form, url );
		}
	} );

	function scheduleSearch( form, delay ) {
		window.clearTimeout( timer );
		request?.abort();
		timer = window.setTimeout( () => search( form ), delay );
	}

	function initialize() {
		setupPreviews();
		root.querySelectorAll( '[data-copy-embed]' ).forEach( ( button ) => {
			button.disabled = false;
		} );
		const form = root.querySelector( '.meiku-library-search' );
		if ( ! form ) {
			return;
		}
		const input = form.querySelector( 'input[type="search"]' );
		input.addEventListener( 'input', ( event ) => {
			if ( ! event.isComposing ) {
				scheduleSearch( form, 280 );
			}
		} );
		input.addEventListener( 'compositionstart', () => {
			window.clearTimeout( timer );
			request?.abort();
		} );
		form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			scheduleSearch( form, 0 );
		} );
		form.querySelector( 'select' ).addEventListener( 'change', ( event ) => {
			window.setUserSetting( 'meiku_chart_size', event.target.value );
			window.location.assign( formUrl( form ) );
		} );
	}
	initialize();

	root.addEventListener( 'click', async function( event ) {
		const button = event.target.closest( '[data-copy-embed]' );
		if ( button ) {
			const preview = button.closest( '.meiku-library-detail' ).querySelector( '[data-chart-spec]' );
			status.textContent = '';
			const embed = JSON.parse( preview.dataset.chartEmbed || 'null' );
			const copied = typeof embed === 'string' && await copyText( embed );
			button.textContent = copied ? __( 'Copied', 'meiku-charts' ) : __( 'Copy failed', 'meiku-charts' );
			status.textContent = copied ? __( 'Embed code copied.', 'meiku-charts' ) : __( 'Could not copy the embed code.', 'meiku-charts' );
			return;
		}
		const expand = event.target.closest( '[data-expand-places]' );
		if ( expand ) {
			expand.closest( 'details' ).open = false;
			const places = document.getElementById( expand.dataset.expandPlaces );
			places.open = true;
			places.querySelector( 'summary' ).focus();
		}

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
