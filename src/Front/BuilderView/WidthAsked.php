<?php
/**
 * What is left of the deck step's width question worded by who the board is for, for the previous release's code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Until 1.14.0 the width question was worded for who the board is for: a gift's asked what width they ride (the M23
 * walkthrough's W7, D-4036). From 1.14.0 there is no such answer and the question is asked one way (#420, D-4124).
 * This release's code calls nothing here; 1.13.0's `StepView` calls `onto()` in the request that replaces the files
 * (D-208), and is given the shelf as it was. The class goes in 1.15.0 if 1.14.0's code no longer reaches it.
 *
 * @since 1.13.0
 */
final class WidthAsked {

	/**
	 * The step's shelf, as it was.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $shelf    The step's shelf, as `ShelfView::shelf()` makes it.
	 * @param string               $boardFor Who the board was for. Read by nothing.
	 * @return array<string, mixed>
	 */
	public static function onto( array $shelf, string $boardFor ): array {
		unset( $boardFor );
		return $shelf;
	}
}
