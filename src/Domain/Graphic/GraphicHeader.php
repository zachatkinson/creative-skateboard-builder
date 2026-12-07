<?php
/**
 * What an image's own header says of it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The type a file's content was found to be and the size its header claims, read before anything is decoded (spec:
 * Your own graphic, Limits). A file that is neither JPEG nor PNG, or whose header gives no size, has no type and no
 * pixels.
 *
 * @since 1.9.0
 */
final readonly class GraphicHeader {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicType|null $type   The type its content is, or null.
	 * @param int              $width  The width its header claims, or 0.
	 * @param int              $height The height its header claims, or 0.
	 */
	public function __construct( public ?GraphicType $type, public int $width, public int $height ) {}

	/**
	 * A file that is no graphic the plugin reads.
	 *
	 * @since 1.9.0
	 */
	public static function none(): self {
		return new self( null, 0, 0 );
	}
}
