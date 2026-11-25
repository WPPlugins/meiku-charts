<?php
/**
 * Read the chart inventory directly from WordPress post content.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

define( 'MEIKU_CHARTS_LIBRARY_META', '_meiku_charts_library' );
define( 'MEIKU_CHARTS_LIBRARY_CURSOR', 'meiku_charts_library_cursor_v2' );

/**
 * Keep object key order out of identity while preserving order in arrays.
 *
 * @param mixed $value Decoded JSON.
 * @return mixed
 */
function meiku_charts_library_canonical( $value ) {
	if ( is_object( $value ) ) {
		$fields = (array) $value;
		ksort( $fields, SORT_STRING );
		return (object) array_map( 'meiku_charts_library_canonical', $fields );
	}
	return is_array( $value ) ? array_map( 'meiku_charts_library_canonical', $value ) : $value;
}

/**
 * Walk parsed content in the order in which WordPress renders it.
 *
 * @param array $blocks Parsed blocks.
 * @param array $counts Editor target ordinals, shared across nested blocks.
 * @param array $parent_path Index path of the containing block.
 * @return Generator
 */
function meiku_charts_library_items( $blocks, &$counts, $parent_path = array() ) {
	$counts   += array( 'html' => 0 );
	$shortcode = '/<!--.*?-->(*SKIP)(*F)|' . get_shortcode_regex( array( 'meiku_chart' ) ) . '/s';
	foreach ( $blocks as $index => $block ) {
		$name = $block['blockName'];
		$path = array_merge( $parent_path, array( $index ) );
		if ( 'meiku-charts/chart' === $name ) {
			yield array( 'chart-' . ( ++$counts['chart'] ), $block['attrs'], $path, null );
			continue;
		}
		if ( 'core/block' === $name ) {
			yield array( 'pattern-' . ( ++$counts['pattern'] ), (int) ( $block['attrs']['ref'] ?? 0 ), $path, null );
			continue;
		}
		$child = 0;
		foreach ( $block['innerContent'] as $slot => $chunk ) {
			if ( null === $chunk ) {
				yield from meiku_charts_library_items( array( $child => $block['innerBlocks'][ $child ] ), $counts, $path );
				++$child;
				continue;
			}
			$events = array();
			$ranges = array();
			preg_match_all( $shortcode, $chunk, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
			foreach ( $matches as $match ) {
				$ranges[] = array( $match[0][1], $match[0][1] + strlen( $match[0][0] ) );
				// Escaped and self-closing shortcodes do not render a chart.
				if ( '[' === $match[1][0] && ']' === ( $match[6][0] ?? '' ) ) {
					continue;
				}
				$target = 'shortcode-' . ( ++$counts['shortcode'] );
				$charts = meiku_charts_parse_paste( preg_replace( '/<!--.*?-->/s', '', $match[5][0] ?? '' ), true );
				if ( ! isset( $charts['error'] ) ) {
					foreach ( $charts as $member => $chart ) {
						$events[] = array( $match[0][1], array( $target, $chart, $path, array( $slot, $match[0][1], strlen( $match[0][0] ), $member, $charts ), null ) );
					}
				}
			}
			foreach ( meiku_charts_html_embeds( $chunk )['charts'] as $chart ) {
				foreach ( $ranges as list( $start, $end ) ) {
					if ( $chart['start'] >= $start && $chart['start'] < $end ) {
						continue 2;
					}
				}
				$events[] = array( $chart['start'], array( 'html-' . ( ++$counts['html'] ), $chart['attributes'], $path, null, array( $slot, $chart['start'], $chart['end'] - $chart['start'], $chart['opening'], $chart['attributes'] ) ) );
			}
			usort(
				$events,
				static function ( $a, $b ) {
					return $a[0] <=> $b[0];
				}
			);
			foreach ( $events as $event ) {
				yield $event[1];
			}
		}
	}
}

/**
 * Walk chart placements within a single post or pattern.
 *
 * @param array $blocks Parsed post content.
 * @return Generator
 */
function meiku_charts_library_post_items( $blocks ) {
	$counts = array(
		'chart'     => 0,
		'pattern'   => 0,
		'shortcode' => 0,
		'html'      => 0,
	);
	return meiku_charts_library_items( $blocks, $counts );
}

/**
 * Find candidate posts using either content markers or the persistent index.
 *
 * @param int  $cursor Last examined post ID.
 * @param bool $indexed Use the index instead of searching article HTML.
 * @return array|null
 */
function meiku_charts_library_batch( $cursor, $indexed ) {
	global $wpdb;

	$types        = array_values(
		array_filter(
			get_post_types(),
			static function ( $type ) {
				return 'wp_block' === $type || post_type_supports( $type, 'editor' );
			}
		)
	);
	$placeholders = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
	$patterns     = array_map(
		static function ( $marker ) use ( $wpdb ) {
			return '%' . $wpdb->esc_like( $marker ) . '%';
		},
		array( '<!-- wp:meiku-charts/chart', '[meiku_chart', '<!-- wp:block', '<live-chart' )
	);
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Only generated placeholders and fixed SQL fragments are interpolated.
	if ( $indexed ) {
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID FROM {$wpdb->postmeta} AS m INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id
				WHERE p.ID > %d AND p.post_type IN ($placeholders)
				AND p.post_status IN ('publish', 'future', 'draft', 'pending', 'private')
				AND m.meta_key = %s ORDER BY p.ID ASC LIMIT 100",
				array_merge( array( $cursor ), $types, array( MEIKU_CHARTS_LIBRARY_META ) )
			)
		);
		_prime_post_caches( $ids, false, false );
		return array_values( array_filter( array_map( 'get_post', $ids ) ) );
	}
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.* FROM {$wpdb->posts} AS p
			WHERE ID > %d AND post_type IN ($placeholders)
			AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')
			AND (post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR LOWER(post_content) LIKE %s)
			ORDER BY ID ASC LIMIT 100",
			array_merge( array( $cursor ), $types, $patterns )
		)
	);
	// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
}

