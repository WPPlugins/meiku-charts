<?php
/**
 * Return one maker edit to the WordPress placement that opened it.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fingerprint editable post fields, including same-second saves.
 *
 * @param WP_Post $post Current post.
 */
function meiku_charts_return_version( $post ) {
	return hash( 'sha256', wp_json_encode( array( hash( 'sha256', $post->post_content ), $post->post_title, $post->post_excerpt, $post->post_status, $post->post_modified_gmt ) ) );
}

/**
 * Public context, with credentials kept in the WordPress tab.
 *
 * @param WP_Post $post Current post.
 * @param string  $target Placement locator.
 * @param array   $occurrence Indexed chart placement.
 */
function meiku_charts_return_context( $post, $target, $occurrence ) {
	return array(
		'post'    => (int) $post->ID,
		'title'   => meiku_charts_ability_clip( $post->post_title, 192 ),
		'target'  => $target,
		'version' => meiku_charts_return_version( $post ),
		'chart'   => hash( 'sha256', wp_json_encode( $occurrence['spec'] ) ),
		'edit'    => add_query_arg( 'meiku-chart-focus', $occurrence['focus'], get_edit_post_link( $post->ID, 'raw' ) ),
		'license' => $occurrence['attributes']['license'] ?? '',
	);
}

/**
 * Identify the selected placement, including individual members of classic shortcodes.
 *
 * @param array  $place Selected post location.
 * @param string $spec Stored chart specification.
 */
function meiku_charts_return_for_place( $place, $spec ) {
	$post = get_post( $place['post_id'] );
	if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) || 'wp_block' === $post->post_type ) {
		return null;
	}
	$key    = hash( 'sha256', wp_json_encode( meiku_charts_library_canonical( json_decode( $spec ) ) ) );
	$member = 0;
	foreach ( meiku_charts_library_index_post( $post ) as list( $focus, $attrs ) ) {
		if ( $focus !== $place['target'] || ! is_array( $attrs ) ) {
			continue;
		}
		++$member;
		if ( $attrs['key'] === $key ) {
			$target = 0 === strpos( $focus, 'shortcode-' ) ? $focus . ':' . $member : $focus;
			return meiku_charts_return_context(
				$post,
				$target,
				array(
					'focus'      => $focus,
					'attributes' => $attrs,
					'spec'       => json_decode( $attrs['spec'] ),
				)
			);
		}
	}
	return null;
}

/** Only the signed-in editor receives controls, and that response must stay private. */
function meiku_charts_return_front_assets() {
	if ( is_singular() && is_user_logged_in() && current_user_can( 'edit_post', get_queried_object_id() ) ) {
		nocache_headers();
		$post = get_queried_object();
		if ( preg_match( '/<!-- wp:(?:meiku-charts\/chart|block)|\[meiku_chart|<live-chart/i', $post->post_content ) ) {
			wp_enqueue_style( 'meiku-charts-return' );
		}
	}
}
add_action( 'template_redirect', 'meiku_charts_return_front_assets' );

/**
 * Match the rendered main article to the saved placements before inserting controls.
 *
 * @param string $html Rendered article HTML.
 */
