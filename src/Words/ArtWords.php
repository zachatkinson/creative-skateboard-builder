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
	 * The resolution at print size and what it means: from 1.11.0 the band first, and advice that names the editor's own
	 * controls, not a larger image (#323, D-3182).
	 *
	 * @since 1.9.0
	 *
	 * @param PlacedArt $placed The placement, checked.
	 * @param bool      $fit    From 1.11.0, whether Fit to deck would make it sharper: not where it is at Fit to deck or
	 *                          smaller, when the advice names Smaller alone (the pre-audit walkthrough's defect 10,
	 *                          D-3297). True unless given.
	 */
	public static function resolution( PlacedArt $placed, bool $fit = true ): string {
		$dpi = number_format_i18n( $placed->dpi );
		if ( ! $fit && PrintBand::Soft === $placed->band ) {
			/* translators: %s: dots an inch, such as 150. "Smaller" is the editor's button. */
			return sprintf( __( 'It may print a little soft: %s DPI at print size. Smaller makes it sharper, or you can order it as it is.', 'creative-skateboard-builder' ), $dpi );
		}
		if ( ! $fit && PrintBand::Low === $placed->band ) {
			// Says what Smaller does, as the soft band's sentence does, not "Make it smaller with Smaller" (the 1.11.0 release
			// audit's A-12, D-3552).
			/* translators: %s: dots an inch, such as 80. "Smaller" is the editor's button. */
			return sprintf( __( 'It is too low in resolution to print: %s DPI at print size. Smaller makes it sharper.', 'creative-skateboard-builder' ), $dpi );
		}
		return match ( $placed->band ) {
			/* translators: %s: dots an inch, such as 309. */
			PrintBand::Sharp => sprintf( __( 'It will print sharp: %s DPI at print size.', 'creative-skateboard-builder' ), $dpi ),
			/* translators: %s: dots an inch, such as 150. "Smaller" and "Fit to deck" are the editor's buttons. */
			PrintBand::Soft  => sprintf( __( 'It may print a little soft: %s DPI at print size. Smaller or Fit to deck makes it sharper, or you can order it as it is.', 'creative-skateboard-builder' ), $dpi ),
			// Says what the two buttons do, as the soft band's sentence does (the 1.11.0 release audit's after-fixes N-4, D-3623).
			/* translators: %s: dots an inch, such as 80. "Smaller" and "Fit to deck" are the editor's buttons. */
			PrintBand::Low   => sprintf( __( 'It is too low in resolution to print: %s DPI at print size. Smaller or Fit to deck makes it sharper.', 'creative-skateboard-builder' ), $dpi ),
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