/**
 * Yield editable posts and usable patterns in bounded batches.
 *
 * @param bool $indexed Read the prepared inventory on the library path.
 * @param bool $prime_index Prime the chart metadata even during a rebuild.
 * @return Generator
 */
function meiku_charts_library_posts( $indexed = false, $prime_index = false ) {
	$cursor = 0;
	do {
		$posts = meiku_charts_library_batch( $cursor, $indexed );
		if ( ! $posts ) {
			return;
		}
		$full_batch = 100 === count( $posts );
		if ( ! $indexed ) {
			update_post_cache( $posts );
		}
		$meta_ids = $prime_index ? $posts : wp_list_filter( $posts, array( 'post_type' => 'wp_block' ) );
		if ( $meta_ids ) {
			update_meta_cache( 'post', wp_list_pluck( $meta_ids, 'ID' ) );
		}
		foreach ( $posts as $post ) {
			$cursor  = (int) $post->ID;
			$pattern = 'wp_block' === $post->post_type;
			if ( $pattern && 'unsynced' === get_post_meta( $cursor, 'wp_pattern_sync_status', true ) ) {
				continue;
			}
			$edit   = current_user_can( 'edit_post', $cursor );
			$usable = $pattern && 'publish' === $post->post_status && '' === $post->post_password;
			if ( $edit || $usable ) {
				yield array( $post, $edit, $usable );
			}
		}
	} while ( $full_batch );
}

/**
 * Extract the text readers use to identify a chart. Table first-column values
 * are row labels; values in other columns are excluded from the search index.
 *
 * @param object $spec Chart specification.
 * @return string
 */
function meiku_charts_library_search_text( $spec ) {
	$labels = array( $spec->title ?? '', $spec->subtitle ?? '', $spec->source ?? '' );
	$data   = $spec->data ?? new stdClass();
	foreach ( (array) ( $data->labels ?? array() ) as $label ) {
		$labels[] = $label;
	}
	foreach ( (array) ( $data->series ?? array() ) as $series ) {
		$labels[] = $series->name ?? '';
	}
	foreach ( (array) ( $data->columns ?? array() ) as $column ) {
		$labels[] = is_string( $column ) ? $column : ( $column->name ?? '' );
	}
	if ( 'table' === $spec->type ) {
		foreach ( (array) ( $data->rows ?? array() ) as $row ) {
			$cell     = is_array( $row ) ? reset( $row ) : '';
			$labels[] = is_string( $cell ) ? $cell : ( $cell->label ?? $cell->text ?? '' );
		}
	}
	return implode( "\n", array_unique( array_filter( $labels, 'is_string' ) ) );
}

