<?php
/** Migration endpoints. The browser submits placement IDs and review hashes, never replacement HTML. */
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/move-types.php';

function meiku_charts_move_post( $id ) {
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
		return null;
	}
	return (int) $post->post_author === get_current_user_id() || current_user_can( 'manage_options' ) ? $post : null;
}

function meiku_charts_move_entry( $post, $item ) {
	$entry = '' !== $item['id'] ? meiku_charts_move_source( $item['id'] ) : meiku_charts_move_html( $item['html'], $post->post_title );
	if ( ! $entry ) {
		return null;
	}
	if ( ! empty( $item['overrides'] ) ) {
		unset( $entry['parts'] );
		$entry['spec'] = null;
		$entry['reason'] = __( 'Remove custom embed parameters and review this table again.', 'meiku-charts' );
	}
	$entry['key'] = $item['key'];
	$entry['stamp'] = hash( 'sha256', wp_json_encode( $entry ) );
	$marker = '_meiku_move_' . md5( $item['key'] );
	$matches = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'draft', 'pending', 'private', 'publish', 'future' ),
		'meta_key' => $marker, 'posts_per_page' => -1 ) );
	$entry['moved'] = false;
	foreach ( $matches as $match ) {
		$mark = get_post_meta( $match->ID, $marker, true );
		if ( 'copy' === $mark || hash( 'sha256', $match->post_content ) === $mark ) {
			$entry['moved'] = true;
			break;
		}
	}
	return $entry;
}


/** Locations in active text and block widgets are informational. Only posts and pages are replaceable. */
function meiku_charts_move_widgets() {
	$locations = array();
	foreach ( (array) get_option( 'sidebars_widgets', array() ) as $sidebar => $widgets ) {
		if ( 'wp_inactive_widgets' === $sidebar || ! is_array( $widgets ) ) {
			continue;
		}
		foreach ( (array) $widgets as $widget ) {
			if ( ! preg_match( '/^(text|block|custom_html)-(\d+)$/D', $widget, $m ) ) {
				continue;
			}
			$settings = get_option( 'widget_' . $m[1], array() );
			$content = $settings[ $m[2] ]['content'] ?? ( $settings[ $m[2] ]['text'] ?? '' );
			foreach ( meiku_charts_move_placements( (object) array( 'ID' => 0, 'post_content' => $content ) ) as $place ) {
				if ( '' !== $place['id'] ) {
					$locations[ $place['key'] ][] = $sidebar . ' / ' . $widget;
				}
			}
		}
	}
	return $locations;
}

function meiku_charts_move_scan( $req ) {
	global $wpdb;
	$cursor = absint( $req['cursor'] );
	$source = 'sources' === $req['phase'];
	$items = array();
	$map = $source ? array_flip( meiku_charts_move_map() ) : array();
	// Keyset pagination also bounds requests containing no matches.
	$types = $source ? array( 'tablepress_table', 'ninja-table' ) : array( 'post', 'page' );
	$ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type IN (%s,%s) AND post_status IN ('draft','pending','private','publish','future') ORDER BY ID LIMIT 30",
		$cursor, $types[0], $types[1]
	) );
	$receipts = array();
	$widgets = $source && current_user_can( 'edit_theme_options' ) ? meiku_charts_move_widgets() : array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( $source && 'ninja-table' === $post->post_type ) {
			$map[ $id ] = 'n:' . $id;
		}
		if ( $source && isset( $map[ $id ] ) && ( current_user_can( 'manage_options' ) || (int) $post->post_author === get_current_user_id() ) ) {
			$placements = array( array( 'id' => (string) $map[ $id ], 'key' => 's:' . $map[ $id ] ) );
		} elseif ( ! $source && meiku_charts_move_post( $id ) ) {
			$placements = meiku_charts_move_placements( $post );
			$receipt = get_post_meta( $id, '_meiku_move_receipt_' . get_current_user_id(), true );
			if ( is_array( $receipt ) && meiku_charts_return_version( $post ) === $receipt['version'] ) {
				$receipts[] = array_merge( $receipt, array( 'title' => $post->post_title ) );
			}
		} else {
			continue;
		}
		foreach ( $placements as $place ) {
			$entry = meiku_charts_move_entry( $post, $place );
			if ( ! $entry ) {
				continue;
			}
			$entry['partCount'] = count( $entry['parts'] ?? array() );
			unset( $entry['spec'], $entry['parts'] );
			$entry['widgets'] = $widgets[ $entry['key'] ] ?? array();
			$entry['post'] = $source ? 0 : (int) $id;
			$entry['location'] = $source ? '' : $post->post_title;
			$entry['version'] = meiku_charts_return_version( $post );
			$origin = '' !== $place['id'] ? meiku_charts_move_source_id( $place['id'] ) : $post->ID;
			$entry['modified'] = $origin ? get_post_field( 'post_modified_gmt', $origin ) : '';
			$items[] = $entry;
		}
	}
	return array( 'items' => $items, 'receipts' => $receipts, 'cursor' => $ids ? (int) end( $ids ) : $cursor, 'done' => count( $ids ) < 30 );
}

