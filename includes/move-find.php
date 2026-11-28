<?php
/** Locate supported placements and retain byte offsets for exact replacement. */
defined( 'ABSPATH' ) || exit;

function meiku_charts_move_html( $html, $title ) {
	$blocked = array( 'title' => $title, 'rows' => 0, 'columns' => 0, 'spec' => null, 'loss' => array(), 'gets' => array(),
		'reason' => __( 'This layout cannot be read safely. Export it as CSV.', 'meiku-charts' ) );
	if ( ! class_exists( 'DOMDocument' ) ) {
		return $blocked;
	}
	$dom = new DOMDocument();
	$dom->loadHTML( '<meta charset="utf-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	$tables = $dom->getElementsByTagName( 'table' );
	if ( 1 !== $tables->length ) {
		return $blocked;
	}
	$table = $tables->item( 0 );
	$data = array();
	$occupied = array();
	$head = 0;
	$has_thead = $table->getElementsByTagName( 'thead' )->length > 0;
	$ordered = array();
	$foot = array();
	foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
		if ( 'tfoot' === $tr->parentNode->nodeName ) {
			$foot[] = $tr;
		} else {
			$ordered[] = $tr;
		}
	}
	foreach ( array_merge( $ordered, $foot ) as $r => $tr ) {
		$row = array();
		$c = 0;
		$all_headers = true;
		$has_group = false;
		foreach ( $tr->childNodes as $cell ) {
			if ( ! in_array( $cell->nodeName, array( 'td', 'th' ), true ) ) {
				continue;
			}
			while ( isset( $occupied[ $c ] ) && $occupied[ $c ] > $r ) {
				$row[] = '#rowspan#';
				++$c;
			}
			$column_header = 'columnheader' === $cell->getAttribute( 'role' ) || 'th' === $cell->nodeName;
			$all_headers = $all_headers && $column_header && ! in_array( $cell->getAttribute( 'scope' ), array( 'row', 'rowgroup' ), true );
			$has_group = $has_group || (int) $cell->getAttribute( 'colspan' ) > 1;
			$value = '';
			foreach ( $cell->childNodes as $node ) {
				$value .= $dom->saveHTML( $node );
			}
			$span = min( 1000, max( 1, (int) $cell->getAttribute( 'colspan' ) ) );
			for ( $j = 0; $j < $span; ++$j, ++$c ) {
				$row[] = $j ? '#colspan#' : $value;
				$occupied[ $c ] = $r + max( 1, (int) $cell->getAttribute( 'rowspan' ) );
			}
		}
		while ( isset( $occupied[ $c ] ) && $occupied[ $c ] > $r ) {
			$row[] = '#rowspan#';
			++$c;
		}
		if ( $head === $r && $row && 'tfoot' !== $tr->parentNode->nodeName && ( 'thead' === $tr->parentNode->nodeName || ( ! $has_thead && ( $all_headers || $has_group ) ) ) ) {
			++$head;
		}
		$data[] = $row;
	}
	$captions = $table->getElementsByTagName( 'caption' );
	return meiku_charts_move_convert( $captions->length ? sanitize_text_field( $captions->item( 0 )->textContent ) : sanitize_text_field( $title ), $data,
		array( 'table_head' => $head, 'table_foot' => $table->getElementsByTagName( 'tfoot' )->length,
			'extra_css_classes' => $table->getAttribute( 'class' ) . $table->getAttribute( 'style' ) . ( preg_match( '/<(?:td|th|tr|figure)\b[^>]*\s(?:style|class)=/i', str_replace( 'class="wp-block-table"', '', $html ) ) ? 'layout' : '' ) ), array() );
}

