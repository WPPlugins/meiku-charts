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
		return ( $symbols[ $format ] ?? '' ) . (string) $cell . ( 'percent' === $format ? '%' : '' );
	}
	return is_string( $cell ) ? $cell : '';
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
	if ( 'table' === $spec->type && is_array( $data->columns ?? null ) && is_array( $data->rows ?? null ) ) {
		$columns = $data->columns;
		$rows    = $data->rows;
	} elseif ( is_array( $data->labels ?? null ) && is_array( $data->series ?? null ) ) {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public chart spec property.
		$columns = array( $spec->options->xTitle ?? $spec->xTitle ?? __( 'Label', 'meiku-charts' ) );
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
	} else {
		return '';
	}
	$columns = array_slice( $columns, 0, 13 );
	$title   = is_string( $spec->title ?? null ) ? '<caption>' . esc_html( $spec->title ) . '</caption>' : '';
	$html    = ( $preview ? '<table data-live-chart-fallback slot="fallback">' : '<table>' ) . $title . '<thead><tr>';
	foreach ( $columns as $column ) {
		$name  = is_string( $column ) ? $column : ( $column->name ?? '' );
		$html .= '<th scope="col">' . esc_html( is_string( $name ) ? $name : '' ) . '</th>';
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
			$html  .= '<td>' . esc_html( $cell ) . '</td>';
		}
		$html .= '</tr>';
	}
	return $html . '</tbody></table>';
}