function meiku_charts_move_resolve( $key, $id ) {
	$post = meiku_charts_move_post( $id );
	$items = $post ? meiku_charts_move_placements( $post ) : array();
	$source_id = 0 === strpos( $key, 's:' ) ? meiku_charts_move_source_id( substr( $key, 2 ) ) : 0;
	if ( ! $id && $source_id && ( current_user_can( 'manage_options' ) || (int) get_post_field( 'post_author', $source_id ) === get_current_user_id() ) ) {
		$items[] = array( 'key' => $key, 'id' => substr( $key, 2 ), 'html' => '' );
	}
	foreach ( $items as $item ) {
		if ( $item['key'] === $key ) {
			$entry = meiku_charts_move_entry( $post, $item );
			if ( $entry ) {
				return array( $item, $entry );
			}
		}
	}
	return meiku_charts_return_stale();
}

function meiku_charts_move_preview( $req ) {
	$value = meiku_charts_move_resolve( (string) $req['key'], absint( $req['post'] ) );
	if ( is_wp_error( $value ) ) {
		return $value;
	}
	list( $item, $entry ) = $value;
	$html = $item['html'];
	if ( 0 === strpos( $item['id'], 'n:' ) && empty( $entry['reason'] ) ) {
		$html = meiku_charts_move_local_rows( get_post( meiku_charts_move_source_id( $item['id'] ) ), true );
		$html = is_string( $html ) ? $html : '';
	}
	if ( $item['id'] && shortcode_exists( 'table' ) && preg_match( '/^[a-zA-Z0-9_-]+$/D', $item['id'] ) ) {
		// Prevent cell content from dispatching unrelated shortcodes in an editor session.
		$outer = true;
		$block_nested = static function ( $return, $tag ) use ( &$outer ) {
			if ( $outer && 'table' === $tag ) {
				$outer = false;
				return $return;
			}
			return '';
		};
		add_filter( 'pre_do_shortcode_tag', $block_nested, 10, 2 );
		add_filter( 'tablepress_edit_link_below_table', '__return_false' );
		try {
			$html = do_shortcode( '[table id="' . $item['id'] . '" cache_table_output=false /]' );
		} finally {
			remove_filter( 'pre_do_shortcode_tag', $block_nested, 10 );
			remove_filter( 'tablepress_edit_link_below_table', '__return_false' );
		}
	}
	$styles = array( get_stylesheet_uri(), includes_url( 'css/dist/block-library/style.min.css' ) );
	if ( $item['id'] && 0 !== strpos( $item['id'], 'n:' ) && defined( 'TABLEPRESS__FILE__' ) ) {
		$styles[] = plugins_url( is_rtl() ? 'css/build/default-rtl.css' : 'css/build/default.css', TABLEPRESS__FILE__ );
	}
	if ( ! empty( $req['plans'] ) ) {
		$entry = meiku_charts_move_review_types( $entry, $req['plans'] );
	}
	return array( 'original' => wp_kses_post( $html ), 'styles' => $styles, 'parts' => $entry['parts'] ?? array(), 'spec' => $entry['spec'], 'stamp' => $entry['stamp'] );
}

