( function() {
	'use strict';
	const { __ } = wp.i18n;
	const origin = 'https://meikucharts.com';
	const requests = new Map();
	const storeKey = 'meiku-return:' + location.pathname + location.search;
	const stale = () => __( 'The post changed. Open the WordPress editor to review the latest version.', 'meiku-charts' );
	const update = ( id, data ) => wp.apiFetch( { path: '/meiku-charts/v1/return/' + id, method: 'POST', data } );

	function notice( message, edit, undo ) {
		document.querySelector( '.meiku-return-notice' )?.remove();
		const bar = document.createElement( 'div' );
		bar.className = 'meiku-return-notice';
		bar.setAttribute( 'role', 'status' );
		if ( undo ) {
			const check = document.createElement( 'span' );
			check.className = 'meiku-return-check';
			check.setAttribute( 'aria-hidden', 'true' );
			check.textContent = '✓';
			bar.append( check );
		}
		const text = document.createElement( 'span' );
		text.textContent = message;
		bar.append( text );
		if ( edit ) {
			const link = document.createElement( 'a' );
			link.href = edit;
			link.textContent = __( 'Open post editor', 'meiku-charts' );
			bar.append( link );
		}
		if ( undo ) {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'has-text-color has-background';
			button.textContent = __( 'Undo', 'meiku-charts' );
			button.onclick = async () => {
				button.disabled = true;
				try {
					await update( undo.post, undo );
					location.reload();
				} catch ( error ) {
					notice( error.message || stale(), edit );
				}
			};
			bar.append( button );
		}
		document.body.append( bar );
	}

	async function open( spec, context, receive ) {
		const { href, spec: messageSpec, reason } = window.meikuChartsPaste.makerLink( spec, true );
		if ( ! href ) {
			if ( reason === 'too-large' ) {
				notice( __( 'This chart is too large for one block (512 KB max).', 'meiku-charts' ), context.edit );
			}
			return;
		}
		const bytes = crypto.getRandomValues( new Uint8Array( 16 ) );
		const id = Array.from( bytes, ( value ) => value.toString( 16 ).padStart( 2, '0' ) ).join( '' );
		const { license, edit, postContent, ...publicFields } = context;
		const child = window.open( 'about:blank', '_blank' );
		if ( child && crypto.subtle && typeof postContent === 'string' ) {
			const fingerprint = async ( value ) => {
				const digest = await crypto.subtle.digest( 'SHA-256', new TextEncoder().encode( value ) );
				return Array.from( new Uint8Array( digest ), ( byte ) => byte.toString( 16 ).padStart( 2, '0' ) ).join( '' );
			};
			[ publicFields.chart, publicFields.version ] = await Promise.all( [ fingerprint( spec ), fingerprint( postContent ) ] );
		}
		if ( child ) {
			requests.set( id, { child, context, receive, messageSpec } );
			const publicContext = { ...publicFields, id, origin: location.origin };
			if ( messageSpec ) {
				publicContext.transport = 'message';
			}
			const fragment = messageSpec ? '#wp=' : '&wp=';
			child.location.replace( href + fragment + encodeURIComponent( JSON.stringify( publicContext ) ) );
		}
	}

	window.addEventListener( 'message', async ( event ) => {
		const data = event.data;
		if ( event.origin !== origin || ! data || typeof data !== 'object' ) {
			return;
		}
		const job = requests.get( data.id );
		if ( ! job || event.source !== job.child || job.child.closed ) {
			return;
		}
		const { context, child } = job;
		const reply = ( type, fields = {} ) => child.postMessage( { type, id: data.id, ...fields }, origin );
		if ( data.type === 'meiku:ready' ) {
			const fields = { license: context.license || '' };
			if ( job.messageSpec ) {
				fields.spec = job.messageSpec;
			}
			reply( 'meiku:connected', fields );
			return;
		}
		if ( data.type !== 'meiku:update' || job.busy || typeof data.content !== 'string' ) {
			return;
		}
		job.busy = true;
		try {
			if ( data.content.length > 2 * 1024 * 1024 ) {
				throw new Error( __( 'The embed is too large.', 'meiku-charts' ) );
			}
			const charts = window.meikuChartsPaste.parse( data.content );
			if ( ! Array.isArray( charts ) || charts.length !== 1 ) {
				throw new Error( __( 'Paste exactly one chart.', 'meiku-charts' ) );
			}
			if ( job.receive ) {
				if ( ! job.receive( charts[ 0 ] ) ) {
					throw new Error( stale() );
				}
				reply( 'meiku:done' );
			} else {
				const result = await update( context.post, { target: context.target, version: context.version, chart: context.chart, content: data.content } );
				reply( 'meiku:done' );
				if ( result.changed ) {
					const message = __( 'Chart updated in this post.', 'meiku-charts' );
					if ( document.querySelector( '.meiku-library' ) ) {
						window.dispatchEvent( new CustomEvent( 'meiku-library-updated', { detail: result.item } ) );
						notice( message, '', result );
					} else {
						try {
							sessionStorage.setItem( storeKey, JSON.stringify( result ) );
							location.reload();
						} catch {
							notice( message, '', result );
						}
					}
				}
			}
			requests.delete( data.id );
		} catch ( error ) {
			reply( 'meiku:error', { message: error.message || stale() } );
			notice( error.message || stale(), context.edit );
		} finally {
			job.busy = false;
		}
	} );
	window.meikuChartsReturn = { open };
	function enableReturnButtons() {
		document.querySelectorAll( '.meiku-return-menu [data-return-open]:disabled' ).forEach( ( button ) => {
			button.disabled = false;
		} );
	}
	enableReturnButtons();
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', enableReturnButtons, { once: true } );
	}
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-return-open]' );
		if ( ! button ) {
			return;
		}
		const context = JSON.parse( button.closest( '[data-meiku-context]' ).dataset.meikuContext );
		const chart = button.closest( '.meiku-return-chart' )?.querySelector( 'live-chart script[type="application/json"]' );
		const spec = chart?.textContent || button.closest( '.meiku-library-detail' )?.querySelector( '[data-chart-spec]' )?.dataset.chartSpec;
		open( spec, { ...context, mode: 'post' } );
	} );
	document.addEventListener( 'keydown', ( event ) => {
		const menu = event.target.closest( '.meiku-return-menu details[open]' );
		if ( menu && event.key === 'Escape' ) {
			menu.open = false;
			menu.querySelector( 'summary' ).focus();
		}
	} );
	window.addEventListener( 'pagehide', () => requests.clear() );
	try {
		const undo = JSON.parse( sessionStorage.getItem( storeKey ) );
		sessionStorage.removeItem( storeKey );
		if ( undo ) {
			notice( __( 'Chart updated in this post.', 'meiku-charts' ), '', undo );
		}
	} catch {
		// Browser privacy settings may disable session storage.
	}
}() );
