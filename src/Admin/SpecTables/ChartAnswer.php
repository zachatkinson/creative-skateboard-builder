<?php
/**
 * What a chart's form came to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds what a chart's form came to: where to go next, or the save or add that was refused, to draw again as typed
 * (the cohesion review's C-48, D-1228).
 *
 * @since 1.7.0
 */
final readonly class ChartAnswer {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param string|null  $next    Where to go next, or null to draw the page.
	 * @param Refusal|null $refused What was refused, or null.
	 */
	public function __construct( public ?string $next = null, public ?Refusal $refused = null ) {}
}
