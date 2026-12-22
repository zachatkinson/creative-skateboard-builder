<?php
/**
 * A truck's baseplate as drawn.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Picture;

/**
 * A truck's baseplate as both views draw it: its length is the spacing between its rows of holes and the margin past
 * them. The 2D layout's layers, its layer box and the 3D scene read it here (the 1.13.0 release audit's DOM-14,
 * D-3878). A class of its own, as `Board` is 1.4.0's (D-1351).
 *
 * @since 1.13.0
 */
final class Baseplate {

	/**
	 * The baseplate's length, nose to tail, in ten-thousandths of a millimetre, as `Board` measures.
	 *
	 * @since 1.13.0
	 *
	 * @param int $spacing Between its two rows of holes.
	 */
	public static function length( int $spacing ): int {
		return $spacing + Board::BASEPLATE_MARGIN;
	}
}
