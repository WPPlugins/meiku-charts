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

	function attribute( text, name, missing = '' ) {
		const tokens = /([^\s"'=<>/]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>\x60]+)))?/g;
		let field;
		while ( ( field = tokens.exec( text ) ) ) {
			if ( field[ 1 ].toLowerCase() === name ) {
				return decode( field[ 2 ] ?? field[ 3 ] ?? field[ 4 ] ?? '' );
			}
		}
		return missing;
	}

	function liveFields( attributes ) {
		const id = attributes.src;
		if ( typeof id !== 'string' || ! /^t_[a-z2-7]{16}$/.test( id ) ) {
			return {};
		}
		const live = { src: id };
		for ( const name of [ 'data-live-version', 'data-live-at' ] ) {
			const value = attributes[ name ];
			if ( value === undefined || value === '' ) {
				continue;
			}
			if ( typeof value !== 'string' || ! /^\d+$/.test( value ) || ! Number.isSafeInteger( Number( value ) ) ) {
				return {};
			}
			live[ name ] = value;
		}
		return live;
	}

	function readLive( opening ) {
		const fields = {};
		for ( const name of [ 'src', 'data-live-version', 'data-live-at' ] ) {
			const value = attribute( opening, name, null );
			if ( value === '' ) {
				return {};
			}
			if ( value !== null ) {
				fields[ name ] = value;
			}
		}
		return liveFields( fields );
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
			charts.push( { ...readLive( match[ 1 ] ), spec: json, license: /^mk_[a-z2-7]{24}$/.test( key ) ? key : '', fallback: table ? table[ 0 ] : '' } );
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
					attributes: { ...readLive( active.opening ), spec, license: /^mk_[a-z2-7]{24}$/.test( license ) ? license : '', fallback: table ? table[ 0 ] : '' } } );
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

	const makerPaths = new Map( [
		[ 'column', '/column-chart-maker' ], [ 'bar', '/bar-graph-maker' ], [ 'donut', '/pie-chart-maker' ],
		[ 'line', '/line-graph-maker' ], [ 'streamgraph', '/streamgraph-maker' ], [ 'dotplot', '/dot-plot-maker' ],
		[ 'sankey', '/sankey-maker' ], [ 'xy', '/scatter-plot-maker' ], [ 'boxplot', '/box-plot-maker' ],
		[ 'ridgeline', '/ridgeline-maker' ], [ 'bump', '/bump-chart-maker' ], [ 'treemap', '/treemap-maker' ],
		[ 'sunburst', '/sunburst-maker' ],
		[ 'gauge', '/gauge-chart-maker' ], [ 'radar', '/radar-chart-maker' ], [ 'map', '/us-map-maker' ],
		[ 'timeline', '/timeline-maker' ],
	] );

	// Keep in sync with @live-charts/share-state chartEditingLink: every map region but the
	// US has a maker of its own (/world-map-maker, /europe-map-maker, /africa-map-maker…).
	function makerPath( spec ) {
		const region = spec.options?.region ?? spec.region;
		if ( spec.type === 'map' && typeof region === 'string' && /^[a-z]+(?:-[a-z]+)*$/.test( region ) && region !== 'us-states' ) {
			return '/' + region + '-map-maker';
		}
		return makerPaths.get( spec.type ) ?? '/chart-maker';
	}
	// Keep this build-free encoder in sync with @live-charts/share-state.
	const maxMakerStateBytes = Math.floor( ( 24000 - '#s='.length ) * 3 / 4 );

	function emptyTableCell( cell ) {
		if ( cell === null || cell === undefined ) {
			return true;
		}
		if ( typeof cell === 'string' ) {
			return ! cell.trim();
		}
		return typeof cell === 'object' && ( cell.kind === 'empty' ||
			( typeof cell.text === 'string' && ! cell.text.trim() && ! cell.note ) );
	}

	function makerLink( storedSpec, allowMessage = false ) {
		let spec;
		try {
			spec = JSON.parse( storedSpec );
		} catch {
			return { reason: 'unsupported' };
		}
		if ( typeof spec?.type !== 'string' || ! spec.data || typeof spec.data !== 'object' ||
			[ 'story', 'matrix' ].includes( spec.type ) ) {
			return { reason: 'unsupported' };
		}
		const isTable = spec.type === 'table';
		if ( isTable ) {
			const rows = spec.data.rows;
			if ( ! Array.isArray( rows ) || rows.every( ( row ) => Array.isArray( row ) && row.every( emptyTableCell ) ) ) {
				return { reason: 'unsupported' };
			}
			if ( rows.length > 200 && ! allowMessage ) {
				return { reason: 'table_rows' };
			}
		} else if ( [ 'dotplot', 'number' ].includes( spec.type ) && Array.isArray( spec.data.series ) &&
			spec.data.series.some( ( series ) => Array.isArray( series?.values ) && series.values.includes( null ) ) ) {
			return { reason: 'unsupported' };
		}
		const path = isTable ? '/table-maker' : makerPath( spec );
		const maker = 'https://meikucharts.com' + path;
		function messageLink() {
			if ( ! allowMessage ) {
				return { reason: 'too_long', isTable };
			}
			const safe = validate( storedSpec );
			return typeof safe === 'string' ? { href: maker, isTable, spec: safe } : { reason: safe.error, isTable };
		}
		// Let the maker explain its row limit and offer the original file.
		if ( isTable && spec.data.rows.length > 200 ) {
			return messageLink();
		}
		const state = JSON.stringify( {
			v: 1, d: JSON.stringify( spec ), th: typeof spec.theme === 'string' ? spec.theme : 'editorial',
			va: typeof spec.variant === 'string' ? spec.variant : '',
			x: isTable ? { tableSpecVersion: 1 } : { chartSpecVersion: 1 },
		} );
		if ( state.length > maxMakerStateBytes ) {
			return messageLink();
		}
		const bytes = new TextEncoder().encode( state );
		if ( bytes.length > maxMakerStateBytes ) {
			return messageLink();
		}
		let binary = '';
		for ( const byte of bytes ) {
			binary += String.fromCharCode( byte );
		}
		const encoded = btoa( binary ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
		return { href: maker + '#s=' + encoded, isTable };
	}

	window.meikuChartsPaste = { parse, validate, liveFields, scanHtml, classicHtml, makerLink };
}() );
