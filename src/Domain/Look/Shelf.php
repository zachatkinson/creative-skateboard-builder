<?php
/**
 * A step's shelf.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Fit\JudgedSize;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SizePicker;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use function array_filter;
use function array_flip;
use function array_keys;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function in_array;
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
	 * The most looks a step lists, page by page, and the most its sold-out fold holds: search and filters narrow past
	 * it (spec: 30 at a time). The build link's `_shown` stops at the same number (`BuildLink::MOST`), and the state
	 * route's `from` before it.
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
	 * @param SizePicker      $sizes Picks a look's size where the build decides it.
	 * @param string          $order The shop's Recommended order, one of `RecommendedOrder`'s values (1.5.0, D-661); anything else
	 *                               is best-selling first.
	 * @param JudgedSize|null $judging From 1.14.0, ranks each card's size from the step's own judgement, the target asked
	 *                                 once a step (ROT-D-2, D-4128). None, as the previous release builds a shelf: each card
	 *                                 is picked by `SizePicker`, which judges its parts again.
	 */
	public function __construct( private SizePicker $sizes, private string $order, private ?JudgedSize $judging = null ) {}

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

		$wanted = $this->wanted( $slot, $looks, $chip, $recommended, $ask );
		// The step's own judgement of each part, and the size the build asks, once a step: a card judges no part again
		// (the 1.14.0 rotation's ROT-D-2, D-4128).
		$judged = array();
		foreach ( $offered as $option ) {
			$judged[ $option->part->id ] = $option;
		}
		// All widths is the deck's alone: the build link carries `width=all` to every step (RR-D-1, D-4213).
		$step                  = new ShelfStep( $kit, $slot, $build, $spec, $width, $wanted, SlotKey::DECK === $slot && null === $width && $ask->every );
		$target                = $this->judging?->target( $kit, $slot, $build, $wanted );
		[ $inStock, $soldOut ] = $this->cards( $step, $shown, $picked, Looks::names( $looks ), $judged, $target );
		$rank                  = $this->rank( $ask, $ranked, array_flip( array_keys( $index->facets ) ), $index->first, $recommended );
		$inStock               = RankedOnce::sorted( $inStock, $rank );
		$soldOut               = RankedOnce::sorted( $soldOut, $rank );

		// No page goes past the cap, so a reload, which keeps at most that many, shows what was paged.
		$capped = array_slice( $inStock, 0, self::MOST );
		$next   = $ask->from + $ask->shown;
		$decks  = SlotKey::DECK === $slot && null !== $spec;
		// A width's looks are counted in stock as the cards are, by R7's `Option::available()` (D-3876).
		$available = array();
		foreach ( $offered as $option ) {
			$available[ $option->part->id ] = $option->available();
		}
		return new Listing(
			array_slice( $capped, $ask->from, $ask->shown ),
			// The fold stops at the same cap, so it draws no more cards than the step (the 1.9.0 audit's ALL-A4-2).
			array_slice( $soldOut, 0, self::MOST ),
			$groups,
			$decks ? self::widths( $looks, $spec, $available ) : array(),
			count( $looks ),
			count( $inStock ),
			$next < count( $capped ) ? $next : null,
			// Nothing in stock in the width asked: the widths its matches are in stock in, for "Rascals comes in 8.5″".
			$decks && '' !== $ask->query && array() === $inStock ? self::elsewhere( $shown, $spec, $available ) : array()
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
		return array_flip( array_map( static fn( Look $look ): string => $look->key, array_filter( $looks, static fn( Look $look ): bool => null === $width || in_array( SizeName::of( $width ), array_map( SizeName::of( ... ), $look->sizes( SpecKey::DeckWidth ) ), true ) ) ) );
	}

	/**
	 * A card for each look the chips leave, in stock or sold out.
	 *
	 * @param ShelfStep                            $step   The step the cards are for.
	 * @param list<Look>                           $looks  The looks the chips leave.
	 * @param Option|null                          $picked The step's pick, if it is offered.
	 * @param array<string, array<string, string>> $names  Each look's name, against every look the step offers, so a
	 *                                                     look's name is the same whatever width is asked (D-273).
	 * @param array<int, Option>                   $judged The step's options, by part ID, as the engine judged them.
	 * @param Measure|null                         $target The size the build asks of the step's parts.
	 * @return array{0: list<ShelfLook>, 1: list<ShelfLook>}
	 */
	private function cards( ShelfStep $step, array $looks, ?Option $picked, array $names, array $judged, ?Measure $target ): array {
		$inStock = array();
		$soldOut = array();
		foreach ( $looks as $look ) {
			$held = null !== $picked && in_array( $picked->part, $look->parts(), true ) ? $picked : null;
			// A deck picked in another width than the one asked shows its look in that width, for the builder to move the
			// pick to; a look not made in it keeps the pick, so its card shows what the build holds (#81).
			$option = null !== $held && ( null === $step->width || true === $held->part->specs->measure( SpecKey::DeckWidth )?->equals( $step->width ) )
				? $held
				: $this->option( $step, $look, $judged, $target ) ?? $held;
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
	 * The option a look's card shows: the size the step wants; on All widths, its narrowest width in stock, else its
	 * narrowest (#381, D-3800).
	 *
	 * @param ShelfStep          $step   The step the cards are for.
	 * @param Look               $look   The look.
	 * @param array<int, Option> $judged The step's options, by part ID.
	 * @param Measure|null       $target The size the build asks of the step's parts, off All widths.
	 */
	private function option( ShelfStep $step, Look $look, array $judged, ?Measure $target ): ?Option {
		$options = array();
		foreach ( $look->parts() as $part ) {
			if ( isset( $judged[ $part->id ] ) ) {
				$options[] = $judged[ $part->id ];
			}
		}
		$judging = $this->judging;
		$choose  = null === $judging
			? fn( ?Measure $size ): ?Option => $this->sizes->pick( $step->kit, $step->slot, $look->parts(), $step->build, $size )
			: static fn( ?Measure $size, ?Measure $aim ): ?Option => $judging->among( $step->slot, $options, $size, $aim );
		if ( ! $step->every || null === $step->spec ) {
			return $choose( $step->wanted, $target );
		}
		$first = null;
		foreach ( $look->sizes( $step->spec ) as $size ) {
			// All widths is the deck's, whose size is the one asked.
			$option = $choose( $size, $size );
			if ( null !== $option && $option->available() ) {
				return $option;
			}
			$first ??= $option;
		}
		return $first;
	}

	/**
	 * The widths the looks a search matched are in stock in, where none is in stock in the width asked.
	 *
	 * @param list<Look>       $matched   The looks the search and chips leave.
	 * @param SpecKey          $spec      The deck's width.
	 * @param array<int, bool> $available Whether a build can take each part now, by ID.
	 * @return list<Width>
	 */
	private static function elsewhere( array $matched, SpecKey $spec, array $available ): array {
		return array_values( array_filter( self::widths( $matched, $spec, $available ), static fn( Width $width ): bool => $width->inStock > 0 ) );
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
					if ( SizeName::of( $size ) === $chosen[0] ) {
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
	 * How a card ranks: the cards are sorted by their ranks, each worked out once (ROT-D-3).
	 *
	 * @param ShelfAsk                $ask         What the shopper asks.
	 * @param array<string, int>|null $ranked      Each look's place in Creative Search's order, for a query it ranked.
	 * @param array<string, int>      $index       Each look's place as the looks came.
	 * @param array<string, Shelved>  $first       What the shelf knows of each look's first part.
	 * @param Option|null             $recommended The recommendation.
	 * @return \Closure(ShelfLook): array<mixed>
	 */
	private function rank( ShelfAsk $ask, ?array $ranked, array $index, array $first, ?Option $recommended ): \Closure {
		// Names in natural order, once, so that every place below is a number.
		$names = array_keys( $first );
		usort( $names, static fn( string $a, string $b ): int => strnatcasecmp( $first[ $a ]->name, $first[ $b ]->name ) );
		$named = array_flip( $names );
		// The shop's own order puts its menu order in the place of the star and the sales count (D-661).
		$own = RecommendedOrder::MenuOrder->value === $this->order;
		// The recommendation's look first, in either Recommended order.
		$after = static fn( ShelfLook $card ): bool => null === $recommended || ! in_array( $recommended->part, $card->look->parts(), true );
		$rank  = static function ( ShelfLook $card ) use ( $ask, $ranked, $index, $first, $named, $after, $own ): array {
			$key   = $card->look->key;
			$known = $first[ $key ];
			$place = $ranked[ $key ] ?? $index[ $key ];
			return match ( $ask->sort ) {
				ShelfSort::PriceUp->value   => array( $card->option->part->price, $place ),
				ShelfSort::PriceDown->value => array( -$card->option->part->price, $place ),
				ShelfSort::Newest->value    => array( -$known->created, $place ),
				default                     => match ( true ) {
					null !== $ranked => array( $place ),
					$own             => array(
						$after( $card ),
						$known->menuOrder,
						$named[ $key ],
						$place,
					),
					default          => array(
						$after( $card ),
						! $known->featured,
						-$known->sales,
						$named[ $key ],
						$place,
					),
				},
			};
		};
		return $rank;
	}

	/**
	 * The deck widths the kit's decks come in, smallest first, each with how many looks are in stock in it: a look with a
	 * part in it that a build can take now, as the cards count it (D-3876).
	 *
	 * @param list<Look>       $looks     The looks, each part one the step offers.
	 * @param SpecKey          $spec      The deck's width.
	 * @param array<int, bool> $available Whether a build can take each part now, by ID.
	 * @return list<Width>
	 */
	private static function widths( array $looks, SpecKey $spec, array $available ): array {
		$sizes = array();
		$count = array();
		foreach ( $looks as $look ) {
			foreach ( $look->sizes( $spec ) as $size ) {
				$sizes[ SizeName::of( $size ) ]   = $size;
				$count[ SizeName::of( $size ) ] ??= 0;
			}
			// The widths it is in stock in, each once.
			$stocked = array();
			foreach ( $look->variants as $variant ) {
				if ( $available[ $variant->part->id ] ) {
					$stocked[] = $variant;
				}
			}
			$inStock = new Look( $look->key, $look->product, $stocked );
			foreach ( $inStock->sizes( $spec ) as $size ) {
				++$count[ SizeName::of( $size ) ];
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
