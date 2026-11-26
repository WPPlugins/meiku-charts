<?php
/** Bounded numeric spreadsheet expressions for offline migrations. */
defined( 'ABSPATH' ) || exit;

final class Meiku_Charts_Move_Formulas {
	private $data;
	private $cache = array();
	private $active = array();
	private $tokens = array();
	private $index = 0;
	private $work = 0;

	public function __construct( $data ) {
		$this->data = $data;
	}

	public function value( $r, $c ) {
		$key = $r . ':' . $c;
		$value = $this->data[ $r ][ $c ] ?? '';
		if ( ! is_string( $value ) || '=' !== substr( ltrim( $value ), 0, 1 ) ) {
			return $value;
		}
		if ( array_key_exists( $key, $this->cache ) ) {
			return $this->cache[ $key ];
		}
		if ( isset( $this->active[ $key ] ) || count( $this->active ) >= 64 ) {
			throw new UnexpectedValueException();
		}
		$this->active[ $key ] = true;
		$saved = array( $this->tokens, $this->index );
		try {
			$text = substr( trim( $value ), 1 );
			if ( strlen( $text ) > 4096 ) {
				throw new UnexpectedValueException();
			}
			preg_match_all( '/\s+|\$?[A-Z]+\$?[1-9][0-9]*|[A-Z]+|(?:\d+(?:\.\d*)?|\.\d+)(?:E[+-]?\d+)?|./is', $text, $parts );
			$this->tokens = preg_grep( '/\S/', $parts[0] );
			$this->tokens = array_values( $this->tokens );
			$this->index = 0;
			$result = $this->expression( 0, 0 );
			if ( null !== $this->peek() || ! is_finite( $result ) ) {
				throw new UnexpectedValueException();
			}
			$this->cache[ $key ] = $result;
			return $result;
		} finally {
			unset( $this->active[ $key ] );
			list( $this->tokens, $this->index ) = $saved;
		}
	}

	private function peek() {
		return $this->tokens[ $this->index ] ?? null;
	}

	private function take( $token ) {
		if ( $token === $this->peek() ) {
			++$this->index;
			return true;
		}
		return false;
	}

	private function address( $token ) {
		if ( ! preg_match( '/^\$?([A-Z]{1,3})\$?([1-9]\d{0,6})$/iD', (string) $token, $m ) ) {
			return null;
		}
		$column = 0;
		foreach ( str_split( strtoupper( $m[1] ) ) as $letter ) {
			$column = 26 * $column + ord( $letter ) - 64;
		}
		return array( (int) $m[2] - 1, $column - 1 );
	}

	private function expression( $minimum, $depth ) {
		if ( $depth > 64 || ++$this->work > 2000000 ) {
			throw new UnexpectedValueException();
		}
		$token = $this->tokens[ $this->index++ ] ?? '';
		$cell = $this->address( $token );
		if ( is_numeric( $token ) ) {
			$value = (float) $token;
		} elseif ( $cell ) {
			$value = $this->value( ...$cell );
			if ( '' === $value || null === $value ) {
				$value = 0;
			}
			if ( ! is_numeric( $value ) ) {
				throw new UnexpectedValueException();
			}
			$value = (float) $value;
		} elseif ( '+' === $token || '-' === $token ) {
			$value = ( '-' === $token ? -1 : 1 ) * $this->expression( 3, $depth + 1 );
		} elseif ( '(' === $token ) {
			$value = $this->expression( 0, $depth + 1 );
			if ( ! $this->take( ')' ) ) {
				throw new UnexpectedValueException();
			}
		} else {
			$value = $this->aggregate( strtoupper( $token ), $depth + 1 );
		}
		$precedence = array( '+' => 1, '-' => 1, '*' => 2, '/' => 2 );
		while ( isset( $precedence[ $this->peek() ] ) && $precedence[ $this->peek() ] >= $minimum ) {
			$op = $this->tokens[ $this->index++ ];
			$rhs = $this->expression( $precedence[ $op ] + 1, $depth + 1 );
			switch ( $op ) {
				case '+': $value += $rhs; break;
				case '-': $value -= $rhs; break;
				case '*': $value *= $rhs; break;
				case '/':
					if ( 0.0 === (float) $rhs ) {
						throw new UnexpectedValueException();
					}
					$value /= $rhs;
					break;
			}
		}
		return $value;
	}

	private function aggregate( $name, $depth ) {
		if ( ! in_array( $name, array( 'SUM', 'AVERAGE', 'MIN', 'MAX', 'COUNT', 'ROUND' ), true ) || ! $this->take( '(' ) ) {
			throw new UnexpectedValueException();
		}
		$args = array();
		do {
			$start = $this->address( $this->peek() );
			if ( $start && ':' === ( $this->tokens[ $this->index + 1 ] ?? '' ) ) {
				$this->index += 2;
				$end = $this->address( $this->tokens[ $this->index++ ] ?? '' );
				if ( ! $end || 'ROUND' === $name ) {
					throw new UnexpectedValueException();
				}
				for ( $r = min( $start[0], $end[0] ); $r <= max( $start[0], $end[0] ); ++$r ) {
					for ( $c = min( $start[1], $end[1] ); $c <= max( $start[1], $end[1] ); ++$c ) {
						if ( ++$this->work > 2000000 || count( $args ) >= 100000 ) {
							throw new UnexpectedValueException();
						}
						$v = $this->value( $r, $c );
						if ( is_numeric( $v ) ) {
							$args[] = (float) $v;
						}
					}
				}
			} else {
				$args[] = $this->expression( 0, $depth );
			}
		} while ( $this->take( ',' ) );
		if ( ! $this->take( ')' ) ) {
			throw new UnexpectedValueException();
		}
		switch ( $name ) {
			case 'SUM': return array_sum( $args );
			case 'COUNT': return count( $args );
			case 'MIN': return $args ? min( $args ) : 0;
			case 'MAX': return $args ? max( $args ) : 0;
			case 'AVERAGE':
				if ( $args ) {
					return array_sum( $args ) / count( $args );
				}
				break;
			case 'ROUND':
				if ( count( $args ) <= 2 ) {
					return round( $args[0], (int) ( $args[1] ?? 0 ) );
				}
		}
		throw new UnexpectedValueException();
	}
}
