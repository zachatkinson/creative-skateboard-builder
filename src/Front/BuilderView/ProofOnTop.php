<?php
/**
 * The review's board, opened on its top where the proof shows the shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.16.0 (#442, D-4273): the review opens the board underneath (F27, #127), where the shopper's own graphic is
 * drawn, beside the proof, which draws it again as it prints. Where the proof shows, the board opens on its top, so the
 * graphic is seen once, in the proof, with the cut line, the bleed and white as the shop prints it, and the stage shows
 * the build's grip and hardware. The control by the board still turns it underneath. A deck with no top to draw keeps
 * its underside.
 *
 * @since 1.16.0
 */
final class ProofOnTop {

	/**
	 * The view, its board on its top where the review's proof shows; as it was otherwise.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $view   The builder's view, with its proof and its picture.
	 * @param bool                 $review Whether the step is the review: in deck-alone mode the deck step's proof is
	 *                                     the editor's.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, bool $review ): array {
		$picture = Cast::map( $view['picture'] ?? null );
		if ( ! $review || true !== ( Cast::map( $view['proof'] ?? null )['shown'] ?? null ) || true !== ( $picture['turnable'] ?? null ) ) {
			return $view;
		}
		$picture['turned'] = true;
		$view['picture']   = $picture;
		return $view;
	}
}
