<?php
/**
 * How parts arrive on a kit's board.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * How a part arrives on the board, playful the default. `KitLayout::MOTIONS` keeps their values for 1.6.0's callers
 * (the 1.6.0 audit's S1-12, D-1632).
 *
 * @since 1.7.0
 */
enum Motion: string {

	/**
	 * Parts move onto the board: the default.
	 *
	 * @since 1.7.0
	 */
	case Playful = 'playful';

	/**
	 * Parts fade in, for every shopper.
	 *
	 * @since 1.7.0
	 */
	case Subtle = 'subtle';

	/**
	 * Each case's value, in order, the default first: a settings document's field and the route's schema list them.
	 *
	 * @since 1.7.0
	 *
	 * @return non-empty-list<string>
	 */
	public static function values(): array {
		return array( self::Playful->value, self::Subtle->value );
	}
}
