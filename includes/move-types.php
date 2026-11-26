<?php
/** Apply reviewed column types to the source read again under the migration lock. */
defined( 'ABSPATH' ) || exit;

function meiku_charts_move_typed_number( $raw, $locale ) {
	$value = trim( str_replace( array( '−', "\xc2\xa0", "\xe2\x80\xaf" ), array( '-', ' ', ' ' ), $raw ) );
	$negative = preg_match( '/^\((.*)\)$/D', $value, $match );
	if ( $negative ) {
		$value = $match[1];
	}
	$value = trim( preg_replace( '/[$€£₽%]/u', '', $value ) );
	$value = str_replace( ' ', '', $value );
	$comma = preg_match( '/^(de|ru)(?:[-_]|$)|^es(?![-_](?:419|BR|BZ|CU|DO|GT|HN|MX|NI|PA|PE|PR|SV|US)(?:[-_]|$))/i', $locale );
	if ( false !== strpos( $value, ',' ) && false !== strpos( $value, '.' ) ) {
		if ( strrpos( $value, ',' ) > strrpos( $value, '.' ) ) {
			$value = str_replace( array( '.', ',' ), array( '', '.' ), $value );
		} else {
			$value = str_replace( ',', '', $value );
		}
	} elseif ( preg_match( '/^[+-]?\d{1,3}(,\d{3})+$/D', $value ) && ( ! $comma || substr_count( $value, ',' ) > 1 ) ) {
		$value = str_replace( ',', '', $value );
	} elseif ( $comma && preg_match( '/^[+-]?\d{1,3}(\.\d{3})+$/D', $value ) ) {
		$value = str_replace( '.', '', $value );
	} else {
		$value = str_replace( ',', '.', $value );
	}
	if ( ! preg_match( '/^[+-]?\d+(?:\.\d+)?$/D', $value ) || ! is_finite( (float) $value ) ) {
		return false;
	}
	return ( $negative ? -1 : 1 ) * (float) $value;
}

function meiku_charts_move_currency( $text ) {
	$wrapped = preg_match( '/^\(([^()]+)\)$/D', $text, $accounting );
	if ( $wrapped ) {
		$text = trim( $accounting[1] );
	}
	$prefix = '/^([+−-]?)([A-Z]{1,3}\p{Sc}|\p{Sc}|[A-Z]{3})([\s\x{202f}]*)([+−-]?\d[\d.,\s]*)$/uD';
	$suffix = '/^([+−-]?\d[\d.,\s]*?)([\s\x{202f}]*)([A-Z]{1,3}\p{Sc}|\p{Sc}|[A-Z]{3})$/uD';
	if ( preg_match( $prefix, $text, $m ) ) {
		return array( $wrapped ? '(' . $m[1] . $m[4] . ')' : $m[1] . $m[4], array( $m[2] . $m[3], '' ) );
	}
	if ( preg_match( $suffix, $text, $m ) ) {
		return array( $wrapped ? '(' . $m[1] . ')' : $m[1], array( '', $m[2] . $m[3] ) );
	}
	return null;
}

function meiku_charts_move_typed_cell( $raw, $plan, $locale ) {
	$text = trim( $raw );
	if ( '' === $text ) {
		return null;
	}
	if ( is_array( $plan['statuses'] ?? null ) && isset( $plan['statuses'][ $text ] ) ) {
		$status = $plan['statuses'][ $text ];
		if ( 'status' !== $plan['type'] ) {
			return 'na' === $status ? null : false;
		}
		if ( ! in_array( $status, array( 'yes', 'no', 'na', 'partial', 'unknown' ), true ) ) {
			return false;
		}
		if ( preg_match( '/^(.+?)\s*\[([^\]]+)\]$/uD', $text, $m ) ) {
			return array( 'status' => $status, 'label' => trim( $m[1] ), 'note' => trim( $m[2] ) );
		}
		return array( 'status' => $status, 'label' => $text );
	}
	if ( 'currency' === $plan['type'] && 0 === strpos( $plan['format'] ?? '', 'affix:' ) ) {
		$currency = meiku_charts_move_currency( $text );
		if ( ! $currency || json_decode( substr( $plan['format'], 6 ), true ) !== $currency[1] ) {
			return false;
		}
		$text = $currency[0];
	}
	if ( 'date' === $plan['type'] ) {
		if ( preg_match( '~^(\d{4})([-/])(\d{1,2})\2(\d{1,2})$~D', $text, $m ) ) {
			list( $year, $month, $day ) = array( $m[1], $m[3], $m[4] );
		} elseif ( preg_match( '~^(\d{1,2})([./-])(\d{1,2})\2(\d{4})$~D', $text, $m ) ) {
			list( $year, $month, $day ) = array( $m[4], $m[3], $m[1] );
			if ( '.' !== $m[2] && $month > 12 ) {
				list( $month, $day ) = array( $day, $month );
			}
		} else {
			return false;
		}
		return checkdate( (int) $month, (int) $day, (int) $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : false;
	}
	return 'status' === $plan['type'] ? false : meiku_charts_move_typed_number( $text, $locale );
}

function meiku_charts_move_style( $spec, $plans ) {
	if ( ! is_array( $plans ) ) {
		return $spec;
	}
	foreach ( $spec['data']['columns'] as $c => $name ) {
		$plan = $plans[ $c ] ?? array();
		$type = $plan['type'] ?? 'text';
		if ( ! in_array( $type, array( 'currency', 'percent', 'date', 'number', 'status' ), true ) ) {
			continue;
		}
		if ( 'currency' === $type && ! is_string( $plan['format'] ?? null ) ) {
			continue;
		}
		$values = array();
		foreach ( $spec['data']['rows'] as $row ) {
			$value = meiku_charts_move_typed_cell( $row[ $c ], $plan, get_user_locale() );
			if ( false === $value ) {
				continue 2;
			}
			$values[] = $value;
		}
		$column = array( 'name' => $name, 'kind' => 'date' === $type ? 'text' : ( 'status' === $type ? 'status' : 'number' ) );
		if ( 'date' === $type ) {
			$spec['options']['table']['dates'][] = array( 'column' => $c, 'show' => 'medium' );
		} elseif ( 'percent' === $type ) {
			$column['format'] = 'percent';
		} elseif ( 'currency' === $type && 0 === strpos( $plan['format'] ?? '', 'affix:' ) && array_filter( $values, 'is_numeric' ) ) {
			$column['format'] = 'affix:' . wp_json_encode( json_decode( substr( $plan['format'], 6 ), true ), JSON_UNESCAPED_UNICODE );
		} elseif ( 'currency' === $type && in_array( $plan['format'] ?? '', array( 'currency:USD', 'currency:EUR', 'currency:GBP', 'currency:RUB' ), true ) ) {
			$column['format'] = $plan['format'];
		}
		$spec['data']['columns'][ $c ] = $column;
		foreach ( $values as $r => $value ) {
			$spec['data']['rows'][ $r ][ $c ] = $value;
		}
	}
	return $spec;
}

