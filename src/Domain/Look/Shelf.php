<?php
/**
 * A step's shelf.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SizePicker;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

use function array_filter;
use function array_flip;
use function array_keys;
use function array_map;
use function array_values;
use function array_slice;
use function count;
use function explode;
use function in_array;
use function preg_match;
use function rtrim;
use function str_pad;
use function strnatcasecmp;
use function usort;

/**
 * What a step lists, from the parts the engine offers it (SPEC-CONFIGURATOR, Finding a part):
 *
 * - one card per look (D-240), showing the pick where it is in the look, else the size the build takes, else the
 *   size the shopper's one size chip or the recommendation wants;
 * - on decks, the width question first, then the decks in the width asked (D-241);
 * - the search (D-248), then the chips (D-247), whose groups and counts follow the search;
 * - in stock first, the sold out in a fold at the end;
 * - in the order asked (D-243): by default the recommendation, then the shop's featured, then best sellers, then by
 *   name; or, where the shop sets its own order (1.5.0, D-661), the recommendation, then the menu order, then by name;
 *   or Creative Search's order for a query it ranked; or by the card's price, or newest;
 * - a page at a time (D-244).
 *
 * A part the shelf knows nothing of, as one whose product has gone since the index was read, is left off.
 */
final class Shelf {

	/**
	 * How many looks a page shows (D-244).
	 */
	public const int SHOWN = 30;

	/**
	 * The most looks a step lists, page by page: search and filters narrow past it (spec: 30 at a time). The build
	 * link's `_shown` stops at the same number (`BuildLink::MOST`), and the state route's `from` before it.
	 */
	public const int MOST = 500;

	/**
	 * The group the brand chips are in.
	 */
	public const string BRAND = 'brand';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param SizePicker $sizes Picks a look's size where the build decides it.
	 * @param string     $order The shop's Recommended order, one of `BuildTerms::ORDERS` (1.5.0, D-661); anything else
	 *                          is best-selling first.
	 */
	public function __construct( private SizePicker $sizes, private string $order ) {}

	/**
	 * A size's name as named() writes it and read() reads it, anchored, with no trailing newline: the state route's
	 * `width` pattern is this (S3-3).
	 *
	 * @since 1.7.0
	 */
	public const string NAMED = '^([0-9]{1,3}(?:\\.[0-9]{1,4})?)(in|mm)(?!\n)$';

	/**
	 * A size as the chips and the route name it: `8.25in`, `54mm`.
	 *
	 * @since 1.0.0
	 *
	 * @param Measure $size The size.
	 */
	public static function named( Measure $size ): string {
		return rtrim( rtrim( $size->decimal(), '0' ), '.' ) . $size->unit->value;
	}

	/**
	 * A size from its name, as named() writes it, or null when the text is not one (S3-3).
	 *
	 * @since 1.7.0
	 *
	 * @param string $named The name: `8.25in`, `54mm`.
	 */
	public static function read( string $named ): ?Measure {
		if ( 1 !== preg_match( '/' . self::NAMED . '/', $named, $parts ) ) {
			return null;
		}
		// Digits alone, so the length is whole ten-thousandths and never negative.
		[ $whole, $fraction ] = explode( '.', $parts[1] . '.' );
		return Measure::of( (int) $whole * 10000 + (int) str_pad( $fraction, 4, '0' ), Unit::from( $parts[2] ) );
	}

