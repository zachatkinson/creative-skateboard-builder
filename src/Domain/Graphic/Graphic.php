<?php
/**
 * A shopper's graphic, as kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use DateTimeImmutable;

/**
 * What the plugin keeps of an upload (spec: Your own graphic, Storage): its token, owner, type, pixels, bytes and when
 * it came, and the order that holds it, if one does. The file itself is the re-encoded image, named by the token.
 *
 * @since 1.9.0
 */
final readonly class Graphic {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param string            $token    Its token (`GraphicToken`).
	 * @param string            $owner    Its owner's key (`GraphicOwner`).
	 * @param GraphicType       $type     The type it was saved as.
	 * @param int               $width    Its width in pixels.
	 * @param int               $height   Its height in pixels.
	 * @param int               $bytes    The saved file's size.
	 * @param DateTimeImmutable $uploaded When it came, in UTC.
	 * @param int               $order    The order that holds it, or 0.
	 */
	public function __construct( public string $token, public string $owner, public GraphicType $type, public int $width, public int $height, public int $bytes, public DateTimeImmutable $uploaded, public int $order ) {}

	/**
	 * Whether an order holds it.
	 *
	 * @since 1.9.0
	 */
	public function ordered(): bool {
		return $this->order > 0;
	}

	/**
	 * Its file's name in the private folder: the token and the type's ending, nothing from the request.
	 *
	 * @since 1.9.0
	 */
	public function fileName(): string {
		return $this->token . '.' . $this->type->extension();
	}
}
