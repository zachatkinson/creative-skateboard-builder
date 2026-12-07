<?php
/**
 * The types a shopper's graphic may be.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * JPEG and PNG, by their MIME types (spec: Your own graphic, Uploads (A1)). The type is read from a file's content,
 * never from its name or the request's `Content-Type`: this names what the content was found to be.
 *
 * @since 1.9.0
 */
enum GraphicType: string {

	case Jpeg = 'image/jpeg';
	case Png  = 'image/png';

	/**
	 * The ending of the file the plugin keeps it in.
	 *
	 * @since 1.9.0
	 */
	public function extension(): string {
		return self::Jpeg === $this ? 'jpg' : 'png';
	}
}