function meiku_charts_return_article( $html ) {
	if ( ! is_user_logged_in() || ! is_singular() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() || ! current_user_can( 'edit_post', get_the_ID() ) || false === stripos( $html, '<live-chart' ) ) {
		return $html;
	}
	$post    = get_post();
	$items   = iterator_to_array( meiku_charts_ability_occurrences( parse_blocks( $post->post_content ), array( $post->ID => true ) ) );
	$renders = meiku_charts_html_embeds( $html )['charts'];
	if ( count( $items ) !== count( $renders ) ) {
		return $html;
	}
	$targets = array_keys( $items );
	foreach ( $renders as $index => $render ) {
		$item = $items[ $targets[ $index ] ];
		if ( meiku_charts_live_fields( $item['attributes'] ) !== meiku_charts_live_fields( $render['attributes'] ) || wp_json_encode( $item['spec'] ) !== wp_json_encode( json_decode( $render['attributes']['spec'] ) ) || ( $item['attributes']['license'] ?? '' ) !== ( $render['attributes']['license'] ?? '' ) ) {
			return $html;
		}
	}
	foreach ( array_reverse( $renders, true ) as $index => $render ) {
		$target = $targets[ $index ];
		$item   = $items[ $target ];
		$live   = meiku_charts_live_fields( $render['attributes'] );
		if ( $item['shared'] && ! $live ) {
			continue;
		}
		$context = meiku_charts_return_context( $post, $target, $item );
		$action  = $live ? '<a href="' . esc_url( meiku_charts_live_url( $live['src'] ) ) . '" target="_blank" rel="noopener noreferrer">' : '<button type="button" class="has-text-color has-background" disabled data-return-open>';
		$menu    = '<div class="meiku-return-menu" data-meiku-context="' . esc_attr( wp_json_encode( $context ) ) . '"><details>'
			. '<summary><span class="meiku-return-icon meiku-return-mark" aria-hidden="true"></span>' . esc_html__( 'Edit chart', 'meiku-charts' ) . '<span class="meiku-return-chevron" aria-hidden="true">▾</span></summary>'
			. '<div class="meiku-return-actions">'
			. $action
			. '<span class="meiku-return-icon meiku-return-mark" aria-hidden="true"></span><span><strong>'
			. esc_html__( 'Edit on Meiku Charts', 'meiku-charts' ) . '</strong><small>' . ( $live ? esc_html__( 'Changes appear here automatically', 'meiku-charts' ) : esc_html__( 'Fix it on our site, then send it back', 'meiku-charts' ) ) . '</small></span>' . ( $live ? '</a>' : '</button>' )
			. '<a href="' . esc_url( $context['edit'] ) . '">'
			. '<span class="meiku-return-icon meiku-return-wordpress" aria-hidden="true"></span><span><strong>'
			. esc_html__( 'Open in WordPress editor', 'meiku-charts' ) . '</strong><small>' . esc_html__( 'Jump to this chart in the post', 'meiku-charts' ) . '</small></span></a>'
			. '</div></details></div>';
		$end     = $render['end'];
		$html    = substr_replace( $html, '</div>', $end, 0 );
		$html    = substr_replace( $html, '<div class="meiku-return-chart">' . $menu, $render['start'], 0 );
		if ( ! $live ) {
			wp_enqueue_script( 'meiku-charts-return' );
		}
		wp_enqueue_style( 'meiku-charts-return' );
	}
	return $html;
}
add_filter( 'the_content', 'meiku_charts_return_article', 99 );

/**
 * Sign the revision pair exclusively for its editor and post.
 *
 * @param int    $id Post ID.
 * @param int    $revision Prior revision ID.
 * @param string $version Expected current version.
 * @param string $old Prior content digest.
 */
function meiku_charts_return_signature( $id, $revision, $version, $old ) {
	return wp_hash( implode( '|', array( 'meiku-return', get_current_user_id(), $id, $revision, $version, $old ) ) );
}

/** Refuse outdated actions without writing anything. */
function meiku_charts_return_stale() {
	return new WP_Error( 'meiku_return_conflict', __( 'The post changed. Open the WordPress editor to review the latest version.', 'meiku-charts' ), array( 'status' => 409 ) );
}

/**
 * Update a placement or undo the specific revision pair issued by this route.
 *
 * @param WP_REST_Request $request Authenticated update or Undo.
 */
