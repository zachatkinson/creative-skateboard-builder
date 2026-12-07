<?php
/**
 * Why a shopper's graphic was refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The codes the edge reads when an upload is refused (spec: Your own graphic, Uploads (A1)). Each is a code, never a
 * sentence: the edge has the words.
 *
 * @since 1.9.0
 */
enum UploadRefusal: string {

	/**
	 * No file came, or it was empty.
	 */
	case Missing = 'cbuild_graphic_missing';

	/**
	 * The file is over the shop's byte limit.
	 */
	case Bytes = 'cbuild_graphic_bytes';

	/**
	 * Its content is not a type the shop takes.
	 */
	case Type = 'cbuild_graphic_type';

	/**
	 * Its header claims more pixels than the shop's limit.
	 */
	case Pixels = 'cbuild_graphic_pixels';

	/**
	 * Its header gives no size, or the image editor could not read or save it.
	 */
	case Unreadable = 'cbuild_graphic_unreadable';

	/**
	 * The session holds as many graphics as it may, and an order holds each.
	 */
	case Full = 'cbuild_graphic_full';

	/**
	 * No shop session could be started to own the upload.
	 */
	case NoSession = 'cbuild_graphic_no_session';
}
