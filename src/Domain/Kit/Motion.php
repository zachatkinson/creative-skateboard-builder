<?php
/**
 * How parts arrive on a kit's board.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function array_column;

/**
 * How a part arrives on the board, playful the default. `KitLayout::MOTIONS` kept their values for 1.6.0's callers
 * until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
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
		return array_column( self::cases(), 'value' );
	}
}
