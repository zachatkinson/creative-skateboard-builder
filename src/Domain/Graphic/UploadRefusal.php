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

	/**
	 * The kit named takes no graphic: its Your own graphic switch is off, or it is no kit.
	 */
	case Off = 'cbuild_graphic_off';

	/**
	 * The address has uploaded as many graphics this hour as it may.
	 */
	case Hourly = 'cbuild_graphic_hourly';

	/**
	 * The site keeps as many graphics no order holds as it may.
	 */
	case SiteFull = 'cbuild_graphic_site_full';

	/**
	 * More pixels than the request's memory leaves room for under GD, though within the setting (D-2238).
	 *
	 * @since 1.9.0
	 */
	case Memory = 'cbuild_graphic_memory';

	/**
	 * Saved again for print, the file is larger than the shop's byte limit, so the site's count would not bound the
	 * folder (SEC-4, D-2298).
	 *
	 * @since 1.9.0
	 */
	case Saved = 'cbuild_graphic_saved';

	/**
	 * The same, where the memory left holds less than a megapixel: no size is named (D-2240).
	 *
	 * @since 1.9.0
	 */
	case MemoryShort = 'cbuild_graphic_memory_short';

	/**
	 * The site can't keep a graphic now, whatever the file: no uploads folder, no image editor for the type, or no
	 * record kept (audit UPD-6, D-2277).
	 *
	 * @since 1.9.0
	 */
	case Unavailable = 'cbuild_graphic_unavailable';
}