/**
 * Read or compile a post's placements without keeping the article HTML on disk.
 * The digest also rejects an older concurrent write or a stale index entry.
 *
 * @param WP_Post $post Source post.
 * @param bool    $persist Store the compiled item list in protected post metadata.
 * @return array
 */
function meiku_charts_library_index_post( $post, $persist = false ) {
	$stored = get_post_meta( $post->ID, MEIKU_CHARTS_LIBRARY_META, true );
	$digest = hash( 'sha256', $post->post_content );
	if ( isset( $stored['digest'], $stored['items'] ) && $stored['digest'] === $digest && 2 === ( $stored['version'] ?? 0 ) ) {
		return $stored['items'];
	}

	$items = array();
	foreach ( meiku_charts_library_post_items( parse_blocks( $post->post_content ) ) as list( $target, $attributes ) ) {
		if ( is_int( $attributes ) ) {
			$items[] = array( $target, $attributes );
			continue;
		}
		$spec = meiku_charts_validate_spec( $attributes['spec'] ?? '' );
		if ( ! is_string( $spec ) ) {
			continue;
		}
		$data    = json_decode( $spec );
		$live    = meiku_charts_live_fields( $attributes );
		$items[] = array(
			$target,
			$live + array(
				'key'          => hash( 'sha256', $live ? $live['src'] : wp_json_encode( meiku_charts_library_canonical( $data ) ) ),
				'title'        => is_string( $data->title ?? null ) ? trim( $data->title ) : '',
				'shape'        => $data->type,
				'type'         => 'table' === $data->type ? 'table' : 'chart',
				'search'       => meiku_charts_library_search_text( $data ),
				'spec'         => $spec,
				'license'      => $attributes['license'] ?? '',
				'fallback'     => $attributes['fallback'] ?? '',
				'dataFallback' => true === ( $attributes['dataFallback'] ?? false ),
			),
		);
	}
	if ( $persist ) {
		$entry = array(
			'version' => 2,
			'digest'  => $digest,
			'items'   => $items,
		);
		update_post_meta( $post->ID, MEIKU_CHARTS_LIBRARY_META, wp_slash( $entry ) );
	}
	return $items;
}

/**
 * Refresh the affected post after saving. Never index an autosave or revision.
 * WordPress removes the associated metadata during permanent deletion.
 *
 * @param int     $id Post ID.
 * @param WP_Post $post Saved post.
 * @return void
 */
function meiku_charts_library_saved( $id, $post ) {
	if ( 'wp_block' !== $post->post_type && ! post_type_supports( $post->post_type, 'editor' ) ) {
		return;
	}
	if ( get_post_meta( $id, MEIKU_CHARTS_LIBRARY_META, true ) || preg_match( '/<!-- wp:(?:meiku-charts\/chart|block)|\[meiku_chart|<live-chart/i', $post->post_content ) ) {
		meiku_charts_library_index_post( $post, true );

	}
}
add_action( 'wp_after_insert_post', 'meiku_charts_library_saved', 10, 2 );

/**
 * Include status changes made without a regular edit (for example scheduled posts).
 *
 * @param string  $next New status.
 * @param string  $previous Previous status.
 * @param WP_Post $post Source post.
 * @return void
 */
function meiku_charts_library_transition( $next, $previous, $post ) {
	if ( $next !== $previous && in_array( $next, array( 'publish', 'future', 'draft', 'pending', 'private' ), true ) ) {
		meiku_charts_library_saved( $post->ID, $post );
	}
}
add_action( 'transition_post_status', 'meiku_charts_library_transition', 10, 3 );

