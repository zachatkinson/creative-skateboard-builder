<?php
/**
 * A rider's height as words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightChart;
use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightRow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A row of the chart by height, as its button and its line say it (#381, D-3886): in feet and inches, as the deck
 * buying guide writes it, and in centimetres beside: "5′3″ to 5′8″ (160 cm to 173 cm)", "6′ (183 cm) and over".
 *
 * @since 1.13.0
 */
final class HeightWords {

	/**
	 * A row's heights.
	 *
	 * @since 1.13.0
	 *
	 * @param HeightRow $row The row.
	 */
	public static function row( HeightRow $row ): string {
		$from = $row->from;
		$to   = $row->to;
		if ( null === $from ) {
			/* translators: %s: a height, such as 5′3″ (160 cm). */
			return sprintf( __( '%s and under', 'creative-skateboard-builder' ), self::both( (int) $to ) );
		}
		if ( null === $to ) {
			/* translators: %s: a height, such as 6′ (183 cm). */
			return sprintf( __( '%s and over', 'creative-skateboard-builder' ), self::both( $from ) );
		}
		return self::paired( RangeWords::of( self::feet( $from ), self::feet( $to ) ), RangeWords::of( self::centimetres( $from ), self::centimetres( $to ) ) );
	}

	/**
	 * A height in feet and inches, then in centimetres: "5′3″ (160 cm)".
	 *
	 * @param int $inches The height, in inches.
	 */
	private static function both( int $inches ): string {
		return self::paired( self::feet( $inches ), self::centimetres( $inches ) );
	}

	/**
	 * A height, or a range of heights, in feet and inches, then in centimetres.
	 *
	 * @param string $feet        In feet and inches.
	 * @param string $centimetres In centimetres.
	 */
	private static function paired( string $feet, string $centimetres ): string {
		/* translators: 1: a height, or a range of heights, in feet and inches, such as 5′3″ to 5′8″. 2: the same in centimetres, such as 160 cm to 173 cm. */
		return sprintf( _x( '%1$s (%2$s)', 'a height in feet and inches, then in centimetres', 'creative-skateboard-builder' ), $feet, $centimetres );
	}

	/**
	 * A height in feet and inches: "5′3″", or "6′" for whole feet.
	 *
	 * @param int $inches The height, in inches.
	 */
	private static function feet( int $inches ): string {
		$feet = intdiv( $inches, 12 );
		$left = $inches % 12;
		if ( 0 === $left ) {
			/* translators: %s: a height in whole feet, such as 6. The prime is the foot sign. */
			return sprintf( _x( '%s′', 'a height in whole feet', 'creative-skateboard-builder' ), PlainNumber::of( $feet ) );
		}
		/* translators: 1: the feet of a height, such as 5. 2: its inches, such as 3. The prime is the foot sign, the double prime the inch sign. */
		return sprintf( _x( '%1$s′%2$s″', 'a height in feet and inches', 'creative-skateboard-builder' ), PlainNumber::of( $feet ), PlainNumber::of( $left ) );
	}

	/**
	 * A height in whole centimetres: "160 cm".
	 *
	 * @param int $inches The height, in inches.
	 */
	private static function centimetres( int $inches ): string {
		/* translators: %s: a height in whole centimetres, such as 160. The space before cm is a no-break space, written as itself. */
		return sprintf( _x( '%s cm', 'a height in centimetres', 'creative-skateboard-builder' ), PlainNumber::of( HeightChart::centimetres( $inches ) ) );
	}
}
