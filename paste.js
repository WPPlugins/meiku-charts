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

	/**
	 * Read actual HTML elements, keeping raw-text bodies and comments atomic.
	 * @param {string} html Original HTML.
	 * @return {Object} Charts, script tags, and invalid placements.
	 */
	function scanHtml( html ) {
		const attributes = '(?:[^"\'<>]|"[^"]*"|\'[^\']*\')*';
		const tokens = new RegExp( '<!--[\\s\\S]*?(?:-->|$)|<(script|style|textarea|title|xmp|iframe|noembed|noscript)(?=[\\s>])' +
			attributes + '>[\\s\\S]*?(?:<\\/\\1\\s*>|$)|<\\/?(live-chart|template)(?=[\\s/>])' + attributes + '>|<\\/?([a-z][a-z0-9:-]*)(?=[\\s/>])' + attributes + '>', 'gi' );
		const charts = [];
		const scripts = [];
		const errors = [];
		let active = null;
		let depth = 0;
		let templates = 0;
		let match;
		while ( ( match = tokens.exec( html ) ) ) {
			const token = match[ 0 ];
			if ( token.startsWith( '<!--' ) || match[ 3 ] ) {
				continue;
			}
			if ( match[ 2 ]?.toLowerCase() === 'template' ) {
				templates = Math.max( 0, templates + ( /^<\//.test( token ) ? -1 : 1 ) );
				continue;
			}
			if ( templates ) {
				continue;
			}
			if ( match[ 1 ] ) {
				if ( match[ 1 ].toLowerCase() === 'script' ) {
					const opening = token.match( new RegExp( '^<script(?=[\\s>])' + attributes + '>', 'i' ) )[ 0 ];
					const body = token.slice( opening.length ).replace( /<\/script\s*>$/i, '' );
					const type = attribute( opening, 'type' ).trim().toLowerCase();
					scripts.push( { start: match.index, end: tokens.lastIndex, bodyStart: match.index + opening.length,
						bodyEnd: tokens.lastIndex - ( token.match( /<\/script\s*>$/i )?.[ 0 ].length || 0 ),
						hostStart: active?.start ?? null, src: attribute( opening, 'src' ), type, empty: ! body.trim() } );
					if ( active && type === 'application/json' && ! /\s+src(?:\s|=|>)/i.test( opening ) ) {
						active.jsons.push( { text: body, end: tokens.lastIndex } );
					}
				}
				continue;
			}
			if ( ! /^<\//.test( token ) ) {
				if ( active ) {
					active.nested = true;
					depth++;
				} else {
					active = { start: match.index, openEnd: tokens.lastIndex, opening: token, jsons: [], nested: false };
					depth = 1;
				}
				continue;
			}
			if ( ! active ) {
				errors.push( { start: match.index, reason: 'ambiguous' } );
				continue;
			}
			if ( --depth ) {
				continue;
			}
			const hasSpec = /\s+spec(?:\s|=|>)/i.test( active.opening );
			const ambiguous = active.nested || active.jsons.length > 1 || ( hasSpec && active.jsons.length > 0 );
			const spec = ambiguous ? { error: 'invalid', reason: 'ambiguous' }
				: validate( hasSpec ? attribute( active.opening, 'spec' ) : ( active.jsons[ 0 ]?.text || '' ) );
			if ( typeof spec === 'string' ) {
				const after = html.slice( active.jsons[ 0 ]?.end || active.openEnd, match.index );
				const table = after.match( /<table\b[^>]*>[\s\S]*?<\/table\s*>/i );
				const license = attribute( active.opening, 'license' );
				charts.push( { start: active.start, end: tokens.lastIndex, opening: active.opening,
					attributes: { spec, license: /^mk_[a-z2-7]{24}$/.test( license ) ? license : '', fallback: table ? table[ 0 ] : '' } } );
			} else {
				errors.push( { start: active.start, reason: spec.reason || spec.error } );
			}
			active = null;
		}
		if ( active ) {
			errors.push( { start: active.start, reason: 'ambiguous' } );
		}
		return { charts, scripts, errors };
	}

	/**
	 * Recover inert JSON after core's Classic autop inserts formatting tags.
	 * Only invalid JSON inside an otherwise unambiguous chart is considered.
	 *
	 * @param {string} html Classic block content after core autop.
	 * @return {string} Content with valid chart JSON restored.
	 */
	function classicHtml( html ) {
		const scanned = scanHtml( html );
		const damaged = new Set( scanned.errors.filter( ( error ) => error.reason === 'json' ).map( ( error ) => error.start ) );
		for ( const script of scanned.scripts.reverse() ) {
			if ( script.type !== 'application/json' || script.src || ! damaged.has( script.hostStart ) ) {
				continue;
			}
			const body = html.slice( script.bodyStart, script.bodyEnd );
			let fixed = '';
			let quoted = false;
			let escaped = false;
			for ( let index = 0; index < body.length; index++ ) {
				const char = body[ index ];
				if ( ! quoted && char === '<' ) {
					const tag = body.slice( index ).match( /^<(?:br\s*\/|br|\/?p)\s*>/i );
					if ( tag ) {
						index += tag[ 0 ].length - 1;
						continue;
					}
				}
				fixed += char;
				if ( escaped ) {
					escaped = false;
				} else if ( quoted && char === '\\' ) {
					escaped = true;
				} else if ( char === '"' ) {
					quoted = ! quoted;
				}
			}
			if ( typeof validate( fixed ) === 'string' ) {
				html = html.slice( 0, script.bodyStart ) + fixed + html.slice( script.bodyEnd );
			}
		}
		return html;
	}

	window.meikuChartsPaste = { parse, validate, scanHtml, classicHtml };
}() );
