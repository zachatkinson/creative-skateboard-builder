<?php
/**
 * Where a shopper's graphic sits on the deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function max;
use function min;
use function preg_match;
use function sprintf;

/**
 * A graphic's placement as the editor sends it and the build keeps it (spec: The editor (A2), The server decides): its
 * middle's offset from the deck's middle, across to the right and along to the tail, its scale as the width it prints
 * at, all in whole micrometres, and its turn in whole degrees, clockwise. Written as four numbers, `x,y,width,turn`.
 * Nothing sent is trusted: what is read is kept on the deck by `Covering::kept()` before anything is worked out from it.
 *
 * @since 1.9.0
 */
final readonly class Placement {

	/**
	 * The narrowest a graphic prints: 1/4 in.
	 *
	 * @since 1.9.0
	 */
	private const int NARROWEST = 6350;

	/**
	 * The widest, in lengths of the deck: room to print a small part of an image across the whole deck.
	 *
	 * @since 1.9.0
	 */
	public const int WIDEST = 4;

	/**
	 * Degrees in a whole turn. Private from 1.13.0: only this class reads it, and no release reached it from another
	 * class (the 1.13.0 release audit's DOM-20, D-3879).
	 */
	private const int TURN = 360;

	/**
	 * How a placement is written: four whole numbers, offsets of at most seven digits with a sign, a width of at most
	 * eight with no leading nought, and a turn of at most three.
	 *
	 * @since 1.9.0
	 */
	public const string PATTERN = '^(?<x>-?\d{1,7}),(?<y>-?\d{1,7}),(?<width>[1-9]\d{0,7}),(?<turn>\d{1,3})$';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int $x     The middle's offset across the deck, to the right.
	 * @param int $y     The middle's offset along it, to the tail.
	 * @param int $width The width it prints at.
	 * @param int $turn  Its turn, clockwise.
	 */
	public function __construct( public int $x, public int $y, public int $width, public int $turn ) {}

	/**
	 * A placement sent as `PATTERN` writes it, or null for anything else.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $sent What was sent.
	 */
	public static function read( mixed $sent ): ?self {
		if ( ! is_string( $sent ) || 1 !== preg_match( '/' . self::PATTERN . '/D', $sent, $parts ) ) {
			return null;
		}
		return new self( (int) $parts['x'], (int) $parts['y'], (int) $parts['width'], (int) $parts['turn'] );
	}

	/**
	 * The placement as it is sent and kept.
	 *
	 * @since 1.9.0
	 */
	public function written(): string {
		return sprintf( '%d,%d,%d,%d', $this->x, $this->y, $this->width, $this->turn );
	}

	/**
	 * The placement's width from 1/4 in to four lengths of the deck, and its turn within one circle. From 1.13.0 its
	 * middle is not held here: `Covering::kept()` keeps the part on the deck (#377, D-3820). Until then it was held on
	 * the bleed.
	 *
	 * @since 1.9.0
	 *
	 * @param DeckSize $deck The deck.
	 */
	public function within( DeckSize $deck ): self {
		return new self(
			$this->x,
			$this->y,
			max( self::NARROWEST, min( self::WIDEST * $deck->length, $this->width ) ),
			( $this->turn % self::TURN + self::TURN ) % self::TURN
		);
	}
}
