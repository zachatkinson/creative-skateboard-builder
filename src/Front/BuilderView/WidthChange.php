<?php
/**
 * What Change on the deck's width says with a deck picked (#381).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Change on the width's folded line opens the widths again. With a deck picked, they say first that a new width clears
 * the deck and checks the later picks again for fit, as the change list then does (#381, D-3966). A class of its own,
 * as `WidthQuestion` and `ShelfView` shipped before it and gain no member (D-1351).
 *
 * @since 1.13.0
 */
final class WidthChange {

	/**
	 * The step's shelf with the width question's `clears`: the sentence where a deck is picked and the width is
	 * chosen, or empty.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $shelf  The step's shelf, as `ShelfView::shelf()` makes it.
	 * @param bool                 $decked Whether the build counts a deck.
	 * @return array<string, mixed>
	 */
	public static function onto( array $shelf, bool $decked ): array {
		$width          = Cast::map( $shelf['width'] ?? null );
		$said           = $decked && true === ( $width['shown'] ?? null ) && true !== ( $width['asking'] ?? null );
		$shelf['width'] = array( 'clears' => $said ? __( 'A new width clears your deck where it is not made in that width, and your other parts are checked again for fit.', 'creative-skateboard-builder' ) : '' ) + $width;
		return $shelf;
	}

	/**
	 * A shelf with no step: nothing to clear.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $shelf The empty shelf, as `ShelfView::shelf()` makes it.
	 * @return array<string, mixed>
	 */
	public static function none( array $shelf ): array {
		$shelf['width'] = array( 'clears' => '' ) + Cast::map( $shelf['width'] ?? null );
		return $shelf;
	}
}