/**
 * Invalidate cached result pages on chart saves, index repair, deletion, or a pattern sync change.
 *
 * @param mixed  $meta_id Metadata row IDs.
 * @param int    $id Post ID.
 * @param string $key Changed metadata key.
 */
function meiku_charts_library_meta_changed( $meta_id, $id, $key ) {
	if ( MEIKU_CHARTS_LIBRARY_META === $key || 'wp_pattern_sync_status' === $key ) {
		update_option( 'meiku_charts_library_epoch', wp_generate_uuid4(), false );
	}
}
add_action( 'added_post_meta', 'meiku_charts_library_meta_changed', 10, 3 );
add_action( 'updated_post_meta', 'meiku_charts_library_meta_changed', 10, 3 );
add_action( 'deleted_post_meta', 'meiku_charts_library_meta_changed', 10, 3 );

/** Index one page per request/cron turn during installation or an index upgrade. */
function meiku_charts_library_backfill() {
	$cursor = get_option( MEIKU_CHARTS_LIBRARY_CURSOR, '0' );
	if ( 'complete' === $cursor ) {
		return;
	}
	$posts = meiku_charts_library_batch( (int) $cursor, false );
	if ( ! is_array( $posts ) ) {
		return;
	}
	if ( $posts ) {
		update_meta_cache( 'post', wp_list_pluck( $posts, 'ID' ) );
		foreach ( $posts as $post ) {
			meiku_charts_library_index_post( $post, true );
		}
	}
	$next = 100 === count( $posts ) ? (string) end( $posts )->ID : 'complete';
	update_option( MEIKU_CHARTS_LIBRARY_CURSOR, $next, false );
	if ( 'complete' !== $next && ! wp_next_scheduled( 'meiku_charts_library_backfill' ) ) {
		wp_schedule_single_event( time() + 5, 'meiku_charts_library_backfill' );
	}
}
add_action( 'meiku_charts_library_backfill', 'meiku_charts_library_backfill' );

/**
 * Only group core edit_post checks when no custom capability callback observes the post ID.
 */
function meiku_charts_library_core_permissions() {
	global $wp_filter;
	if ( has_filter( 'map_meta_cap' ) || has_filter( 'all' ) ) {
		return false;
	}
	$core = array( 'wp_maybe_grant_install_languages_cap', 'wp_maybe_grant_resume_extensions_caps', 'wp_maybe_grant_site_health_caps' );
	foreach ( $wp_filter['user_has_cap']->callbacks ?? array() as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			if ( ! in_array( $callback['function'], $core, true ) ) {
				return false;
			}
		}
	}
	return true;
}

/** Read placement metadata alongside the live post fields needed by the list. */
function meiku_charts_library_index_rows() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read indexed posts without article HTML or unrelated metadata.
	$records = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID,p.post_title,p.post_author,p.post_type,p.post_status,p.post_password,p.post_modified_gmt,m.meta_value
			FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id
			WHERE m.meta_key=%s AND p.post_status IN ('draft','private','publish','future','pending') ORDER BY p.ID",
			MEIKU_CHARTS_LIBRARY_META
		)
	);
	$core    = meiku_charts_library_core_permissions();
	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	$rights  = array();
	foreach ( $records as $post ) {
		$id      = (int) $post->ID;
		$pattern = 'wp_block' === $post->post_type;
		if ( ( ! $pattern && ! post_type_supports( $post->post_type, 'editor' ) ) || ( $pattern && 'unsynced' === get_post_meta( $id, 'wp_pattern_sync_status', true ) ) ) {
			continue;
		}
		if ( $core && $id !== $privacy && in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$key = $post->post_type . '|' . $post->post_status . '|' . (int) ( get_current_user_id() === (int) $post->post_author );
			if ( ! isset( $rights[ $key ] ) ) {
				$rights[ $key ] = current_user_can( 'edit_post', $id );
			}
			$edit = $rights[ $key ];
		} else {
			$edit = current_user_can( 'edit_post', $id );
		}
		$usable = $pattern && 'publish' === $post->post_status && '' === $post->post_password;
		if ( ! $edit && ! $usable ) {
			continue;
		}
		$index = maybe_unserialize( $post->meta_value );
		unset( $post->meta_value );
		$items                = 2 === ( $index['version'] ?? 0 ) && is_array( $index['items'] ?? null ) ? $index['items'] : meiku_charts_library_index_post( get_post( $id ), true );
		$date                 = $post->post_modified_gmt;
		$post->index_modified = '0000-00-00 00:00:00' !== $date ? strtotime( $date . ' UTC' ) : get_post_timestamp( $id, 'modified' );
		yield array( $post, $edit, $usable, $items );
	}
}