	/**
	 * The step's listing.
	 *
	 * @since 1.0.0
	 *
	 * @param Kit                 $kit         The kit.
	 * @param string              $slot        The step's slot.
	 * @param Picks               $build       The build so far.
	 * @param list<Option>        $offered     The parts the engine offers the step.
	 * @param Option|null         $picked      The step's pick, if it is offered.
	 * @param Option|null         $recommended The step's recommendation, if any.
	 * @param array<int, Shelved> $shelved     What the shelf knows of the parts, by ID.
	 * @param ShelfAsk            $ask         What the shopper asks.
	 */
	public function of( Kit $kit, string $slot, Picks $build, array $offered, ?Option $picked, ?Option $recommended, array $shelved, ShelfAsk $ask ): Listing {
		$spec  = SlotSize::spec( $slot );
		$looks = self::looks( $offered, $shelved );
		// The size is a chip only where the shopper picks it (D-247).
		$chip  = SizePicker::decides( $slot ) ? null : $spec;
		$index = ShelfIndex::of( $looks, $shelved, $chip );

		[ $found, $ranked ] = self::searched( $index, $ask );
		// A deck in another width is not on the step, so no chip counts it ("how many looks it leaves"). The search
		// still reads it, for "Rascals comes in 8.5″".
		$width   = SlotKey::DECK === $slot ? $ask->width : null;
		$counted = self::counted( $looks, $width );
		$always  = null === $chip ? array( self::BRAND ) : array( self::BRAND, $chip->value );
		// The brands with the most looks first, so those a desktop shows before "N more" are the step's biggest (#98).
		$groups = Chips::groups( array_values( array_filter( $found, static fn( Facets $look ): bool => isset( $counted[ $look->key ] ) ) ), $always, $ask->chosen, array( self::BRAND ), self::folded( $shelved ) );
		$left   = array_flip( array_map( static fn( Facets $look ): string => $look->key, Chips::filter( $found, $ask->chosen ) ) );
		$shown  = array_values( array_filter( $looks, static fn( Look $look ): bool => isset( $left[ $look->key ] ) ) );

		$wanted                = $this->wanted( $slot, $looks, $chip, $recommended, $ask );
		[ $inStock, $soldOut ] = $this->cards( new ShelfStep( $kit, $slot, $build, $spec, $width, $wanted ), $shown, $picked, Looks::names( $looks ) );
		$order                 = $this->order( $ask, $ranked, array_flip( array_keys( $index->facets ) ), $index->first, $recommended );
		usort( $inStock, $order );
		usort( $soldOut, $order );

		// No page goes past the cap, so a reload, which keeps at most that many, shows what was paged.
		$capped = array_slice( $inStock, 0, self::MOST );
		$next   = $ask->from + $ask->shown;
		$decks  = SlotKey::DECK === $slot && null !== $spec;
		return new Listing(
			array_slice( $capped, $ask->from, $ask->shown ),
			$soldOut,
			$groups,
			$decks ? self::widths( $looks, $spec ) : array(),
			count( $looks ),
			count( $inStock ),
			$next < count( $capped ) ? $next : null,
			// Nothing in stock in the width asked: the widths its matches are in stock in, for "Rascals comes in 8.5″".
			$decks && '' !== $ask->query && array() === $inStock ? self::elsewhere( $shown, $spec ) : array()
		);
	}

	/**
	 * The step's looks, from the parts the engine offers it that the shelf knows of.
	 *
	 * @param list<Option>        $offered The parts the engine offers the step.
	 * @param array<int, Shelved> $shelved What the shelf knows of the parts, by ID.
	 * @return list<Look>
	 */
	private static function looks( array $offered, array $shelved ): array {
		// By ID, so that a tie the order's keys leave falls the same whatever order the parts were found in (D-340).
		usort( $offered, static fn( Option $one, Option $other ): int => $one->part->id <=> $other->part->id );
		$variants = array();
		foreach ( $offered as $option ) {
			$known = $shelved[ $option->part->id ] ?? null;
			if ( null !== $known ) {
				$variants[] = new Variant( $option->part, $known->product, $known->photo, $known->layer, $known->choices );
			}
		}
		return Looks::of( $variants );
	}

	/**
	 * The looks the search finds, in the order they came, and each one's place in Creative Search's order where it
	 * ranked the query.
	 *
	 * @param ShelfIndex $index What the looks hold.
	 * @param ShelfAsk   $ask   What the shopper asks.
	 * @return array{0: list<Facets>, 1: array<string, int>|null}
	 */
	private static function searched( ShelfIndex $index, ShelfAsk $ask ): array {
		$keys   = array_keys( $index->facets );
		$ranked = null;
		if ( '' !== $ask->query ) {
			if ( null !== $ask->ranked ) {
				$keys   = Query::narrow( $ask->ranked, $index->own, $ask->query, $ask->corrected );
				$ranked = array_flip( $keys );
			} else {
				$keys = array_filter( $keys, static fn( string $key ): bool => Query::matches( $ask->query, $index->words[ $key ] ) );
			}
		}
		$found = array();
		foreach ( $keys as $key ) {
			$found[] = $index->facets[ $key ];
		}
		return array( $found, $ranked );
	}

