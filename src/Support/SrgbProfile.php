<?php
/**
 * An sRGB ICC profile, made in code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use function array_map;
use function count;
use function pack;
use function range;
use function round;
use function str_repeat;
use function strlen;
use function substr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sRGB profile a graphic's pixels are turned to before its own profile is stripped (spec review S4, D-2237): an ICC
 * version 2 display profile with sRGB's primaries adapted to D50 (Bradford), D50 as its white, and sRGB's curve as a
 * table of 1,024 points. Made here rather than shipped as a file, so the plugin carries no profile it did not write.
 * Through ImageMagick it turns a Display P3 colour to within a hundredth of a per cent of what the sRGB profile macOS
 * ships gives (D-2237).
 *
 * @since 1.9.0
 */
final class SrgbProfile {

	/**
	 * The profile's bytes.
	 *
	 * @since 1.9.0
	 */
	public static function bytes(): string {
		$curve  = self::curve();
		$tags   = array(
			array( 'desc', self::description( 'sRGB' ) ),
			array( 'cprt', 'text' . str_repeat( "\0", 4 ) . "No copyright, use freely\0" ),
			array( 'wtpt', self::xyz( 0.9642, 1.0, 0.8249 ) ),
			array( 'rXYZ', self::xyz( 0.4360747, 0.2225045, 0.0139322 ) ),
			array( 'gXYZ', self::xyz( 0.3850649, 0.7168786, 0.0971045 ) ),
			array( 'bXYZ', self::xyz( 0.1430804, 0.0606169, 0.7141733 ) ),
			array( 'rTRC', $curve ),
		);
		$offset = 128 + 4 + 12 * ( count( $tags ) + 2 );
		$table  = '';
		$data   = '';
		foreach ( $tags as list( $signature, $bytes ) ) {
			$table .= $signature . pack( 'NN', $offset + strlen( $data ), strlen( $bytes ) );
			$data  .= self::aligned( $bytes );
		}
		// The green and blue curves are the red's, one table the three tags point to.
		$red    = substr( $table, -8 );
		$table .= 'gTRC' . $red . 'bTRC' . $red;
		$body   = pack( 'N', count( $tags ) + 2 ) . $table . $data;
		return self::header( 128 + strlen( $body ) ) . $body;
	}

	/**
	 * The profile's header: its size, version 2.1, a display's RGB profile to XYZ, its date and D50.
	 *
	 * @param int $size The whole profile's size, in bytes.
	 */
	private static function header( int $size ): string {
		return pack( 'NNN', $size, 0, 0x02100000 ) . 'mntrRGB XYZ ' . pack( 'n6', 2026, 12, 7, 0, 0, 0 ) . 'acsp'
			. str_repeat( "\0", 28 ) . self::fixed( 0.9642 ) . self::fixed( 1.0 ) . self::fixed( 0.8249 ) . str_repeat( "\0", 48 );
	}

	/**
	 * A description tag: its ASCII text, and no Unicode or ScriptCode text.
	 *
	 * @param string $text The text.
	 */
	private static function description( string $text ): string {
		return 'desc' . str_repeat( "\0", 4 ) . pack( 'N', strlen( $text ) + 1 ) . $text . str_repeat( "\0", 79 );
	}

	/**
	 * An XYZ tag.
	 *
	 * @param float $x X.
	 * @param float $y Y.
	 * @param float $z Z.
	 */
	private static function xyz( float $x, float $y, float $z ): string {
		return 'XYZ ' . str_repeat( "\0", 4 ) . self::fixed( $x ) . self::fixed( $y ) . self::fixed( $z );
	}

	/**
	 * A number as ICC's s15Fixed16.
	 *
	 * @param float $value The number.
	 */
	private static function fixed( float $value ): string {
		return pack( 'N', (int) round( $value * 65536 ) );
	}

	/**
	 * The sRGB curve, from the encoded value to the linear light, at 1,024 points.
	 */
	private static function curve(): string {
		$points = array_map(
			static function ( int $point ): int {
				$x = $point / 1023;
				return (int) round( 65535 * ( $x <= 0.04045 ? $x / 12.92 : ( ( $x + 0.055 ) / 1.055 ) ** 2.4 ) );
			},
			range( 0, 1023 )
		);
		return 'curv' . str_repeat( "\0", 4 ) . pack( 'N', 1024 ) . pack( 'n*', ...$points );
	}

	/**
	 * A tag's bytes, padded to the next four.
	 *
	 * @param string $bytes The bytes.
	 */
	private static function aligned( string $bytes ): string {
		return $bytes . str_repeat( "\0", ( 4 - strlen( $bytes ) % 4 ) % 4 );
	}
}
