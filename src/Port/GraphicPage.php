<?php
/**
 * A page of the graphics' records, as the retention reads them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What one read of the records found, the oldest first: the graphics it could read, and the records it could not, as
 * one left with no meta by an uninstall of a release before the post type was listed (audit UPD-3, D-2273). The read's
 * size counts both, so the retention knows whether there may be more past it.
 *
 * @since 1.9.0
 */
final readonly class GraphicPage {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param list<Graphic>       $graphics   The records read as graphics.
	 * @param list<UnreadGraphic> $unreadable The records that could not be.
	 */
	public function __construct( public array $graphics, public array $unreadable = array() ) {}

	/**
	 * How many records the read found.
	 *
	 * @since 1.9.0
	 */
	public function read(): int {
		return count( $this->graphics ) + count( $this->unreadable );
	}
}
