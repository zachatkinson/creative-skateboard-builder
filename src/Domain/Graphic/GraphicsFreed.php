<?php
/**
 * The graphics an upload frees to keep a shopper under the count.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function array_slice;
use function count;
use function in_array;
use function max;
use function usort;

/**
 * A shopper keeps at most the shop's count of graphics; an upload frees the oldest that no order holds or has let go of
 * and no build they saved or line of their cart holds (#409, D-2833, D-4096), as many as leave room for it under the count: one at the count, more where a sign-in carried a
 * guest's past it, which deletes nothing itself (the lane audit's should-fix 7 and 10, D-2745). Where too few are
 * free, the upload is refused, with the words of a shopper at the limit.
 *
 * @since 1.10.0
 */
final class GraphicsFreed {

	/**
	 * The tokens of the graphics a new one frees, the oldest first: none where there is room.
	 *
	 * @since 1.10.0
	 *
	 * @param list<Graphic> $kept The shopper's graphics, in the order they were kept: two of the same second go by it.
	 * @param int           $most How many a shopper may keep.
	 * @param list<string>  $held The tokens of the graphics the shopper's saved builds or cart's lines hold.
	 * @return list<string>
	 * @throws GraphicRefused Where too few are free to leave room.
	 */
	public static function of( array $kept, int $most, array $held ): array {
		$need = max( 0, count( $kept ) - $most + 1 );
		$free = array();
		foreach ( $kept as $graphic ) {
			// One an order let go of, by a refusal or its end, is still named on the order's line and is on its
			// retention's clock from then (D-2448, D-2496): an upload does not cut it short (#409, D-4096).
			if ( ! $graphic->ordered() && null === $graphic->released && ! in_array( $graphic->token, $held, true ) ) {
				$free[] = $graphic;
			}
		}
		if ( count( $free ) < $need ) {
			$refused = GraphicRefused::because( UploadRefusal::Full );
			throw $refused;
		}
		// A stable sort: two uploaded in the same second keep the order the store kept them in.
		usort( $free, static fn( Graphic $a, Graphic $b ): int => $a->uploaded <=> $b->uploaded );
		$tokens = array();
		foreach ( array_slice( $free, 0, $need ) as $graphic ) {
			$tokens[] = $graphic->token;
		}
		return $tokens;
	}
}
