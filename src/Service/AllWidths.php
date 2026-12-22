<?php
/**
 * The width a link asks for every width's decks by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All widths: the deck step's answer for a shopper who does not choose a width, and the search past the width
 * (#381, D-3800). It travels as `cbuild[_width]=all`, where a width's name would.
 *
 * @since 1.13.0
 */
final class AllWidths {

	/**
	 * The value, beside a width's name (`8.25in`).
	 *
	 * @since 1.13.0
	 */
	public const string VALUE = 'all';
}