function meiku_charts_move_review_types( $entry, $plans ) {
	if ( ! empty( $entry['parts'] ) ) {
		foreach ( $entry['parts'] as $i => $part ) {
			$entry['parts'][ $i ] = meiku_charts_move_style( $part, $plans[ $i ] ?? null );
		}
	} elseif ( ! empty( $entry['spec'] ) ) {
		$entry['spec'] = meiku_charts_move_style( $entry['spec'], $plans[0] ?? null );
	}
	return $entry;
}

function meiku_charts_move_markup( $entry ) {
	if ( ! empty( $entry['parts'] ) ) {
		$blocks = array();
		foreach ( $entry['parts'] as $part ) {
			$block = meiku_charts_move_markup( array( 'spec' => $part ) );
			if ( is_wp_error( $block ) ) {
				return $block;
			}
			$blocks[] = $block;
		}
		return implode( "\n\n", $blocks );
	}
	if ( empty( $entry['spec'] ) ) {
		return meiku_charts_return_stale();
	}
	$blocks = meiku_charts_ability_chart_block( array( 'content' => wp_json_encode( $entry['spec'] ) ) );
	if ( is_wp_error( $blocks ) ) {
		return $blocks;
	}
	return current_user_can( 'unfiltered_html' ) ? $blocks['blocks'][0] : wp_kses_post( $blocks['blocks'][0] );
}

