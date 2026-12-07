<?php
/**
 * A shopper's graphic that was refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use RuntimeException;

/**
 * Thrown when an upload is refused. Its message is the reason's code, never a sentence: the edge has the words. Made
 * through a named constructor: Plugin Check reads an argument to `throw new` as output to be escaped.
 *
 * @since 1.9.0
 */
final class GraphicRefused extends RuntimeException {

	/**
	 * Constructor.
	 *
	 * @param UploadRefusal $reason Why.
	 */
	private function __construct( public readonly UploadRefusal $reason ) {
		parent::__construct( $reason->value );
	}

	/**
	 * Refused for a reason.
	 *
	 * @since 1.9.0
	 *
	 * @param UploadRefusal $reason Why.
	 */
	public static function because( UploadRefusal $reason ): self {
		return new self( $reason );
	}
}
