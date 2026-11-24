<?php
/**
 * Read the chart inventory directly from WordPress post content.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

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
 * Read bounded batches with keyset pagination. Retain only editable posts and
 * published synced pattern bodies that WordPress can render inside those posts.
 *
 * @return Generator
 */
function meiku_charts_library_posts() {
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
	$cursor       = 0;
	$patterns     = array_map(
		static function ( $marker ) use ( $wpdb ) {
			return '%' . $wpdb->esc_like( $marker ) . '%';
		},
		array( '<!-- wp:meiku-charts/chart', '[meiku_chart', '<!-- wp:block', '<live-chart' )
	);
	do {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The prepared LIKE scan is not expressible via WP_Query; interpolated values are generated placeholders.
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->posts}
				WHERE ID > %d AND post_type IN ($placeholders)
				AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')
				AND (post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR LOWER(post_content) LIKE %s)
				ORDER BY ID ASC LIMIT 100",
				array_merge( array( $cursor ), $types, $patterns )
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$full_batch = 100 === count( $posts );
		update_post_cache( $posts );
		$pattern_ids = wp_list_pluck( wp_list_filter( $posts, array( 'post_type' => 'wp_block' ) ), 'ID' );
		if ( $pattern_ids ) {
			update_meta_cache( 'post', $pattern_ids );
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
 * Build one entry per parsed spec and expand synced patterns at their use sites.
 *
 * @return array
 */
function meiku_charts_library_inventory() {
	$posts    = array();
	$patterns = array();
	foreach ( meiku_charts_library_posts() as list( $post, $edit, $usable ) ) {
		$items   = iterator_to_array( meiku_charts_library_post_items( parse_blocks( $post->post_content ) ), false );
		$id      = (int) $post->ID;
		$pattern = 'wp_block' === $post->post_type;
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
			'modified' => (int) get_post_timestamp( $post, 'modified' ),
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
 * @return void
 */
function meiku_charts_library_add( &$rows, $items, $patterns, $location, $ancestors, $anchor = '' ) {
	foreach ( $items as list( $target, $attributes ) ) {
		if ( is_int( $attributes ) ) {
			if ( isset( $patterns[ $attributes ] ) && ! isset( $ancestors[ $attributes ] ) ) {
				meiku_charts_library_add(
					$rows,
					$patterns[ $attributes ],
					$patterns,
					$location,
					$ancestors + array( $attributes => true ),
					'' !== $anchor ? $anchor : $target
				);
			}
			continue;
		}
		$spec = meiku_charts_validate_spec( $attributes['spec'] ?? '' );
		if ( ! is_string( $spec ) ) {
			continue;
		}
		$data = json_decode( $spec );
		$key  = hash( 'sha256', wp_json_encode( meiku_charts_library_canonical( $data ) ) );
		if ( ! isset( $rows[ $key ] ) ) {
			$title        = $data->title ?? '';
			$rows[ $key ] = array(
				'title'     => is_string( $title ) && '' !== trim( $title ) ? $title : __( 'Untitled chart', 'meiku-charts' ),
				'shape'     => $data->type,
				'type'      => 'table' === $data->type ? 'table' : 'chart',
				'summary'   => meiku_charts_library_summary( $data ),
				'spec'      => $spec,
				'license'   => $attributes['license'] ?? '',
				'fallback'  => $attributes['fallback'] ?? '',
				'synced'    => false,
				'modified'  => 0,
				'locations' => array(),
			);
		}

		$id                       = $location['post_id'];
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
 * @param string $search Chart or location title.
 * @param string $filter all, chart, table or draft.
 * @param string $sort modified or title.
 * @param int    $page Page number, 1-based.
 * @return array
 */
function meiku_charts_library_query( $search, $filter, $sort, $page ) {
	$counts        = array(
		'all'   => 0,
		'chart' => 0,
		'table' => 0,
		'draft' => 0,
	);
	$rows          = array();
	$pages         = array();
	$has_published = false;
	foreach ( meiku_charts_library_inventory() as $key => $row ) {
		$has_published = $has_published || meiku_charts_has_published_item( array( $row ) );
		if ( '' !== $search ) {
			// PHP 7.4 warns on an empty needle, so only search with one.
			$titles   = array_column( $row['locations'], 'title' );
			$haystack = implode( "\n", array_merge( array( $row['title'] ), $titles ) );
			$match    = function_exists( 'mb_stripos' ) ? mb_stripos( $haystack, $search, 0, 'UTF-8' ) : stripos( $haystack, $search );
			if ( false === $match ) {
				continue;
			}
		}
		$draft = in_array( 'draft', array_column( $row['locations'], 'status' ), true );
		++$counts['all'];
		++$counts[ $row['type'] ];
		$counts['draft'] += (int) $draft;
		foreach ( $row['locations'] as $place ) {
			if ( ! $place['pattern'] ) {
				$pages[ $place['post_id'] ] = true;
			}
		}
		if ( 'all' === $filter || $row['type'] === $filter || ( 'draft' === $filter && $draft ) ) {
			$rows[ $key ] = $row;
		}
	}

	$positions = array_flip( array_keys( $rows ) );
	uksort(
		$rows,
		static function ( $a, $b ) use ( $rows, $positions, $sort ) {
			$modified = $rows[ $b ]['modified'] <=> $rows[ $a ]['modified'];
			$title    = 'title' === $sort ? strnatcasecmp( $rows[ $a ]['title'], $rows[ $b ]['title'] ) : 0;
			if ( 0 !== $title ) {
				return $title;
			}
			return 0 !== $modified ? $modified : $positions[ $a ] <=> $positions[ $b ];
		}
	);

	$total = count( $rows );
	$page  = max( 1, min( $page, (int) ceil( $total / 20 ) ) );
	$slice = array_slice( $rows, ( $page - 1 ) * 20, 20, true );
	$links = array();
	foreach ( $slice as &$row ) {
		foreach ( $row['locations'] as $id => &$place ) {
			if ( ! isset( $links[ $id ] ) ) {
				$links[ $id ] = (string) get_edit_post_link( $id, 'raw' );
			}
			$place['edit_url'] = '' !== $links[ $id ] ? add_query_arg( 'meiku-chart-focus', $place['target'], $links[ $id ] ) : '';
		}
		unset( $place );
	}
	unset( $row );

	return array(
		'rows'          => $slice,
		'has_published' => $has_published,
		'counts'        => $counts,
		'pages'         => count( $pages ),
		'total'         => $total,
		'page'          => $page,
	);
}
