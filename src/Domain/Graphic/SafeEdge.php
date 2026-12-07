<?php
/**
 * An edge of a deck's safe area.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The edge of the safe area a placed graphic crosses, named so the warning says where (spec: The editor (A2), A
 * warning in words), the nose up as the editor shows the deck. Codes, never words.
 *
 * @since 1.9.0
 */
enum SafeEdge: string {

	/**
	 * The nose's end.
	 */
	case Nose = 'nose';

	/**
	 * The tail's end.
	 */
	case Tail = 'tail';

	/**
	 * The left rail, as the editor shows the deck.
	 */
	case Left = 'left';

	/**
	 * The right rail.
	 */
	case Right = 'right';
}
