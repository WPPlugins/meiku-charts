<?php
/** Read-only adapters for table migration. */
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/move-formulas.php';

function meiku_charts_move_map() {
	$index = json_decode( (string) get_option( 'tablepress_tables', '{}' ), true );
	return is_array( $index['table_post'] ?? null ) ? $index['table_post'] : array();
}

function meiku_charts_move_source_id( $id ) {
	if ( preg_match( '/^n:([1-9][0-9]*)$/D', $id, $match ) ) {
		return 'ninja-table' === get_post_type( (int) $match[1] ) ? (int) $match[1] : 0;
	}
	return meiku_charts_move_map()[ $id ] ?? 0;
}

/** Read stored values without invoking the source renderer or updating its caches. */
function meiku_charts_move_local_rows( $post, $preview = false ) {
	global $wpdb;
	$provider = get_post_meta( $post->ID, '_ninja_tables_data_provider', true );
	$blocked = meiku_charts_move_convert( $post->post_title, array(), array(), array() );
	if ( ! in_array( $provider, array( '', 'default' ), true ) ) {
		$blocked['reason'] = 'drag_and_drop' === $provider
			? __( 'This visual layout cannot be moved.', 'meiku-charts' )
			: __( 'This table reads from an external source.', 'meiku-charts' );
		return $blocked;
	}
	$columns = get_post_meta( $post->ID, '_ninja_table_columns', true );
	$keys = array();
	$labels = array();
	foreach ( (array) $columns as $column ) {
		if ( empty( $column['key'] ) || 'hidden' === ( $column['breakpoints'] ?? '' ) ) {
			continue;
		}
		$keys[] = $column['key'];
		$labels[] = $column['name'] ?? $column['key'];
	}
	if ( ! $keys ) {
		return $blocked;
	}
	$table = $wpdb->prefix . 'ninja_table_items';
	$settings = get_post_meta( $post->ID, '_ninja_table_settings', true );
	if ( 'datatables' === ( $settings['library'] ?? '' ) || ! empty( $settings['skip_rows'] ) || ! empty( $settings['limit_rows'] )
		|| 'by_column' === ( $settings['sorting_type'] ?? '' ) || apply_filters( 'ninja_tables_public_force_own_only', false, $post->ID ) ) {
		$blocked['reason'] = __( 'This layout cannot be read safely. Export it as CSV.', 'meiku-charts' );
		return $blocked;
	}
	$sorting = $settings['default_sorting'] ?? 'old_first';
	if ( 'new_first' === $sorting ) {
		$values = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE table_id = %d ORDER BY created_at DESC, id DESC', $table, $post->ID ) );
	} elseif ( 'manual_sort' === $sorting ) {
		$values = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE table_id = %d ORDER BY position, id', $table, $post->ID ) );
	} else {
		$values = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE table_id = %d ORDER BY created_at, id', $table, $post->ID ) );
	}
	$data = array( $labels );
	foreach ( $values as $value ) {
		$record = json_decode( $value, true );
		if ( ! is_array( $record ) ) {
			return meiku_charts_move_convert( $post->post_title, array( null ), array(), array() );
		}
		$row = array();
		foreach ( $keys as $key ) {
			$cell = $record[ $key ] ?? '';
			if ( ! is_scalar( $cell ) ) {
				return meiku_charts_move_convert( $post->post_title, array( null ), array(), array() );
			}
			$row[] = (string) $cell;
		}
		$data[] = $row;
	}
	if ( ! $values ) {
		return $blocked;
	}
	if ( $preview ) {
		$html = '<table>';
		foreach ( $data as $index => $row ) {
			$tag = $index ? 'td' : 'th';
			$html .= '<tr>';
			foreach ( $row as $cell ) {
				$html .= '<' . $tag . '>' . wp_kses_post( $cell ) . '</' . $tag . '>';
			}
			$html .= '</tr>';
		}
		return $html . '</table>';
	}
	return meiku_charts_move_convert( $post->post_title, $data, array( 'table_head' => 1, 'extra_css_classes' => ! empty( $settings['extra_css_class'] ) ), array() );
}

