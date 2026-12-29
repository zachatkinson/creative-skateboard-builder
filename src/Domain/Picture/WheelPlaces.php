<?php
/**
 * Where a board's four wheels sit, and whether anything hangs under its deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Picture;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;

/**
 * The four wheels' places and their order, the nose's pair first and the left of each pair first, which the picture's
 * layers, the scene's wheels and `PackFaces`' faces all follow; and whether trucks or wheels hang under the deck, which
 * the board reads for its axle and the scene for its height. Each was written in the picture and again in the scene
 * (the 1.14.0 whole read's DOM-25 and DOM-26). A class of its own, as `Board` shipped before 1.14.0 takes no new
 * static method (D-1352).
 *
 * @since 1.14.0
 */
final class WheelPlaces {

	/**
	 * The four wheels' centres, each across the deck's centre line, then along it from its middle, in the board's
	 * units: the nose's pair first and each pair's left first.
	 *
	 * @since 1.14.0
	 *
	 * @param Board $board The board.
	 * @return list<array{int, int}>
	 */
	public static function of( Board $board ): array {
		$side   = WheelSide::of( $board );
		$places = array();
		foreach ( array( $board->out, -$board->out ) as $along ) {
			foreach ( array( -$side, $side ) as $across ) {
				$places[] = array( $across, $along );
			}
		}
		return $places;
	}

	/**
	 * Whether anything hangs under the deck: trucks, or wheels, which ride on trucks whether or not they are picked.
	 *
	 * @since 1.14.0
	 *
	 * @param Part|null $trucks The trucks, when picked.
	 * @param Part|null $wheels The wheels, when picked.
	 */
	public static function hangs( ?Part $trucks, ?Part $wheels ): bool {
		return null !== $trucks || null !== $wheels;
	}
}
