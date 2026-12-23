<?php
/**
 * The deck step's width question, worded by who the board is for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A gift's shopper was asked "What width do you ride?" (the M23 walkthrough's W7, D-4036): the question is the rider's,
 * so for a gift it asks what width they ride, and from 1.14.0, for a first board, which width suits them (#407,
 * D-4091). A class of its own, as `WidthQuestion` and `ShelfView` shipped in 1.12.0 and gain no member (D-1351).
 *
 * @since 1.13.0
 */
final class WidthAsked {

	/**
	 * The step's shelf with the width question's legend for who the board is for, where the question is asked.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $shelf    The step's shelf, as `ShelfView::shelf()` makes it.
	 * @param string               $boardFor Who the board is for, as the link says it, or empty.
	 * @return array<string, mixed>
	 */
	public static function onto( array $shelf, string $boardFor ): array {
		$width = Cast::map( $shelf['width'] ?? null );
		if ( true === ( $width['asking'] ?? null ) && in_array( $boardFor, array( BoardFor::Gift->value, BoardFor::First->value ), true ) ) {
			$width['legend'] = WidthHelpWords::question( BoardFor::Gift->value === $boardFor, BoardFor::First->value === $boardFor );
			$shelf['width']  = $width;
		}
		return $shelf;
	}
}
