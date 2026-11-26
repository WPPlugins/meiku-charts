/**
 * Local spreadsheet input for the editor. The renderer remains a service.
 */
( function() {
	'use strict';

	const currencies = { $: 'USD', '€': 'EUR', '£': 'GBP', '₽': 'RUB' };
	const dotRegions = [ '419', 'BR', 'BZ', 'CU', 'DO', 'GT', 'HN', 'MX', 'NI', 'PA', 'PE', 'PR', 'SV', 'US' ];
	const words = {
		yes: 'yes|y|✓|✔|true|included|supported|available|ok|ja|sí|да',
		no: 'no|n|✕|✗|x|false|not included|unsupported|missing|not available|nein|нет',
		partial: 'partial|partly|some|limited|mixed|depends|teilweise|parcial|частично',
		unknown: 'unknown|?|not published|not found|tbd|n/k|unbekannt|desconocido|неизвестно',
		na: 'n/a|na|—|-|not applicable|nicht zutreffend|no aplica|не применимо',
	};
	const statuses = new Map( Object.entries( words ).flatMap( ( [ key, list ] ) =>
		list.split( '|' ).map( ( word ) => [ word, key ] ) ) );

	function nameKey( name ) {
		return String( name ?? '' ).trim().normalize( 'NFC' ).toLowerCase();
	}

	// Same signed decimal and thousands rules as the maker and MCP. A wholly
	// parenthesized value is standard spreadsheet accounting notation.
	function readNumber( input, locale = 'en' ) {
		const text = input.trim().replace( /−/g, '-' );
		const region = /^[a-z]+(?:-[a-z]{4})?-([a-z]{2}|\d{3})(?:-|$)/i.exec( locale )?.[ 1 ].toUpperCase();
		const comma = /^(?:de|ru)\b/i.test( locale ) || ( /^es\b/i.test( locale ) && ! dotRegions.includes( region ) );
		const grouping = /^([+-]?)0+([.,]|[ \u00a0\u202f]+)\d{3}(?!\d)([.,](?=\d))?/.exec( text );
		if ( grouping && ( ! '.,'.includes( grouping[ 2 ] ) || grouping[ 3 ] || ( grouping[ 2 ] === '.' ) === comma ) ) {
			return null;
		}
		const localized = /^(?:de|es|ru)\b/i.test( locale );
		let value = text.replace( /[\u00a0\u202f]/g, ' ' );
		if ( comma && /^[+-]?\d{1,3}(?:\.\d{3})+(?:,\d+)?$/.test( value ) ) {
			value = value.replace( /\./g, '' ).replace( ',', '.' );
		} else if ( ( localized || /\.\d{3},/.test( value ) ) && /^[+-]?\d{1,3}(?:\.\d{3})+(?:,\d+)?$/.test( value ) ) {
			if ( value.includes( ',' ) || /\.\d{3}\./.test( value ) ) {
				value = value.replace( /\./g, '' ).replace( ',', '.' );
			}
		}
		if ( /^[+-]?\d{1,3}(?:,\d{3})+(?:\.\d+)?$/.test( value ) && ! ( comma && /^[+-]?\d+,\d+$/.test( value ) ) ) {
			value = value.replace( /,/g, '' );
		} else if ( /^[+-]?\d{1,3}(?: \d{3})+(?:[.,]\d{1,2}|\.\d+)?$/.test( value ) ) {
			value = value.replace( / /g, '' ).replace( ',', '.' );
		} else if ( /^[+-]?\d+,\d+$/.test( value ) && ( localized || /,\d{1,2}$/.test( value ) ) ) {
			value = value.replace( ',', '.' );
		}
		if ( ! /^[+-]?\d+(?:\.\d+)?$/.test( value ) ) {
			return null;
		}
		const result = Number( value );
		return Number.isFinite( result ) ? result : null;
	}

	function numberCell( raw, locale ) {
		const accounting = /^\(([^()]+)\)$/.exec( raw );
		const match = /^([+\-−]?)\s*([$€£₽]?)\s*([+\-−]?\d[\d., \u00a0\u202f]*)\s*([$€£₽%]?)$/.exec( ( accounting?.[ 1 ] || raw ).trim() );
		if ( ! match || ( match[ 2 ] && match[ 4 ] ) || ( match[ 1 ] && /^[+\-−]/.test( match[ 3 ] ) ) ||
			( accounting && ( match[ 1 ] || /^[+\-−]/.test( match[ 3 ] ) ) ) ) {
			return null;
		}
		const digits = match[ 1 ] + match[ 3 ].trim();
		// A single comma followed by four or more decimals cannot be a thousands separator.
		const decimalPrice = ( match[ 2 ] || match[ 4 ] ) && /^[+\-−]?\d+,\d{4,}$/.test( digits );
		const value = readNumber( decimalPrice ? digits.replace( ',', '.' ) : digits, locale );
		if ( value === null ) {
			return null;
		}
		const symbol = match[ 2 ] || match[ 4 ];
		const types = { '%': 'percent', $: 'currency', '€': 'currency', '£': 'currency', '₽': 'currency' };
		return {
			value: accounting ? -value : value,
			type: types[ symbol ] || 'number',
			format: currencies[ symbol ] ? 'currency:' + currencies[ symbol ] : symbol.replace( '%', 'percent' ),
		};
	}

	function dateFromParts( parts ) {
		const day = parts.map( ( part ) => part.padStart( 2, '0' ) ).join( '-' );
		const date = new Date( day + 'T00:00:00Z' );
		return Number( parts[ 0 ] ) > 0 && ! isNaN( date.getTime() ) && date.toISOString().slice( 0, 10 ) === day ? day : null;
	}

	function dateCell( text ) {
		const iso = /^(\d{4})([-/])(\d{1,2})\2(\d{1,2})$/.exec( text );
		if ( iso ) {
			return dateFromParts( [ iso[ 1 ], iso[ 3 ], iso[ 4 ] ] );
		}
		const local = /^(\d{1,2})([./-])(\d{1,2})\2(\d{4})$/.exec( text );
		if ( ! local ) {
			return null;
		}
		const [ , first, separator, second, year ] = local;
		const dayFirst = dateFromParts( [ year, second, first ] );
		if ( separator === '.' ) {
			return dayFirst;
		}
		const monthFirst = dateFromParts( [ year, first, second ] );
		return dayFirst && monthFirst && dayFirst !== monthFirst ? null : ( dayFirst || monthFirst );
	}

	function statusCell( raw ) {
		const bracket = /^(.+?)\s*\[([^\]]+)\]$/.exec( raw );
		const label = ( bracket?.[ 1 ] || raw ).trim();
		const status = statuses.get( nameKey( label ) );
		return status ? { status, label, ...( bracket ? { note: bracket[ 2 ].trim() } : {} ) } : null;
	}

	// Consume logical records, keeping the physical line of the first character
	// so an error still points to the right place after a multiline CSV cell.
	function records( source, delimiter, max = Infinity, skipEmpty = false ) {
		const input = source.replace( /^\uFEFF/, '' ).replace( /\r\n?/g, '\n' );
		const output = [];
		const errors = [];
		let cells = [];
		let cell = '';
		let quoted = false;
		let closed = false;
		let line = 1;
		let start = 1;
		function record() {
			const values = [ ...cells, cell ];
			if ( ! skipEmpty || values.some( ( value ) => value.trim() ) ) {
				output.push( { line: start, cells: values } );
			}
			cells = [];
			cell = '';
			closed = false;
			start = line + 1;
		}
		for ( let i = 0; i < input.length && output.length < max; i++ ) {
			const char = input[ i ];
			if ( quoted ) {
				if ( char === '"' && input[ i + 1 ] === '"' ) {
					cell += char;
					i++;
				} else if ( char === '"' ) {
					quoted = false;
					closed = true;
				} else {
					cell += char;
				}
			} else if ( char === delimiter ) {
				cells.push( cell );
				cell = '';
				closed = false;
			} else if ( char === '\n' ) {
				record();
			} else if ( char === '"' && ! cell.trim() && ! closed ) {
				cell = '';
				quoted = true;
			} else if ( ! closed || char.trim() ) {
				if ( closed && ! errors.some( ( error ) => error.line === start ) ) {
					errors.push( { code: 'quotes', line: start } );
				}
				cell += char;
			}
			if ( char === '\n' ) {
				line++;
			}
		}
		if ( quoted ) {
			errors.push( { code: 'quotes', line: start } );
		}
		if ( ( cell || cells.length || closed ) && output.length < max ) {
			record();
		}
		return { records: output, errors };
	}

	function detectDelimiter( text ) {
		let best = ',';
		let score = 0;
		for ( const delimiter of [ '\t', ';', ',' ] ) {
			const widths = records( text, delimiter, 8 ).records.filter( ( row ) => row.cells.some( ( cell ) => cell.trim() ) );
			const first = widths[ 0 ]?.cells.length || 1;
			const value = first > 1 ? widths.filter( ( row ) => row.cells.length === first ).length : 0;
			if ( value > score ) {
				best = delimiter;
				score = value;
			}
		}
		return best;
	}

	function inferMoveColumn( values, locale, name, index, part ) {
		const present = values.map( ( value ) => value.trim() ).filter( Boolean );
		const key = nameKey( String( name ).replace( /([a-z])([A-Z])/g, '$1 $2' ) );
		const identifier = /(?:^|[\s_.-])(?:id|identifier|code|sku|zip|postal|postcode|plz|арт(икул)?|индекс|код|código|kennung|artikelnummer)(?:$|[\s_.-])/u.test( key ) ||
			/^(rownames|row names|row number|rownum|zipcode|postalcode|productid|№|номер)$/u.test( key );
		const years = index === 0 && present.length && present.every( ( value ) => /^(?:1[0-9]|20|21)\d{2}$/.test( value ) );
		const sequence = values.length >= 2 && ( values[ 0 ] === '1' || ( part > 0 && index === 0 ) ) &&
			values.every( ( value, i ) => value === String( Number( values[ 0 ] ) + i ) );
		if ( identifier || years || sequence ) {
			return { type: 'text' };
		}
		const marks = present.map( currencyMark );
		if ( marks.some( Boolean ) ) {
			const first = marks[ 0 ];
			if ( first && marks.every( ( mark ) => mark && mark.affix === first.affix && numberCell( mark.number, locale ) ) ) {
				return { type: 'currency', format: first.affix };
			}
			return { type: 'text' };
		}
		return inferColumn( values, locale );
	}

	const currencyCodes = new Set( typeof Intl.supportedValuesOf === 'function'
		? Intl.supportedValuesOf( 'currency' ) : [ 'USD', 'EUR', 'GBP', 'RUB', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY', 'INR' ] );

	function currencyMark( raw ) {
		const wrapped = /^\(([^()]+)\)$/.exec( raw.trim() );
		const text = ( wrapped?.[ 1 ] || raw ).trim();
		const prefix = /^([+−-]?)([A-Z]{1,3}\p{Sc}|\p{Sc}|[A-Z]{3})([\s\u202f]*)([+−-]?\d[\d.,\s]*)$/u.exec( text );
		const suffix = /^([+−-]?\d[\d.,\s]*?)([\s\u202f]*)([A-Z]{1,3}\p{Sc}|\p{Sc}|[A-Z]{3})$/u.exec( text );
		if ( ! prefix && ! suffix ) {
			return null;
		}
		const mark = prefix ? prefix[ 2 ] : suffix[ 3 ];
		if ( /^[A-Z]{3}$/.test( mark ) && ! currencyCodes.has( mark ) ) {
			return null;
		}
		const pair = prefix ? [ mark + prefix[ 3 ], '' ] : [ '', suffix[ 2 ] + mark ];
		if ( pair.some( ( side ) => side.length > 12 || /[\x00-\x1f\x7f]/.test( side ) ) ) {
			return null;
		}
		let number = prefix ? prefix[ 1 ] + prefix[ 4 ] : suffix[ 1 ];
		if ( /^[+−-]?\d+,\d{4,}$/.test( number ) ) {
			number = number.replace( ',', '.' );
		}
		return { number: wrapped ? '(' + number + ')' : number, affix: 'affix:' + JSON.stringify( pair ) };
	}

	function inferColumn( values, locale ) {
		const present = values.map( ( value ) => value.trim() ).filter( Boolean );
		if ( present.length && present.every( ( value ) => statusCell( value ) ) ) {
			return { type: 'status' };
		}
		const entries = present.filter( ( value ) => statusCell( value )?.status !== 'na' );
		if ( entries.length && entries.every( dateCell ) ) {
			return { type: 'date' };
		}
		if ( entries.some( ( value ) => /^0\d/.test( value ) || /^\d{16,}$/.test( value ) ) ) {
			return { type: 'text' };
		}
		const numbers = entries.map( ( value ) => numberCell( value, locale ) );
		if ( numbers.length && numbers.filter( Boolean ).length / numbers.length >= 0.6 ) {
			const formats = [ ...new Set( numbers.filter( Boolean ).map( ( value ) => value.format ).filter( Boolean ) ) ];
			if ( formats.length > 1 ) {
				return { type: 'text' };
			}
			const format = formats[ 0 ];
			return { type: format?.split( ':' )[ 0 ] || 'number', format };
		}
		return { type: 'text' };
	}

	function convert( raw, column, locale ) {
		const text = raw.trim();
		if ( ! text ) {
			return null;
		}
		if ( column.type === 'text' || column.type === 'note' ) {
			return raw;
		}
		const status = statusCell( text );
		if ( column.type === 'status' ) {
			return status || undefined;
		}
		if ( status?.status === 'na' ) {
			return null;
		}
		if ( column.type === 'date' ) {
			return dateCell( text ) || undefined;
		}
		const parsed = numberCell( text, locale );
		if ( ! parsed || ( parsed.format && ( parsed.type !== column.type || ( column.format && parsed.format !== column.format ) ) ) ) {
			return undefined;
		}
		return parsed.value;
	}

	function read( text, { delimiter, header = true, skipEmpty = true, overrides = {}, edits = {}, locale, columnName } ) {
		const chosen = delimiter || detectDelimiter( text );
		const parsed = records( text, chosen, 1002, skipEmpty && ! Object.keys( edits ).length );
		const source = parsed.records.map( ( row ) => ( {
			...row, cells: row.cells.map( ( cell, i ) => edits[ row.line + ':' + i ] ?? cell ),
		} ) ).filter( ( row ) => ! skipEmpty || row.cells.some( ( cell ) => cell.trim() ) );
		const width = source[ 0 ]?.cells.length || 0;
		const rows = header ? source.slice( 1 ) : source;
		const issues = [ ...parsed.errors ];
		if ( width > 30 || rows.length > 1000 ) {
			return { chosen, columns: [], rows, typed: [], issues, width, locale };
		}
		for ( const row of rows ) {
			if ( row.cells.length !== width && ( skipEmpty || row.cells.some( ( cell ) => cell.trim() ) ) ) {
				issues.push( { code: 'ragged', line: row.line, found: row.cells.length, width } );
			}
		}
		const names = new Set();
		const columns = Array.from( { length: width }, ( _, i ) => {
			const name = ( header ? source[ 0 ].cells[ i ].trim() : '' ) || columnName( i + 1 );
			if ( names.has( nameKey( name ) ) ) {
				issues.push( { code: 'duplicate', line: source[ 0 ].line, name } );
			}
			names.add( nameKey( name ) );
			const values = rows.map( ( row ) => row.cells[ i ] || '' );
			const inferred = inferColumn( values, locale );
			const type = overrides[ i ] || inferred.type;
			let format = type === 'percent' ? 'percent' : undefined;
			if ( type === 'currency' ) {
				format = values.map( ( value ) => numberCell( value.trim(), locale )?.format )
					.find( ( value ) => value?.startsWith( 'currency:' ) ) || 'currency:USD';
			}
			return { name, type, format };
		} );
		const typed = rows.map( ( row ) => columns.map( ( column, i ) => {
			const value = convert( row.cells[ i ] || '', column, locale );
			if ( value === undefined ) {
				issues.push( { code: column.type, line: row.line, name: column.name } );
			}
			return value ?? null;
		} ) );
		return { chosen, columns, rows, typed, issues, width, locale };
	}

	function columnSpec( { name, type, format } ) {
		const kinds = { currency: 'number', percent: 'number', date: 'text' };
		return { name, kind: kinds[ type ] || type, ...( format ? { format } : {} ) };
	}

	function table( draft ) {
		const dates = [];
		const columns = draft.columns.map( ( column, i ) => {
			if ( column.type === 'date' ) {
				dates.push( { column: i, show: 'medium' } );
			}
			return columnSpec( column );
		} );
		return {
			type: 'table', theme: 'editorial',
			options: { search: draft.rows.length >= 10, ...( dates.length ? { table: { dates } } : {} ) },
			data: { columns, rows: draft.typed },
		};
	}

	function rectangle( text ) {
		const result = records( text, detectDelimiter( text ), 1001 );
		return result.errors.length ? [] : result.records.map( ( row ) => row.cells );
	}

	function spreadsheet( text ) {
		if ( ! /[\r\n]/.test( text ) ) {
			return /\t/.test( text );
		}
		return records( text, detectDelimiter( text ), 8 ).records.filter( ( row ) => row.cells.length > 1 ).length > 1;
	}

	function uncertain( text, draft, delimiter ) {
		if ( ! draft || delimiter ) {
			return '';
		}
		if ( draft.issues.some( ( issue ) => issue.code === 'ragged' || issue.code === 'quotes' ) ) {
			return 'uneven';
		}
		if ( draft.chosen === '\t' || draft.rows.length < 2 ) {
			return '';
		}
		const alternate = records( text, draft.chosen === ',' ? ';' : ',', 8 );
		const width = alternate.records[ 0 ]?.cells.length;
		return ! alternate.errors.length && width > 1 && alternate.records.length > 1 &&
			alternate.records.every( ( row ) => row.cells.length === width ) ? 'ambiguous' : '';
	}

	window.meikuChartsData = { inferMoveColumn, currencyMark, inferColumn, read, readNumber, numberCell, statusCell, dateCell, nameKey, columnSpec, convert, table, rectangle, spreadsheet, uncertain };
}() );
