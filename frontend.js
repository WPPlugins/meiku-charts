/** Preserve the initial HTML table's space before the hosted element upgrades. */
( function() {
	'use strict';
	const charts = Array.from( document.querySelectorAll( '.meiku-charts-embed > live-chart' ) );
	const inferred = new WeakSet();
	const exposed = new WeakSet();
	const chartHeight = 'clamp(300px,50cqw,640px)';
	function ready( chart ) {
		const state = chart.getAttribute( 'state' ) || chart.getAttribute( 'data-live-charts-state' );
		if ( state !== 'idle' ) {
			return;
		}
		chart.style.removeProperty( 'min-height' );
		chart.style.overflow = 'visible';
		const kind = chart.getAttribute( 'data-live-charts-type' );
		const graph = kind ? kind === 'chart' : chart.parentElement.classList.contains( 'meiku-charts-graph' );
		if ( graph ) {
			chart.parentElement.style.containerType = 'inline-size';
			chart.parentElement.style.flex = '1 1 100%';
			chart.style.height = chartHeight;
			chart.style.display = 'flex';
		} else {
			chart.style.height = 'auto';
			chart.style.display = 'block';
			if ( chart.parentElement.classList.contains( 'meiku-charts-table' ) ) {
				chart.parentElement.style.removeProperty( 'container-type' );
				chart.parentElement.style.removeProperty( 'flex' );
			}
		}
	}
	function fallback() {
		charts.forEach( function( chart ) {
			const state = chart.getAttribute( 'state' ) || chart.getAttribute( 'data-live-charts-state' );
			if ( state === 'idle' ) {
				return;
			}
			exposed.add( chart );
			chart.style.removeProperty( 'min-height' );
			chart.style.height = 'auto';
			chart.style.overflow = 'visible';
			chart.style.display = 'block';
		} );
	}
	const states = new MutationObserver( function( mutations ) {
		mutations.forEach( function( mutation ) {
			ready( mutation.target );
		} );
	} );
	charts.forEach( function( chart ) {
		const idle = chart.getAttribute( 'state' ) === 'idle' || chart.getAttribute( 'data-live-charts-state' ) === 'idle';
		if ( ! idle && chart.querySelector( 'table' ) && chart.parentElement.classList.contains( 'meiku-charts-table' ) ) {
			chart.style.minHeight = Math.ceil( chart.getBoundingClientRect().height ) + 'px';
		}
		states.observe( chart, { attributes: true, attributeFilter: [ 'state', 'data-live-charts-state', 'data-live-charts-type' ] } );
		ready( chart );
	} );
	// Theme fonts can reflow the visible fallback after this footer dependency.
	// Refresh before the element is defined, then release once at its first idle.
	if ( document.fonts ) {
		document.fonts.ready.then( function() {
			if ( customElements.get( 'live-chart' ) ) {
				return;
			}
			charts.forEach( function( chart ) {
				if ( ! exposed.has( chart ) && chart.querySelector( 'table' ) && chart.parentElement.classList.contains( 'meiku-charts-table' ) ) {
					chart.style.minHeight = Math.ceil( chart.getBoundingClientRect().height ) + 'px';
				}
			} );
		} );
	}
	// Capture also covers the following module tag, parsed after this dependency.
	document.addEventListener( 'error', function( event ) {
		if ( event.target.matches?.( 'script[data-meiku-charts-service], script#meiku-charts-service-js' ) ) {
			fallback();
		}
	}, true );
	const grace = setTimeout( function() {
		if ( ! customElements.get( 'live-chart' ) ) {
			fallback();
		}
	}, 6000 );
	customElements.whenDefined( 'live-chart' ).then( function() {
		clearTimeout( grace );
		charts.forEach( ready );
	} );
	function syncTheme() {
		charts.forEach( function( chart ) {
			const json = chart.querySelector( 'script[type="application/json"]' );
			let spec;
			try {
				spec = JSON.parse( json.textContent );
			} catch ( error ) {
				return;
			}
			if ( spec.options?.variant !== 'auto' && spec.variant !== 'auto' ) {
				return;
			}
			const previous = chart.style.colorScheme;
			if ( inferred.has( chart ) ) {
				chart.style.removeProperty( 'color-scheme' );
			}
			const explicit = [ document.documentElement, document.body ].some( function( node ) {
				return [ 'data-theme', 'data-color-scheme', 'data-mode', 'data-bs-theme' ].some( function( name ) {
					return node.hasAttribute( name );
				} ) || /(?:^|\s)(?:(?:dark|light)(?:-?mode|-theme)?|(?:theme|is|mode)-(?:dark|light))(?:\s|$)/.test( node.className );
			} );
			if ( ! explicit && ! /^(light|dark)$/.test( getComputedStyle( chart ).colorScheme ) ) {
				let parent = chart.parentElement;
				while ( parent ) {
					const color = getComputedStyle( parent ).backgroundColor;
					const rgb = /^rgba?\(/.test( color ) && color.match( /[\d.]+/g ).map( Number );
					if ( rgb && ( rgb.length === 3 || rgb[ 3 ] > 0.9 ) ) {
						const brightness = ( rgb[ 0 ] * 0.2126 ) + ( rgb[ 1 ] * 0.7152 ) + ( rgb[ 2 ] * 0.0722 );
						chart.style.colorScheme = brightness < 128 ? 'dark' : 'light';
						inferred.add( chart );
						break;
					}
					parent = parent.parentElement;
				}
			}
			if ( previous !== chart.style.colorScheme && customElements.get( 'live-chart' ) ) {
				chart.spec = spec;
			}
		} );
	}
	syncTheme();
	const observer = new MutationObserver( syncTheme );
	[ document.documentElement, document.body ].forEach( function( node ) {
		observer.observe( node, { attributes: true } );
	} );
	observer.observe( document.head, { childList: true, subtree: true, characterData: true } );
}() );
