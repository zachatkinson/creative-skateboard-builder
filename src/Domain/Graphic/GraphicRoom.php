<?php
/**
 * Whether a session has room for another graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function count;
use function strcmp;
use function usort;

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
	 */
	public static function replaced( array $kept, int $most ): ?string {
		if ( count( $kept ) < $most ) {
			return null;
		}
		$free = array();
		foreach ( $kept as $graphic ) {
			if ( ! $graphic->ordered() ) {
				$free[] = $graphic;
			}
		}
		if ( array() === $free ) {
			$refused = GraphicRefused::because( UploadRefusal::Full );
			throw $refused;
		}
		// A stable sort: two uploaded in the same second keep the order the store kept them in.
		usort( $free, static fn( Graphic $a, Graphic $b ): int => $a->uploaded <=> $b->uploaded );
		return $free[0]->token;
	}
}
