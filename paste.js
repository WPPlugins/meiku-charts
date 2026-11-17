/**
 * Parse pasted chart data without interpreting or rebuilding its JSON.
 */
( function() {
	'use strict';

	const limit = 512 * 1024;
	const tagAttributes = '(?:"[^"]*"|\'[^\']*\'|[^\'">])*';

	function decode( text ) {
		const textarea = document.createElement( 'textarea' );
		textarea.innerHTML = text.replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
		return textarea.value;
	}

	function attribute( text, name ) {
		const pattern = new RegExp( '(?:^|\\s)' + name + '\\s*=\\s*(?:"([^"]*)"|\'([^\']*)\'|([^\\s"\'=<>`]+))', 'i' );
		const match = pattern.exec( text );
		return match ? decode( match[ 1 ] || match[ 2 ] || match[ 3 ] || '' ) : '';
	}

	function validate( text ) {
		let value;
		if ( new TextEncoder().encode( text ).length > limit ) {
			return { error: 'too-large' };
		}
		try {
			value = JSON.parse( text );
		} catch ( error ) {
			return { error: 'invalid', reason: 'json' };
		}
		if ( ! value || typeof value !== 'object' || Array.isArray( value ) ) {
			return { error: 'invalid', reason: 'object' };
		}
		if ( typeof value.type !== 'string' || ! value.type.trim() ) {
			return { error: 'invalid', reason: 'type' };
		}
		const safe = text.replace( /</g, '\\u003c' ).replace( />/g, '\\u003e' ).replace( /&/g, '\\u0026' );
		return new TextEncoder().encode( safe ).length > limit ? { error: 'too-large' } : safe;
	}

	function parse( input, shortcode ) {
		let text = input;
		const charts = [];
		const opening = new RegExp( '<live-chart(?=[\\s>])(' + tagAttributes + ')>', 'gi' );
		let match;
		let tokens;
		let token;
		let scripts;
		let script;
		let json;
		let table;
		let key;
		let body;
		let fenced;
		let spec;
		let index;

		if ( shortcode ) {
			text = text.replace( /<\/?p\s*>|<br\s*\/?>/gi, '' );
			if ( /&lt;|&quot;/i.test( text ) ) {
				text = decode( text );
			}
			text = text.replace( /\u00a0/g, ' ' );
		}
		if ( /&lt;live-chart/i.test( text ) ) {
			text = decode( text );
		}
		while ( ( match = opening.exec( text ) ) ) {
			tokens = new RegExp( '<script(?=[\\s>])' + tagAttributes + '>[\\s\\S]*?<\\/script\\s*>|<\\/live-chart\\s*>', 'gi' );
			tokens.lastIndex = opening.lastIndex;
			while ( ( token = tokens.exec( text ) ) && ! /^<\/live-chart/i.test( token[ 0 ] ) ) {
				// A closing chart tag in JSON is text, not the end of the host.
			}
			if ( ! token ) {
				return { error: 'invalid', reason: 'missing-json' };
			}
			body = text.slice( opening.lastIndex, token.index );
			opening.lastIndex = tokens.lastIndex;
			scripts = new RegExp( '<script(?=[\\s>])(' + tagAttributes + ')>([\\s\\S]*?)<\\/script\\s*>', 'gi' );
			json = null;
			while ( ( script = scripts.exec( body ) ) ) {
				if ( attribute( script[ 1 ], 'type' ).trim().toLowerCase() === 'application/json' ) {
					json = script[ 2 ];
					break;
				}
			}
			if ( json === null ) {
				return { error: 'invalid', reason: 'missing-json' };
			}
			table = /<table\b[^>]*>[\s\S]*?<\/table\s*>/i.exec( body.slice( scripts.lastIndex ) );
			key = attribute( match[ 1 ], 'license' );
			charts.push( { spec: json, license: /^mk_[a-z2-7]{24}$/.test( key ) ? key : '', fallback: table ? table[ 0 ] : '' } );
		}
		if ( ! charts.length ) {
			fenced = /```[^\r\n`]*\r?\n([\s\S]*?)```/g;
			while ( ( match = fenced.exec( text ) ) ) {
				if ( match[ 1 ].trim().charAt( 0 ) === '{' ) {
					charts.push( { spec: match[ 1 ].trim(), license: '', fallback: '' } );
					break;
				}
			}
			if ( ! charts.length ) {
				body = text.trim();
				table = shortcode ? /<table\b[\s\S]*?<\/table\s*>/i.exec( body ) : null;
				if ( table ) {
					body = body.slice( 0, table.index ).trim();
				}
				if ( ( body.charAt( 0 ) === '{' && body.slice( -1 ) === '}' ) || body.charAt( 0 ) === '[' ) {
					charts.push( { spec: body, license: '', fallback: table ? table[ 0 ] : '' } );
				}
			}
		}
		if ( ! charts.length ) {
			return { error: /^https?:\/\/(?:www\.)?meikucharts\.com(?:[\/?#][^\s]*)?$/i.test( text.trim() ) ? 'link' : 'none' };
		}
		for ( index = 0; index < charts.length; index++ ) {
			spec = validate( charts[ index ].spec );
			if ( typeof spec !== 'string' ) {
				return spec;
			}
			charts[ index ].spec = spec;
		}
		return charts;
	}

	window.meikuChartsPaste = { parse, validate };
}() );
