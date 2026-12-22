<?php
/**
 * The colour the 3D view draws a truck's bushings in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;

/**
 * The trucks' bushings in the colour their `bushing_colour` spec names, as urethane of that colour looks (m18-notes, 3D
 * realism 2; D-2011), and none where the trucks name none, so the view keeps its usual one. The browser decides
 * nothing.
 *
 * @since 1.8.0
 */
final class Bushings {

	/**
	 * Each colour's shade, `#rrggbb`: urethane's, a little short of the paint's pure colour.
	 */
	private const array SHADES = array(
		'black'  => '#2b2b2e',
		'white'  => '#eeeae0',
		'grey'   => '#8a8d91',
		'red'    => '#c8312f',
		'orange' => '#e5762a',
		'yellow' => '#e8c62f',
		'green'  => '#3f9b4a',
		'blue'   => '#2f6cc8',
		'purple' => '#7a4bb0',
		'pink'   => '#e27aa8',
	);

	/**
	 * A colour's shade. Private from 1.13.0: `of()` reads it, and no release reached it from another class; the update
	 * checks hold that (the 1.13.0 release audit's DOM-20, D-1610, D-3879).
	 *
	 * @param BushingColour $colour The colour.
	 */
	private static function color( BushingColour $colour ): string {
		return self::SHADES[ $colour->value ];
	}

	/**
	 * The scene's bushings for trucks with these stored fields: their shade, or null.
	 *
	 * @since 1.8.0
	 *
	 * @param array<string, string> $own       The trucks' own fields.
	 * @param array<string, string> $inherited Their parent's, for a variation.
	 * @return array{color: string|null}
	 */
	public static function of( array $own, array $inherited = array() ): array {
		$colour = BushingColour::of( $own, $inherited );
		return array( 'color' => null === $colour ? null : self::color( $colour ) );
	}
}
