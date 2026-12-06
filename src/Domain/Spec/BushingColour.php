<?php
/**
 * The colours a truck's bushings are sold in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use function is_string;
use function strtolower;
use function trim;

/**
 * The spec `bushing_colour`, a choice no fit rule reads: the 3D view draws a truck's bushings in it (M18's plan, the
 * public API; m18-notes, 3D realism 2; D-2011). It is a class of its own, not a case of `SpecKey`: 1.7.0 loads that
 * enum before an update swaps the files, so a case new on it is a constant the request's copy lacks (D-1351, D-2000).
 * It is kept in the part's `_cbuild_specs` with the rest, which every release since 0.3.0 keeps whole, and is not
 * indexed. The values are what the spec holds, so they are public API and never renamed in place.
 *
 * @since 1.8.0
 */
enum BushingColour: string {

	case Black  = 'black';
	case White  = 'white';
	case Grey   = 'grey';
	case Red    = 'red';
	case Orange = 'orange';
	case Yellow = 'yellow';
	case Green  = 'green';
	case Blue   = 'blue';
	case Purple = 'purple';
	case Pink   = 'pink';

	/**
	 * The spec's key, in `_cbuild_specs`, the CSV's heading and the Part specs panel's field.
	 *
	 * @since 1.8.0
	 */
	public const string KEY = 'bushing_colour';

	/**
	 * The colour a value names, whatever its case and the spaces around it, or none.
	 *
	 * @since 1.8.0
	 *
	 * @param string $text The value as typed or stored.
	 */
	public static function read( string $text ): ?self {
		return self::tryFrom( strtolower( trim( $text ) ) );
	}

	/**
	 * A part's colour from its stored fields, or, where they name none it reads, its parent's: a variation left blank
	 * takes its product's, as its other specs do.
	 *
	 * @since 1.8.0
	 *
	 * @param array<string, string> $own       The part's own fields.
	 * @param array<string, string> $inherited Its parent's, or none.
	 */
	public static function of( array $own, array $inherited = array() ): ?self {
		$mine = $own[ self::KEY ] ?? null;
		$read = is_string( $mine ) ? self::read( $mine ) : null;
		if ( null !== $read ) {
			return $read;
		}
		$theirs = $inherited[ self::KEY ] ?? null;
		return is_string( $theirs ) ? self::read( $theirs ) : null;
	}
}
