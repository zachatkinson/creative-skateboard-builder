<?php
/**
 * Whether a session has room for another graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * A session keeps at most the shop's count of graphics, five by default; another replaces the oldest no order holds
 * (spec: Your own graphic, Rate). Where an order holds every one, the upload is refused.
 *
 * @since 1.9.0
 */
final class GraphicRoom {

	/**
	 * The token of the graphic a new one replaces, or null where there is room.
	 *
	 * @since 1.9.0
	 *
	 * @param list<Graphic> $kept The session's graphics, in the order they were kept: two of the same second go by it.
	 * @param int           $most How many a session may keep.
	 * @throws GraphicRefused Where there is no room and an order holds each.
	 *
	 * @api Nothing of this release calls it: an upload frees through `GraphicsFreed`, which a build the shopper saved
	 *      holds from too (D-2745). 1.9.0's GraphicUploads calls it (`src/Service/GraphicUploads.php:109` at v1.9.0),
	 *      and its code may run on this class in the update's request (D-208).
	 */
	public static function replaced( array $kept, int $most ): ?string {
		return GraphicsFreed::of( $kept, $most, array() )[0] ?? null;
	}
}
