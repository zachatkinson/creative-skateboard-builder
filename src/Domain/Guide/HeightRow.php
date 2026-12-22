<?php
/**
 * A row of the deck width chart by height.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

/**
 * A row of the chart by the rider's height (#381, D-3886): the heights it is for, in whole inches, and the deck widths.
 *
 * @since 1.13.0
 */
final readonly class HeightRow {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param int|null $from   The height it starts over, in inches, or null for the chart's first row.
	 * @param int|null $to     The height it goes to, in inches, or null for the last.
	 * @param Span     $widths The deck widths it rides.
	 */
	public function __construct( public ?int $from, public ?int $to, public Span $widths ) {}
}
