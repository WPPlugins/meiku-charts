<?php
/**
 * Pasted chart parser. Keep behavior aligned with paste.js and shared fixtures.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/** Trim Unicode whitespace, as JavaScript String.trim does.
 *
 * @param string $text Text.
 * @return string
 */
function meiku_charts_trim( $text ) {
	return preg_replace( '/^[\s\x{FEFF}]+|[\s\x{FEFF}]+$/u', '', $text ) ?? '';
}

/** Read an HTML attribute without confusing data attributes or quoted > signs.
 *
 * @param string $text Attribute text.
 * @param string $name Attribute name.
 * @return string
 */
function meiku_charts_attribute( $text, $name ) {
	$pattern = '/(?:^|\s)' . preg_quote( $name, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i';
	if ( ! preg_match( $pattern, $text, $match ) ) {
		return '';
	}
	$value = ! empty( $match[1] ) ? $match[1] : ( ! empty( $match[2] ) ? $match[2] : ( $match[3] ?? '' ) );
	return html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** Validate JSON, preserving its original numeric syntax and field order.
 *
 * @param mixed $text Raw JSON.
 * @return string|array Safe JSON or error.
 */
function meiku_charts_validate_spec( $text ) {
	if ( ! is_string( $text ) ) {
		return array(
			'error'  => 'invalid',
			'reason' => 'json',
		);
	}
	if ( strlen( $text ) > 512 * 1024 ) {
		return array( 'error' => 'too-large' );
	}
	$value = json_decode( $text );
	if ( JSON_ERROR_NONE !== json_last_error() ) {
		return array(
			'error'  => 'invalid',
			'reason' => 'json',
		);
	}
	if ( ! is_object( $value ) ) {
		return array(
			'error'  => 'invalid',
			'reason' => 'object',
		);
	}
	if ( ! isset( $value->type ) || ! is_string( $value->type ) || '' === meiku_charts_trim( $value->type ) ) {
		return array(
			'error'  => 'invalid',
			'reason' => 'type',
		);
	}
	$safe = str_replace( array( '<', '>', '&' ), array( '\u003c', '\u003e', '\u0026' ), $text );
	return strlen( $safe ) > 512 * 1024 ? array( 'error' => 'too-large' ) : $safe;
}

/** Extract chart data. No chart or licensing engine lives in this plugin.
 *
 * @param string $input Pasted text.
 * @param bool   $shortcode Whether to undo classic editor formatting.
 * @return array Charts or error.
 */
function meiku_charts_parse_paste( $input, $shortcode = false ) {
	if ( 1 !== preg_match( '//u', $input ) ) {
		return array( 'error' => 'none' );
	}
	$text       = $input;
	$charts     = array();
	$attributes = '(?:"[^"]*"|\'[^\']*\'|[^\'">])*';
	$offset     = 0;
	if ( $shortcode ) {
		$text = preg_replace( '/<\/?p\s*>|<br\s*\/?>/i', '', $text );
		if ( preg_match( '/&lt;|&quot;/i', $text ) ) {
			$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		$text = str_replace( "\xc2\xa0", ' ', $text );
	}
	if ( preg_match( '/&lt;live-chart/i', $text ) ) {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
	while ( preg_match( '/<live-chart(?=[\s>])(' . $attributes . ')>/i', $text, $opening, PREG_OFFSET_CAPTURE, $offset ) ) {
		$start  = $opening[0][1] + strlen( $opening[0][0] );
		$cursor = $start;
		$closed = false;
		while ( preg_match( '/<script(?=[\s>])' . $attributes . '>[\s\S]*?<\/script\s*>|<\/live-chart\s*>/i', $text, $token, PREG_OFFSET_CAPTURE, $cursor ) ) {
			$cursor = $token[0][1] + strlen( $token[0][0] );
			if ( preg_match( '/^<\/live-chart/i', $token[0][0] ) ) {
				$closed = true;
				break;
			}
		}
		if ( ! $closed ) {
			return array(
				'error'  => 'invalid',
				'reason' => 'missing-json',
			);
		}
		$body   = substr( $text, $start, $token[0][1] - $start );
		$offset = $cursor;
		$json   = null;
		preg_match_all( '/<script(?=[\s>])(' . $attributes . ')>([\s\S]*?)<\/script\s*>/i', $body, $scripts, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $scripts as $script ) {
			if ( 'application/json' === strtolower( trim( meiku_charts_attribute( $script[1][0], 'type' ) ) ) ) {
				$json  = $script[2][0];
				$after = substr( $body, $script[0][1] + strlen( $script[0][0] ) );
				break;
			}
		}
		if ( null === $json ) {
			return array(
				'error'  => 'invalid',
				'reason' => 'missing-json',
			);
		}
		preg_match( '/<table\b[^>]*>[\s\S]*?<\/table\s*>/i', $after, $table );
		$key      = meiku_charts_attribute( $opening[1][0], 'license' );
		$charts[] = array(
			'spec'     => $json,
			'license'  => preg_match( '/^mk_[a-z2-7]{24}$/D', $key ) ? $key : '',
			'fallback' => $table[0] ?? '',
		);
	}
	if ( ! $charts ) {
		preg_match_all( '/```[^\r\n`]*\r?\n([\s\S]*?)```/', $text, $fenced, PREG_SET_ORDER );
		foreach ( $fenced as $block ) {
			$json = meiku_charts_trim( $block[1] );
			if ( '{' === substr( $json, 0, 1 ) ) {
				$charts[] = array(
					'spec'     => $json,
					'license'  => '',
					'fallback' => '',
				);
				break;
			}
		}
		if ( ! $charts ) {
			$body  = meiku_charts_trim( $text );
			$table = array();
			if ( $shortcode && preg_match( '/<table\b[\s\S]*?<\/table\s*>/i', $body, $table, PREG_OFFSET_CAPTURE ) ) {
				$body = meiku_charts_trim( substr( $body, 0, $table[0][1] ) );
			}
			if ( ( '{' === substr( $body, 0, 1 ) && '}' === substr( $body, -1 ) ) || '[' === substr( $body, 0, 1 ) ) {
				$charts[] = array(
					'spec'     => $body,
					'license'  => '',
					'fallback' => $table[0][0] ?? '',
				);
			}
		}
	}
	if ( ! $charts ) {
		$link = preg_match( '/^https?:\/\/(?:www\.)?meikucharts\.com(?:[\/?#][^\s]*)?$/i', meiku_charts_trim( $text ) );
		return array( 'error' => $link ? 'link' : 'none' );
	}
	foreach ( $charts as &$chart ) {
		$spec = meiku_charts_validate_spec( $chart['spec'] );
		if ( ! is_string( $spec ) ) {
			return $spec;
		}
		$chart['spec'] = $spec;
	}
	return $charts;
}
