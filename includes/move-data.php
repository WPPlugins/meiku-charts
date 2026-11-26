<?php
/** Read-only adapters for table migration. */
defined( 'ABSPATH' ) || exit;

function meiku_charts_move_map() {
	$index = json_decode( (string) get_option( 'tablepress_tables', '{}' ), true );
	return is_array( $index['table_post'] ?? null ) ? $index['table_post'] : array();
}

/** Read only the registered table post. Never run shortcodes embedded inside cells. */
function meiku_charts_move_source( $id ) {
	$map = meiku_charts_move_map();
	$post = isset( $map[ $id ] ) ? get_post( $map[ $id ] ) : null;
	if ( ! $post || 'tablepress_table' !== $post->post_type || 'trash' === $post->post_status ) {
		return null;
	}
	$data = json_decode( $post->post_content, true );
	$options = json_decode( get_post_meta( $post->ID, '_tablepress_table_options', true ), true );
	$global = json_decode( (string) get_option( 'tablepress_plugin_options', '{}' ), true );
	if ( ! empty( $global['use_custom_css'] ) && ! empty( $global['custom_css'] ) ) {
		$options['extra_css_classes'] = true;
	}
	$visibility = json_decode( get_post_meta( $post->ID, '_tablepress_table_visibility', true ), true );
	return meiku_charts_move_convert( $post->post_title, $data, (array) $options, (array) $visibility, $id );
}