	/**
	 * The looks the chips count: on decks those made in the width asked, elsewhere every one.
	 *
	 * @param list<Look>   $looks The looks.
	 * @param Measure|null $width The deck width asked, on decks.
	 * @return array<string, int>
	 */
	private static function counted( array $looks, ?Measure $width ): array {
		return array_flip( array_map( static fn( Look $look ): string => $look->key, array_filter( $looks, static fn( Look $look ): bool => null === $width || in_array( self::named( $width ), array_map( self::named( ... ), $look->sizes( SpecKey::DeckWidth ) ), true ) ) ) );
	}

	/**
	 * A card for each look the chips leave, in stock or sold out.
	 *
	 * @param ShelfStep                            $step   The step the cards are for.
	 * @param list<Look>                           $looks  The looks the chips leave.
	 * @param Option|null                          $picked The step's pick, if it is offered.
	 * @param array<string, array<string, string>> $names  Each look's name, against every look the step offers, so a
	 *                                                     look's name is the same whatever width is asked (D-273).
	 * @return array{0: list<ShelfLook>, 1: list<ShelfLook>}
	 */
	private function cards( ShelfStep $step, array $looks, ?Option $picked, array $names ): array {
		$inStock = array();
		$soldOut = array();
		foreach ( $looks as $look ) {
			$held = null !== $picked && in_array( $picked->part, $look->parts(), true ) ? $picked : null;
			// A deck picked in another width than the one asked shows its look in that width, for the builder to move the
			// pick to; a look not made in it keeps the pick, so its card shows what the build holds (#81).
			$option = null !== $held && ( null === $step->width || true === $held->part->specs->measure( SpecKey::DeckWidth )?->equals( $step->width ) )
				? $held
				: $this->sizes->pick( $step->kit, $step->slot, $look->parts(), $step->build, $step->wanted ) ?? $held;
			if ( null === $option ) {
				continue;
			}
			$card = new ShelfLook( $look, $option, null === $step->spec ? array() : $look->sizes( $step->spec ), $names[ $look->key ] );
			if ( $option->available() ) {
				$inStock[] = $card;
			} else {
				$soldOut[] = $card;
			}
		}
		return array( $inStock, $soldOut );
	}

	/**
	 * The widths the looks a search matched are in stock in, where none is in stock in the width asked.
	 *
	 * @param list<Look> $matched The looks the search and chips leave.
	 * @param SpecKey    $spec    The deck's width.
	 * @return list<Width>
	 */
	private static function elsewhere( array $matched, SpecKey $spec ): array {
		return array_values( array_filter( self::widths( $matched, $spec ), static fn( Width $width ): bool => $width->inStock > 0 ) );
	}

	/**
	 * The size the cards show where the build doesn't decide it: on decks the width asked; elsewhere the one size
	 * chip chosen, else the recommendation's size.
	 *
	 * @param string       $slot        The slot.
	 * @param list<Look>   $looks       The looks.
	 * @param SpecKey|null $spec      The slot's size spec.
	 * @param Option|null  $recommended The recommendation.
	 * @param ShelfAsk     $ask         What the shopper asks.
	 */
	private function wanted( string $slot, array $looks, ?SpecKey $spec, ?Option $recommended, ShelfAsk $ask ): ?Measure {
		if ( SlotKey::DECK === $slot ) {
			return $ask->width;
		}
		if ( null === $spec ) {
			return null;
		}
		$chosen = $ask->chosen[ $spec->value ] ?? array();
		if ( 1 === count( $chosen ) ) {
			foreach ( $looks as $look ) {
				foreach ( $look->sizes( $spec ) as $size ) {
					if ( self::named( $size ) === $chosen[0] ) {
						return $size;
					}
				}
			}
		}
		return $recommended?->part->specs->measure( $spec );
	}

