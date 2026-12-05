/**
 * Readable, build-free block editor integration.
 *
 * @param {Object} wp WordPress globals.
 */
( function( wp ) {
	'use strict';
	const el = wp.element.createElement;
	const __ = wp.i18n.__;
	const parser = window.meikuChartsPaste;
	const blockName = 'meiku-charts/chart';
	function BrandMark() {
		const id = 'meiku-' + wp.element.useId().replace( /:/g, '' ) + '-';
		const gradients = [
			[ 'blue', '#68caff', '#268ee9', '#1555ac' ],
			[ 'green', '#b0e880', '#79bc4e', '#477d34' ],
			[ 'red', '#ff8980', '#ed4c49', '#ae252b' ],
			[ 'arc', '#839caf', '#384e61', '#22313e' ],
		];
		return el( 'svg', { viewBox: '0 0 512 512', width: 40, height: 40, 'aria-hidden': true, focusable: false },
			el( 'defs', null, gradients.map( function( colors ) {
				return el( 'linearGradient', { key: colors[ 0 ], id: id + colors[ 0 ], x1: 0, y1: 0, x2: 0.8, y2: 1 },
					colors.slice( 1 ).map( function( color, index ) {
						return el( 'stop', { key: index, offset: index / 2, stopColor: color } );
					} ) );
			} ) ),
			[ [ 83, 254, 92, 150, 'blue' ], [ 181, 188, 94, 215, 'green' ], [ 282, 99, 101, 300, 'red' ] ].map( function( bar ) {
				return el( 'rect', { key: bar[ 4 ], x: bar[ 0 ], y: bar[ 1 ], width: bar[ 2 ], height: bar[ 3 ], rx: 24, fill: 'url(#' + id + bar[ 4 ] + ')', stroke: '#ffffff', strokeOpacity: 0.45, strokeWidth: 2 } );
			} ),
			el( 'path', { d: 'M382 128C450 122 493 155 484 207C470 290 330 370 195 403C102 426 35 421 28 388C24 364 45 333 83 307V336C57 359 57 376 87 381C151 390 280 346 362 292C414 257 447 217 438 188C433 165 411 152 382 153Z', fill: 'url(#' + id + 'arc)' } ) );
	}
	const brandIcon = function() {
		return el( BrandMark );
	};
	const serviceUrl = window.meikuChartsEditor.scriptUrl;
	function makerIcon( isTable ) {
		const asset = isTable ? 'table.svg' : 'chart.svg';
		return el( 'img', { src: window.meikuChartsEditor.iconsUrl + asset, width: 22, height: 22, alt: '' } );
	}

	function externalArrow() {
		return el( 'svg', { width: 12, height: 12, viewBox: '0 0 16 16', fill: 'none', 'aria-hidden': true, focusable: false },
			el( 'path', { d: 'M4 12L12 4m-6 0h6v6', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round' } ) );
	}

	function editInMaker( storedSpec, onClick ) {
		const { href, reason, isTable, spec } = parser.makerLink( storedSpec, Boolean( onClick ) );
		if ( href ) {
			return el( wp.components.Button, {
				...( spec ? { type: 'button' } : { href, target: '_blank', rel: 'noopener noreferrer' } ),
				onClick, variant: 'secondary', className: 'meiku-charts-maker',
			}, makerIcon( isTable ),
			isTable ? __( 'Edit in Table Maker', 'meiku-charts' ) : __( 'Edit in Chart Maker', 'meiku-charts' ),
			externalArrow(),
			el( 'span', { className: 'screen-reader-text' }, ' ', __( '(opens in a new tab)', 'meiku-charts' ) ),
			);
		}
		let messageText = __( 'This item cannot open in Chart Maker or Table Maker.', 'meiku-charts' );
		if ( reason === 'too-large' ) {
			messageText = __( 'This chart is too large for one block (512 KB max).', 'meiku-charts' );
		} else if ( reason === 'too_long' ) {
			messageText = isTable ? __( 'This table is too large to open from a link.', 'meiku-charts' )
				: __( 'This chart is too large to open from a link.', 'meiku-charts' );
		} else if ( reason === 'table_rows' ) {
			messageText = __( 'Table Maker can open tables with up to 200 rows.', 'meiku-charts' );
		}
		return el( 'p', { className: 'meiku-charts-maker-note' }, messageText );
	}

	function blocks( charts ) {
		return charts.map( function( chart ) {
			return wp.blocks.createBlock( blockName, chart );
		} );
	}

	function htmlContent( attributes, block ) {
		if ( attributes && typeof attributes.content === 'string' ) {
			return attributes.content;
		}
		return block ? wp.blocks.getBlockContent( block ) : '';
	}

	function convertHtml( content ) {
		return pureEmbed( content ) ? blocks( parser.parse( content ) ) : null;
	}

	function htmlBlock( name, content ) {
		const schema = wp.blocks.getBlockType( name ).attributes;
		return schema.content ? wp.blocks.createBlock( name, { content } ) : wp.blocks.createBlock( name, {}, [], [ content ] );
	}

	// Isolate surrounding HTML. Chart JSON bypasses core/html's safeHTML,
	// which removes every script child, including inert application/json.
	function HtmlFragment( props ) {
		const doc = new DOMParser().parseFromString( props.html, 'text/html' );
		const allowed = new Set( [ 'p', 'div', 'span', 'section', 'article', 'aside', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'br', 'hr',
			'blockquote', 'pre', 'code', 'b', 'strong', 'i', 'em', 'u', 's', 'small', 'sup', 'sub',
			'ul', 'ol', 'li', 'a', 'img', 'figure', 'figcaption', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td' ] );
		const safe = doc.createElement( 'div' );
		function append( parent, node ) {
			if ( node.nodeType === 3 ) {
				parent.appendChild( doc.createTextNode( node.textContent ) );
			} else if ( allowed.has( node.localName ) && node.namespaceURI === 'http://www.w3.org/1999/xhtml' ) {
				const copy = doc.createElement( node.localName );
				if ( node.localName === 'img' ) {
					copy.setAttribute( 'alt', node.getAttribute( 'alt' ) || '' );
					const src = node.getAttribute( 'src' );
					if ( src && /^https?:\/\//i.test( src ) ) {
						copy.setAttribute( 'src', src );
					}
				}
				if ( [ 'td', 'th' ].includes( node.localName ) ) {
					[ 'colspan', 'rowspan' ].forEach( ( name ) => {
						if ( /^\d{1,3}$/.test( node.getAttribute( name ) || '' ) ) {
							copy.setAttribute( name, node.getAttribute( name ) );
						}
					} );
				}
				Array.from( node.childNodes ).forEach( ( child ) => append( copy, child ) );
				parent.appendChild( copy );
			}
		}
		Array.from( doc.body.childNodes ).forEach( ( node ) => append( safe, node ) );
		return el( wp.components.SandBox, { html: safe.innerHTML, title: __( 'HTML preview', 'meiku-charts' ),
			styles: [ 'body{margin:0;font:16px/1.6 system-ui;color:#1e1e1e}img{max-width:100%;height:auto}a{color:#2271b1}' ] } );
	}

	// The preview replaces core/html's edit UI, so it must carry the block wrapper
	// (data-block, selection, toolbar) that core/html would otherwise render.
	function HtmlBlockWrapper( props ) {
		return el( 'div', wp.blockEditor.useBlockProps( { className: 'meiku-charts-html' } ), props.children );
	}

	function withHtmlCharts( BlockEdit ) {
		return function HtmlCharts( props ) {
			if ( ! [ 'core/html', 'core/freeform' ].includes( props.name ) ) {
				return el( BlockEdit, props );
			}
			// eslint-disable-next-line @wordpress/no-unused-vars-before-return -- Keep hook order stable when the last embed is removed.
			const editing = wp.element.useState( null );
			const block = wp.data.useSelect( ( select ) => select( 'core/block-editor' ).getBlock( props.clientId ), [ props.clientId ] );
			const content = htmlContent( props.attributes, block );
			const scanned = wp.element.useMemo( () => parser.scanHtml( content ), [ content ] );
			if ( ! scanned.charts.length ) {
				return el( BlockEdit, props );
			}
			const children = [];
			let offset = 0;
			for ( const [ index, chart ] of scanned.charts.entries() ) {
				const before = content.slice( offset, chart.start );
				if ( before.trim() ) {
					children.push( el( HtmlFragment, { key: 'html-' + index, html: before } ) );
				}
				children.push( el( 'div', { key: 'chart-' + index, className: 'meiku-charts-html-preview' },
					el( Preview, { ...chart.attributes, position: index } ),
					el( wp.components.Button, { variant: 'tertiary', onClick() {
						const replacement = [];
						if ( content.slice( 0, chart.start ).trim() ) {
							replacement.push( htmlBlock( props.name, content.slice( 0, chart.start ) ) );
						}
						const selected = replacement.length;
						replacement.push( ...blocks( [ chart.attributes ] ) );
						if ( content.slice( chart.end ).trim() ) {
							replacement.push( htmlBlock( props.name, content.slice( chart.end ) ) );
						}
						wp.data.dispatch( 'core/block-editor' ).replaceBlocks( props.clientId, replacement, selected );
					},
					}, __( 'Convert to Meiku Chart', 'meiku-charts' ) ) ) );
				offset = chart.end;
			}
			if ( content.slice( offset ).trim() ) {
				children.push( el( HtmlFragment, { key: 'html-last', html: content.slice( offset ) } ) );
			}
			return el( HtmlBlockWrapper, null,
				el( wp.components.Button, { variant: 'tertiary', 'aria-expanded': editing[ 0 ] !== null, onClick() {
					editing[ 1 ]( editing[ 0 ] === null ? content : null );
				} },
				editing[ 0 ] !== null ? __( 'Preview', 'meiku-charts' ) : __( 'Edit HTML', 'meiku-charts' ) ),
				editing[ 0 ] !== null ? el( 'div', null,
					el( wp.components.TextareaControl, { label: __( 'Edit HTML', 'meiku-charts' ), name: 'meiku-charts-html', autoComplete: 'off', spellCheck: false,
						value: editing[ 0 ], rows: 12, onChange: editing[ 1 ] } ),
					el( wp.components.Button, { variant: 'primary', onClick() {
						wp.data.dispatch( 'core/block-editor' ).replaceBlocks( props.clientId, [ htmlBlock( props.name, editing[ 0 ] ) ] );
					} }, __( 'Apply', 'meiku-charts' ) ),
					el( wp.components.Button, { variant: 'tertiary', onClick() {
						editing[ 1 ]( null );
					} }, __( 'Cancel', 'meiku-charts' ) ) ) : children );
		};
	}
	wp.hooks.addFilter( 'editor.BlockEdit', 'meiku-charts/html-preview', withHtmlCharts );
	wp.hooks.addFilter( 'blocks.getBlockAttributes', 'meiku-charts/classic-json', function( attributes, type ) {
		if ( type.name !== 'core/freeform' || typeof attributes.content !== 'string' ) {
			return attributes;
		}
		const content = parser.classicHtml( attributes.content );
		return content === attributes.content ? attributes : { ...attributes, content };
	} );

	function pureEmbed( content ) {
		const charts = parser.parse( content );
		let index;
		if ( charts.error || ! /<live-chart\b/i.test( content ) ) {
			return false;
		}
		const doc = new DOMParser().parseFromString( '<body>' + content + '</body>', 'text/html' );
		Array.prototype.forEach.call( doc.querySelectorAll( 'live-chart' ), function( node ) {
			node.remove();
		} );
		const scripts = doc.querySelectorAll( 'script' );
		for ( index = 0; index < scripts.length; index++ ) {
			if ( scripts[ index ].type === 'module' &&
				( scripts[ index ].getAttribute( 'src' ) === 'https://meikucharts.com/v1/live-chart.js' ||
				scripts[ index ].getAttribute( 'src' ) === serviceUrl ) && ! scripts[ index ].textContent.trim() ) {
				scripts[ index ].remove();
			}
		}
		return ! doc.body.innerHTML.trim() && ! doc.head.innerHTML.trim();
	}

	function message( error ) {
		const files = {
			'file-count': __( 'Drop one file at a time.', 'meiku-charts' ),
			'file-type': __( 'Use an HTML, TXT, or JSON file with embed code or an AI answer.', 'meiku-charts' ),
			'file-size': __( 'Use up to 4 MB of data and try again.', 'meiku-charts' ),
			'file-read': __( 'This file could not be read. Try again, or paste its contents.', 'meiku-charts' ),
			spreadsheet: __( 'Turn a spreadsheet into a chart in Chart Maker.', 'meiku-charts' ),
			'outdated-update': __( 'This block changed while you were editing. Open Update data again.', 'meiku-charts' ),
		};
		if ( files[ error.error ] ) {
			return files[ error.error ];
		}
		const reasons = {
			'missing-json': __( 'The chart has no JSON script.', 'meiku-charts' ),
			json: __( 'The chart JSON is not valid.', 'meiku-charts' ),
			object: __( 'The chart JSON must be an object.', 'meiku-charts' ),
			type: __( 'The chart JSON needs a non-empty type.', 'meiku-charts' ),
		};
		if ( error.error === 'link' ) {
			return __( 'This is a link to Meiku Charts. Open it, choose Export, then Copy embed, and paste the code here.', 'meiku-charts' );
		}
		if ( error.error === 'none' ) {
			return __( 'No chart found. Paste the embed code from Meiku Charts, an AI answer with it, or chart JSON.', 'meiku-charts' );
		}
		if ( error.error === 'too-large' ) {
			return __( 'This chart is too large for one block (512 KB max).', 'meiku-charts' );
		}
		return reasons[ error.reason ] + ' ' + __( 'Copy the embed code again from Meiku Charts.', 'meiku-charts' );
	}

	function ExampleIcon( props ) {
		const icons = {
			gauge: 'compact-gauge-chart.svg',
			radar: 'compact-radar-chart.svg',
			map: 'compact-us-map.svg',
			'world-map': 'compact-world-map.svg',
			timeline: 'compact-timeline-chart.svg',
			story: 'compact-story-video.svg',
		};
		if ( icons[ props.type ] ) {
			return el( 'img', { src: window.meikuChartsEditor.iconsUrl + icons[ props.type ], alt: '', width: 48, height: 48 } );
		}
		let shape;
		if ( props.type === 'column' ) {
			shape = [ 40, 27, 20, 15, 10 ].map( function( height, index ) {
				return el( 'rect', { key: index, x: 10 + ( index * 22 ), y: 46 - height, width: 14, height, rx: 2, fill: 'currentColor', opacity: 1 - ( index * 0.12 ) } );
			} );
		} else if ( props.type === 'line' ) {
			shape = el( 'path', { d: 'M8 40L24 29L40 31L57 21L74 19L91 11L112 6', fill: 'none', stroke: 'currentColor', strokeWidth: 3, strokeLinecap: 'round', strokeLinejoin: 'round' } );
		} else {
			shape = [ 0, 1, 2 ].map( function( row ) {
				return el( 'g', { key: row }, el( 'rect', { x: 8, y: 6 + ( row * 15 ), width: 104, height: 12, rx: 2, fill: 'currentColor', opacity: 0.08 } ),
					el( 'path', { d: 'M16 ' + ( 12 + ( row * 15 ) ) + 'h26', stroke: 'currentColor', strokeWidth: 2 } ),
					el( 'rect', { x: 66, y: 9 + ( row * 15 ), width: 36 - ( row * 8 ), height: 6, rx: 1, fill: 'currentColor', opacity: 0.6 } ) );
			} );
		}
		return el( 'svg', { viewBox: '0 0 120 52', width: 120, height: 52, 'aria-hidden': true }, shape );
	}

	const linesByCanvas = new WeakMap();

	function supportsColumnLines( doc ) {
		if ( ! linesByCanvas.has( doc ) ) {
			linesByCanvas.set( doc, new Promise( ( resolve ) => {
				const offscreen = doc.createElement( 'div' );
				offscreen.className = 'meiku-data-probe';
				offscreen.inert = true;
				offscreen.setAttribute( 'aria-hidden', 'true' );
				const probe = doc.createElement( 'live-chart' );
				const script = doc.createElement( 'script' );
				script.type = 'application/json';
				script.textContent = '{"type":"table","data":{"columns":["A","B"],"rows":[["a","b"]]},"options":{"table":{"lines":"grid"}}}';
				probe.appendChild( script );
				offscreen.appendChild( probe );
				const view = doc.defaultView;
				const observer = new view.MutationObserver( () => {
					const state = probe.getAttribute( 'state' ) || probe.getAttribute( 'data-live-charts-state' );
					if ( state === 'idle' || state === 'error' ) {
						finish( state === 'idle' && view.getComputedStyle( probe ).getPropertyValue( '--meiku-column-lines' ).trim() === '1' );
					}
				} );
				const timer = view.setTimeout( () => finish( false ), 8000 );
				function finish( supported ) {
					observer.disconnect();
					view.clearTimeout( timer );
					offscreen.remove();
					resolve( supported );
				}
				observer.observe( probe, { attributes: true, attributeFilter: [ 'state', 'data-live-charts-state' ] } );
				doc.body.appendChild( offscreen );
			} ) );
		}
		return linesByCanvas.get( doc );
	}

	function withColumnLines( spec, lines ) {
		const options = spec.options || {};
		return JSON.stringify( { ...spec, options: { ...options, table: { ...spec.table, ...options.table, lines } } } );
	}

	function Preview( props ) {
		const ref = wp.element.useRef();
		const ready = wp.element.useRef();
		wp.element.useEffect( function() {
			const spec = parser.validate( props.spec );
			if ( typeof spec !== 'string' ) {
				return;
			}
			const container = ref.current;
			const doc = container.ownerDocument;
			const chart = doc.createElement( 'live-chart' );
			const type = JSON.parse( spec ).type;
			for ( const [ name, value ] of Object.entries( parser.liveFields( props ) ) ) {
				chart.setAttribute( name, value );
			}
			if ( props.highlightLines ) {
				chart.setAttribute( 'data-meiku-column-lines-preview', '' );
			}
			chart.style.cssText = 'display:flex;width:100%;height:' + ( type === 'table' || type === 'story' ? 'auto' : '100%' ) + ';min-height:0';
			if ( /^mk_[a-z2-7]{24}$/.test( props.license ) ) {
				chart.setAttribute( 'license', props.license );
			}
			const json = doc.createElement( 'script' );
			json.type = 'application/json';
			json.textContent = spec;
			chart.appendChild( json );
			function onHostedUpdate( event ) {
				props.onHostedUpdate?.( { src: props.src, at: event.detail.updatedAt } );
			}
			chart.addEventListener( 'meiku-live-update', onHostedUpdate );
			container.replaceChildren( chart );
			function releaseHeight() {
				const state = chart.getAttribute( 'state' ) || chart.getAttribute( 'data-live-charts-state' );
				props.onStatus?.( state );
				if ( state === 'idle' ) {
					const kind = chart.getAttribute( 'data-live-charts-type' ) || type;
					const content = kind === 'table' || kind === 'story';
					ready.current = { spec: props.spec, license: props.license, position: props.position, kind };
					container.classList.toggle( 'is-table', content );
					chart.style.display = 'flex';
					chart.style.height = content ? 'auto' : '100%';
					container.style.removeProperty( 'min-height' );
				}
			}
			const observer = new doc.defaultView.MutationObserver( releaseHeight );
			observer.observe( chart, { attributes: true, attributeFilter: [ 'state', 'data-live-charts-state', 'data-live-charts-type' ] } );
			releaseHeight();
			return function() {
				ready.current = null;
				chart.removeEventListener( 'meiku-live-update', onHostedUpdate );
				observer.disconnect();
				container.replaceChildren();
			};
		}, [ props.spec, props.src, props[ 'data-live-version' ], props[ 'data-live-at' ], props.license, props.position, props.onStatus, props.onHostedUpdate, props.highlightLines ] );
		const valid = parser.validate( props.spec );
		if ( typeof valid !== 'string' ) {
			return el( wp.components.Notice, { status: 'error', isDismissible: false }, message( valid ) );
		}
		const spec = JSON.parse( valid );
		const settled = ready.current?.spec === props.spec && ready.current?.license === props.license && ready.current?.position === props.position;
		const kind = settled ? ready.current.kind : spec.type;
		const table = kind === 'table' || kind === 'story';
		return el( 'div', {
			ref, className: 'meiku-charts-preview' + ( table ? ' is-table' : '' ),
			style: table && ! settled ? { minHeight: ( ( ( spec.data?.rows?.length || 4 ) * 44 ) + 150 ) + 'px' } : undefined,
			role: 'group', 'aria-label': __( 'Chart preview', 'meiku-charts' ),
		} );
	}

	function makerDifference( original, next ) {
		const before = JSON.parse( original );
		const after = JSON.parse( next );
		const differences = [];
		if ( before.title !== after.title && before.title && after.title ) {
			differences.push( before.title + ' → ' + after.title );
		}
		if ( before.type === after.type && Array.isArray( before.data?.labels ) &&
			JSON.stringify( before.data.labels ) === JSON.stringify( after.data?.labels ) ) {
			before.data.series?.forEach( ( series, index ) => {
				series.values?.forEach( ( value, row ) => {
					const updated = after.data.series?.[ index ]?.values?.[ row ];
					if ( typeof updated === 'number' && value !== updated ) {
						differences.push( String( before.data.labels[ row ] ) + ': ' + value + ' → ' + updated );
					}
				} );
			} );
		}
		return differences.length === 1 ? differences[ 0 ] : '';
	}

	function Edit( props ) {
		const textState = wp.element.useState( '' );
		const editState = wp.element.useState( false );
		const errorState = wp.element.useState( null );
		const examplesState = wp.element.useState( !! window.meikuChartsEditor.example );
		const dragState = wp.element.useState( false );
		const busyState = wp.element.useState( false );
		const [ loaded, setLoaded ] = wp.element.useState( null );
		const [ liveAction, setLiveAction ] = wp.element.useState( null );
		const [ pending, setPending ] = wp.element.useState( null );
		const [ makerBase, setMakerBase ] = wp.element.useState( null );
		const [ mode, setMode ] = wp.element.useState( window.meikuChartsEditor.paste ? 'code' : '' );
		const [ spreadsheet, setSpreadsheet ] = wp.element.useState( null );
		const [ updateBase, setUpdateBase ] = wp.element.useState( null );
		const [ hasLines, setHasLines ] = wp.element.useState( false );
		const [ linePointer, setLinePointer ] = wp.element.useState( false );
		const [ lineFocus, setLineFocus ] = wp.element.useState( false );
		const [ lineHelp, setLineHelp ] = wp.element.useState( false );
		const wrapper = wp.element.useRef();
		const actions = wp.element.useRef();
		const focusNext = wp.element.useRef();
		const editOriginal = wp.element.useRef();
		const readId = wp.element.useRef( 0 );
		const position = wp.data.useSelect( function( select ) {
			return select( 'core/block-editor' ).getBlockIndex( props.clientId );
		}, [ props.clientId ] );
		const live = parser.liveFields( props.attributes );
		const at = Math.max( Number( live[ 'data-live-at' ] || 0 ), loaded?.src === live.src ? loaded?.at || 0 : 0 );
		const updated = at > 0 ? new Date( at ) : null;
		function beginEdit( action, trigger ) {
			editOriginal.current = JSON.stringify( props.attributes );
			if ( live.src ) {
				setLiveAction( { action, trigger, original: editOriginal.current } );
			} else {
				return action();
			}
		}
		const form = ! props.attributes.spec || editState[ 0 ];
		let previewHeading = props.attributes.spec ? __( 'Check the preview, then apply the replacement.', 'meiku-charts' ) : __( 'Embed preview', 'meiku-charts' );
		let applyLabel = props.attributes.spec ? __( 'Apply replacement', 'meiku-charts' ) : __( 'Insert embed', 'meiku-charts' );
		if ( makerBase ) {
			previewHeading = __( 'Updated chart from Meiku Charts', 'meiku-charts' );
			applyLabel = __( 'Apply', 'meiku-charts' );
		}
		const panels = window.meikuChartsDataEditor;
		const data = window.meikuChartsData;
		const spec = wp.element.useMemo( () => {
			const valid = props.attributes.spec && parser.validate( props.attributes.spec );
			return typeof valid === 'string' && valid ? JSON.parse( valid ) : null;
		}, [ props.attributes.spec ] );
		const shape = data?.describe( spec );
		const dataPanel = mode === 'data' || mode === 'update';
		const tableSelected = props.isSelected && ! live.src && spec?.type === 'table' && ! form && ! dataPanel;
		const highlightLines = tableSelected && hasLines && ( linePointer || lineFocus || lineHelp );
		wp.element.useEffect( () => {
			if ( ! tableSelected || ! wrapper.current ) {
				setLinePointer( false );
				setLineFocus( false );
				setLineHelp( false );
				return undefined;
			}
			let active = true;
			supportsColumnLines( wrapper.current.ownerDocument ).then( ( value ) => {
				if ( active ) {
					setHasLines( value );
				}
			} );
			return () => {
				active = false;
			};
		}, [ tableSelected ] );
		wp.element.useEffect( function() {
			const selector = focusNext.current;
			if ( selector && wrapper.current ) {
				wrapper.current.querySelector( selector )?.focus();
				focusNext.current = null;
			}
		}, [ form, pending, mode, liveAction ] );
		wp.element.useEffect( function() {
			const panel = actions.current;
			if ( ! panel ) {
				return;
			}
			// The editor writing flow skips links when tabbing between blocks.
			function focusMaker( event ) {
				if ( event.key !== 'Tab' || event.shiftKey || event.altKey || event.ctrlKey || event.metaKey ||
					! event.target.matches( '[data-meiku-replace]' ) ) {
					return;
				}
				const link = panel.querySelector( 'a.meiku-charts-maker' );
				if ( link ) {
					event.preventDefault();
					link.focus();
				}
			}
			panel.addEventListener( 'keydown', focusMaker );
			return () => panel.removeEventListener( 'keydown', focusMaker );
		}, [ form, props.isSelected, mode ] );

		function openMaker( event ) {
			event.preventDefault();
			const blocksStore = wp.data.select( 'core/block-editor' );
			const editorStore = wp.data.select( 'core/editor' );
			const initial = JSON.stringify( props.attributes );
			const charts = blocksStore.getClientIdsWithDescendants().filter( ( id ) => blocksStore.getBlockName( id ) === 'meiku-charts/chart' );
			window.meikuChartsReturn.open( props.attributes.spec, {
				mode: 'editor', title: editorStore.getEditedPostAttribute( 'title' ) || '', post: editorStore.getCurrentPostId(),
				version: editorStore.getCurrentPost()?.modified_gmt || '', postContent: editorStore.getEditedPostContent(),
				target: 'chart-' + ( charts.indexOf( props.clientId ) + 1 ),
				license: props.attributes.license,
			}, ( attributes ) => {
				if ( JSON.stringify( blocksStore.getBlockAttributes( props.clientId ) ) !== initial ) {
					return false;
				}
				setMakerBase( initial );
				stageCharts( [ { ...attributes, license: props.attributes.license || attributes.license,
					fallback: attributes.fallback || props.attributes.fallback } ], true );
				return true;
			} );
		}
		function closeForm() {
			editOriginal.current = null;
			setMakerBase( null );
			readId.current++;
			busyState[ 1 ]( false );
			textState[ 1 ]( '' );
			errorState[ 1 ]( null );
			examplesState[ 1 ]( false );
			setPending( null );
			const editTrigger = mode === 'update' ? '[data-meiku-update]' : '[data-meiku-replace]';
			const chooseTrigger = mode ? '[data-meiku-mode="' + mode + '"]' : null;
			focusNext.current = props.attributes.spec ? editTrigger : chooseTrigger;
			setMode( '' );
			setSpreadsheet( null );
			setUpdateBase( null );
			editState[ 1 ]( false );
		}
		function saveCharts( charts, notice ) {
			closeForm();
			if ( charts.length > 1 ) {
				props.onReplace( blocks( charts ) );
			} else {
				if ( ! props.attributes.spec ) {
					focusNext.current = '[data-meiku-replace]';
				}
				const attributes = { dataFallback: false, src: '', 'data-live-version': '', 'data-live-at': '', ...charts[ 0 ] };
				const changed = Object.keys( attributes ).some( ( key ) => props.attributes[ key ] !== attributes[ key ] );
				props.setAttributes( attributes );
				if ( notice && changed ) {
					const blockStore = wp.data.select( 'core/block-editor' );
					const editorStore = wp.data.select( 'core/editor' );
					const snapshot = blockStore.getBlocks();
					const edits = JSON.stringify( editorStore.getPostEdits?.() );
					wp.data.dispatch( 'core/notices' ).createSuccessNotice( notice, { type: 'snackbar',
						icon: el( 'span', { className: 'meiku-data-success', 'aria-hidden': true }, '✓' ),
						actions: [ { label: __( 'Undo', 'meiku-charts' ), onClick() {
							if ( blockStore.getBlocks() === snapshot && JSON.stringify( editorStore.getPostEdits?.() ) === edits ) {
								wp.data.dispatch( 'core/editor' ).undo();
							}
						} } ],
					} );
				}
			}
		}
		function stageCharts( charts, confirm ) {
			errorState[ 1 ]( null );
			if ( props.attributes.spec || confirm ) {
				focusNext.current = '[data-meiku-apply]';
				setPending( charts );
				editState[ 1 ]( true );
			} else {
				saveCharts( charts );
			}
		}
		function add( input ) {
			const charts = parser.parse( typeof input === 'string' ? input : textState[ 0 ] );
			if ( charts.error ) {
				errorState[ 1 ]( charts );
				editState[ 1 ]( true );
				return;
			}
			stageCharts( charts );
		}
		function tryExample( example ) {
			readId.current++;
			busyState[ 1 ]( false );
			examplesState[ 1 ]( false );
			stageCharts( [ example.attributes ] );
		}
		function fileDrag( event ) {
			return event.dataTransfer && Array.from( event.dataTransfer.types || [] ).includes( 'Files' );
		}
		function drop( event ) {
			if ( ! fileDrag( event ) ) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			dragState[ 1 ]( false );
			const files = Array.from( event.dataTransfer.files || [] );
			return beginEdit( () => importFiles( files ) );
		}
		async function importFiles( files ) {
			const file = files[ 0 ];
			const id = ++readId.current;
			if ( files.length === 1 && /\.(csv|tsv)$/i.test( file.name ) && panels && ( ! props.attributes.spec || shape ) ) {
				if ( props.attributes.spec ) {
					setUpdateBase( { ...props.attributes } );
				}
				setPending( null );
				setSpreadsheet( file );
				setMode( props.attributes.spec ? 'update' : 'data' );
				return;
			}
			if ( pending ) {
				focusNext.current = 'textarea';
				setPending( null );
			}
			busyState[ 1 ]( false );
			if ( files.length !== 1 ) {
				errorState[ 1 ]( { error: 'file-count' } );
				return;
			}
			if ( /\.(csv|xlsx?)$/i.test( file.name ) ) {
				errorState[ 1 ]( { error: 'spreadsheet' } );
				return;
			}
			if ( ! /\.(html?|txt|json)$/i.test( file.name ) ) {
				errorState[ 1 ]( { error: 'file-type' } );
				return;
			}
			if ( file.size > 4 * 1024 * 1024 ) {
				errorState[ 1 ]( { error: 'file-size' } );
				return;
			}
			busyState[ 1 ]( true );
			try {
				const input = await file.text();
				if ( id !== readId.current ) {
					return;
				}
				textState[ 1 ]( input );
				add( input );
			} catch ( error ) {
				if ( id === readId.current ) {
					errorState[ 1 ]( { error: 'file-read' } );
				}
			} finally {
				if ( id === readId.current ) {
					busyState[ 1 ]( false );
				}
			}
		}
		const dropProps = {
			ref: wrapper, onDrop: drop, 'aria-busy': busyState[ 0 ],
			className: dragState[ 0 ] ? 'is-file-drag' : undefined,
			onPasteCapture( event ) {
				if ( props.attributes.spec || ! props.isSelected || mode || pending || ! panels ||
					event.target.closest( 'textarea, input, [contenteditable="true"]' ) ) {
					return;
				}
				const input = event.clipboardData?.getData( 'text/plain' );
				if ( ! input?.trim() ) {
					return;
				}
				const charts = parser.parse( input );
				const rows = ! Array.isArray( charts ) && data.spreadsheet( input );
				if ( ! rows && ! Array.isArray( charts ) ) {
					return;
				}
				event.preventDefault();
				event.stopPropagation();
				if ( rows ) {
					setSpreadsheet( input );
					setPath( 'data' );
				} else {
					textState[ 1 ]( input );
					setMode( 'code' );
					stageCharts( charts, true );
				}
			},
			onDragOver( event ) {
				if ( fileDrag( event ) ) {
					event.preventDefault();
					event.stopPropagation();
					dragState[ 1 ]( true );
				}
			},
			onDragLeave( event ) {
				if ( ! event.currentTarget.contains( event.relatedTarget ) ) {
					dragState[ 1 ]( false );
				}
			},
		};
		function feedback() {
			return errorState[ 0 ] && el( wp.components.Notice, { status: 'error', isDismissible: false },
				message( errorState[ 0 ] ), ' ', errorState[ 0 ].error === 'spreadsheet' && el( 'a', { href: 'https://meikucharts.com/chart-maker', target: '_blank', rel: 'noopener noreferrer' }, __( 'Open Chart Maker', 'meiku-charts' ) ) );
		}
		function aiHelp( messageText, className ) {
			const url = window.meikuChartsEditor?.aiSettingsUrl;
			return el( 'p', { className },
				messageText,
				url && ' ',
				url && el( 'a', {
					href: url, target: '_blank', rel: 'noopener noreferrer',
				}, __( 'AI setup', 'meiku-charts' ), el( 'span', { className: 'screen-reader-text' }, ' ', __( '(opens in a new tab)', 'meiku-charts' ) ) ),
			);
		}
		function editWithAI() {
			const text = __( 'Edit with AI: connect Claude or ChatGPT', 'meiku-charts' );
			const href = window.meikuChartsEditor.aiSettingsUrl;
			return el( 'p', { className: 'meiku-charts-inspector__ai' },
				href ? el( 'a', { href, target: '_blank', rel: 'noopener noreferrer' }, text,
					el( 'span', { className: 'screen-reader-text' }, ' ', __( '(opens in a new tab)', 'meiku-charts' ) ) ) : text );
		}
		function setPath( value ) {
			readId.current++;
			busyState[ 1 ]( false );
			errorState[ 1 ]( null );
			setMode( value );
			if ( value === 'code' ) {
				focusNext.current = 'textarea';
			}
		}
		const paths = [
			[ 'data', __( 'Paste from a spreadsheet', 'meiku-charts' ), __( 'Excel, Google Sheets or CSV', 'meiku-charts' ), 'table.svg' ],
			[ 'code', __( 'Paste code', 'meiku-charts' ), __( 'Embed or an AI answer', 'meiku-charts' ), 'chart.svg' ],
			[ 'existing', __( 'Pick from your library', 'meiku-charts' ), __( 'Charts and tables in your posts', 'meiku-charts' ), 'nav-library.svg' ],
		];
		const savedLines = spec?.options?.table?.lines ?? spec?.table?.lines;
		const linesLabel = __( 'Column lines', 'meiku-charts' );
		const displayed = highlightLines ? withColumnLines( spec, 'grid' ) : props.attributes.spec;
		return el( 'div', wp.blockEditor.useBlockProps( dropProps ),
			! form && ! dataPanel && feedback(),
			live.src && ! form && ! dataPanel && el( 'p', { className: 'meiku-live-status' },
				el( 'span', { className: 'meiku-live-chip', title: __( 'Updates from Meiku Charts', 'meiku-charts' ) }, __( 'Live', 'meiku-charts' ) ),
				updated && Number.isFinite( updated.getTime() ) && el( 'time', { dateTime: updated.toISOString() }, __( 'Updated', 'meiku-charts' ), ' ', updated.toLocaleString( window.meikuChartsEditor.locale ) ) ),
			liveAction && el( 'div', { role: 'alert', className: 'meiku-charts-replacement meiku-live-warning' },
				el( 'p', null, __( 'This will stop live updates for this chart.', 'meiku-charts' ) ),
				el( wp.components.Button, { variant: 'secondary', autoFocus: true, onClick() {
					focusNext.current = liveAction.trigger;
					editOriginal.current = null;
					setLiveAction( null );
				} }, __( 'Cancel', 'meiku-charts' ) ),
				el( wp.components.Button, { variant: 'primary', onClick() {
					setLiveAction( null );
					if ( liveAction.original === JSON.stringify( props.attributes ) ) {
						liveAction.action();
					}
				} }, __( 'Continue', 'meiku-charts' ) ) ),
			! liveAction && ! form && ! dataPanel && props.isSelected && el( 'div', { className: 'meiku-charts-block-actions', ref: actions },
				el( wp.components.Button, {
					variant: 'secondary',
					'data-meiku-replace': true,
					onClick: () => beginEdit( () => {
						focusNext.current = 'textarea';
						editState[ 1 ]( true );
					}, '[data-meiku-replace]' ),
				}, __( 'Replace', 'meiku-charts' ) ),
				live.src ? el( 'span', null,
					el( wp.components.Button, { variant: 'secondary', className: 'meiku-charts-maker', target: '_blank', rel: 'noopener noreferrer',
						href: 'https://meikucharts.com/account/library?item=' + live.src + '#item-' + live.src },
					__( 'Edit on Meiku Charts', 'meiku-charts' ), externalArrow() ),
					el( 'small', { className: 'meiku-live-caption' }, __( 'Changes appear here automatically', 'meiku-charts' ) ) ) : editInMaker( props.attributes.spec, openMaker ),
				shape && el( wp.components.Button, { variant: 'secondary', 'data-meiku-update': true, onClick: () => beginEdit( () => {
					setUpdateBase( { ...props.attributes } );
					setPath( 'update' );
				}, '[data-meiku-update]' ) }, __( 'Update data', 'meiku-charts' ) ) ),
			props.isSelected && wp.blockEditor.InspectorControls && el( wp.blockEditor.InspectorControls, null,
				props.attributes.spec
					? el( wp.components.PanelBody, { title: __( 'Edit', 'meiku-charts' ), initialOpen: true },
						tableSelected && hasLines && el( 'div', { className: 'meiku-data-inspector-lines',
							onPointerEnter: () => setLinePointer( true ), onPointerLeave: () => setLinePointer( false ),
							onFocus: () => setLineFocus( true ), onBlur( event ) {
								if ( ! event.currentTarget.contains( event.relatedTarget ) ) {
									setLineFocus( false );
								}
							},
						},
						el( wp.components.ToggleControl, { label: linesLabel, checked: savedLines === 'grid',
							onChange: ( on ) => props.setAttributes( { spec: withColumnLines( spec, on ? 'grid' : 'rows' ) } ),
						} ),
						el( panels.Info, { label: linesLabel, onOpen: setLineHelp,
							text: __( 'Show vertical lines between columns. Row lines stay visible in either mode.', 'meiku-charts' ),
						} ) ),
						editWithAI() )
					: el( wp.components.PanelBody, { title: __( 'AI assistant', 'meiku-charts' ), initialOpen: true },
						aiHelp( __( 'Paste from your assistant, or connect WordPress so it can edit your posts.', 'meiku-charts' ), 'meiku-charts-inspector__ai' ) ) ),
			pending && el( 'div', { className: 'meiku-charts-replacement' },
				el( 'p', { role: 'status', className: makerBase ? 'meiku-return-heading' : undefined }, previewHeading ),
				makerBase && el( 'small', { className: 'meiku-return-difference' }, makerDifference( JSON.parse( makerBase ).spec, pending[ 0 ].spec ) ),
				pending.map( ( chart, index ) => el( Preview, { key: index, ...chart, position: position + index } ) ),
				el( 'div', { className: 'meiku-charts-paste__actions' },
					el( wp.components.Button, {
						variant: 'primary', className: 'meiku-charts-primary', 'data-meiku-apply': true,
						onClick() {
							const original = makerBase || editOriginal.current;
							if ( original && JSON.stringify( props.attributes ) !== original ) {
								closeForm();
								errorState[ 1 ]( { error: 'outdated-update' } );
								return;
							}
							saveCharts( pending, makerBase ? __( 'Chart updated.', 'meiku-charts' ) : '' );
						},
					}, applyLabel ),
					textState[ 0 ] && el( wp.components.Button, {
						variant: 'secondary',
						onClick() {
							focusNext.current = 'textarea';
							setPending( null );
						},
					}, __( 'Edit pasted code', 'meiku-charts' ) ),
					el( wp.components.Button, { variant: 'tertiary', onClick: closeForm }, makerBase ? __( 'Keep the old chart', 'meiku-charts' ) : __( 'Cancel', 'meiku-charts' ) ) ) ),
			dataPanel && panels && el( panels.ImportPanel, {
				base: mode === 'update' ? spec : null,
				license: updateBase?.license,
				shape: mode === 'update' ? shape : null, preview: Preview, position, dropped: spreadsheet, cancel: closeForm,
				apply( attributes ) {
					if ( mode === 'update' && ( props.attributes.spec !== updateBase?.spec || props.attributes.license !== updateBase?.license ||
						JSON.stringify( props.attributes ) !== JSON.stringify( updateBase ) ) ) {
						closeForm();
						errorState[ 1 ]( { error: 'outdated-update' } );
						return;
					}
					saveCharts( [ { ...attributes, license: updateBase?.license || '' } ],
						mode === 'update' ? __( 'Data updated', 'meiku-charts' ) : __( 'Table inserted', 'meiku-charts' ) );
				},
			} ),
			mode === 'existing' && panels && el( panels.Picker, {
				preview: Preview, position, cancel: closeForm,
				copy: ( attributes ) => saveCharts( [ attributes ] ),
				share( ref ) {
					closeForm();
					props.onReplace( [ wp.blocks.createBlock( 'core/block', { ref } ) ] );
				},
			} ),
			form && ! pending && ! dataPanel && mode !== 'existing' && el( wp.components.Placeholder, {
				className: 'meiku-charts-paste' + ( dragState[ 0 ] ? ' is-dragging' : '' ), icon: brandIcon(),
				label: __( 'Meiku Chart', 'meiku-charts' ),
			}, el( 'div', { className: 'meiku-charts-paste__form' },
				! props.attributes.spec && panels && ! mode && el( wp.element.Fragment, null,
					el( 'h3', { className: 'meiku-data-intake-title' }, __( 'Add a chart or table', 'meiku-charts' ) ),
					el( 'p', { className: 'meiku-data-intake-hint' }, __( 'Paste spreadsheet cells, an embed, or JSON into this block.', 'meiku-charts' ) ),
					el( 'div', { className: 'meiku-data-paths' },
						paths.map( ( [ value, label, caption, icon ] ) => el( wp.components.Button, {
							key: value, className: 'meiku-data-path' + ( value === 'data' ? ' is-featured' : '' ), 'data-meiku-mode': value,
							onClick: () => setPath( value ),
						},
						el( 'img', { src: window.meikuChartsEditor.iconsUrl + icon, alt: '', width: 42, height: 42 } ),
						el( 'span', null, el( 'strong', null, label ), el( 'small', null, caption ) ),
						el( 'span', { className: 'meiku-data-path-arrow', 'aria-hidden': true }, '›' ) ) ) ) ),
				( props.attributes.spec || mode === 'code' || ! panels ) && el( wp.components.TextareaControl, {
					label: __( 'Paste embed code, an AI answer, or chart JSON', 'meiku-charts' ),
					help: __( 'Or drop an HTML, TXT, or JSON file. Files stay in your browser.', 'meiku-charts' ),
					name: 'meiku-charts-embed', autoComplete: 'off', spellCheck: false,
					value: textState[ 0 ], onChange( value ) {
						readId.current++;
						busyState[ 1 ]( false );
						textState[ 1 ]( value );
					}, rows: 5,
				} ),
				! props.attributes.spec && ( mode === 'code' || ! panels ) && aiHelp( __( 'Connect Meiku Charts in ChatGPT or Claude, then paste the answer here.', 'meiku-charts' ), 'meiku-charts-paste__ai' ),
				feedback(),
				el( 'div', { className: 'meiku-charts-paste__actions' },
					( props.attributes.spec || mode === 'code' || ! panels ) && el( wp.components.Button, {
						variant: 'primary', className: 'meiku-charts-primary', onClick: add, disabled: busyState[ 0 ], isBusy: busyState[ 0 ],
					}, props.attributes.spec ? __( 'Preview replacement', 'meiku-charts' ) : __( 'Add chart', 'meiku-charts' ) ),
					el( wp.components.Button, { variant: 'link', 'aria-expanded': examplesState[ 0 ], onClick() {
						examplesState[ 1 ]( ! examplesState[ 0 ] );
					} }, __( 'Try an example', 'meiku-charts' ) ),
					( props.attributes.spec || mode === 'code' ) && el( wp.components.Button, { variant: 'link', onClick: closeForm }, __( 'Cancel', 'meiku-charts' ) ) ),
				examplesState[ 0 ] && el( 'div', { className: 'meiku-charts-examples', role: 'group', 'aria-label': __( 'Choose an example', 'meiku-charts' ) },
					window.meikuChartsExamples.map( function( example ) {
						const labels = {
							column: __( 'Columns', 'meiku-charts' ),
							table: __( 'Live table', 'meiku-charts' ),
							line: __( 'Line', 'meiku-charts' ),
							gauge: __( 'Gauge chart', 'meiku-charts' ),
							radar: __( 'Radar chart', 'meiku-charts' ),
							map: __( 'US map', 'meiku-charts' ),
							'world-map': __( 'World map', 'meiku-charts' ),
							timeline: __( 'Timeline', 'meiku-charts' ),
							story: __( 'Scroll story', 'meiku-charts' ),
						};
						return el( wp.components.Button, { key: example.id, variant: 'secondary', className: 'meiku-charts-example', onClick() {
							tryExample( example );
						} },
						el( ExampleIcon, { type: example.id } ), el( 'span', null, labels[ example.id ] ) );
					} ) ),
				el( 'div', { className: 'meiku-charts-paste__links' },
					el( wp.components.Button, { variant: 'link', href: 'https://meikucharts.com/chart-maker', target: '_blank', rel: 'noopener noreferrer' }, __( 'Open Chart Maker', 'meiku-charts' ), externalArrow() ),
					el( wp.components.Button, { variant: 'link', href: 'https://meikucharts.com/table-maker', target: '_blank', rel: 'noopener noreferrer' }, __( 'Open Table Maker', 'meiku-charts' ), externalArrow() ) ),
				el( 'p', { className: 'meiku-charts-paste__credit' }, __( 'Free charts show a small Meiku Charts credit.', 'meiku-charts' ) ),
			) ),
			props.attributes.spec && ! pending && ! dataPanel && el( Preview, { ...props.attributes, spec: displayed, position, highlightLines, onHostedUpdate: setLoaded } ) );
	}

	/**
	 * Map the server's document-order target to a block editor client ID.
	 *
	 * @param {Object[]} list   Gutenberg blocks in document order.
	 * @param {string}   kind   Kind of target.
	 * @param {Object}   cursor Remaining ordinal.
	 * @return {string|undefined} Client ID, when available.
	 */
	function findChartTarget( list, kind, cursor ) {
		for ( const block of list ) {
			if ( ( kind === 'chart' && block.name === blockName ) || ( kind === 'pattern' && block.name === 'core/block' ) ) {
				if ( --cursor.index === 0 ) {
					return block.clientId;
				}
			} else if ( kind === 'html' && block.name !== blockName && block.name !== 'core/block' ) {
				// Editor blocks may carry an empty innerContent; a leaf's own HTML is its content.
				const chunks = block.innerBlocks.length ? ( block.innerContent || [] ) : [ htmlContent( block.attributes, block ) ];
				const found = chunks.reduce( ( count, chunk ) => count + ( typeof chunk === 'string' ? parser.scanHtml( chunk ).charts.length : 0 ), 0 );
				if ( cursor.index <= found ) {
					// Remember which chart inside this block was asked for.
					cursor.inner = cursor.index;
					cursor.index = 0;
					return block.clientId;
				}
				cursor.index -= found;
			} else if ( kind === 'shortcode' && block.name !== blockName && block.name !== 'core/block' ) {
				const raw = block.originalContent || block.attributes.text || '';
				let offset = 0;
				let shortcode;
				while ( ( shortcode = wp.shortcode.next( 'meiku_chart', raw, offset ) ) ) {
					offset = shortcode.index + shortcode.content.length;
					if ( --cursor.index === 0 ) {
						return block.clientId;
					}
				}
			}
			const child = findChartTarget( block.innerBlocks, kind, cursor );
			if ( child ) {
				return child;
			}
		}
	}

	if ( window.meikuChartsEditor.focus ) {
		const [ kind, index ] = window.meikuChartsEditor.focus.split( '-' );
		let attempts = 0;
		let selected = '';
		const focusChart = function() {
			const store = wp.data.select( 'core/block-editor' );
			const cursor = { index: Number( index ) };
			const id = store && findChartTarget( store.getBlocks(), kind, cursor );
			const canvas = document.querySelector( 'iframe[name="editor-canvas"]' )?.contentDocument || document;
			const target = id && canvas.querySelector( '[data-block="' + id + '"]' );
			if ( id && selected !== id ) {
				// Long posts mount off-screen blocks lazily; selecting asks the editor to render this one.
				wp.data.dispatch( 'core/block-editor' ).selectBlock( id );
				selected = id;
			}
			const chart = target && cursor.inner && target.querySelectorAll( '.meiku-charts-html-preview' )[ cursor.inner - 1 ];
			if ( chart || ( target && ! cursor.inner ) ) {
				( chart || target ).scrollIntoView( { block: 'center' } );
			} else if ( ++attempts < 400 ) {
				// Long posts with many live previews can take well over ten seconds to mount.
				window.setTimeout( focusChart, 125 );
			}
		};
		wp.domReady( focusChart );
	}

	// Keep this data projection in sync with includes/data-fallback.php so
	// blocks written by PHP validate when they are next opened in Gutenberg.
	function saveTable( { attributes } ) {
		let spec;
		try {
			spec = JSON.parse( attributes.spec );
		} catch {
			return null;
		}
		const data = spec?.data;
		if ( ! data ) {
			return null;
		}
		let columns;
		let rows;
		if ( Array.isArray( data.columns ) && Array.isArray( data.rows ) ) {
			( { columns, rows } = data );
		} else if ( Array.isArray( data.cells ) && Array.isArray( data.labels ) ) {
			columns = [ 'Label', ...( data.columns || [] ) ];
			rows = data.cells.slice( 0, 1000 ).map( ( cells, i ) => [ data.labels[ i ], ...( cells || [] ) ] );
		} else if ( Array.isArray( data.links ) ) {
			columns = [ 'Source', 'Target', 'Value' ];
			rows = data.links.map( ( link ) => [ link?.source, link?.target, link?.value ] );
		} else if ( Array.isArray( data.nodes ) ) {
			columns = [ 'Label', 'Parent', 'Value' ];
			rows = data.nodes.map( ( node ) => [ node?.label, node?.parentId, node?.value ] );
		} else if ( Array.isArray( data.points ) ) {
			columns = [ 'Label', 'Group', data.xTitle ?? 'X', data.yTitle ?? 'Y' ];
			rows = data.points.map( ( point ) => [ point?.label, point?.group, point?.x, point?.y ] );
		} else if ( Array.isArray( data.groups ) ) {
			columns = [ 'Group', 'Value' ];
			rows = [];
			for ( const group of data.groups ) {
				const observations = Array.isArray( group?.observations ) ? group.observations : [];
				observations.slice( 0, 1000 - rows.length ).forEach( ( value ) => rows.push( [ group.label, value ] ) );
				if ( rows.length === 1000 ) {
					break;
				}
			}
		} else if ( Array.isArray( data.labels ) && Array.isArray( data.series ) ) {
			const series = data.series.slice( 0, 12 );
			const format = spec.options?.format ?? spec.format ?? '';
			columns = [ spec.options?.xTitle ?? spec.xTitle ?? 'Label', ...series.map( ( item ) => ( { name: item?.name, format } ) ) ];
			rows = data.labels.slice( 0, 1000 ).map( ( label, i ) => [ label, ...series.map( ( item ) => item?.values?.[ i ] ) ] );
		} else if ( Array.isArray( data.events ) ) {
			columns = [ 'Date', 'Event', 'End', 'Group', 'Note' ];
			rows = data.events.map( ( event ) => [ event?.date, event?.label, event?.end, event?.group, event?.note ] );
		} else {
			return null;
		}
		const text = ( value ) => typeof value === 'string' ? value : '';
		const cell = ( value, format ) => {
			if ( value && typeof value === 'object' ) {
				value = value.text ?? value.label ?? value.value ?? value.status ?? '';
			}
			if ( typeof value === 'number' ) {
				const prefix = { 'currency:USD': '$', 'currency:EUR': '€', 'currency:GBP': '£' }[ format ] || '';
				return prefix + value + ( format === 'percent' ? '%' : '' );
			}
			return text( value );
		};
		columns = columns.slice( 0, 13 );
		return el( 'table', null,
			el( 'caption', null, text( spec.title ?? 'Meiku Chart' ) ),
			el( 'thead', null, el( 'tr', null, columns.map( ( column, i ) =>
				el( 'th', { key: i, scope: 'col' }, text( typeof column === 'string' ? column : column?.name ) )
			) ) ),
			el( 'tbody', null, rows.slice( 0, 1000 ).filter( Array.isArray ).map( ( row, i ) =>
				el( 'tr', { key: i }, columns.map( ( column, c ) => el( 'td', { key: c }, cell( row[ c ], column?.format ) ) ) )
			) )
		);
	}

	const attributes = {
		src: { type: 'string', default: '' }, 'data-live-version': { type: 'string', default: '' }, 'data-live-at': { type: 'string', default: '' },
		spec: { type: 'string', default: '' }, license: { type: 'string', default: '' },
		fallback: { type: 'string', default: '' }, dataFallback: { type: 'boolean', default: false },
	};
	const supports = { align: [ 'wide', 'full' ], html: false };
	wp.blocks.registerBlockType( blockName, {
		apiVersion: 3,
		title: __( 'Meiku Chart', 'meiku-charts' ),
		description: __( 'Paste chart embed code, an AI answer, or chart JSON.', 'meiku-charts' ),
		category: 'embed',
		keywords: [ __( 'chart', 'meiku-charts' ), __( 'graph', 'meiku-charts' ), __( 'table', 'meiku-charts' ),
			__( 'data', 'meiku-charts' ), __( 'visualization', 'meiku-charts' ) ],
		icon: brandIcon(),
		attributes,
		supports,
		edit: Edit,
		save: saveTable,
		deprecated: [ { attributes, supports, save: () => null } ],
		transforms: { from: [ {
			type: 'block', blocks: [ 'core/html' ],
			isMatch( attributes, block ) {
				return pureEmbed( htmlContent( attributes, block ) );
			},
			transform( attributes ) {
				return convertHtml( htmlContent( attributes ) );
			},
			// WordPress 7.1 passes the complete Custom HTML block through this API.
			__experimentalConvert( block ) {
				return convertHtml( htmlContent( block.attributes, block ) );
			},
		}, {
			type: 'raw',
			isMatch( node ) {
				return node.nodeName === 'LIVE-CHART' && pureEmbed( node.outerHTML );
			},
			transform( node ) {
				return blocks( parser.parse( node.outerHTML ) );
			},
		} ] },
	} );
}( window.wp ) );
