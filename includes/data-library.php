<?php
/**
 * Read-only library picker for the block editor.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Serve a page of summaries or the one item selected for preview.
 *
 * @param WP_REST_Request $request Editor request.
 * @return WP_REST_Response
 */
function meiku_charts_picker_list( $request ) {
	$item = $request->get_param( 'item' );
	if ( is_string( $item ) && '' !== $item ) {
		$rows = meiku_charts_library_inventory();
		if ( ! isset( $rows[ $item ] ) ) {
			return new WP_REST_Response( array(), 404 );
		}
		$row      = $rows[ $item ];
		$key      = $row['license'];
		$fallback = $row['fallback'];
		$copy     = meiku_charts_live_fields( $row ) + array(
			'spec'         => $row['spec'],
			'license'      => is_string( $key ) && preg_match( '/^mk_[a-z2-7]{24}$/D', $key ) ? $key : '',
			'fallback'     => is_string( $fallback ) && strlen( $fallback ) <= 512 * 1024 ? wp_kses_post( $fallback ) : '',
			'dataFallback' => $row['dataFallback'],
		);
		$pattern  = $row['shared'];
		$data     = array(
			'copy'        => $copy,
			'pattern'     => $pattern,
			'patternName' => $pattern ? get_the_title( $pattern ) : '',
		);
	} else {
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$type   = $request->get_param( 'type' );
		$filter = in_array( $type, array( 'chart', 'table' ), true ) ? $type : 'all';
		$result = meiku_charts_library_query( $search, $filter, 'modified', max( 1, absint( $request->get_param( 'page' ) ) ) );
		$data   = array(
			'rows'  => array(),
			'page'  => $result['page'],
			'pages' => $result['pages'],
		);
		foreach ( $result['rows'] as $id => $row ) {
			$data['rows'][] = array(
				'id'      => $id,
				'title'   => $row['title'],
				'summary' => $row['summary'],
				'shape'   => $row['shape'],
			);
		}
	}
	$response = new WP_REST_Response( $data );
	$response->header( 'Cache-Control', 'private, no-store' );
	return $response;
}

/** Register the editor's authenticated read route. */
function meiku_charts_register_picker() {
	register_rest_route(
		'meiku-charts/v1',
		'/library',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'meiku_charts_picker_list',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'args'                => array(
				'item'   => array(
					'type'    => 'string',
					'pattern' => '^[a-f0-9]{64}$',
				),
				'search' => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'type'   => array(
					'type' => 'string',
					'enum' => array( 'all', 'chart', 'table' ),
				),
				'page'   => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'meiku_charts_register_picker' );
