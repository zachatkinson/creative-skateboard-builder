<?php
/**
 * A metal part's finish, as its photo shows it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

/**
 * What a part's photo shows its metal to be (L3-4, D-1953): raw aluminium or steel, black, gold, or another colour. The
 * 3D view draws the first three as metal of their own colour and the last in the photo's. The values are in the state
 * route's `view.scene`, so they are public API and never renamed in place.
 *
 * @since 1.8.0
 */
enum Finish: string {

	case Raw    = 'raw';
	case Black  = 'black';
	case Gold   = 'gold';
	case Colour = 'colour';
}