/**
 * Build one entry per parsed spec and expand synced patterns at their use sites.
 *
 * @return array
 */
function meiku_charts_library_inventory() {
	meiku_charts_library_backfill();
	$indexed  = 'complete' === get_option( MEIKU_CHARTS_LIBRARY_CURSOR );
	$posts    = array();
	$patterns = array();
	$entries  = $indexed ? meiku_charts_library_index_rows() : meiku_charts_library_posts( false, true );
	foreach ( $entries as $entry ) {
		list( $post, $edit, $usable ) = $entry;
		$items                        = $entry[3] ?? meiku_charts_library_index_post( $post );
		$id                           = (int) $post->ID;
		$pattern                      = 'wp_block' === $post->post_type;
		if ( $usable ) {
			$patterns[ $id ] = $items;
		}
		if ( $edit && $items ) {
			$posts[ $id ] = array( $post, $pattern, $items );
		}
	}

	$rows = array();
	foreach ( $posts as list( $post, $pattern, $items ) ) {
		$location = array(
			'post_id'  => (int) $post->ID,
			'title'    => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'meiku-charts' ),
			'status'   => $post->post_status,
			'pattern'  => $pattern,
			'shared'   => isset( $patterns[ $post->ID ] ) ? (int) $post->ID : 0,
			'modified' => isset( $post->index_modified ) ? $post->index_modified : (int) get_post_timestamp( $post, 'modified' ),
		);
		meiku_charts_library_add( $rows, $items, $patterns, $location, array( $post->ID => true ) );
	}
	return $rows;
}

/**
 * Add occurrences to the inventory. Track pattern ancestors to stop cycles.
 *
 * @param array  $rows Inventory being built.
 * @param array  $items Entries in a post or pattern.
 * @param array  $patterns Renderable pattern entries indexed by ID.
 * @param array  $location Editable source location.
 * @param array  $ancestors Pattern IDs on the current path.
 * @param string $anchor The outer pattern block target if expanding a reference.
 * @param int    $shared The published synchronized pattern providing this item.
 * @return void
 */
function meiku_charts_library_add( &$rows, $items, $patterns, $location, $ancestors, $anchor = '', $shared = 0 ) {
	foreach ( $items as list( $target, $attributes ) ) {
		if ( is_int( $attributes ) ) {
			if ( isset( $patterns[ $attributes ] ) && ! isset( $ancestors[ $attributes ] ) ) {
				meiku_charts_library_add(
					$rows,
					$patterns[ $attributes ],
					$patterns,
					$location,
					$ancestors + array( $attributes => true ),
					'' !== $anchor ? $anchor : $target,
					$attributes
				);
			}
			continue;
		}
		$key = $attributes['key'];
		if ( ! isset( $rows[ $key ] ) ) {
			$rows[ $key ]          = $attributes + array(
				'shared'    => 0,
				'synced'    => false,
				'modified'  => 0,
				'locations' => array(),
			);
			$rows[ $key ]['title'] = '' !== $attributes['title'] ? $attributes['title'] : __( 'Untitled chart', 'meiku-charts' );
		}

		$id = $location['post_id'];
		if ( ! $rows[ $key ]['shared'] ) {
			$rows[ $key ]['shared'] = $shared ? $shared : ( $location['shared'] ?? 0 );
		}
		$rows[ $key ]['synced']   = $rows[ $key ]['synced'] || $location['pattern'] || '' !== $anchor;
		$rows[ $key ]['modified'] = max( $rows[ $key ]['modified'], $location['modified'] );
		if ( ! isset( $rows[ $key ]['locations'][ $id ] ) ) {
			$place                            = $location;
			$place['target']                  = '' !== $anchor ? $anchor : $target;
			$rows[ $key ]['locations'][ $id ] = $place;
		}
	}
}

