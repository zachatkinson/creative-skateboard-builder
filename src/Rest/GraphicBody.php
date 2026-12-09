<?php
/**
 * The graphic a read of the graphics' route answers with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use JsonSerializable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The answer's body names the graphic and holds none of its bytes (audit #18, D-2235): `GraphicRoute::serve()` writes
 * its file out as the answer goes. Anything that would write the answer as JSON instead, as an embedded request, gets
 * null, and never the graphic's owner or file.
 *
 * @since 1.9.0
 */
final readonly class GraphicBody implements JsonSerializable {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Graphic $graphic The graphic.
	 * @param string  $file    Which of its files is sent: its print file where none is named, or its display copy
	 *                         (PERF-3, D-2297).
	 */
	public function __construct( public Graphic $graphic, public string $file = '' ) {}

	/**
	 * Nothing, as JSON.
	 *
	 * @since 1.9.0
	 */
	public function jsonSerialize(): mixed {
		return null;
	}
}
