/* global meikuMove */
( function() {
	'use strict';
	const root = document.querySelector( '[data-meiku-move]' );
	if ( ! root ) {
		return;
	}
	const { __, _n, sprintf } = wp.i18n;
	const request = ( path, data ) => wp.apiFetch( { path: '/meiku-charts/v1/' + path, method: 'POST', data } );
	const storageKey = 'meiku-move-v1:' + meikuMove.site + ':' + meikuMove.user;
	const initial = () => ( { phase: 'sources', cursor: 0, items: {}, undo: {}, step: 'find' } );
	let state;
	try {
		state = JSON.parse( sessionStorage.getItem( storageKey ) ) || initial();
	} catch {
		state = initial();
	}
	function persist() {
		sessionStorage.setItem( storageKey, JSON.stringify( state ) );
	}
	function node( tag, text, parent, cls ) {
		const el = document.createElement( tag );
		if ( text ) {
			el.textContent = text;
		}
		if ( cls ) {
			el.className = cls;
		}
		parent.appendChild( el );
		return el;
	}
	function action( parent, text, fn, primary ) {
		const b = node( 'button', text, parent, primary ? 'button meiku-button-primary' : 'button' );
		b.type = 'button';
		b.onclick = async () => {
			const enabled = [ ...root.querySelectorAll( 'button:enabled, select:enabled, input:enabled' ) ];
			enabled.forEach( ( control ) => {
				control.disabled = true;
			} );
			root.setAttribute( 'aria-busy', 'true' );
			try {
				await fn();
			} catch ( err ) {
				node( 'p', err.message || __( 'Please try again.', 'meiku-charts' ), root ).setAttribute( 'role', 'alert' );
			} finally {
				enabled.forEach( ( control ) => {
					control.disabled = false;
				} );
				root.removeAttribute( 'aria-busy' );
			}
		};
		return b;
	}
	async function scan( progress ) {
		while ( state.phase !== 'complete' ) {
			const batch = await request( 'move/scan', { phase: state.phase, cursor: state.cursor } );
			for ( const receipt of batch.receipts ) {
				state.undo[ receipt.post ] = receipt;
			}
			for ( const item of batch.items ) {
				const existing = state.items[ item.key ];
				const row = existing || { ...item, selected: ! item.reason && ! item.moved, places: {} };
				if ( item.post ) {
					row.places[ item.post ] = { title: item.location, version: item.version };
				}
				state.items[ item.key ] = row;
			}
			state.cursor = batch.cursor;
			if ( batch.done ) {
				state.phase = state.phase === 'sources' ? 'posts' : 'complete';
				state.cursor = 0;
			}
			persist();
			/* translators: %d: Number of tables found. */
			progress.textContent = sprintf( __( 'Tables found: %d', 'meiku-charts' ), Object.keys( state.items ).length );
		}
	}
	function selected() {
		return Object.values( state.items ).filter( ( item ) => item.selected && ! item.reason );
	}
	function groups() {
		const byPost = {};
		for ( const item of selected() ) {
			for ( const [ id, place ] of Object.entries( item.places ) ) {
				const group = byPost[ id ] || { ...place, selected: {} };
				group.selected[ item.key ] = item.stamp;
				byPost[ id ] = group;
			}
		}
		return byPost;
	}
	const rawCache = new Map();
	async function rawPreview( item ) {
		if ( rawCache.get( item.key )?.stamp !== item.stamp ) {
			const data = await request( 'move/preview', { key: item.key, post: Number( Object.keys( item.places )[ 0 ] || 0 ) } );
			if ( data.stamp !== item.stamp ) {
				throw new Error( __( 'Find tables again to review the latest data.', 'meiku-charts' ) );
			}
			rawCache.clear();
			rawCache.set( item.key, data );
		}
		return rawCache.get( item.key );
	}
	function columnPlans( item, raw ) {
		const api = window.meikuChartsData;
		return ( raw.parts?.length ? raw.parts : [ raw.spec ] ).map( ( spec, part ) => spec.data.columns.map( ( name, index ) => {
			const values = spec.data.rows.map( ( row ) => String( row[ index ] ?? '' ) );
			const inferred = api.inferMoveColumn( values, meikuMove.locale, name, index, part );
			const type = item.types?.[ part + ':' + index ] || inferred.type;
			const column = { type, format: inferred.format };
			if ( type !== 'currency' && ! values.every( ( value ) => api.convert( value, column, meikuMove.locale ) !== undefined ) ) {
				return { type: 'text' };
			}
			const statuses = Object.create( null );
			for ( const rawValue of values ) {
				const value = rawValue.trim();
				const cell = api.statusCell( value );
				if ( cell && ( type === 'status' || cell.status === 'na' ) ) {
					statuses[ value ] = cell.status;
				}
			}
			return { ...column, statuses };
		} ) );
	}
	async function preview( parent, item ) {
		parent.replaceChildren();
		const raw = await rawPreview( item );
		const plans = columnPlans( item, raw );
		const response = await request( 'move/preview', { key: item.key, post: Number( Object.keys( item.places )[ 0 ] || 0 ), plans } );
		if ( response.stamp !== item.stamp ) {
			throw new Error( __( 'Find tables again to review the latest data.', 'meiku-charts' ) );
		}
		const grid = node( 'div', '', parent, 'meiku-move-previews' );
		const before = node( 'section', '', grid );
		node( 'h3', __( 'Before', 'meiku-charts' ), before );
		if ( response.original ) {
			const frame = node( 'iframe', '', before );
			frame.title = __( 'Original table', 'meiku-charts' );
			frame.setAttribute( 'sandbox', 'allow-same-origin' );
			frame.addEventListener( 'load', () => {
				const body = frame.contentDocument?.body;
				if ( body ) {
					const fit = () => {
						frame.style.height = Math.min( 360, Math.ceil( body.getBoundingClientRect().height ) + 20 ) + 'px';
					};
					new window.ResizeObserver( fit ).observe( body );
					fit();
				}
			} );
			const styles = response.styles.map( ( url ) => {
				const link = document.createElement( 'link' );
				link.rel = 'stylesheet';
				link.href = url;
				return link.outerHTML;
			} ).join( '' );
			frame.srcdoc = '<meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; script-src &#39;none&#39;; base-uri &#39;none&#39;; style-src http: https: &#39;unsafe-inline&#39;; img-src http: https: data:">' +
				'<style>body{font:14px system-ui;margin:8px}img{max-width:100%}</style>' + styles + response.original;
		} else {
			node( 'p', __( 'Activate the source plugin to see its original rendering.', 'meiku-charts' ), before );
		}
		const after = node( 'section', '', grid );
		node( 'h3', __( 'After', 'meiku-charts' ), after );
		const parts = response.parts?.length ? response.parts : [ response.spec ].filter( Boolean );
		for ( const [ part, spec ] of parts.entries() ) {
			if ( parts.length > 1 ) {
				/* translators: 1: Current part, 2: Total parts. */
				node( 'h4', sprintf( __( 'Part %1$d of %2$d', 'meiku-charts' ), part + 1, parts.length ), after );
			}
			const fields = node( 'details', '', after );
			node( 'summary', __( 'Column types', 'meiku-charts' ), fields );
			const controls = node( 'div', '', fields, 'meiku-move-type-grid' );
			for ( const [ index, column ] of spec.data.columns.entries() ) {
				const label = node( 'label', '', controls );
				node( 'span', column.name || column, label );
				const select = node( 'select', '', label );
				const types = { text: __( 'Text', 'meiku-charts' ), number: __( 'Number', 'meiku-charts' ), status: __( 'Status', 'meiku-charts' ) };
				const labels = { ...types, currency: __( 'Currency', 'meiku-charts' ), percent: __( 'Percent', 'meiku-charts' ), date: __( 'Date', 'meiku-charts' ) };
				const key = part + ':' + index;
				const current = plans[ part ][ index ].type;
				select.dataset.column = key;
				node( 'option', item.types?.[ key ] ? __( 'Automatic', 'meiku-charts' ) : labels[ current ], select ).value = 'auto';
				for ( const [ value, text ] of Object.entries( types ) ) {
					if ( value !== current || item.types?.[ key ] ) {
						node( 'option', text, select ).value = value;
					}
				}
				select.value = item.types?.[ key ] ? current : 'auto';
				select.onchange = async () => {
					item.types ||= {};
					if ( select.value === 'auto' ) {
						delete item.types[ key ];
					} else {
						item.types[ key ] = select.value;
					}
					persist();
					await preview( parent, item );
					const next = parent.querySelector( 'select[data-column="' + key + '"]' );
					if ( next ) {
						next.closest( 'details' ).open = true;
						next.focus();
					}
				};
			}
			const host = node( 'live-chart', '', after );
			const script = node( 'script', '', host );
			script.type = 'application/json';
			script.textContent = JSON.stringify( spec );
			host.spec = spec;
			const credit = node( 'p', '', after, 'meiku-move-credit' );
			node( 'small', __( 'Made with Meiku Charts', 'meiku-charts' ), credit );
			node( 'span', 'Pro', credit, 'meiku-badge meiku-badge-pro' );
			node( 'small', __( 'Remove the credit with Pro', 'meiku-charts' ), credit );
		}
	}
	let filter = '';
	function statusOf( item ) {
		if ( item.reason ) {
			return 'blocked';
		}
		return item.loss.length ? 'changes' : 'ok';
	}
	function postURL( id ) {
		const url = new URL( meikuMove.home );
		url.searchParams.set( 'p', id );
		return url.href;
	}
	function review() {
		const labels = { ok: __( 'Moves as is', 'meiku-charts' ), changes: __( 'Moves with changes', 'meiku-charts' ), blocked: __( "Can't move", 'meiku-charts' ) };
		const entries = Object.values( state.items );
		const overview = node( 'div', '', root, 'meiku-move-overview' );
		for ( const [ key, title ] of Object.entries( labels ) ) {
			const total = entries.filter( ( item ) => statusOf( item ) === key ).length;
			const button = action( overview, title + ' · ' + total, () => {
				filter = filter === key ? '' : key;
				state.offset = 0;
				step( 'review' );
				root.querySelector( '[data-filter="' + key + '"]' ).focus();
			} );
			button.classList.add( 'meiku-chip', 'meiku-' + key );
			button.dataset.filter = key;
			button.setAttribute( 'aria-pressed', String( filter === key ) );
		}
		const list = node( 'div', '', root, 'meiku-move-list' );
		const offset = state.offset || 0;
		const filtered = entries.filter( ( item ) => ! filter || statusOf( item ) === filter );
		for ( const item of filtered.slice( offset, offset + 25 ) ) {
			const card = node( 'article', '', list, 'meiku-panel meiku-section' );
			const heading = node( 'div', '', card, 'meiku-move-card-head' );
			const label = node( 'label', '', heading );
			const box = node( 'input', '', label );
			box.type = 'checkbox';
			box.checked = item.selected;
			box.disabled = !! item.reason;
			box.onchange = () => {
				item.selected = box.checked;
				persist();
				updateCount();
			};
			node( 'strong', item.title, label );
			const status = statusOf( item );
			node( 'span', labels[ status ], heading, 'meiku-chip meiku-' + status );
			if ( item.moved ) {
				node( 'small', __( 'Moved', 'meiku-charts' ), heading );
			}
			const places = Object.entries( item.places );
			/* translators: %d: Number of table rows. */
			const rows = sprintf( _n( '%d row', '%d rows', item.rows, 'meiku-charts' ), item.rows );
			/* translators: %d: Number of table columns. */
			const columns = sprintf( _n( '%d column', '%d columns', item.columns, 'meiku-charts' ), item.columns );
			/* translators: %d: Number of posts using this table. */
			const usage = sprintf( _n( 'Used in %d post', 'Used in %d posts', places.length, 'meiku-charts' ), places.length );
			const meta = node( 'div', '', card, 'meiku-move-meta' );
			node( 'span', rows + ' · ' + columns, meta );
			if ( places.length || item.widgets?.length ) {
				const details = node( 'details', '', meta );
				node( 'summary', usage, details );
				const links = node( 'ul', '', details );
				for ( const [ id, place ] of places ) {
					node( 'a', place.title + ' (#' + id + ')', node( 'li', '', links ) ).href = postURL( id );
				}
				for ( const widget of new Set( item.widgets ) ) {
					node( 'li', widget, links );
				}
			} else {
				node( 'span', usage, meta );
			}
			const stamp = new Date( String( item.modified ).replace( ' ', 'T' ) + 'Z' );
			if ( Number.isFinite( stamp.getTime() ) ) {
				node( 'time', wp.date.dateI18n( meikuMove.dateFormat, stamp ), meta ).dateTime = stamp.toISOString();
			}
			if ( item.reason ) {
				node( 'p', item.reason, card, 'meiku-move-reason' );
			} else if ( item.loss.length ) {
				const changes = node( 'ul', '', card, 'meiku-move-loss' );
				item.loss.forEach( ( loss ) => node( 'li', loss, changes ) );
			}
			if ( item.formatting ) {
				node( 'p', __( 'Text formatting is simplified.', 'meiku-charts' ), card );
			}
			if ( item.gets.length ) {
				/* translators: %s: List of available table features. */
				node( 'p', sprintf( __( 'Gets: %s', 'meiku-charts' ), item.gets.join( ', ' ) ), card, 'meiku-move-gets' );
			}
			if ( ! item.reason ) {
				const pane = node( 'div', '', card );
				action( card, __( 'Preview', 'meiku-charts' ), () => preview( pane, item ) );
			}
		}
		for ( const [ delta, label ] of [ [ -25, __( 'Previous tables', 'meiku-charts' ) ], [ 25, __( 'Next tables', 'meiku-charts' ) ] ] ) {
			if ( offset + delta >= 0 && offset + delta < filtered.length ) {
				action( root, label, () => {
					state.offset = offset + delta;
					step( 'review' );
				} );
			}
		}
		const primary = action( footer(), '', () => step( 'apply' ), true );
		function updateCount() {
			const n = selected().length;
			/* translators: %d: Number of selected tables. */
			primary.textContent = sprintf( _n( 'Move %d table', 'Move %d tables', n, 'meiku-charts' ), n );
			primary.disabled = ! n;
		}
		updateCount();
	}
	function footer() {
		return node( 'div', '', root, 'meiku-move-footer' );
	}
	async function apply( mode ) {
		const items = selected();
		const plans = {};
		for ( const item of items ) {
			plans[ item.key ] = columnPlans( item, await rawPreview( item ) );
		}
		const result = { tables: items.length, posts: 0, placements: {} };
		if ( mode === 'copy' ) {
			for ( const item of items ) {
				await request( 'move/apply', { action: 'copy', plans: plans[ item.key ], key: item.key, stamp: item.stamp, again: !! item.moved, post: Number( Object.keys( item.places )[ 0 ] || 0 ) } );
				item.moved = true;
				item.selected = false;
				persist();
			}
		} else {
			for ( const [ id, group ] of Object.entries( groups() ) ) {
				const receipt = await request( 'move/apply', { action: 'replace', post: Number( id ), version: group.version, selected: group.selected, plans: Object.fromEntries( Object.keys( group.selected ).map( ( key ) => [ key, plans[ key ] ] ) ) } );
				state.undo[ id ] = { ...receipt, title: group.title };
				state.displayTables = state.displayTables || {};
				state.displayTables[ receipt.signature ] = Object.keys( group.selected ).map( ( key ) => state.items[ key ].title );
				result.placements[ receipt.signature ] = Object.keys( group.selected );
				result.posts++;
				for ( const item of items ) {
					delete item.places[ id ];
				}
				persist();
			}
		}
		state.mode = mode;
		state.result = result;
		step( 'done' );
	}
	async function undo( id ) {
		await request( 'return/' + id, state.undo[ id ] );
		delete state.undo[ id ];
		persist();
	}
	function step( name ) {
		state.step = name;
		persist();
		root.replaceChildren();
		const names = { find: __( 'Find', 'meiku-charts' ), review: __( 'Review', 'meiku-charts' ), apply: __( 'Apply', 'meiku-charts' ), done: __( 'Done', 'meiku-charts' ) };
		const steps = node( 'ol', '', root, 'meiku-move-steps' );
		const current = Object.keys( names ).indexOf( name );
		Object.entries( names ).forEach( ( [ key, title ], index ) => {
			const item = node( 'li', '', steps );
			node( 'span', index < current ? '✓' : String( index + 1 ), item ).setAttribute( 'aria-hidden', 'true' );
			node( 'strong', title, item );
			if ( key === name ) {
				item.setAttribute( 'aria-current', 'step' );
			} else if ( index < current ) {
				item.className = 'is-complete';
			}
		} );
		node( 'h2', names[ name ], root );
		if ( name === 'find' ) {
			const progress = node( 'p', '', root );
			progress.setAttribute( 'role', 'status' );
			action( footer(), __( 'Find tables', 'meiku-charts' ), async () => {
				await scan( progress );
				step( 'review' );
			}, true );
		} else if ( name === 'review' ) {
			review();
		} else if ( name === 'apply' ) {
			if ( state.fromWelcome ) {
				node( 'p', __( 'Copy saves drafts. Replace updates the selected posts and lets you undo the changes.', 'meiku-charts' ), root );
			}
			const select = node( 'select', '', root );
			select.setAttribute( 'aria-label', names.apply );
			node( 'option', __( 'Copy to Meiku Charts', 'meiku-charts' ), select ).value = 'copy';
			node( 'option', __( 'Replace in posts', 'meiku-charts' ), select ).value = 'replace';
			const summary = node( 'p', '', root );
			select.onchange = () => {
				/* translators: 1: Number of tables. 2: Number of posts that will change. */
				summary.textContent = sprintf( __( '%1$d tables, %2$d posts will change.', 'meiku-charts' ), selected().length, select.value === 'copy' ? 0 : Object.keys( groups() ).length );
			};
			select.onchange();
			const bar = footer();
			action( bar, names.review, () => step( 'review' ) );
			action( bar, names.apply, () => apply( select.value ), true );
		} else {
			let message = state.mode === 'copy' ? __( 'Copies are ready in All charts.', 'meiku-charts' ) : __( 'Selected posts have been updated.', 'meiku-charts' );
			if ( state.result ) {
				let { tables, posts } = state.result;
				if ( state.mode === 'replace' && state.result.placements ) {
					const remaining = Object.values( state.undo ).filter( ( entry ) => state.result.placements[ entry.signature ] );
					posts = remaining.length;
					tables = new Set( remaining.flatMap( ( entry ) => state.result.placements[ entry.signature ] ) ).size;
				}
				/* translators: %d: Number of migrated tables. */
				const moved = sprintf( _n( '%d table moved.', '%d tables moved.', tables, 'meiku-charts' ), tables );
				/* translators: %d: Number of updated posts. */
				const changed = sprintf( _n( '%d post updated.', '%d posts updated.', posts, 'meiku-charts' ), posts );
				message = moved + ' ' + changed;
			}
			node( 'p', message, root, 'meiku-move-success' ).setAttribute( 'role', 'status' );
			const results = node( 'ul', '', root, 'meiku-move-results' );
			for ( const [ id, receipt ] of Object.entries( state.undo ) ) {
				const row = node( 'li', '', results );
				const info = node( 'div', '', row );
				node( 'strong', receipt.title + ' (#' + id + ')', info );
				const titles = state.displayTables?.[ receipt.signature ];
				if ( titles ) {
					node( 'p', Array.from( new Set( titles ) ).join( ', ' ), info );
				}
				node( 'a', __( 'View post', 'meiku-charts' ), info ).href = postURL( id );
				action( row, __( 'Undo', 'meiku-charts' ), async () => {
					await undo( id );
					step( 'done' );
				} );
			}
			if ( Object.keys( state.undo ).length ) {
				action( root, __( 'Undo all', 'meiku-charts' ), async () => {
					for ( const id of Object.keys( state.undo ) ) {
						await undo( id );
					}
					step( 'done' );
				} ).classList.add( 'meiku-button-dark' );
			}
			action( root, names.review, () => step( 'review' ) );
			action( root, __( 'Find tables', 'meiku-charts' ), () => {
				state = { ...initial(), undo: state.undo };
				step( 'find' );
			} );
			node( 'a', __( 'Go to All charts', 'meiku-charts' ), footer(), 'button meiku-button-primary' ).href = meikuMove.library;
		}
	}
	if ( root.dataset.meikuMove === 'welcome' ) {
		state = { ...initial(), undo: state.undo };
		const title = root.querySelector( 'h2' );
		const copy = root.querySelector( 'p' );
		const create = root.querySelector( '[data-create]' );
		scan( copy ).then( () => {
			const count = Object.keys( state.items ).length;
			if ( count ) {
				/* translators: %d: Number of discovered tables. */
				title.textContent = sprintf( _n( 'We found %d table on your site', 'We found %d tables on your site', count, 'meiku-charts' ), count );
				copy.textContent = __( 'Move them in about a minute. Nothing changes until you approve.', 'meiku-charts' );
				const review = node( 'a', __( 'Review my tables', 'meiku-charts' ), create.parentNode, 'button meiku-button-primary' );
				review.href = meikuMove.url;
				create.before( review );
				create.classList.remove( 'meiku-button-primary' );
				create.textContent = __( 'Create a chart instead', 'meiku-charts' );
				state.step = 'review';
				state.fromWelcome = true;
				persist();
			} else {
				title.textContent = __( 'Create your first chart or table', 'meiku-charts' );
				copy.textContent = __( 'Add a chart to a post and it will appear here after you save the post.', 'meiku-charts' );
			}
		} ).catch( ( err ) => {
			title.textContent = __( 'Bring your tables', 'meiku-charts' );
			copy.textContent = err.message || __( 'Please try again.', 'meiku-charts' );
		} );
	} else if ( root.dataset.meikuMove === 'banner' ) {
		const progress = document.createElement( 'span' );
		scan( progress ).then( () => {
			const count = Object.keys( state.items ).length;
			if ( count ) {
				/* translators: %d: Number of available tables. */
				node( 'span', sprintf( __( 'We found %d tables you can move here', 'meiku-charts' ), count ), root );
				node( 'a', __( 'Bring your tables', 'meiku-charts' ), root, 'button' ).href = meikuMove.url;
			}
		} ).catch( () => {} );
	} else {
		step( state.step );
	}
}() );
