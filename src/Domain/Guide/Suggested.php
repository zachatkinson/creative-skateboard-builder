<?php
/**
 * What "Help me pick a width" comes to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

/**
 * What a width suggestion comes to (#381, D-3885): a width of the row with a deck in stock; none of the row's in
 * stock, with the nearest widths that have; or no width with a deck in stock at all. The words are the edge's.
 *
 * @since 1.13.0
 */
enum Suggested: string {

	case InStock = 'in_stock';
	case Nearest = 'nearest';
	case None    = 'none';
}
