<?php
/**
 * What a shopper is told of their placed graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SafeEdge;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor's words (spec: The editor (A2)): the resolution at print size in words, not only colour, saying what to
 * do where it is low; and where the graphic's box reaches past the safe area, which edges, so text is never let across
 * the cut line unsaid, as CCS's editor lets it.
 *
 * @since 1.9.0
 */
final class ArtWords {

	/**
	 * The resolution at print size and what it means.
	 *
	 * @since 1.9.0
	 *
	 * @param PlacedArt $placed The placement, checked.
	 */
	public static function resolution( PlacedArt $placed ): string {
		$dpi = number_format_i18n( $placed->dpi );
		return match ( $placed->band ) {
			/* translators: %s: dots an inch, such as 309. */
			PrintBand::Sharp => sprintf( __( '%s DPI at print size. It will print sharp.', 'creative-skateboard-builder' ), $dpi ),
			/* translators: %s: dots an inch, such as 210. */
			PrintBand::Soft  => sprintf( __( '%s DPI at print size. It may print soft: make it smaller, or upload a larger image.', 'creative-skateboard-builder' ), $dpi ),
			/* translators: %s: dots an inch, such as 120. */
			PrintBand::Low   => sprintf( __( '%s DPI at print size. That is too low to print: make it smaller, or upload a larger image.', 'creative-skateboard-builder' ), $dpi ),
		};
	}

	/**
	 * Where the graphic reaches past the safe area, or nothing where it does not.
	 *
	 * @since 1.9.0
	 *
	 * @param PlacedArt $placed The placement, checked.
	 */
	public static function safe( PlacedArt $placed ): string {
		if ( $placed->safe() ) {
			return '';
		}
		return sprintf(
			/* translators: %s: the edges of the deck, such as "the nose and the left rail". */
			__( 'Part of your graphic is outside the safe area at %s. It may be cut off there.', 'creative-skateboard-builder' ),
			ListWords::joined( array_map( self::edge( ... ), $placed->edges ) )
		);
	}

	/**
	 * An edge of the deck, as the editor shows it, nose up.
	 *
	 * @param SafeEdge $edge The edge.
	 */
	private static function edge( SafeEdge $edge ): string {
		// Each in the safe area sentence's context alone, so a language may put it as that sentence needs, as French's "au
		// nez" (A4's audit, F14, D-2702).
		return match ( $edge ) {
			/* translators: An edge of the deck, completing "Part of your graphic is outside the safe area at %s". */
			SafeEdge::Nose  => _x( 'the nose', 'an edge of the deck, after "outside the safe area at"', 'creative-skateboard-builder' ),
			/* translators: An edge of the deck, completing "Part of your graphic is outside the safe area at %s". */
			SafeEdge::Tail  => _x( 'the tail', 'an edge of the deck, after "outside the safe area at"', 'creative-skateboard-builder' ),
			/* translators: An edge of the deck, completing "Part of your graphic is outside the safe area at %s". */
			SafeEdge::Left  => _x( 'the left rail', 'an edge of the deck, after "outside the safe area at"', 'creative-skateboard-builder' ),
			/* translators: An edge of the deck, completing "Part of your graphic is outside the safe area at %s". */
			SafeEdge::Right => _x( 'the right rail', 'an edge of the deck, after "outside the safe area at"', 'creative-skateboard-builder' ),
		};
	}
}