/**
 * Summarize the shape without copying data to the page chrome.
 *
 * @param object $spec Decoded chart.
 * @return string
 */
function meiku_charts_library_summary( $spec ) {
	$data = $spec->data ?? null;
	if ( 'table' === $spec->type ) {
		$rows    = is_array( $data->rows ?? null ) ? count( $data->rows ) : 0;
		$columns = is_array( $data->columns ?? null ) ? count( $data->columns ) : 0;
		/* translators: %s: localized number of table rows. */
		$row_label = sprintf( _n( '%s row', '%s rows', $rows, 'meiku-charts' ), number_format_i18n( $rows ) );
		/* translators: %s: localized number of table columns. */
		$column_label = sprintf( _n( '%s column', '%s columns', $columns, 'meiku-charts' ), number_format_i18n( $columns ) );
		return $row_label . ' · ' . $column_label;
	}
	$points = $data->labels ?? $data->points ?? $data->series[0]->values ?? null;
	if ( ! is_array( $points ) ) {
		return '';
	}
	$count = count( $points );
	/* translators: %s: localized number of data points. */
	return sprintf( _n( '%s point', '%s points', $count, 'meiku-charts' ), number_format_i18n( $count ) );
}

/**
 * Check the user's editable placements for a published post or page.
 *
 * @param array $rows Inventory records.
 * @return bool
 */
