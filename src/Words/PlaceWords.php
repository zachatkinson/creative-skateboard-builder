<?php
/**
 * What a shopper is told of where their graphic sits on the deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The placement said aloud (#411, D-4101; spec: The editor (A2)): once a move, a scale, a turn or a fit is placed, the
 * editor's polite region says the graphic's width as a share of the deck's, its turn, and its middle's offset from the
 * deck's, across and along, to the nearest eighth of an inch, the arrow keys' step. The deck's picture keeps its short
 * name; this is what changes with each placement, so each is said.
 *
 * @since 1.14.0
 */
final class PlaceWords {

	/**
	 * An eighth of an inch in micrometres: the arrow keys' step, and what an offset is said to the nearest of.
	 */
	private const int EIGHTH = ArtSize::INCH / 8;

	/**
	 * Where the graphic sits, in sentences put together as the shop's language puts them (U-1, D-3545).
	 *
	 * @since 1.14.0
	 *
	 * @param Placement $at   The placement, as kept.
	 * @param DeckSize  $deck The deck it is on.
	 * @param ArtSize   $art  The graphic's size, whose proportion gives its turned box.
	 */
	public static function of( Placement $at, DeckSize $deck, ArtSize $art ): string {
		return ListWords::sentencesOf( array( self::size( $at, $deck, $art ), ...self::where( $at ) ) );
	}

	/**
	 * What it covers across the deck as a share of the deck's width, and its turn. Turned, that is its turned box's
	 * width, as Fit to deck and Fill to edges measure it, not its own width along its turned sides: turned a quarter and
	 * fitted, it spans the deck and is said so (W1 of the M24 walkthrough, D-4106).
	 *
	 * @param Placement $at   The placement.
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic's size.
	 */
	private static function size( Placement $at, DeckSize $deck, ArtSize $art ): string {
		$share = PlainNumber::of( (int) round( 100 * 2 * $art->box( $at )[0] / max( 1, $deck->width ) ) );
		if ( 0 === $at->turn ) {
			/* translators: %s: a whole number, the graphic's width as a percentage of the deck's. The space before % is a no-break space, written as itself (D-228). */
			return sprintf( __( 'Your graphic is %s %% of the deck\'s width, not turned.', 'creative-skateboard-builder' ), $share );
		}
		return sprintf(
			/* translators: 1: a whole number, the graphic's width as a percentage of the deck's. The space before % is a no-break space, written as itself (D-228). 2: degrees, 1 to 359. */
			__( 'Your graphic is %1$s %% of the deck\'s width, turned %2$s° clockwise.', 'creative-skateboard-builder' ),
			$share,
			PlainNumber::of( $at->turn )
		);
	}

	/**
	 * Its middle's offset from the deck's: one sentence where it is centred both ways, else one for each way.
	 *
	 * @param Placement $at The placement.
	 * @return list<string>
	 */
	private static function where( Placement $at ): array {
		$across = self::eighths( $at->x );
		$along  = self::eighths( $at->y );
		if ( 0 === $across && 0 === $along ) {
			return array( __( 'It is centred on the deck.', 'creative-skateboard-builder' ) );
		}
		return array( self::across( $across ), self::along( $along ) );
	}

	/**
	 * Across the deck: left or right of centre.
	 *
	 * @param int $eighths How far to the right, in eighths of an inch; to the left where less than nought.
	 */
	private static function across( int $eighths ): string {
		return match ( $eighths <=> 0 ) {
			/* translators: %s: a length, such as 1¼″. */
			-1      => sprintf( __( 'It is %s left of centre.', 'creative-skateboard-builder' ), self::length( -$eighths ) ),
			/* translators: %s: a length, such as 1¼″. */
			1       => sprintf( __( 'It is %s right of centre.', 'creative-skateboard-builder' ), self::length( $eighths ) ),
			default => __( 'It is centred across the deck.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * Along the deck: toward the nose or the tail.
	 *
	 * @param int $eighths How far toward the tail, in eighths of an inch; toward the nose where less than nought.
	 */
	private static function along( int $eighths ): string {
		return match ( $eighths <=> 0 ) {
			/* translators: %s: a length, such as 1¼″. */
			-1      => sprintf( __( 'It is %s toward the nose.', 'creative-skateboard-builder' ), self::length( -$eighths ) ),
			/* translators: %s: a length, such as 1¼″. */
			1       => sprintf( __( 'It is %s toward the tail.', 'creative-skateboard-builder' ), self::length( $eighths ) ),
			default => __( 'It is centred along the deck.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * An offset in whole eighths of an inch, either way, rounded half away from nought.
	 *
	 * @param int $offset The offset in micrometres.
	 */
	private static function eighths( int $offset ): int {
		return (int) round( $offset / self::EIGHTH );
	}

	/**
	 * Eighths of an inch through the length's pattern, in fractions as the legend says them.
	 *
	 * @param int $eighths How many.
	 */
	private static function length( int $eighths ): string {
		return MeasureWords::measure( ArtSize::inches( $eighths * self::EIGHTH ), true );
	}
}