	/**
	 * The chips' values' names, folded, by facet and value, from every part shelved (S1-15).
	 *
	 * @param array<int, Shelved> $shelved What the shelf knows of each part.
	 * @return array<string, array<string, string>>
	 */
	private static function folded( array $shelved ): array {
		$folded = array();
		foreach ( $shelved as $one ) {
			foreach ( $one->folded as $facet => $values ) {
				$folded[ $facet ] = ( $folded[ $facet ] ?? array() ) + $values;
			}
		}
		return $folded;
	}

	/**
	 * How the cards are ordered.
	 *
	 * @param ShelfAsk                $ask         What the shopper asks.
	 * @param array<string, int>|null $ranked      Each look's place in Creative Search's order, for a query it ranked.
	 * @param array<string, int>      $index       Each look's place as the looks came.
	 * @param array<string, Shelved>  $first       What the shelf knows of each look's first part.
	 * @param Option|null             $recommended The recommendation.
	 * @return \Closure(ShelfLook, ShelfLook): int
	 */
	private function order( ShelfAsk $ask, ?array $ranked, array $index, array $first, ?Option $recommended ): \Closure {
		// Names in natural order, once, so that every place below is a number.
		$names = array_keys( $first );
		usort( $names, static fn( string $a, string $b ): int => strnatcasecmp( $first[ $a ]->name, $first[ $b ]->name ) );
		$named = array_flip( $names );
		// The shop's own order puts its menu order in the place of the star and the sales count (D-661).
		$own  = BuildTerms::ORDERS[1] === $this->order;
		$rank = static function ( ShelfLook $card ) use ( $ask, $ranked, $index, $first, $named, $recommended, $own ): array {
			$key   = $card->look->key;
			$known = $first[ $key ];
			$place = $ranked[ $key ] ?? $index[ $key ];
			return match ( $ask->sort ) {
				'price-asc'  => array( $card->option->part->price, $place ),
				'price-desc' => array( -$card->option->part->price, $place ),
				'newest'     => array( -$known->created, $place ),
				default      => match ( true ) {
					null !== $ranked => array( $place ),
					$own             => array(
						null === $recommended || ! in_array( $recommended->part, $card->look->parts(), true ),
						$known->menuOrder,
						$named[ $key ],
						$place,
					),
					default          => array(
						null === $recommended || ! in_array( $recommended->part, $card->look->parts(), true ),
						! $known->featured,
						-$known->sales,
						$named[ $key ],
						$place,
					),
				},
			};
		};
		return static fn( ShelfLook $one, ShelfLook $other ): int => $rank( $one ) <=> $rank( $other );
	}


	/**
	 * The deck widths the kit's decks come in, smallest first, each with how many looks are in stock in it.
	 *
	 * @param list<Look> $looks The looks.
	 * @param SpecKey    $spec  The deck's width.
	 * @return list<Width>
	 */
	private static function widths( array $looks, SpecKey $spec ): array {
		$sizes = array();
		$count = array();
		foreach ( $looks as $look ) {
			foreach ( $look->sizes( $spec ) as $size ) {
				$sizes[ self::named( $size ) ]   = $size;
				$count[ self::named( $size ) ] ??= 0;
			}
			// The widths it is in stock in, each once.
			$stocked = array();
			foreach ( $look->variants as $variant ) {
				if ( $variant->part->inStock ) {
					$stocked[] = $variant;
				}
			}
			$inStock = new Look( $look->key, $look->product, $stocked );
			foreach ( $inStock->sizes( $spec ) as $size ) {
				++$count[ self::named( $size ) ];
			}
		}
		$widths = array();
		foreach ( $sizes as $name => $size ) {
			$widths[] = new Width( $size, $count[ $name ] );
		}
		usort( $widths, static fn( Width $a, Width $b ): int => $a->width->compare( $b->width ) );
		return $widths;
	}
}