function meiku_charts_has_published_item( $rows ) {
	foreach ( $rows as $row ) {
		foreach ( $row['locations'] as $place ) {
			if ( ! $place['pattern'] && 'publish' === $place['status'] ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Filter and sort once for the screen and the read-only ability.
 *
 * @param string      $search Chart or location title.
 * @param string      $filter all, chart, table or draft.
 * @param string      $sort modified, oldest or title.
 * @param int         $page Page number, 1-based.
 * @param int         $size Number of results on the page.
 * @param string|null $selected Selected chart key, or null to include every edit link.
 * @return array
 */
function meiku_charts_library_query( $search, $filter, $sort, $page, $size = 20, $selected = null ) {
	$cache_key = 'meiku_charts_list_' . get_current_user_id();
	$stamp     = meiku_charts_library_page_stamp( array( $search, $filter, $sort, $page, $size ) );
	$cached    = $stamp ? get_transient( $cache_key ) : false;
	if ( $cached && $stamp === $cached['stamp'] ) {
		$result = $cached['result'];
	} else {
		$result = meiku_charts_library_page( $search, $filter, $sort, $page, $size );
		// Keep one bounded page per user. Search terms and page numbers do not create options.
		if ( $stamp ) {
			set_transient(
				$cache_key,
				array(
					'stamp'  => $stamp,
					'result' => $result,
				),
				10 * MINUTE_IN_SECONDS
			);
		}
	}
	$detail = isset( $result['rows'][ $selected ] ) ? $selected : array_key_first( $result['rows'] );
	$links  = array();
	foreach ( $result['rows'] as $key => &$row ) {
		if ( null !== $selected && $key !== $detail ) {
			continue;
		}
		foreach ( $row['locations'] as $id => &$place ) {
			if ( ! isset( $links[ $id ] ) ) {
				$links[ $id ] = (string) get_edit_post_link( $id, 'raw' );
			}
			$place['edit_url'] = '' !== $links[ $id ] ? add_query_arg( 'meiku-chart-focus', $place['target'], $links[ $id ] ) : '';
		}
		unset( $place );
	}
	unset( $row );
	return $result;
}

/**
 * Validate the result against live ownership, status, grants and current index generation.
 *
 * @param array $args Search, sorting and pagination.
 */
function meiku_charts_library_page_stamp( $args ) {
	global $wpdb;
	if ( 'complete' !== get_option( MEIKU_CHARTS_LIBRARY_CURSOR ) || ! meiku_charts_library_core_permissions() || has_filter( 'get_post_metadata' ) ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Small permission projection only, without post content or chart metadata.
	$posts = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID,p.post_type,p.post_author,p.post_status,p.post_title,p.post_modified_gmt,p.post_password
			FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key=%s ORDER BY p.ID",
			MEIKU_CHARTS_LIBRARY_META
		),
		ARRAY_N
	);
	if ( ! is_array( $posts ) ) {
		return false;
	}
	$types = array();
	foreach ( array_unique( array_column( $posts, 1 ) ) as $type ) {
		$object = get_post_type_object( $type );
		if ( ! $object || ! in_array( $type, array( 'post', 'page', 'wp_block' ), true ) ) {
			return false;
		}
		$types[] = array( $type, $object->map_meta_cap, $object->cap, post_type_supports( $type, 'editor' ) );
	}
	return hash( 'sha256', wp_json_encode( array( 2, $posts, $types, $args, get_option( 'meiku_charts_library_epoch' ), wp_get_current_user()->allcaps, is_super_admin(), get_option( 'wp_page_for_privacy_policy' ), determine_locale() ) ) );
}

/**
 * Compute one result page from indexed placements.
 *
 * @param string $search Search term.
 * @param string $filter Object type or status.
 * @param string $sort Sort order.
 * @param int    $page Page number.
 * @param int    $size Rows per page.
 */
function meiku_charts_library_page( $search, $filter, $sort, $page, $size ) {
	$size = in_array( $size, array( 20, 50, 100 ), true ) ? $size : 20;

	$counts        = array(
		'all'   => 0,
		'chart' => 0,
		'table' => 0,
		'draft' => 0,
		'live'  => 0,
	);
	$rows          = array();
	$pages         = array();
	$has_published = false;
	foreach ( meiku_charts_library_inventory() as $key => $row ) {
		$has_published = $has_published || meiku_charts_has_published_item( array( $row ) );
		if ( '' !== $search ) {
			// PHP 7.4 warns on an empty needle, so only search with one.
			$titles   = array_column( $row['locations'], 'title' );
			$haystack = implode( "\n", array_merge( array( $row['title'], $row['search'] ), $titles ) );
			$match    = function_exists( 'mb_stripos' ) ? mb_stripos( $haystack, $search, 0, 'UTF-8' ) : stripos( $haystack, $search );
			if ( false === $match ) {
				continue;
			}
		}
		$draft = in_array( 'draft', array_column( $row['locations'], 'status' ), true );
		$live = ! empty( $row['src'] );
		$counts['live'] += (int) $live;
		++$counts['all'];
		++$counts[ $row['type'] ];
		$counts['draft'] += (int) $draft;
		foreach ( $row['locations'] as $place ) {
			if ( ! $place['pattern'] ) {
				$pages[ $place['post_id'] ] = true;
			}
		}
		if ( 'all' === $filter || ( 'live' === $filter && $live ) || $row['type'] === $filter || ( 'draft' === $filter && $draft ) ) {
			$rows[ $key ] = $row;
		}
	}

	$positions = array_flip( array_keys( $rows ) );
	uksort(
		$rows,
		static function ( $a, $b ) use ( $rows, $positions, $sort ) {
			$modified = $rows[ $b ]['modified'] <=> $rows[ $a ]['modified'];
			$modified = 'oldest' === $sort ? -$modified : $modified;
			$title    = 'title' === $sort ? strnatcasecmp( $rows[ $a ]['title'], $rows[ $b ]['title'] ) : 0;
			if ( 0 !== $title ) {
				return $title;
			}
			return 0 !== $modified ? $modified : $positions[ $a ] <=> $positions[ $b ];
		}
	);

	$total = count( $rows );
	$last  = max( 1, (int) ceil( $total / $size ) );
	$page  = max( 1, min( $page, $last ) );
	$slice = array_slice( $rows, ( $page - 1 ) * $size, $size, true );
	foreach ( $slice as &$row ) {
		$row['summary'] = meiku_charts_library_summary( json_decode( $row['spec'] ) );
	}
	unset( $row );

	return array(
		'rows'          => $slice,
		'has_published' => $has_published,
		'counts'        => $counts,
		'pages'         => count( $pages ),
		'total'         => $total,
		'page'          => $page,
		'last_page'     => $last,
	);
}