function meiku_charts_move_placements( $post ) {
	$text = $post->post_content;
	$items = array();
	$occurrences = array();
	$parser = new WP_Block_Parser();
	$parser->document = $text;
	$parser->offset = 0;
	$stack = array();
	$last = 0;
	$add = static function ( $start, $len, $id, $html, $overrides = false ) use ( &$items, &$occurrences, $post, $text ) {
		$digest = hash( 'sha256', $html );
		$occurrences[ $digest ] = 1 + ( $occurrences[ $digest ] ?? 0 );
		$key = '' !== $id ? 's:' . $id : 'p:' . $post->ID . ':' . $digest . ':' . $occurrences[ $digest ];
		if ( $overrides ) {
			$key .= ':' . $post->ID . ':' . $start;
		}
		$items[] = array( 'overrides' => $overrides, 'key' => $key, 'start' => $start, 'length' => $len, 'html' => $html, 'id' => $id,
			'hash' => hash( 'sha256', substr( $text, $start, $len ) ) );
	};
	$shortcode = static function ( $raw, $start, $length ) use ( $add ) {
		if ( ! preg_match( '/^\[(table|ninja_tables)\s+([^\]]+)\]$/iD', $raw, $match ) ) {
			return;
		}
		$attrs = shortcode_parse_atts( trim( $match[2], " /\t\n\r" ) );
		if ( isset( $attrs['id'] ) && preg_match( '/^[a-zA-Z0-9_-]+$/D', $attrs['id'] ) ) {
			$id = 'ninja_tables' === strtolower( $match[1] ) ? 'n:' . $attrs['id'] : $attrs['id'];
			$add( $start, $length, $id, '', 1 !== count( $attrs ) );
		}
	};
	$classic = static function ( $part, $base ) use ( $add, $shortcode ) {
		// Ignore comments, examples, and existing Meiku fallbacks.
		$pattern = '~<!--.*?-->(*SKIP)(*F)|<(pre|code|script|style|live-chart)\b[^>]*>.*?</\1\s*>(*SKIP)(*F)|<table\b[^>]*>.*?</table\s*>|<(?:\"[^\"]*\"|\'[^\']*\'|[^\'\"<>])+>(*SKIP)(*F)|(?<!\[)\[(?:table|ninja_tables)\s+[^\]]+\](?!\])~is';
		preg_match_all( $pattern, $part, $matches, PREG_OFFSET_CAPTURE );
		foreach ( $matches[0] as $match ) {
			list( $raw, $offset ) = $match;
			if ( '<' === $raw[0] ) {
				$add( $base + $offset, strlen( $raw ), '', $raw );
			} else {
				$shortcode( $raw, $base + $offset, strlen( $raw ) );
			}
		}
	};
	while ( true ) {
		list( $type, $name, $attrs, $start, $length ) = $parser->next_token();
		if ( ! $stack ) {
			$classic( substr( $text, $last, null === $start ? strlen( $text ) : $start - $last ), $last );
		}
		if ( 'no-more-tokens' === $type ) {
			break;
		}
		$last = $start + $length;
		$parser->offset = $last;
		if ( 'block-opener' === $type ) {
			$stack[] = array( $name, $start, $last );
		} elseif ( 'void-block' === $type && 'tablepress/table' === $name && ! empty( $attrs['id'] ) ) {
			$add( $start, $length, (string) $attrs['id'], '', ! empty( $attrs['parameters'] ) );
		} elseif ( 'block-closer' === $type && $stack ) {
			list( $open, $begin, $inside ) = array_pop( $stack );
			if ( $open !== $name ) {
				continue;
			}
			$raw = substr( $text, $inside, $start - $inside );
			if ( 'core/table' === $name || ( in_array( $name, array( 'core/html', 'core/freeform' ), true ) && preg_match( '~^\s*<table\b.*</table>\s*$~isD', $raw ) ) ) {
				$add( $begin, $last - $begin, '', $raw );
			} elseif ( in_array( $name, array( 'core/shortcode', 'core/paragraph' ), true ) ) {
				$shortcode( trim( preg_replace( '~^\s*<p>|</p>\s*$~i', '', $raw ) ), $begin, $last - $begin );
			}
		}
	}
	return $items;
}
