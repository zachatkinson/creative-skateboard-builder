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
	 * @param int           $wait   The seconds to wait before trying again, or 0 where waiting won't help.
	 */
	private function __construct( public readonly UploadRefusal $reason, public readonly int $wait ) {
		parent::__construct( $reason->value );
	}

	/**
	 * Refused for a reason.
	 *
	 * @since 1.9.0
	 *
	 * @param UploadRefusal $reason Why.
	 * @param int           $wait   The seconds to wait before trying again, or 0 where waiting won't help.
	 */
	public static function because( UploadRefusal $reason, int $wait = 0 ): self {
		return new self( $reason, $wait );
	}
}
