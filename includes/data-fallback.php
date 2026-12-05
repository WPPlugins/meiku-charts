<?php
/**
 * Static, accessible data for locally authored charts and tables.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get printable cell text without interpreting user input as HTML.
 *
 * @param mixed  $cell Cell content.
 * @param string $format Display format.
 * @return string
 */
function meiku_charts_fallback_cell( $cell, $format ) {
	if ( is_object( $cell ) ) {
		$cell = $cell->text ?? $cell->label ?? $cell->value ?? $cell->status ?? '';
	}
	if ( is_int( $cell ) || is_float( $cell ) ) {
		$symbols = array(
			'currency:USD' => '$',
			'currency:EUR' => '€',
			'currency:GBP' => '£',
		);
		return ( $symbols[ $format ] ?? '' ) . meiku_charts_fallback_number( $cell ) . ( 'percent' === $format ? '%' : '' );
	}
	return is_string( $cell ) ? $cell : '';
}

/** Match JavaScript's decimal/exponential spelling in saved block text. */
function meiku_charts_fallback_number( $number ) {
	if ( 0.0 === (float) $number ) {
		return '0';
	}
	$encoded = strtolower( wp_json_encode( $number ) );
	if ( ! preg_match( '/^(-?)([0-9]+)(?:\.([0-9]+))?e([+-]?[0-9]+)$/D', $encoded, $parts ) ) {
		return $encoded;
	}
	$exponent = (int) $parts[4];
	$right    = rtrim( $parts[3] ?? '', '0' );
	$digits   = $parts[2] . $right;
	if ( $exponent >= -6 && $exponent < 21 ) {
		$point = strlen( $parts[2] ) + $exponent;
		if ( $point <= 0 ) {
			return $parts[1] . '0.' . str_repeat( '0', -$point ) . $digits;
		}
		if ( $point >= strlen( $digits ) ) {
			return $parts[1] . $digits . str_repeat( '0', $point - strlen( $digits ) );
		}
		return $parts[1] . substr( $digits, 0, $point ) . '.' . substr( $digits, $point );
	}
	return $parts[1] . $parts[2] . ( '' === $right ? '' : '.' . $right ) . 'e' . ( $exponent >= 0 ? '+' : '' ) . $exponent;
}

