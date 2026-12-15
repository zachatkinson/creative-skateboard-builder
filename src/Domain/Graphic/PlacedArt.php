<?php
/**
 * A graphic placed on a deck, as the server checks it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function array_filter;
use function array_values;
use function in_array;
use function intdiv;

/**
 * What the server makes of a placement (spec: The editor (A2), The server decides): the placement kept on the deck,
 * the resolution at print size and its band, and each edge of the safe area the graphic's box crosses. The browser
 * draws what it is told; it never decides whether a graphic can be ordered.
 *
 * @since 1.9.0
 */
final readonly class PlacedArt {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Placement      $placement The placement, kept on the deck.
	 * @param int            $dpi       Its resolution at print size.
	 * @param PrintBand      $band      The resolution's band.
	 * @param list<SafeEdge> $edges     The safe area's edges it crosses, nose, tail, left then right.
	 */
	public function __construct( public Placement $placement, public int $dpi, public PrintBand $band, public array $edges ) {}

	/**
	 * Check a placement sent for a graphic on a deck.
	 *
	 * @since 1.9.0
	 *
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic.
	 * @param Placement $sent  The placement sent.
	 * @param int       $floor From 1.11.0, the fewest dots an inch the shop takes (`PrintBand::of()`).
	 */
	public static function check( DeckSize $deck, ArtSize $art, Placement $sent, int $floor = PrintBand::SOFT ): self {
		$placement = Covering::kept( $deck, $art, $sent );
		$dpi       = $art->dpi( $placement->width );
		return new self( $placement, $dpi, PrintBand::of( $dpi, $floor ), self::edges( $deck, $art, $placement ) );
	}

	/**
	 * Whether the whole of its box is inside the safe area.
	 *
	 * @since 1.9.0
	 */
	public function safe(): bool {
		return array() === $this->edges;
	}

	/**
	 * The safe area's edges the graphic's box crosses. A corner past the straight rails crosses that rail; one in
	 * either end's curve crosses that end; a corner can do both.
	 *
	 * @param DeckSize  $deck      The deck.
	 * @param ArtSize   $art       The graphic.
	 * @param Placement $placement Its placement, kept on the deck.
	 * @return list<SafeEdge>
	 */
	private static function edges( DeckSize $deck, ArtSize $art, Placement $placement ): array {
		[ $across, $along ] = $art->box( $placement );
		$safe               = $deck->safe();
		$rail               = intdiv( $safe->width, 2 );
		$straight           = intdiv( $safe->length, 2 ) - $safe->round();
		$crossed            = array();
		foreach ( array( $placement->x - $across, $placement->x + $across ) as $x ) {
			foreach ( array( $placement->y - $along, $placement->y + $along ) as $y ) {
				if ( ! $safe->contains( $x, $y ) ) {
					$crossed = array( ...$crossed, ...self::crossed( $x, $y, $rail, $straight ) );
				}
			}
		}
		return array_values( array_filter( SafeEdge::cases(), static fn( SafeEdge $edge ): bool => in_array( $edge, $crossed, true ) ) );
	}

	/**
	 * The edges a corner outside the safe area crosses: an end where it is in that end's curve, a rail where it is
	 * past the rail.
	 *
	 * @param int $x        The corner across.
	 * @param int $y        The corner along.
	 * @param int $rail     How far each rail is from the middle.
	 * @param int $straight How far from the middle each end starts to curve.
	 * @return list<SafeEdge>
	 */
	private static function crossed( int $x, int $y, int $rail, int $straight ): array {
		$edges = array();
		if ( $y < -$straight ) {
			$edges[] = SafeEdge::Nose;
		}
		if ( $y > $straight ) {
			$edges[] = SafeEdge::Tail;
		}
		if ( $x < -$rail ) {
			$edges[] = SafeEdge::Left;
		}
		if ( $x > $rail ) {
			$edges[] = SafeEdge::Right;
		}
		return $edges;
	}
}