function meiku_charts_return_save( $request ) {
	$id      = (int) $request['post'];
	$post    = get_post( $id );
	$version = meiku_charts_return_version( $post );
	if ( ! hash_equals( $version, $request['version'] ) ) {
		return meiku_charts_return_stale();
	}
	if ( isset( $request['undo'] ) ) {
		$revision_id = (int) $request['undo'];
		$revision = wp_get_post_revision( $revision_id );
		if ( ! $revision || (int) $revision->post_parent !== $id || ! hash_equals( meiku_charts_return_signature( $id, $revision->ID, $version, hash( 'sha256', $revision->post_content ) ), (string) $request['signature'] ) ) {
			return meiku_charts_return_stale();
		}
		// KSES must preserve this exact previous content, including sibling HTML charts.
		$restore = static function ( $data, $postarr ) use ( $id, $revision ) {
			if ( (int) ( $postarr['ID'] ?? 0 ) === $id ) {
				$data['post_content'] = wp_slash( $revision->post_content );
			}
			return $data;
		};
		add_filter( 'wp_insert_post_data', $restore, PHP_INT_MAX, 2 );
		try {
			// Only restore the article field. A full revision restore also runs callbacks for revisioned post meta.
			$saved = wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => $revision->post_content,
					)
				),
				true
			);
		} finally {
			remove_filter( 'wp_insert_post_data', $restore, PHP_INT_MAX );
		}
		return $saved && ! is_wp_error( $saved ) ? rest_ensure_response( array( 'changed' => true ) ) : meiku_charts_return_stale();
	}
	$input = array(
		'post_id'  => $id,
		'target'   => (string) $request['target'],
		'revision' => hash( 'sha256', $post->post_content ),
	);
	$found = meiku_charts_ability_find_chart( $input );
	if ( is_wp_error( $found ) || $found[2]['shared'] || meiku_charts_live_fields( $found[2]['attributes'] ) || ! hash_equals( hash( 'sha256', wp_json_encode( $found[2]['spec'] ) ), (string) $request['chart'] ) ) {
		return meiku_charts_return_stale();
	}
	$parsed = meiku_charts_ability_parse_blocks( (string) $request['content'] );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}
	if ( 1 !== count( $parsed ) ) {
		return meiku_charts_return_stale();
	}
	$attrs = $parsed[0]['attrs'];
	if ( ! empty( $found[2]['attributes']['license'] ) ) {
		$attrs['license'] = $found[2]['attributes']['license'];
	}
	$attrs['fallback'] = $attrs['fallback'] ? $attrs['fallback'] : ( $found[2]['attributes']['fallback'] ?? '' );
	$input['content']  = meiku_charts_embed_markup( $attrs['spec'], $attrs );
	if ( wp_revisions_to_keep( $post ) < 2 && -1 !== wp_revisions_to_keep( $post ) ) {
		return new WP_Error( 'meiku_no_revisions', __( 'This post needs revisions for Undo. Open the WordPress editor to apply the change.', 'meiku-charts' ), array( 'status' => 409 ) );
	}
	wp_save_post_revision( $id );
	$old = null;
	foreach ( wp_get_post_revisions( $id, array( 'posts_per_page' => 2 ) ) as $revision ) {
		if ( ! wp_is_post_autosave( $revision ) && $revision->post_content === $post->post_content ) {
			$old = $revision;
			break;
		}
	}
	if ( ! $old ) {
		return meiku_charts_return_stale();
	}
	$result = meiku_charts_ability_replace_chart( $input );
	if ( is_wp_error( $result ) || ! $result['changed'] ) {
		return $result;
	}
	$version = meiku_charts_return_version( get_post( $id ) );
	return rest_ensure_response(
		array(
			'changed'   => true,
			'item'      => hash( 'sha256', wp_json_encode( meiku_charts_library_canonical( json_decode( $attrs['spec'] ) ) ) ),
			'post'      => $id,
			'version'   => $version,
			'undo'      => $old->ID,
			'signature' => meiku_charts_return_signature( $id, $old->ID, $version, hash( 'sha256', $old->post_content ) ),
		)
	);
}

/**
 * Serialize overlapping saves to this post. The no-op UPDATE takes the row's write lock on
 * InnoDB and the SQLite write lock in Playground. Invalidate cached data after acquiring it.
 *
 * @param WP_REST_Request $request Authenticated update or Undo.
 */
function meiku_charts_return_locked( $request ) {
	global $wpdb;
	$id = (int) $request->get_url_params()['post'];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Core has no API for a row lock spanning revision and post updates.
	if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
		return meiku_charts_return_stale();
	}
	try {
		if ( false === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET ID=ID WHERE ID=%d", $id ) ) ) {
			return meiku_charts_return_stale();
		}
		clean_post_cache( $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You cannot edit this post.', 'meiku-charts' ), array( 'status' => 403 ) );
		}
		$result = meiku_charts_return_save( $request );
		if ( ! is_wp_error( $result ) && false !== $wpdb->query( 'COMMIT' ) ) {
			$committed = true;
			return $result;
		}
		return is_wp_error( $result ) ? $result : meiku_charts_return_stale();
	} finally {
		if ( empty( $committed ) ) {
			$wpdb->query( 'ROLLBACK' );
		}
		clean_post_cache( $id );
	}
	// phpcs:enable WordPress.DB.DirectDatabaseQuery
}

/** Require the authenticated browser session and its REST nonce on every write. */
function meiku_charts_register_return() {
	register_rest_route(
		'meiku-charts/v1',
		'/return/(?P<post>[1-9][0-9]*)',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => static function ( $request ) {
				$id = (int) $request->get_url_params()['post'];
				return (int) $request['post'] === $id && is_user_logged_in() && wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) && current_user_can( 'edit_post', $id );
			},
			'callback'            => 'meiku_charts_return_locked',
			'args'                => array(
				'version'   => array(
					'type'     => 'string',
					'required' => true,
					'pattern'  => '^[a-f0-9]{64}$',
				),
				'target'    => array(
					'type'      => 'string',
					'maxLength' => 150,
				),
				'chart'     => array(
					'type'    => 'string',
					'pattern' => '^[a-f0-9]{64}$',
				),
				'content'   => array(
					'type'      => 'string',
					'maxLength' => 2 * 1024 * 1024,
				),
				'undo'      => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'signature' => array(
					'type'      => 'string',
					'maxLength' => 128,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'meiku_charts_register_return' );