function meiku_charts_move_convert( $title, $data, $options, $visibility, $id = '' ) {
	$result = array( 'title' => $title, 'rows' => is_array( $data ) ? count( $data ) : 0, 'columns' => 0, 'loss' => array(), 'gets' => array(), 'spec' => null );
	foreach ( (array) $data as $row ) {
		if ( ! is_array( $row ) ) {
			$result['reason'] = __( 'The rows cannot be read. Export the table as CSV.', 'meiku-charts' );
			return $result;
		}
		$result['columns'] = max( $result['columns'], count( $row ) );
	}
	if ( $result['rows'] > 1000 || $result['columns'] > 12 || ! $result['rows'] || ! $result['columns'] ) {
		$result['reason'] = __( 'Split the table into parts with 1–1,000 rows and 1–12 columns.', 'meiku-charts' );
		return $result;
	}
	$loss = array();
	$formulas = false;
	foreach ( $data as $row ) {
		foreach ( $row as $value ) {
			if ( is_string( $value ) && 0 === strpos( ltrim( $value ), '=' ) ) {
				$formulas = true;
			}
		}
	}
	if ( $id && $formulas && class_exists( 'TablePress' ) ) {
		$evaluator = TablePress::load_class( 'TablePress_Evaluate', 'class-evaluate.php', 'classes' );
		$data = $evaluator->evaluate_table_data( $data, (string) $id );
		$loss[] = __( 'Formula results become fixed values.', 'meiku-charts' );
	} elseif ( $formulas ) {
		$loss[] = __( 'Formulas appear as text.', 'meiku-charts' );
	}
	if ( ! empty( $options['table_foot'] ) ) {
		$loss[] = __( 'Footer rows become ordinary rows.', 'meiku-charts' );
	}
	if ( ! empty( $options['extra_css_classes'] ) || ! empty( $options['datatables_custom_commands'] ) ) {
		$loss[] = __( 'Custom styling and commands are omitted.', 'meiku-charts' );
	}
	$rows = array();
	foreach ( $data as $r => $row ) {
		if ( isset( $visibility['rows'][ $r ] ) && ! $visibility['rows'][ $r ] ) {
			$loss[] = __( 'Hidden rows are omitted.', 'meiku-charts' );
			continue;
		}
		$values = array();
		foreach ( array_pad( $row, $result['columns'], '' ) as $c => $cell ) {
			if ( isset( $visibility['columns'][ $c ] ) && ! $visibility['columns'][ $c ] ) {
				$loss[] = __( 'Hidden columns are omitted.', 'meiku-charts' );
				continue;
			}
			if ( ! is_scalar( $cell ) && null !== $cell ) {
				$result['reason'] = __( 'The rows cannot be read. Export the table as CSV.', 'meiku-charts' );
				return $result;
			}
			$value = (string) $cell;
			if ( '#colspan#' === $value || '#rowspan#' === $value ) {
				$loss[] = __( 'Merged cells split into separate cells.', 'meiku-charts' );
				$value = '';
			}
			if ( ! empty( $rows ) || empty( $options['table_head'] ) ) {
				$value = preg_replace_callback( '~<a\b[^>]*>.*?</a\s*>~is', static function ( $match ) {
					$tag = new WP_HTML_Tag_Processor( $match[0] );
					$tag->next_tag( 'a' );
					$url = $tag->get_attribute( 'href' );
					$label = wp_strip_all_tags( $match[0] );
					if ( is_string( $url ) && preg_match( '~^https?://[^\s)<>]+$~iD', $url ) && '' !== $label && false === strpos( $label, ']' ) && ! preg_match( '~<(?:img|br|b|strong)\b~i', $match[0] ) ) {
						return '[' . $label . '](' . esc_html( $url ) . ')';
					}
					return $match[0];
				}, $value );
			}
			if ( preg_match( '/<a\b/i', $value ) ) {
				$loss[] = __( 'Links keep their labels but lose their destinations.', 'meiku-charts' );
			}
			if ( preg_match( '/<img\b/i', $value ) ) {
				$loss[] = __( 'Images are omitted.', 'meiku-charts' );
			}
			if ( preg_match( '/<br\b/i', $value ) ) {
				$loss[] = __( 'Line breaks become spaces.', 'meiku-charts' );
			}
			if ( preg_match( '/<(?!\/?(?:a|img|br)\b)\/?[a-z]/i', $value ) ) {
				$loss[] = __( 'Text formatting becomes plain text.', 'meiku-charts' );
			}
			$values[] = html_entity_decode( wp_strip_all_tags( preg_replace( '/<br\b[^>]*>/i', ' ', $value ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		$rows[] = $values;
	}
	if ( ! empty( $options['table_head'] ) ) {
		$columns = array_shift( $rows );
	} else {
		$columns = array_fill( 0, count( $rows[0] ?? array() ), '' );
	}
	foreach ( (array) $columns as $i => $name ) {
		if ( '' === trim( $name ) ) {
			/* translators: %d: One-based column number. */
			$columns[ $i ] = sprintf( __( 'Column %d', 'meiku-charts' ), $i + 1 );
		}
	}
	if ( ! $columns || ! $rows ) {
		$result['reason'] = __( 'Add at least one visible data row and column.', 'meiku-charts' );
		return $result;
	}
	$opts = array();
	if ( ! empty( $options['use_datatables'] ) ) {
		if ( ! empty( $options['datatables_sort'] ) ) {
			$opts['sort'] = array( 'column' => 0, 'dir' => 'asc' );
			$result['gets'][] = __( 'sorting', 'meiku-charts' );
		}
		if ( ! empty( $options['datatables_filter'] ) ) {
			$opts['search'] = true;
			$result['gets'][] = __( 'search', 'meiku-charts' );
		}
		if ( ! empty( $options['datatables_paginate'] ) ) {
			$opts['pageSize'] = max( 5, min( 1000, (int) ( $options['datatables_paginate_entries'] ?? 10 ) ) );
			$result['gets'][] = __( 'pagination', 'meiku-charts' );
		}
	}
	$result['spec'] = array( 'type' => 'table', 'title' => $title, 'data' => array( 'columns' => $columns, 'rows' => $rows ) );
	if ( $opts ) {
		$result['spec']['options'] = $opts;
	}
	$result['loss'] = array_values( array_unique( $loss ) );
	if ( strlen( wp_json_encode( $result['spec'] ) ) > 524288 ) {
		$result['reason'] = __( 'This chart is too large for one block (512 KB max).', 'meiku-charts' );
		$result['spec'] = null;
	}
	return $result;
}
