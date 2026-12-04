<?php
/**
 * What a step's looks hold for its search, chips and order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

use function array_map;
use function array_values;

/**
 * Reads, for each of a step's looks, the values its chips filter by (D-247), the words its search reads (D-248) and
 * what orders it, from what the shelf knows of its parts.
 *
 * @since 1.7.0
 */
final readonly class ShelfIndex {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, Facets>                   $facets Each look's values on each facet, by look.
	 * @param array<string, list<string>>             $words  Each look's folded words, by look.
	 * @param array<int, array<string, list<string>>> $own    Each product's looks: key to the look's own folded words.
	 * @param array<string, Shelved>                  $first  What the shelf knows of each look's first part, which
	 *                                                        orders it, since what orders a look is its product's.
	 */
	public function __construct( public array $facets, public array $words, public array $own, public array $first ) {}

	/**
	 * Reads the step's looks.
	 *
	 * @since 1.7.0
	 *
	 * @param list<Look>          $looks   The step's looks, every part of each known to the shelf.
	 * @param array<int, Shelved> $shelved What the shelf knows of the parts, by ID.
	 * @param SpecKey|null        $chip    The size the shopper picks by a chip, if any (D-247).
	 */
	public static function of( array $looks, array $shelved, ?SpecKey $chip ): self {
		$facets = array();
		$words  = array();
		$own    = array();
		$first  = array();
		foreach ( $looks as $look ) {
			$held                = array();
			$first[ $look->key ] = $shelved[ $look->variants[0]->part->id ];
			foreach ( $look->variants as $variant ) {
				$known = $shelved[ $variant->part->id ];
				foreach ( self::values( $variant, $known, $chip ) as $name => $list ) {
					foreach ( $list as $value ) {
						$held[ $name ][ $value ] = $value;
					}
				}
				$words[ $look->key ]                 = array( ...$words[ $look->key ] ?? array(), ...$known->words, ...$known->own );
				$own[ $look->product ][ $look->key ] = array( ...$own[ $look->product ][ $look->key ] ?? array(), ...$known->own );
			}
			$facets[ $look->key ] = new Facets( $look->key, array_map( array_values( ... ), $held ) );
		}
		return new self( $facets, $words, $own, $first );
	}

	/**
	 * A part's values on each facet: its attributes', its brand and, where a chip picks it, its size.
	 *
	 * @param Variant      $variant The part.
	 * @param Shelved      $known   What the shelf knows of it.
	 * @param SpecKey|null $chip    The size the shopper picks by a chip, if any.
	 * @return array<string, list<string>>
	 */
	private static function values( Variant $variant, Shelved $known, ?SpecKey $chip ): array {
		$values = $known->facets;
		if ( '' !== $variant->part->brand ) {
			$values[ Shelf::BRAND ] = array( $variant->part->brand );
		}
		$size = null === $chip ? null : $variant->part->specs->measure( $chip );
		if ( null !== $size ) {
			$values[ $chip->value ] = array( SizeName::of( $size ) );
		}
		return $values;
	}
}