/** Read only the registered table post. Never run shortcodes embedded inside cells. */
function meiku_charts_move_source( $id ) {
	$source_id = meiku_charts_move_source_id( $id );
	$post = $source_id ? get_post( $source_id ) : null;
	if ( $post && 'publish' !== $post->post_status && ! current_user_can( 'manage_options' ) && (int) $post->post_author !== get_current_user_id() ) {
		return null;
	}
	if ( $post && 'ninja-table' === $post->post_type && 'trash' !== $post->post_status ) {
		return meiku_charts_move_local_rows( $post );
	}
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
	$title = sanitize_text_field( html_entity_decode( (string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$result = array( 'title' => $title, 'rows' => is_array( $data ) ? count( $data ) : 0, 'columns' => 0, 'loss' => array(), 'gets' => array(), 'spec' => null );
	foreach ( (array) $data as $row ) {
		if ( ! is_array( $row ) ) {
			$result['reason'] = __( 'The rows cannot be read. Export the table as CSV.', 'meiku-charts' );
			return $result;
		}
		$result['columns'] = max( $result['columns'], count( $row ) );
	}
	if ( ! $result['rows'] || ! $result['columns'] ) {
		$result['reason'] = __( 'Add at least one visible data row and column.', 'meiku-charts' );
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
		$offline = new Meiku_Charts_Move_Formulas( $data );
		foreach ( $data as $r => $row ) {
			foreach ( $row as $c => $value ) {
				if ( ! is_string( $value ) || '=' !== substr( ltrim( $value ), 0, 1 ) ) {
					continue;
				}
				try {
					$data[ $r ][ $c ] = $offline->value( $r, $c );
					$loss[] = __( 'Formula results become fixed values.', 'meiku-charts' );
				} catch ( UnexpectedValueException $exception ) {
					preg_match_all( '/([A-Z][A-Z0-9_.]*)\s*\(/i', $value, $names );
					/* translators: %s: Spreadsheet function names or formula. */
					$loss[] = sprintf( __( 'Formula shows as text (%s).', 'meiku-charts' ), $names[1] ? implode( ', ', array_unique( $names[1] ) ) : $value );
				}
			}
		}
	}
	if ( ! empty( $options['table_foot'] ) ) {
		$loss[] = __( 'Footer rows become ordinary rows.', 'meiku-charts' );
	}
	if ( ! empty( $options['extra_css_classes'] ) || ! empty( $options['datatables_custom_commands'] ) ) {
		$loss[] = __( 'Custom styling is lost.', 'meiku-charts' );
	}
	$head_count = (int) ( $options['table_head'] ?? 0 );
	if ( $id ) {
		foreach ( $data as $r => $row ) {
			if ( $r > $head_count || ! in_array( '#colspan#', $row, true ) ) {
				break;
			}
			$head_count = max( $head_count, $r + 1 );
		}
	}
	foreach ( $data as $r => $row ) {
		foreach ( $row as $c => $cell ) {
			if ( in_array( $cell, array( '#colspan#', '#rowspan#', '#span#' ), true ) ) {
				$data[ $r ][ $c ] = '#colspan#' === $cell ? ( $data[ $r ][ $c - 1 ] ?? '' ) : ( $data[ $r - 1 ][ $c ] ?? '' );
				$loss[] = __( 'Merged cells: the value is repeated in each cell.', 'meiku-charts' );
			}
		}
	}
	$rows = array();
	$headers = array();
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
			$value = preg_replace_callback( '~<(sup|sub)\b[^>]*>\s*([0-9]+)\s*</\1>~i', static function ( $m ) {
				$digits = 'sup' === strtolower( $m[1] ) ? '⁰¹²³⁴⁵⁶⁷⁸⁹' : '₀₁₂₃₄₅₆₇₈₉';
				return strtr( $m[2], array_combine( range( 0, 9 ), preg_split( '//u', $digits, -1, PREG_SPLIT_NO_EMPTY ) ) );
			}, $value );
			$caption = '';
			if ( preg_match( '~<figcaption\b[^>]*>(.*?)</figcaption>~is', $value, $caption_match ) ) {
				$caption = trim( wp_strip_all_tags( $caption_match[1] ) );
			}
			$value = preg_replace_callback( '~<img\b(?:"[^"]*"|\'[^\']*\'|[^\'">])*>~is', static function ( $image ) use ( &$loss, $caption ) {
				$tag = new WP_HTML_Tag_Processor( $image[0] );
				$tag->next_tag( 'img' );
				$alt = trim( (string) $tag->get_attribute( 'alt' ) );
				if ( '' === $alt && '' !== $caption ) {
					return esc_html( $caption );
				}
				if ( '' === $alt ) {
					$loss[] = __( 'An image has no alternative text.', 'meiku-charts' );
				}
				return esc_html( $alt );
			}, $value );
			if ( $caption && substr_count( wp_strip_all_tags( $value ), $caption ) > 1 ) {
				$value = preg_replace( '~<figcaption\b[^>]*>.*?</figcaption>~is', '', $value );
			}
			if ( $r >= $head_count ) {
				$value = preg_replace_callback( '~<a\b[^>]*>.*?</a\s*>~is', static function ( $match ) {
					$tag = new WP_HTML_Tag_Processor( $match[0] );
					$tag->next_tag( 'a' );
					$url = $tag->get_attribute( 'href' );
					if ( is_string( $url ) && 0 === strpos( $url, '/' ) ) {
						$url = WP_Http::make_absolute_url( $url, home_url( '/' ) );
					}
					$label = wp_strip_all_tags( $match[0] );
					if ( is_string( $url ) && preg_match( '~^https?://[^\s)<>]+$~iD', $url ) && '' !== $label && false === strpos( $label, ']' ) ) {
						return '[' . $label . '](' . esc_html( $url ) . ')';
					}
					return $match[0];
				}, $value );
			}
			if ( preg_match( '/<a\b/i', $value ) ) {
				$loss[] = __( 'Unsupported links keep their text, but lose their address.', 'meiku-charts' );
			}
			if ( preg_match( '/<(?:br|strong|b|em|i|u|span)\b/i', (string) $cell ) ) {
				$result['formatting'] = true;
			}
			$values[] = html_entity_decode( wp_strip_all_tags( preg_replace( '/<br\b[^>]*>/i', ' ', $value ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		if ( $r < $head_count ) {
			$headers[] = $values;
		} else {
			$rows[] = $values;
		}
	}
	if ( $headers ) {
		$columns = array();
		foreach ( array_keys( $headers[0] ) as $c ) {
			$labels = array_values( array_unique( array_map( 'trim', array_column( $headers, $c ) ) ) );
			$columns[] = trim( implode( ' ', array_filter( $labels, 'strlen' ) ) );
		}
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
	$parts = meiku_charts_move_parts( $result['spec'] );
	if ( ! $parts ) {
		$result['reason'] = __( 'This chart is too large for one block (512 KB max).', 'meiku-charts' );
		$result['spec'] = null;
	} elseif ( count( $parts ) > 1 ) {
		$result['parts'] = $parts;
		$result['spec'] = null;
		/* translators: %d: Number of consecutive tables. */
		$result['loss'][] = sprintf( __( 'Split into %d tables. Each part repeats the headings and the first column.', 'meiku-charts' ), count( $parts ) );
	}
	return $result;
}

/** Tile left-to-right for each row group. Keep each serialized block inside its byte budget. */
function meiku_charts_move_parts( $spec ) {
	$columns = $spec['data']['columns'];
	$rows = $spec['data']['rows'];
	if ( count( $columns ) <= 12 && count( $rows ) <= 1000 && is_string( meiku_charts_validate_spec( wp_json_encode( $spec ) ) ) ) {
		return array( $spec );
	}
	$groups = count( $columns ) > 12 ? array_chunk( array_slice( array_keys( $columns ), 1 ), 11 ) : array( array_slice( array_keys( $columns ), 1 ) );
	$parts = array();
	foreach ( array_chunk( $rows, 1000 ) as $batch ) {
		foreach ( $groups as $group ) {
			array_unshift( $group, 0 );
			$part = $spec;
			$part['options']['search'] = true;
			$part['options']['pageSize'] = 25;
			$part['data']['columns'] = array_map( static function ( $i ) use ( $columns ) { return $columns[ $i ]; }, $group );
			$part['data']['rows'] = array();
			$pending = array( array_map( static function ( $row ) use ( $group ) {
				return array_map( static function ( $i ) use ( $row ) { return $row[ $i ]; }, $group );
			}, $batch ) );
			while ( $pending ) {
				$part['data']['rows'] = array_pop( $pending );
				if ( is_string( meiku_charts_validate_spec( wp_json_encode( $part ) ) ) ) {
					$parts[] = $part;
					continue;
				}
				$n = count( $part['data']['rows'] );
				if ( $n < 2 ) {
					return array();
				}
				$middle = intdiv( $n, 2 );
				$pending[] = array_slice( $part['data']['rows'], $middle );
				$pending[] = array_slice( $part['data']['rows'], 0, $middle );
			}
		}
	}
	return $parts;
}
