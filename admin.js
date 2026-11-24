( function() {
	'use strict';

	const creditLine = document.querySelector( '[data-credit-line]' );
	const creditButtons = document.querySelectorAll( '[data-preview-credit]' );
	for ( const button of creditButtons ) {
		button.addEventListener( 'click', function() {
			for ( const option of creditButtons ) {
				option.setAttribute( 'aria-pressed', String( option === button ) );
			}
			creditLine.textContent = button.dataset.previewCredit;
		} );
	}

	const review = document.querySelector( '[data-meiku-review]' );
	review?.querySelector( '[data-meiku-leave-review]' )?.addEventListener( 'click', function() {
		// Keep the native new-tab form submission and move focus in this tab.
		review.hidden = true;
		document.querySelector( '.meiku-screen-heading h1' )?.focus( { preventScroll: true } );
	} );

	const section = document.querySelector( '.meiku-charts-settings__ai' );
	if ( ! section ) {
		return;
	}
	const status = section.querySelector( '.meiku-charts-copy-status' );
	const timers = new WeakMap();

	function fallbackCopy( text ) {
		const active = section.ownerDocument.activeElement;
		const field = document.createElement( 'textarea' );
		field.value = text;
		field.readOnly = true;
		field.setAttribute( 'aria-label', section.dataset.copyLabel );
		field.className = 'meiku-charts-copy-field';
		document.body.appendChild( field );
		field.select();
		try {
			return document.execCommand( 'copy' );
		} finally {
			field.remove();
			if ( active ) {
				active.focus( { preventScroll: true } );
			}
		}
	}

	section.querySelectorAll( '[data-copy-target]' ).forEach( function( button ) {
		const copyText = button.textContent.trim();
		const copyLabel = button.getAttribute( 'aria-label' ) || copyText;
		button.addEventListener( 'click', async function() {
			const target = document.getElementById( button.dataset.copyTarget );
			if ( ! target ) {
				return;
			}
			clearTimeout( timers.get( button ) );
			button.textContent = copyText;
			button.setAttribute( 'aria-label', copyLabel );
			status.textContent = '';
			let copied = false;
			try {
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					await navigator.clipboard.writeText( target.textContent );
					copied = true;
				}
			} catch {
				// A browser can expose the API while denying clipboard access.
			}
			if ( ! copied ) {
				try {
					copied = fallbackCopy( target.textContent );
				} catch {
					copied = false;
				}
			}
			status.textContent = copied ? section.dataset.copySuccess : section.dataset.copyError;
			if ( copied ) {
				button.textContent = section.dataset.copiedLabel;
				button.setAttribute( 'aria-label', section.dataset.copiedLabel + ': ' + button.dataset.copyContext );
				timers.set( button, setTimeout( function() {
					button.textContent = copyText;
					button.setAttribute( 'aria-label', copyLabel );
				}, 2500 ) );
			}
		} );
	} );
}() );
