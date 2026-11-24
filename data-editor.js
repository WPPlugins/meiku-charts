( function( wp, data, paste ) {
	'use strict';

	const { createElement: el, useCallback, useEffect, useId, useMemo, useRef, useState } = wp.element;
	const { __, _n, sprintf } = wp.i18n;
	const { Button } = wp.components;
	const maxBytes = 4 * 1024 * 1024;
	const tableMaker = 'https://meikucharts.com/table-maker';

	function focusHeading( heading ) {
		heading.current?.focus( { preventScroll: true } );
	}

	function action( label, props = {} ) {
		return el( Button, { type: 'button', variant: 'secondary', ...props }, label );
	}

	function options( entries ) {
		return entries.map( ( [ value, label ] ) => el( 'option', { key: value, value }, label ) );
	}

	function errorMessage( issue ) {
		const formats = {
			/* translators: 1: line number, 2: cells found, 3: expected cells. */
			ragged: () => sprintf( __( 'Row %1$d has %2$d cells. Add or remove cells so it has %3$d.', 'meiku-charts' ), issue.line, issue.found, issue.width ),
			/* translators: %d: line number. */
			quotes: () => sprintf( __( 'Row %d has unmatched quotes. Wrap the whole cell in quotes and double any quotes inside.', 'meiku-charts' ), issue.line ),
			/* translators: 1: line number, 2: column name. */
			duplicate: () => sprintf( __( 'Row %1$d repeats the header “%2$s”. Give each column a unique name.', 'meiku-charts' ), issue.line, issue.name ),
			/* translators: 1: line number, 2: column name. */
			number: () => sprintf( __( 'Row %1$d, “%2$s”: enter a number or change the column type.', 'meiku-charts' ), issue.line, issue.name ),
			/* translators: 1: line number, 2: column name. */
			currency: () => sprintf( __( 'Row %1$d, “%2$s”: use a number in the same currency as the column.', 'meiku-charts' ), issue.line, issue.name ),
			/* translators: 1: line number, 2: column name. */
			percent: () => sprintf( __( 'Row %1$d, “%2$s”: enter a percentage such as 12%%.', 'meiku-charts' ), issue.line, issue.name ),
			/* translators: 1: line number, 2: column name, 3 and 4: dates in two valid formats. */
			date: () => sprintf( __( 'Row %1$d, “%2$s”: use a date such as %3$s or %4$s.', 'meiku-charts' ), issue.line, issue.name, '2026-11-24', '24.11.2026' ),
			/* translators: 1: line number, 2: column name. */
			status: () => sprintf( __( 'Row %1$d, “%2$s”: use Yes, No, Partly or another supported status.', 'meiku-charts' ), issue.line, issue.name ),
			'label-column': () => __( 'Match an incoming column to the chart’s row labels.', 'meiku-charts' ),
			/* translators: %d: line number. */
			label: () => sprintf( __( 'Row %d needs a chart label.', 'meiku-charts' ), issue.line ),
			/* translators: %s: column name. */
			'chart-column': () => sprintf( __( '“%s” needs a numeric type to become a chart series.', 'meiku-charts' ), issue.name ),
			/* translators: %s: chart series name. */
			'chart-numbers': () => sprintf( __( 'Give the series “%s” at least one number or match it to a different column.', 'meiku-charts' ), issue.name ),
			/* translators: %s: row label. */
			notes: () => sprintf( __( 'Keep one row named “%s” to preserve its existing note.', 'meiku-charts' ), issue.name ),
		};
		return formats[ issue.code ]?.() || __( 'Check the values in your data.', 'meiku-charts' );
	}

	function ColumnType( { column, onType } ) {
		const [ anchor, setAnchor ] = useState( null );
		const choices = [
			[ 'text', __( 'Text', 'meiku-charts' ) ], [ 'number', __( 'Number', 'meiku-charts' ) ],
			[ 'currency', __( 'Currency', 'meiku-charts' ) ], [ 'percent', __( 'Percent', 'meiku-charts' ) ],
			[ 'date', __( 'Date', 'meiku-charts' ) ], [ 'status', __( 'Status', 'meiku-charts' ) ],
		];
		const label = choices.find( ( [ value ] ) => value === column.type )?.[ 1 ];
		/* translators: %s: column name. */
		const title = sprintf( __( 'Type for %s', 'meiku-charts' ), column.name );
		function close() {
			setAnchor( null );
			anchor?.focus();
		}
		return el( wp.element.Fragment, null, el( 'strong', { className: 'meiku-data-column-name' }, column.name ),
			el( Button, { type: 'button', className: 'meiku-data-type', 'aria-expanded': !! anchor,
				'aria-haspopup': 'dialog', 'aria-label': title + ', ' + label,
				onClick: ( event ) => anchor ? close() : setAnchor( event.currentTarget ),
			}, el( 'span', null, label, ' ', el( 'span', { 'aria-hidden': true }, '⌄' ) ) ),
			anchor && el( wp.components.Popover, { anchor, placement: 'bottom-start', onClose: close,
				focusOnMount: 'firstElement', className: 'meiku-data-type-popover', 'aria-label': title },
			el( 'div', { className: 'meiku-data-type-menu' },
				el( 'strong', null, title ),
				el( 'p', null, __( 'Sets how values are read and displayed.', 'meiku-charts' ) ),
				choices.map( ( [ value, name ] ) => el( Button, { key: value, type: 'button',
					'aria-pressed': value === column.type,
					onClick() {
						onType( value );
						close();
					},
				}, name, value === column.type && el( 'span', { 'aria-hidden': true }, '✓' ) ) ) ) ) );
	}

	function editableGrid( draft, onType, edit, applyRectangle, issues, id ) {
		const cells = new Map( issues.filter( ( issue ) => issue.name ).map( ( issue ) => [ issue.line + ':' + issue.name, issue ] ) );
		return el( 'div', { className: 'meiku-data-grid', role: 'region', tabIndex: 0, 'aria-label': __( 'Edit cells', 'meiku-charts' ) },
			el( 'table', null, el( 'caption', { className: 'screen-reader-text' }, __( 'First rows and column types', 'meiku-charts' ) ),
				el( 'thead', null, el( 'tr', null, el( 'th', { scope: 'col' }, __( 'Row', 'meiku-charts' ) ),
					draft.columns.map( ( column, i ) => el( 'th', { scope: 'col', key: i },
						el( ColumnType, { column, onType: ( value ) => onType( i, value ) } ) ) ) ) ),
				el( 'tbody', null, draft.rows.map( ( row, r ) => el( 'tr', { key: row.line },
					el( 'th', { scope: 'row' }, row.line ),
					draft.columns.map( ( column, i ) => {
						const issue = cells.get( row.line + ':' + column.name );
						const note = id + '-cell-' + r + '-' + i;
						return el( 'td', { key: i, className: issue ? 'is-invalid' : undefined }, el( 'textarea', {
							rows: 1, className: 'meiku-data-cell', value: row.cells[ i ] || '',
							/* translators: 1: column name, 2: line number. */
							'aria-label': sprintf( __( '%1$s, row %2$d', 'meiku-charts' ), column.name, row.line ),
							'aria-invalid': !! issue || undefined, 'aria-describedby': issue ? note : undefined,
							onChange: ( event ) => edit( row.line, i, event.target.value ),
							onKeyDown( event ) {
								if ( event.key === 'Enter' && ! event.shiftKey ) {
									event.preventDefault();
									const inputs = [ ...event.currentTarget.closest( 'table' ).querySelectorAll( '.meiku-data-cell' ) ];
									inputs[ inputs.indexOf( event.currentTarget ) + 1 ]?.focus();
								}
							},
							onPaste( event ) {
								const value = event.clipboardData.getData( 'text/plain' );
								if ( /[\t\n]/.test( value ) && applyRectangle( value, r, i ) ) {
									event.preventDefault();
								}
							},
						} ), issue && el( 'small', { id: note }, errorMessage( issue ) ) );
					} ) ) ) ) ) );
	}

	function Info( { label, text, onOpen } ) {
		const [ anchor, setAnchor ] = useState( null );
		function open( value ) {
			setAnchor( value );
			onOpen?.( !! value );
		}
		return el( wp.element.Fragment, null,
			action( 'ⓘ', { variant: 'link', className: 'meiku-data-info', 'aria-label': label, 'aria-expanded': !! anchor,
				onClick: ( event ) => open( anchor ? null : event.currentTarget ),
			} ),
			anchor && el( wp.components.Popover, { anchor, placement: 'bottom-start', className: 'meiku-data-type-popover',
				onClose() {
					open( null );
					anchor.focus();
				},
			}, el( 'p', { className: 'meiku-data-info-copy' }, text ) ) );
	}

	function matchSummary( shape, draft, map ) {
		let count = 0;
		let removed = 0;
		const renames = [];
		map.matches.forEach( ( j, i ) => {
			if ( j === -1 ) {
				removed++;
			} else if ( data.nameKey( shape.columns[ i ].name ) === data.nameKey( draft.columns[ j ].name ) ) {
				count++;
			} else if ( shape.columns[ i ].name ) {
				renames.push( shape.columns[ i ].name + ' → ' + draft.columns[ j ].name );
			}
		} );
		return el( 'p', { className: 'meiku-data-change-summary' },
			el( 'span', { className: 'is-matched' },
				/* translators: %d: number of matching columns. */
				sprintf( _n( '%d column matches', '%d columns match', count, 'meiku-charts' ), count ) ),
			renames.length > 0 && ' · ', renames.join( ', ' ), ' · ',
			/* translators: %d: number of added columns. */
			sprintf( _n( '%d new column', '%d new columns', map.added.length, 'meiku-charts' ), map.added.length ), ' · ',
			el( 'span', { className: removed ? 'is-removed' : undefined },
				/* translators: %d: number of missing columns. */
				sprintf( _n( '%d removed column', '%d removed columns', removed, 'meiku-charts' ), removed ) ) );
	}

	function mappings( shape, draft, map, choose, id ) {
		const { matches, added } = map;
		const missing = matches.map( ( index, i ) => index === -1 ? shape.columns[ i ].name : null ).filter( ( name ) => name !== null );
		return el( 'section', { className: 'meiku-data-mapping' },
			el( 'h3', null, __( 'Match columns', 'meiku-charts' ) ),
			shape.columns.map( ( column, i ) => el( 'div', { key: i, className: 'meiku-data-match' },
				el( 'label', { htmlFor: id + i }, column.name || __( 'Row labels', 'meiku-charts' ) ),
				el( 'select', { id: id + i, value: matches[ i ], onChange: ( event ) => choose( i, Number( event.target.value ) ) }, options( [
					[ -1, __( 'Keep column empty', 'meiku-charts' ) ],
					...draft.columns.map( ( item, index ) => [ index, item.name ] ).filter( ( [ index ] ) => ! matches.includes( index ) || index === matches[ i ] ),
				] ) ) ) ),
			el( 'dl', { className: 'meiku-data-results' },
				el( 'dt', null, __( 'Matched', 'meiku-charts' ) ),
				el( 'dd', null, matches.filter( ( index ) => index >= 0 ).map( ( index ) => draft.columns[ index ].name ).join( ', ' ) || '—' ),
				el( 'dt', null, __( 'New columns', 'meiku-charts' ) ),
				el( 'dd', null, added.map( ( i ) => draft.columns[ i ].name ).join( ', ' ) || '—' ),
				el( 'dt', null, __( 'Missing from new data', 'meiku-charts' ) ),
				el( 'dd', null, missing.map( ( name ) => name || __( 'Row labels', 'meiku-charts' ) ).join( ', ' ) || '—' ) ) );
	}

	function sizeIssue( oversized, draft, result, safe ) {
		if ( oversized ) {
			return __( 'This paste exceeds 4 MB. Keep the source data and open it in Table Maker.', 'meiku-charts' );
		}
		if ( draft?.rows.length > 1000 ) {
			return __( 'A table can hold up to 1,000 rows. Reduce the rows or use Table Maker.', 'meiku-charts' );
		}
		if ( draft?.width > 12 || ( result?.spec.data.columns?.length || 0 ) > 12 || ( result?.spec.data.series?.length || 0 ) > 11 ) {
			return __( 'A table can hold up to 12 columns. Reduce the columns or use Table Maker.', 'meiku-charts' );
		}
		return safe?.error ? __( 'The saved block would exceed 512 KB. Reduce the data or use Table Maker.', 'meiku-charts' ) : '';
	}

	function ImportPanel( { base, shape, license, preview: Preview, position, apply, cancel, dropped } ) {
		const [ text, setText ] = useState( '' );
		const [ delimiter, setDelimiter ] = useState( '' );
		const [ header, setHeader ] = useState( true );
		const [ skipEmpty, setSkip ] = useState( true );
		const [ overrides, setOverrides ] = useState( {} );
		const [ edits, setEdits ] = useState( {} );
		const [ manual, setManual ] = useState( {} );
		const [ fileIssue, setFileIssue ] = useState( '' );
		const [ busy, setBusy ] = useState( false );
		const [ source, setSource ] = useState( true );
		const [ cells, setCells ] = useState( false );
		const [ before, setBefore ] = useState( false );
		const [ optionsOpen, setOptionsOpen ] = useState( null );
		const [ previewState, setPreviewState ] = useState( null );
		const fileRead = useRef( { generation: 0 } );
		const heading = useRef();
		const fileInput = useRef();
		const sourceInput = useRef();
		const panel = useRef();
		const dataField = useId();
		const locale = window.meikuChartsEditor.locale;
		const updating = !! shape;

		useEffect( () => {
			const request = fileRead.current;
			return () => {
				request.generation++;
			};
		}, [] );
		useEffect( () => {
			if ( source && ! dropped ) {
				sourceInput.current?.focus( { preventScroll: true } );
			}
		}, [ source, dropped ] );

		const stageText = useCallback( ( value ) => {
			setText( value );
			setSource( false );
			setCells( false );
			setBefore( false );
			setOptionsOpen( null );
			setDelimiter( '' );
			setEdits( {} );
			setOverrides( {} );
			setManual( {} );
			setFileIssue( '' );
			setBusy( false );
			window.requestAnimationFrame( () => focusHeading( heading ) );
		}, [] );

		const loadFile = useCallback( async ( file ) => {
			const id = ++fileRead.current.generation;
			setBusy( false );
			if ( ! file || ! /\.(csv|tsv)$/i.test( file.name ) ) {
				setFileIssue( __( 'Choose a CSV or TSV file, or paste the spreadsheet cells.', 'meiku-charts' ) );
				return;
			}
			if ( file.size > maxBytes ) {
				setFileIssue( __( 'This file exceeds 4 MB. Keep your file and open it in Table Maker.', 'meiku-charts' ) );
				return;
			}
			setBusy( true );
			try {
				const value = await file.text();
				if ( id === fileRead.current.generation ) {
					stageText( value );
				}
			} catch {
				if ( id === fileRead.current.generation ) {
					setFileIssue( __( 'This file could not be read. Try again or paste its cells.', 'meiku-charts' ) );
					setBusy( false );
				}
			}
		}, [ stageText ] );

		useEffect( () => {
			if ( typeof dropped === 'string' ) {
				stageText( dropped );
			} else if ( dropped ) {
				loadFile( dropped );
			}
		}, [ dropped, loadFile, stageText ] );

		const oversized = useMemo( () => new TextEncoder().encode( text ).length > maxBytes, [ text ] );
		const draft = useMemo( () => text && ! oversized ? data.read( text, {
			delimiter, header, skipEmpty, overrides, edits, locale,
			/* translators: %d: column number for an unnamed column. */
			columnName: ( n ) => sprintf( __( 'Column %d', 'meiku-charts' ), n ),
		} ) : null, [ text, oversized, delimiter, header, skipEmpty, overrides, edits, locale ] );
		const map = updating && draft ? data.suggestColumns( base, shape, draft, manual ) : null;
		let result = null;
		if ( draft?.rows.length && draft.columns.length ) {
			result = map ? data.update( base, shape, draft, map ) : { spec: data.table( draft ), issues: [] };
		}
		const safe = result && paste.validate( JSON.stringify( result.spec ) );
		const reason = sizeIssue( oversized, draft, result, safe );
		const issues = [ ...( draft?.issues || [] ), ...( result?.issues || [] ).map( ( issue ) => {
			const current = issue.name && map && shape.columns.findIndex( ( column ) => column.name === issue.name );
			const incoming = Number.isInteger( current ) && current >= 0 && draft.columns[ map.matches[ current ] ];
			return issue.line && incoming ? { ...issue, name: incoming.name } : issue;
		} ) ];
		const ready = ! reason && ! issues.length && ! fileIssue && ! busy && typeof safe === 'string';
		const onPreview = useCallback( ( state ) => setPreviewState( { state, safe } ), [ safe ] );

		function resetStructure( operation ) {
			setEdits( {} );
			setManual( {} );
			setOverrides( {} );
			operation();
		}

		function setCell( line, column, value ) {
			setEdits( ( old ) => ( { ...old, [ line + ':' + column ]: value } ) );
		}

		function applyRectangle( value, row, column ) {
			const rectangle = data.rectangle( value );
			if ( ! rectangle.length || ( rectangle.length === 1 && rectangle[ 0 ].length === 1 ) ||
				row + rectangle.length > draft.rows.length || rectangle.some( ( line ) => line.length + column > draft.width ) ) {
				return false;
			}
			const updates = {};
			rectangle.forEach( ( line, r ) => line.forEach( ( cell, c ) => {
				updates[ draft.rows[ row + r ].line + ':' + ( column + c ) ] = cell;
			} ) );
			setEdits( ( old ) => ( { ...old, ...updates } ) );
			return true;
		}

		const attributes = { spec: safe, fallback: '', dataFallback: true };
		const preview = previewState?.safe === safe ? previewState.state : null;
		const blocked = preview === 'error';
		const canApply = ready && ! blocked && ( ! updating || preview === 'idle' );
		const withoutSource = ! source && !! draft;
		const showGrid = withoutSource && ! reason && ( cells || issues.length > 0 ) && !! draft.rows.length && draft.width <= 12;
		const showReader = withoutSource && ready && ! showGrid;
		const type = ( i, value ) => setOverrides( ( old ) => ( { ...old, [ i ]: value } ) );
		const affected = new Set( issues.map( ( issue ) => issue.line ).filter( Boolean ) ).size;
		const ambiguity = data.uncertain( text, draft, delimiter );
		const makerSpec = reason && result && ! issues.length && draft.width <= 12 ? JSON.stringify( data.table( draft ) ) : '';
		const maker = makerSpec ? paste.makerLink( makerSpec ).href : '';
		const warning = fileIssue || reason || ( draft && ! draft.rows.length ? __( 'Add at least one row of data.', 'meiku-charts' ) : '' );
		let sourceTitle = __( 'Table preview', 'meiku-charts' );
		if ( updating ) {
			sourceTitle = __( 'Update data', 'meiku-charts' );
		} else if ( source ) {
			sourceTitle = __( 'Paste from a spreadsheet', 'meiku-charts' );
		}
		let applyHelp = issues.length ? __( 'Fix the highlighted cells to continue.', 'meiku-charts' ) : '';
		if ( blocked ) {
			applyHelp = __( 'The preview could not render this data. Change the data and try again.', 'meiku-charts' );
		}
		function jump() {
			const target = panel.current?.querySelector( '[aria-invalid="true"]' ) || panel.current?.querySelector( 'summary' );
			target?.focus();
			target?.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
		}

		return el( 'section', {
			ref: panel, className: 'meiku-data-panel', 'aria-labelledby': dataField + '-heading',
			onDragOver( event ) {
				if ( Array.from( event.dataTransfer?.types || [] ).includes( 'Files' ) ) {
					event.preventDefault();
					event.stopPropagation();
				}
			},
			onDrop( event ) {
				if ( event.dataTransfer?.files.length ) {
					event.preventDefault();
					event.stopPropagation();
					loadFile( event.dataTransfer.files.length === 1 ? event.dataTransfer.files[ 0 ] : null );
				}
			},
		},
		el( 'div', { className: 'meiku-data-heading' },
			el( 'h3', { id: dataField + '-heading', tabIndex: -1, ref: heading }, sourceTitle ),
			withoutSource && el( 'span', { className: 'meiku-data-meta' },
				/* translators: %d: number of rows. */
				sprintf( _n( '%d row', '%d rows', draft.rows.length, 'meiku-charts' ), draft.rows.length ), ' · ',
				/* translators: %d: number of columns. */
				sprintf( _n( '%d column', '%d columns', draft.width, 'meiku-charts' ), draft.width ) ) ),
		source && el( 'div', { className: 'meiku-data-source' },
			el( 'label', { htmlFor: dataField }, __( 'Spreadsheet cells or CSV', 'meiku-charts' ) ),
			el( 'textarea', { ref: sourceInput, id: dataField, rows: 4, value: text, spellCheck: false, onChange( event ) {
				fileRead.current.generation++;
				setBusy( false );
				setText( event.target.value );
				setFileIssue( '' );
			}, onPaste( event ) {
				const value = event.clipboardData?.getData( 'text/plain' );
				if ( value?.trim() ) {
					event.preventDefault();
					event.stopPropagation();
					fileRead.current.generation++;
					stageText( value );
				}
			} } ),
			el( 'div', { className: 'meiku-data-file' },
				action( __( 'Choose a CSV or TSV file', 'meiku-charts' ), { onClick: () => fileInput.current?.click() } ),
				el( 'input', { ref: fileInput, hidden: true, type: 'file', accept: '.csv,.tsv,text/csv,text/tab-separated-values',
					onChange( event ) {
						loadFile( event.target.files[ 0 ] );
						event.target.value = '';
					},
				} ) ) ),
		withoutSource && affected > 0 && el( wp.components.Notice, { status: 'error', isDismissible: false, className: 'meiku-data-errors' },
			action(
				/* translators: %d: number of rows with invalid cells. */
				sprintf( _n( '%d row needs attention', '%d rows need attention', affected, 'meiku-charts' ), affected ),
				{ variant: 'link', onClick: jump }
			) ),
		showGrid && editableGrid( draft, type, ( line, column, value ) => {
			setCells( true );
			setCell( line, column, value );
		}, ( value, row, column ) => {
			const changed = applyRectangle( value, row, column );
			if ( changed ) {
				setCells( true );
			}
			return changed;
		}, issues, dataField ),
		withoutSource && map && result && ! reason && el( 'div', { className: 'meiku-data-compare' },
			matchSummary( shape, draft, map ),
			showReader && el( 'div', { className: 'meiku-data-segments', role: 'group', 'aria-label': __( 'Compare data', 'meiku-charts' ) },
				action( __( 'Before', 'meiku-charts' ), { 'aria-pressed': before, onClick: () => setBefore( true ) } ),
				action( __( 'After', 'meiku-charts' ), { 'aria-pressed': ! before, onClick: () => setBefore( false ) } ) ) ),
		showReader && el( 'div', { className: 'meiku-data-result' },
			! updating && el( 'div', { className: 'meiku-data-types', role: 'region', tabIndex: 0, 'aria-label': __( 'Column types', 'meiku-charts' ) },
				el( 'div', { className: 'meiku-data-type-grid', style: { '--meiku-columns': draft.columns.length } },
					draft.columns.map( ( column, i ) => el( 'div', { key: i }, el( ColumnType, { column, onType: ( value ) => type( i, value ) } ) ) ) ) ),
			el( 'div', { className: 'meiku-data-live', tabIndex: 0, role: 'region', 'aria-label': __( 'Chart preview', 'meiku-charts' ) },
				before ? el( Preview, { spec: JSON.stringify( base ), position, license } )
					: el( Preview, { ...attributes, position, license, onStatus: onPreview } ) ) ),
		el( 'div', { role: 'status', className: 'meiku-data-feedback' },
			warning && el( 'p', null, warning ),
			issues.filter( ( issue ) => ! showGrid || ! issue.name || ! draft.rows.some( ( row ) => row.line === issue.line ) ).slice( 0, 8 )
				.map( ( issue, i ) => el( 'p', { key: i }, errorMessage( issue ) ) ) ),
		( reason || fileIssue ) && el( 'p', null,
			! maker && __( 'Save your source as CSV and open it in Table Maker.', 'meiku-charts' ), ! maker && ' ',
			el( 'a', { href: maker || tableMaker, target: '_blank', rel: 'noopener noreferrer' }, __( 'Open in Table Maker', 'meiku-charts' ), ' ↗' ) ),
		el( 'div', { className: 'meiku-charts-paste__actions' },
			source ? action( __( 'Preview data', 'meiku-charts' ), { variant: 'primary', className: 'meiku-charts-primary',
				disabled: ! text.trim() || busy, onClick: () => stageText( text ) } )
				: action( updating ? __( 'Apply update', 'meiku-charts' ) : __( 'Insert table', 'meiku-charts' ), {
					variant: 'primary', className: 'meiku-charts-primary', disabled: ! canApply, isBusy: busy,
					'aria-describedby': applyHelp ? dataField + '-reason' : undefined, onClick: () => apply( attributes ),
				} ),
			withoutSource && ! reason && ! issues.length && draft.rows.length > 0 && action( cells ? __( 'Back to preview', 'meiku-charts' ) : __( 'Edit cells', 'meiku-charts' ), {
				className: 'meiku-data-secondary', onClick() {
					setCells( ! cells );
					setBefore( false );
					if ( ! cells ) {
						window.requestAnimationFrame( () => panel.current?.querySelector( '.meiku-data-cell' )?.focus() );
					}
				},
			} ),
			action( __( 'Cancel', 'meiku-charts' ), { variant: 'link', onClick: cancel } ),
			! source && action( __( 'Replace data', 'meiku-charts' ), { variant: 'link', onClick: () => setSource( true ) } ),
			applyHelp && el( 'small', { id: dataField + '-reason', className: 'meiku-data-meta' }, applyHelp ) ),
		withoutSource && map && ! reason && draft.rows.length > 0 && el( 'details', { className: 'meiku-data-details' },
			el( 'summary', null, __( 'Column matches', 'meiku-charts' ) ),
			mappings( shape, draft, map, ( i, value ) => setManual( ( old ) => ( { ...old, [ i ]: value } ) ), dataField + '-map-' ) ),
		withoutSource && el( 'details', { className: 'meiku-data-details', open: optionsOpen ?? !! ambiguity,
			onToggle: ( event ) => setOptionsOpen( event.currentTarget.open ),
		},
		el( 'summary', null, __( 'Options', 'meiku-charts' ) ),
		ambiguity && el( 'p', { className: 'meiku-data-option-note' }, ambiguity === 'ambiguous'
			? __( 'More than one separator fits this data. Check the headings in the preview.', 'meiku-charts' )
			: __( 'Some rows look uneven. Check the separator or replace the source data.', 'meiku-charts' ) ),
		el( 'div', { className: 'meiku-data-options' },
			el( 'div', null, el( 'label', { htmlFor: dataField + '-separator' }, __( 'Separator', 'meiku-charts' ) ),
				el( 'select', { id: dataField + '-separator', value: delimiter, onChange: ( event ) => resetStructure( () => setDelimiter( event.target.value ) ) },
					options( [ [ '', __( 'Auto', 'meiku-charts' ) ], [ '\t', __( 'Tab', 'meiku-charts' ) ], [ ',', __( 'Comma', 'meiku-charts' ) ], [ ';', __( 'Semicolon', 'meiku-charts' ) ] ] ) ),
				el( Info, { label: __( 'Separator', 'meiku-charts' ), text: __( 'Choose the character that separates cells in your source.', 'meiku-charts' ) } ) ),
			el( 'div', null, el( 'label', null, el( 'input', { type: 'checkbox', checked: header, onChange: ( event ) => resetStructure( () => setHeader( event.target.checked ) ) } ), __( 'First row contains headers', 'meiku-charts' ) ),
				el( Info, { label: __( 'First row contains headers', 'meiku-charts' ), text: __( 'Turn this off to keep the first row as data.', 'meiku-charts' ) } ) ),
			el( 'div', null, el( 'label', null, el( 'input', { type: 'checkbox', checked: skipEmpty, onChange: ( event ) => setSkip( event.target.checked ) } ), __( 'Skip empty rows', 'meiku-charts' ) ),
				el( Info, { label: __( 'Skip empty rows', 'meiku-charts' ), text: __( 'Remove rows whose cells are all blank.', 'meiku-charts' ) } ) ) ) ) );
	}

	function Picker( { preview: Preview, position, copy, share, cancel } ) {
		const [ query, setQuery ] = useState( '' );
		const [ filters, setFilters ] = useState( { search: '', type: 'all', page: 1 } );
		const [ list, setList ] = useState( null );
		const [ selected, setSelected ] = useState( '' );
		const [ item, setItem ] = useState( null );
		const [ listError, setListError ] = useState( false );
		const [ itemError, setItemError ] = useState( false );
		const search = useRef();
		const label = useId();
		useEffect( () => search.current?.focus( { preventScroll: true } ), [] );

		useEffect( () => {
			const debounce = window.setTimeout( () => setFilters( ( old ) => old.search === query
				? old : { ...old, search: query, page: 1 } ), 180 );
			return () => window.clearTimeout( debounce );
		}, [ query ] );

		useEffect( () => {
			const controller = new AbortController();
			setList( null );
			setListError( false );
			setSelected( '' );
			setItem( null );
			wp.apiFetch( { path: '/meiku-charts/v1/library?' + new URLSearchParams( filters ), signal: controller.signal } )
				.then( ( value ) => {
					if ( ! controller.signal.aborted ) {
						setList( value );
					}
				} )
				.catch( () => {
					if ( ! controller.signal.aborted ) {
						setListError( true );
					}
				} );
			return () => controller.abort();
		}, [ filters ] );

		useEffect( () => {
			if ( ! selected ) {
				return undefined;
			}
			const controller = new AbortController();
			setItem( null );
			setItemError( false );
			wp.apiFetch( { path: '/meiku-charts/v1/library?item=' + encodeURIComponent( selected ), signal: controller.signal } )
				.then( ( value ) => {
					if ( ! controller.signal.aborted ) {
						setItem( value );
					}
				} )
				.catch( () => {
					if ( ! controller.signal.aborted ) {
						setItemError( true );
					}
				} );
			return () => controller.abort();
		}, [ selected ] );

		let feedback = '';
		if ( listError || ( selected && itemError ) ) {
			feedback = __( 'The library could not be loaded. Try searching again.', 'meiku-charts' );
		} else if ( ! list || ( selected && ! item ) ) {
			feedback = __( 'Loading library…', 'meiku-charts' );
		} else if ( ! list.rows.length ) {
			feedback = __( 'No charts or tables match your search.', 'meiku-charts' );
		}
		const filtersList = [ [ 'all', __( 'All', 'meiku-charts' ) ], [ 'chart', __( 'Charts', 'meiku-charts' ) ], [ 'table', __( 'Tables', 'meiku-charts' ) ] ];
		const icons = { table: 'table.svg', line: 'compact-line-chart.svg', donut: 'compact-donut-chart.svg' };
		return el( 'section', { className: 'meiku-data-panel', 'aria-labelledby': label },
			el( 'h3', { id: label }, __( 'Pick from your library', 'meiku-charts' ) ),
			el( 'div', { className: 'meiku-data-filters' },
				el( 'input', { ref: search, type: 'search', value: query, maxLength: 200,
					'aria-label': __( 'Search charts and posts', 'meiku-charts' ), placeholder: __( 'Search charts and posts', 'meiku-charts' ),
					onChange: ( event ) => setQuery( event.target.value ), onKeyDown( event ) {
						if ( event.key === 'Enter' ) {
							event.preventDefault();
							event.stopPropagation();
							setFilters( { ...filters, search: query, page: 1 } );
						}
					} } ),
				el( 'div', { className: 'meiku-data-segments', role: 'group', 'aria-label': __( 'Chart type filters', 'meiku-charts' ) },
					filtersList.map( ( [ value, text ] ) => action( text, {
						key: value, 'aria-pressed': filters.type === value,
						onClick: () => setFilters( { search: query, type: value, page: 1 } ),
					} ) ) ) ),
			el( 'div', { role: 'status', className: 'meiku-data-feedback' }, feedback ),
			el( 'div', { className: 'meiku-data-library-layout' }, el( 'div', null,
				list?.rows.length > 0 && el( 'ul', { className: 'meiku-data-library' }, list.rows.map( ( row ) => el( 'li', { key: row.id },
					action( el( wp.element.Fragment, null,
						el( 'img', { src: window.meikuChartsEditor.iconsUrl + ( icons[ row.shape ] || 'chart.svg' ), alt: '', width: 34, height: 34 } ),
						el( 'span', null, el( 'strong', null, row.title ), el( 'small', null, row.summary ) ) ), {
						'aria-pressed': row.id === selected, onClick: () => {
							if ( row.id !== selected ) {
								setItem( null );
								setSelected( row.id );
							}
						},
					} ) ) ) ),
				list?.pages > 1 && el( 'div', { className: 'meiku-charts-paste__actions' },
					action( __( 'Previous page', 'meiku-charts' ), {
						disabled: list.page <= 1, onClick: () => setFilters( { ...filters, page: list.page - 1 } ),
					} ),
					action( __( 'Next page', 'meiku-charts' ), {
						disabled: list.page >= list.pages, onClick: () => setFilters( { ...filters, page: list.page + 1 } ),
					} ) ) ),
			item && el( 'div', { className: 'meiku-data-selected' },
				el( 'div', { className: 'meiku-data-live', tabIndex: 0, role: 'region', 'aria-label': __( 'Chart preview', 'meiku-charts' ) },
					el( Preview, { ...item.copy, position } ) ),
				el( 'div', { className: 'meiku-charts-paste__actions' },
					action( __( 'Copy in this post', 'meiku-charts' ), { variant: 'primary', className: 'meiku-charts-primary', onClick: () => copy( item.copy ) } ) ),
				item.pattern > 0 && el( 'details', { className: 'meiku-data-details' },
					el( 'summary', null, __( 'Shared pattern', 'meiku-charts' ) ),
					el( 'p', { id: label + '-shared', className: 'meiku-data-meta' }, item.patternName, ' · ',
						__( 'Edits will change every post that uses it.', 'meiku-charts' ) ),
					action( __( 'Insert the shared pattern', 'meiku-charts' ), {
						variant: 'link', 'aria-describedby': label + '-shared', onClick: () => share( item.pattern ),
					} ) ) ) ),
			el( 'div', { className: 'meiku-charts-paste__actions' }, action( __( 'Cancel', 'meiku-charts' ), { variant: 'link', onClick: cancel } ) ) );
	}

	window.meikuChartsDataEditor = { ImportPanel, Picker, Info };
}( window.wp, window.meikuChartsData, window.meikuChartsPaste ) );