function meiku_charts_move_write( $req ) {
	global $wpdb;
	$id = absint( $req['post'] );
	if ( ! in_array( $req['action'], array( 'copy', 'replace' ), true ) ) {
		return meiku_charts_return_stale();
	}
	$copy = 'copy' === $req['action'];
	if ( $copy && ! current_user_can( get_post_type_object( 'post' )->cap->create_posts ) ) {
		return meiku_charts_return_stale();
	}
	// Copies for the same source serialize on its owning user-independent row.
	$key = (string) $req['key'];
	$lock = $copy && 0 === strpos( $key, 's:' ) ? meiku_charts_move_source_id( substr( $key, 2 ) ) : $id;
	if ( ! $lock || false === $wpdb->query( 'START TRANSACTION' ) ) {
		return meiku_charts_return_stale();
	}
	try {
		// Use a locking read on MySQL so external source records are never updated.
		if ( ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || false !== stripos( get_class( $wpdb ), 'sqlite' ) ) {
			$locked = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID=%d", $lock ) );
		} else {
			$locked = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID=%d FOR UPDATE", $lock ) );
		}
		if ( ! $locked ) {
			return meiku_charts_return_stale();
		}
		clean_post_cache( $lock );
		if ( $copy ) {
			$value = meiku_charts_move_resolve( $key, $id );
			if ( is_wp_error( $value ) || ! hash_equals( $value[1]['stamp'], (string) $req['stamp'] ) ) {
				return meiku_charts_return_stale();
			}
			$entry = $value[1];
			$result = array( 'moved' => true );
			if ( ! $entry['moved'] || true === $req['again'] ) {
				$markup = meiku_charts_move_markup( meiku_charts_move_review_types( $entry, $req['plans'] ?? array() ) );
				if ( is_wp_error( $markup ) ) {
					return $markup;
				}
				$result['draft'] = wp_insert_post( wp_slash( array( 'post_title' => sanitize_text_field( $entry['title'] ), 'post_name' => 'meiku-move-' . md5( $key ),
					'post_type' => 'post', 'post_status' => 'draft', 'post_content' => $markup, 'meta_input' => array( '_meiku_move_' . md5( $key ) => 'copy' ) ) ), true );
				if ( is_wp_error( $result['draft'] ) ) {
					return $result['draft'];
				}
			}
		} else {
			$post = meiku_charts_move_post( $id );
			if ( ! $post || ! hash_equals( meiku_charts_return_version( $post ), (string) $req['version'] ) ) {
				return meiku_charts_return_stale();
			}
			$result = meiku_charts_move_replace( $post, (array) $req['selected'], (array) ( $req['plans'] ?? array() ) );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		$committed = false !== $wpdb->query( 'COMMIT' );
		return $committed ? $result : meiku_charts_return_stale();
	} finally {
		if ( empty( $committed ) ) {
			$wpdb->query( 'ROLLBACK' );
		}
		clean_post_cache( $lock );
	}
}

function meiku_charts_move_replace( $post, $selected, $plans = array() ) {
	$content = $post->post_content;
	$seen = array();
	foreach ( array_reverse( meiku_charts_move_placements( $post ) ) as $item ) {
		if ( ! isset( $selected[ $item['key'] ] ) ) {
			continue;
		}
		$entry = meiku_charts_move_entry( $post, $item );
		if ( ! $entry || $selected[ $item['key'] ] !== $entry['stamp'] ) {
			return meiku_charts_return_stale();
		}
		$block = meiku_charts_move_markup( meiku_charts_move_review_types( $entry, $plans[ $item['key'] ] ?? array() ) );
		if ( is_wp_error( $block ) ) {
			return $block;
		}
		$content = substr_replace( $content, $block, $item['start'], $item['length'] );
		$seen[ $item['key'] ] = true;
	}
	if ( count( $seen ) !== count( $selected ) || $post->post_content === $content || ( wp_revisions_to_keep( $post ) >= 0 && wp_revisions_to_keep( $post ) < 2 ) ) {
		return meiku_charts_return_stale();
	}
	wp_save_post_revision( $post->ID );
	$old = null;
	foreach ( wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 2 ) ) as $revision ) {
		if ( ! wp_is_post_autosave( $revision ) && $revision->post_content === $post->post_content ) {
			$old = $revision;
			break;
		}
	}
	if ( ! $old ) {
		return meiku_charts_return_stale();
	}
	// All inserted blocks went through the same parser as chart-block. Preserve untouched sibling bytes.
	$keep = static function ( $data, $args ) use ( $post, $content ) {
		if ( (int) ( $args['ID'] ?? 0 ) === $post->ID ) {
			$data['post_content'] = wp_slash( $content );
		}
		return $data;
	};
	add_filter( 'wp_insert_post_data', $keep, PHP_INT_MAX, 2 );
	try {
		$saved = wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content ) ), true );
	} finally {
		remove_filter( 'wp_insert_post_data', $keep, PHP_INT_MAX );
	}
	if ( is_wp_error( $saved ) || ! $saved ) {
		return meiku_charts_return_stale();
	}
	$version = meiku_charts_return_version( get_post( $saved ) );
	$receipt = array( 'post' => $saved, 'version' => $version, 'undo' => $old->ID,
		'signature' => meiku_charts_return_signature( $saved, $old->ID, $version, hash( 'sha256', $old->post_content ) ) );
	foreach ( array_keys( $selected ) as $key ) {
		update_post_meta( $saved, '_meiku_move_' . md5( $key ), hash( 'sha256', $content ) );
	}
	update_post_meta( $saved, '_meiku_move_receipt_' . get_current_user_id(), $receipt );
	return $receipt;
}

add_action( 'rest_api_init', static function () {
	foreach ( array( 'scan' => 'meiku_charts_move_scan', 'preview' => 'meiku_charts_move_preview', 'apply' => 'meiku_charts_move_write' ) as $path => $callback ) {
		register_rest_route( 'meiku-charts/v1', '/move/' . $path, array(
			'methods' => 'POST', 'callback' => $callback,
			'permission_callback' => static function ( $request ) {
				return current_user_can( 'edit_posts' ) && wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' );
			},
		) );
	}
} );
