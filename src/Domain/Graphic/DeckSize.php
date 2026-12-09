<?php
/**
 * The deck a graphic is placed on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Scene\SceneShape;

use function array_column;
use function array_map;

/**
 * The chosen deck's own sizes, as the 3D view measures them (`Scene`), in whole micrometres: its width and length, and
 * its truck holes from its middle, across to the right and along to the tail, the nose up as the editor shows it. The
 * editor's guides are drawn from it until the supplier's templates come (spec: The editor (A2), Guides).
 *
 * @phpstan-import-type Deck from SceneShape
 *
 * @since 1.9.0
 */
final readonly class DeckSize {

	/**
	 * The bleed past the cut line: 1/8 in.
	 *
	 * @since 1.9.0
	 */
	public const int BLEED = 3175;

	/**
	 * The safe area inside it: 1/4 in.
	 *
	 * @since 1.9.0
	 */
	public const int SAFE = 6350;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int                   $width  Rail to rail.
	 * @param int                   $length Nose to tail.
	 * @param list<array{int, int}> $holes  Each truck hole, across and along from the middle.
	 * @param int                   $reach  How far the bleed reaches past the cut line: from 1.10.0 the shop's
	 *                                      `graphic_print_bleed`, as the print file has it, where it is given (D-2511),
	 *                                      and 1/8 in where not, as 1.9.0 drew it.
	 */
	public function __construct( public int $width, public int $length, public array $holes, public int $reach = self::BLEED ) {}

	/**
	 * The deck of a 3D scene. Its holes are measured from the trucks' midpoint, toward the nose; the scene gives the
	 * middle of its length on the same line, which the 3D view draws its ends from too (`ends()`; COH-13, D-2295).
	 *
	 * @since 1.9.0
	 *
	 * @param array{width: int, length: int, middle: int, holes: array{points: list<array{int, int}>}} $deck The scene's
	 *        deck, or the part of it read here.
	 * @param int                                                                                      $reach How far the bleed reaches past the cut line; 1/8 in where not given (D-2511).
	 */
	public static function ofScene( array $deck, int $reach = self::BLEED ): self {
		$middle = $deck['middle'];
		return new self(
			$deck['width'],
			$deck['length'],
			array_map( static fn( array $point ): array => array( $point[1], $middle - $point[0] ), $deck['holes']['points'] ),
			$reach
		);
	}

	/**
	 * The cut line: the deck's own outline.
	 *
	 * @since 1.9.0
	 */
	public function cut(): Outline {
		return new Outline( $this->width, $this->length );
	}

	/**
	 * The bleed, past the cut line on every side.
	 *
	 * @since 1.9.0
	 */
	public function bleed(): Outline {
		return new Outline( $this->width + 2 * $this->reach, $this->length + 2 * $this->reach );
	}

	/**
	 * The safe area, inside the cut line on every side.
	 *
	 * @since 1.9.0
	 */
	public function safe(): Outline {
		return new Outline( $this->width - 2 * self::SAFE, $this->length - 2 * self::SAFE );
	}
}
