( function( input ) {
	'use strict';

	const supportedCharts = [
		'column', 'bar', 'stacked', 'stacked-bar', 'line', 'area', 'lollipop', 'dumbbell', 'donut', 'waffle',
		'bump', 'streamgraph', 'slope', 'waterfall', 'range', 'bullet', 'dotplot', 'number',
	];
	function describe( spec ) {
		if ( spec?.type === 'table' && Array.isArray( spec.data?.columns ) && Array.isArray( spec.data?.rows ) ) {
			const columns = spec.data.columns.map( ( item ) => typeof item === 'string' ? { name: item, kind: 'text' } : item );
			if ( columns.some( ( item ) => typeof item?.name !== 'string' ) ) {
				return null;
			}
			const primary = columns.findIndex( ( column ) => ! [ 'number', 'status' ].includes( column.kind ) );
			return { kind: 'table', columns, primary };
		}
		if ( supportedCharts.includes( spec?.type ) && Array.isArray( spec.data?.labels ) &&
			Array.isArray( spec.data?.series ) && spec.data.series.length && spec.data.series.every( ( series ) => Array.isArray( series?.values ) ) ) {
			const axis = spec.options?.xTitle || spec.xTitle || '';
			const columns = [ { name: axis, kind: 'text' }, ...spec.data.series.map( ( series ) => ( { name: series.name || '', kind: 'number' } ) ) ];
			return { kind: 'chart', columns, primary: 0 };
		}
		return null;
	}

	function matchColumns( shape, draft, manual ) {
		const used = new Set();
		const matches = shape.columns.map( ( column, i ) => {
			const key = input.nameKey( column.name );
			const target = Object.prototype.hasOwnProperty.call( manual, i ) ? manual[ i ]
				: draft.columns.findIndex( ( candidate ) => input.nameKey( candidate.name ) === key || (
					shape.kind === 'chart' && i === 0 && [ 'label', 'labels' ].includes( input.nameKey( candidate.name ) )
				) );
			const valid = Number.isInteger( target ) && target >= 0 && target < draft.columns.length && ! used.has( target );
			if ( valid ) {
				used.add( target );
			}
			return valid ? target : -1;
		} );
		return { matches, added: draft.columns.map( ( _, i ) => i ).filter( ( i ) => ! used.has( i ) ) };
	}

	function columnType( column, kind, tableDates, index ) {
		const date = kind === 'table' && Array.isArray( tableDates ) && tableDates.some( ( rule ) => rule.column === index );
		const format = [ 'percent', 'currency:USD', 'currency:GBP', 'currency:EUR' ].includes( column.format ) ? column.format : '';
		const type = date ? 'date' : ( format.split( ':' )[ 0 ] || column.kind || 'text' );
		return { type, format, name: column.name };
	}

	function suggestColumns( spec, shape, draft, manual ) {
		const { matches, added } = matchColumns( shape, draft, manual );
		const available = new Set( added );
		const dates = spec.options?.table?.dates || spec.table?.dates;
		const compatible = ( i, j ) => columnType( shape.columns[ i ], shape.kind, dates, i ).type === draft.columns[ j ].type;
		const words = ( name ) => input.nameKey( name ).split( /[^\p{L}\p{N}]+/u ).filter( ( word ) => word.length >= 3 );
		const pending = ( i ) => matches[ i ] === -1 && ! Object.hasOwn( manual, i );
		function assign( compare ) {
			const candidates = matches.map( ( _, i ) => pending( i ) ? [ ...available ].filter( ( j ) => compare( i, j ) ) : [] );
			candidates.forEach( ( list, i ) => {
				const [ j ] = list;
				if ( list.length === 1 && candidates.filter( ( choices ) => choices.includes( j ) ).length === 1 ) {
					matches[ i ] = j;
					available.delete( j );
				}
			} );
		}
		assign( ( i, j ) => compatible( i, j ) && words( shape.columns[ i ].name ).some( ( word ) => words( draft.columns[ j ].name ).includes( word ) ) );
		assign( ( i, j ) => draft.columns[ j ].type !== 'text' && compatible( i, j ) );
		return { matches, added: [ ...available ] };
	}

	function plainText( cell ) {
		if ( typeof cell === 'object' && cell !== null ) {
			return String( cell.text ?? cell.label ?? cell.value ?? cell.status ?? '' );
		}
		return String( cell ?? '' );
	}

	function retainNote( value, previous, column ) {
		if ( ! previous || typeof previous !== 'object' || ( ! previous.note && ! previous.noteKind && ! [ 'note', 'warn', 'partial' ].includes( previous.kind ) ) ) {
			return value;
		}
		if ( column.kind === 'status' && typeof value === 'object' && value !== null ) {
			return { ...value, note: value.note || previous.note };
		}
		if ( column.kind === 'status' && value === null && previous.note ) {
			return { status: 'unknown', note: previous.note };
		}
		if ( [ 'text', 'note' ].includes( column.kind ) && ! ( typeof value === 'object' && value !== null ) ) {
			return { text: plainText( value ) || plainText( previous ), kind: previous.noteKind || previous.kind || 'note', note: previous.note };
		}
		return value;
	}

	function update( spec, shape, draft, { matches, added } ) {
		const issues = [];
		const dates = spec.options?.table?.dates || spec.table?.dates;
		const rules = shape.columns.map( ( column, i ) => columnType( column, shape.kind, dates, i ) );
		const previous = new Map();
		if ( shape.kind === 'table' && shape.primary >= 0 ) {
			for ( const row of spec.data.rows ) {
				const id = plainText( row[ shape.primary ] );
				const list = previous.get( id ) || [];
				list.push( row );
				previous.set( id, list );
			}
		}
		const rows = draft.rows.map( ( row, rowIndex ) => {
			const key = matches[ shape.primary ] >= 0 ? plainText( row.cells[ matches[ shape.primary ] ] ).trim() : '';
			const prior = key ? previous.get( key )?.shift() : null;
			const values = rules.map( ( column, i ) => {
				const cell = matches[ i ] === -1 ? '' : ( row.cells[ matches[ i ] ] || '' );
				const value = input.convert( cell, column, draft.locale );
				if ( value === undefined ) {
					issues.push( { code: column.type, line: row.line, name: column.name || draft.columns[ matches[ i ] ].name } );
				}
				return retainNote( value ?? null, prior?.[ i ], shape.columns[ i ] );
			} );
			return values.concat( added.map( ( column ) => draft.typed[ rowIndex ][ column ] ) );
		} );
		if ( shape.kind === 'table' ) {
			const columns = spec.data.columns.concat( added.map( ( i ) => input.columnSpec( draft.columns[ i ] ) ) );
			const newDates = [];
			added.forEach( ( column, i ) => {
				if ( draft.columns[ column ].type === 'date' ) {
					newDates.push( { column: spec.data.columns.length + i, show: 'medium' } );
				}
			} );
			const options = newDates.length
				? { ...spec.options, table: { ...( spec.options?.table || spec.table ), dates: [ ...( dates || [] ), ...newDates ] } } : spec.options;
			checkNotes( spec, rows.map( ( row ) => plainText( row[ shape.primary ] ) ), issues );
			return { spec: { ...spec, options, data: { ...spec.data, columns, rows } }, issues };
		}
		if ( matches[ 0 ] < 0 ) {
			issues.push( { code: 'label-column' } );
		}
		const labels = rows.map( ( row, i ) => {
			const label = plainText( row[ 0 ] ).trim();
			if ( ! label ) {
				issues.push( { code: 'label', line: draft.rows[ i ].line } );
			}
			return label;
		} );
		const series = spec.data.series.map( ( item, i ) => ( { ...item, values: rows.map( ( row ) => row[ i + 1 ] ) } ) );
		added.forEach( ( column, i ) => {
			if ( ! [ 'number', 'currency', 'percent' ].includes( draft.columns[ column ].type ) ) {
				issues.push( { code: 'chart-column', name: draft.columns[ column ].name } );
			} else {
				series.push( { name: draft.columns[ column ].name, values: rows.map( ( row ) => row[ shape.columns.length + i ] ) } );
			}
		} );
		checkNotes( spec, labels, issues );
		for ( const item of series ) {
			if ( ! item.values.some( ( value ) => Number.isFinite( value ) ) ) {
				issues.push( { code: 'chart-numbers', name: item.name || '' } );
			}
		}
		return { spec: { ...spec, data: { ...spec.data, labels, series } }, issues };
	}

	function checkNotes( spec, labels, issues ) {
		const keys = new Map();
		labels.forEach( ( label ) => keys.set( label, ( keys.get( label ) || 0 ) + 1 ) );
		const notes = spec.options?.notes || spec.notes || [];
		for ( const note of notes ) {
			if ( keys.get( note.label ) !== 1 ) {
				issues.push( { code: 'notes', name: note.label } );
			}
		}
	}

	window.meikuChartsData = { ...input, describe, matchColumns, suggestColumns, update };
}( window.meikuChartsData ) );