/** Match the editor's serialized text, including entity-like literal values. */
function meiku_charts_fallback_text( $text ) {
	return htmlspecialchars( is_string( $text ) ? $text : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

/**
 * Make a static reader from the same JSON that drives the live element.
 *
 * @param object $spec Decoded, length-checked spec.
 * @param bool   $preview Whether the table stays visible while the demo loads.
 * @return string
 */
function meiku_charts_data_fallback( $spec, $preview = false ) {
	$data = $spec->data ?? null;
	if ( is_array( $data->columns ?? null ) && is_array( $data->rows ?? null ) ) {
		$columns = $data->columns;
		$rows    = $data->rows;
	} elseif ( is_array( $data->cells ?? null ) && is_array( $data->labels ?? null ) ) {
		$columns = array_merge( array( 'Label' ), (array) ( $data->columns ?? array() ) );
		$rows    = array();
		foreach ( array_slice( $data->cells, 0, 1000 ) as $i => $cells ) {
			$rows[] = array_merge( array( $data->labels[ $i ] ?? '' ), (array) $cells );
		}
	} elseif ( is_array( $data->links ?? null ) ) {
		$columns = array( 'Source', 'Target', 'Value' );
		$rows    = array_map( static function ( $link ) {
			return array( $link->source ?? '', $link->target ?? '', $link->value ?? null );
		}, array_slice( $data->links, 0, 1000 ) );
	} elseif ( is_array( $data->nodes ?? null ) ) {
		$columns = array( 'Label', 'Parent', 'Value' );
		$rows    = array_map( static function ( $node ) {
			return array( $node->label ?? '', $node->parentId ?? '', $node->value ?? null );
		}, array_slice( $data->nodes, 0, 1000 ) );
	} elseif ( is_array( $data->points ?? null ) ) {
		$columns = array( 'Label', 'Group', $data->xTitle ?? 'X', $data->yTitle ?? 'Y' );
		$rows    = array_map( static function ( $point ) {
			return array( $point->label ?? '', $point->group ?? '', $point->x ?? null, $point->y ?? null );
		}, array_slice( $data->points, 0, 1000 ) );
	} elseif ( is_array( $data->groups ?? null ) ) {
		$columns = array( 'Group', 'Value' );
		$rows    = array();
		foreach ( $data->groups as $group ) {
			foreach ( (array) ( $group->observations ?? array() ) as $value ) {
				$rows[] = array( $group->label ?? '', $value );
				if ( 1000 === count( $rows ) ) {
					break 2;
				}
			}
		}
	} elseif ( is_array( $data->labels ?? null ) && is_array( $data->series ?? null ) ) {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public chart spec property.
		$columns = array( $spec->options->xTitle ?? $spec->xTitle ?? 'Label' );
		foreach ( array_slice( $data->series, 0, 12 ) as $series ) {
			$columns[] = (object) array(
				'name'   => $series->name ?? '',
				'format' => $spec->options->format ?? $spec->format ?? '',
			);
		}
		$rows = array();
		foreach ( array_slice( $data->labels, 0, 1000 ) as $i => $label ) {
			$row = array( $label );
			foreach ( array_slice( $data->series, 0, 12 ) as $series ) {
				$row[] = $series->values[ $i ] ?? null;
			}
			$rows[] = $row;
		}
	} elseif ( is_array( $data->events ?? null ) ) {
		$columns = array( 'Date', 'Event', 'End', 'Group', 'Note' );
		$rows    = array_map( static function ( $event ) {
			return array( $event->date ?? '', $event->label ?? '', $event->end ?? '', $event->group ?? '', $event->note ?? '' );
		}, array_slice( $data->events, 0, 1000 ) );
	} else {
		return '';
	}
	$columns = array_slice( $columns, 0, 13 );
	$title   = '<caption>' . meiku_charts_fallback_text( $spec->title ?? 'Meiku Chart' ) . '</caption>';
	$html    = ( $preview ? '<table data-live-chart-fallback slot="fallback">' : '<table>' ) . $title . '<thead><tr>';
	foreach ( $columns as $column ) {
		$name  = is_string( $column ) ? $column : ( $column->name ?? '' );
		$html .= '<th scope="col">' . meiku_charts_fallback_text( $name ) . '</th>';
	}
	$html .= '</tr></thead><tbody>';
	foreach ( array_slice( $rows, 0, 1000 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$html .= '<tr>';
		foreach ( $columns as $i => $column ) {
			$format = is_string( $column->format ?? null ) ? $column->format : '';
			$cell   = meiku_charts_fallback_cell( $row[ $i ] ?? null, $format );
			$html  .= '<td>' . meiku_charts_fallback_text( $cell ) . '</td>';
		}
		$html .= '</tr>';
	}
	return $html . '</tbody></table>';
}

/** Serialize the table inside blocks created or updated by PHP. */
function meiku_charts_block_fallback( $attributes ) {
	$spec = json_decode( $attributes['spec'] ?? '' );
	return is_object( $spec ) ? meiku_charts_data_fallback( $spec ) : '';
}


/** Upgrade legacy self-closing blocks on a real post save, preserving all sibling bytes. */
function meiku_charts_save_legacy_fallbacks( $data, $postarr, $unsanitized, $update ) {
	if ( ! $update || 'revision' === $data['post_type'] || false === strpos( $data['post_content'], '<!-- wp:meiku-charts/chart' ) ) {
		return $data;
	}
	$content = wp_unslash( $data['post_content'] );
	$parser = new WP_Block_Parser();
	$parser->document = $content;
	$parser->offset = 0;
	$changes = array();
	do {
		list( $type, $name, $attrs, $start, $length ) = $parser->next_token();
		if ( 'no-more-tokens' === $type ) {
			break;
		}
		$parser->offset = $start + $length;
		if ( 'void-block' !== $type || 'meiku-charts/chart' !== $name || ! is_string( $attrs['spec'] ?? null ) ) {
			continue;
		}
		if ( ! is_string( meiku_charts_validate_spec( $attrs['spec'] ) ) ) {
			continue;
		}
		$table = meiku_charts_block_fallback( $attrs );
		if ( $table ) {
			$changes[] = array( $start, $length, get_comment_delimited_block_content( $name, $attrs, $table ) );
		}
	} while ( true );
	foreach ( array_reverse( $changes ) as list( $start, $length, $replacement ) ) {
		$content = substr_replace( $content, $replacement, $start, $length );
	}
	if ( $changes ) {
		$data['post_content'] = wp_slash( $content );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'meiku_charts_save_legacy_fallbacks', 10, 4 );
