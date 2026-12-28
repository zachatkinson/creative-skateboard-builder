<?php
/**
 * A step's shelf, from the shop.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\JudgedSize;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SizePicker;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShelfSearch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Listing;
use CreativeBranding\SkateboardBuilder\Domain\Look\Query;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfAsk;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelved;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Port\PartLooks;
use CreativeBranding\SkateboardBuilder\Port\Ranking;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\TextFolding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the shopper's step with the domain's shelf (`Domain\Look\Shelf`, D-264), from what the shop holds of each
 * part offered (D-263):
 *
 * - its product, photo and layer image, and its global attributes, but the one the shop mapped to the slot's size:
 *   that is the size, never a choice or a chip of its own;
 * - its words for the search: its brand's name, its product's name and its size; and its look's own, its values'
 *   names; each folded;
 * - for a query, Creative Search's ranking where it answers and the kit's Search setting allows it (D-248);
 * - the shop's Recommended order, best-selling first or its own menu order (1.5.0, D-661).
 *
 * @since 1.0.0
 */
final class StepShelf {

	/**
	 * Picks a look's size where the build decides it.
	 *
	 * @var SizePicker
	 */
	private SizePicker $sizes;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param PartLooks    $looks    What makes each part's look.
	 * @param PartCards    $cards    The brands' names.
	 * @param Ranking      $ranking  A search engine's ranking.
	 * @param TextFolding  $folding  How search folds text.
	 * @param ShopSettings $settings The attribute mapping.
	 * @param ShopFit      $fit      The shop's one fit engine (S2-22, D-1630), required from 1.8.0 (D-1956).
	 */
	public function __construct( private PartLooks $looks, private PartCards $cards, private Ranking $ranking, private TextFolding $folding, private ShopSettings $settings, private ShopFit $fit ) {
		$this->sizes = new SizePicker( $this->fit->engine );
	}

	/**
	 * The listing of the state's step and the names its values need, or null on the review, which lists no parts.
	 *
	 * @since 1.0.0
	 *
	 * @param State      $state The build's state.
	 * @param ShelfQuery $query What the request asks.
	 */
	public function of( State $state, ShelfQuery $query ): ?ShelfView {
		[ $current, $build ] = self::current( $state );
		if ( null === $current ) {
			return null;
		}
		$slot    = $current->slot->key;
		$offered = $current->options->offered;
		$ids     = array_map( static fn( $option ): int => $option->part->id, $offered );
		$brands  = array();
		foreach ( $offered as $option ) {
			if ( '' !== $option->part->brand ) {
				$brands[] = $option->part->brand;
			}
		}
		$brands                               = array() === $brands ? array() : $this->cards->brands( array_values( array_unique( $brands ) ) );
		[ $shelved, $names, $labels, $sizes ] = $this->shelve( $slot, $offered, $this->looks->looks( $ids ), $brands );
		$text                                 = mb_substr( trim( $query->query ), 0, ShelfQuery::QUERY );
		$ask                                  = $this->ask( $state, $query, $current, $text, $ids );
		$width                                = null === $ask->width ? '' : SizeName::of( $ask->width );
		// In the shop's Recommended order (D-661), read on each listing, so a change shows on the next.
		$listing = ( new Shelf( $this->sizes, $this->settings->terms()->recommendedOrder, new JudgedSize( $this->fit->engine ) ) )->of( $state->kit, $slot, $build, $offered, $current->picked, $current->leads, $shelved, $ask );
		$named   = array();
		foreach ( $listing->groups as $group ) {
			if ( isset( $labels[ $group->name ] ) && Shelf::BRAND !== $group->name ) {
				$named[] = $group->name;
			}
		}
		return new ShelfView( $listing, $labels, $sizes, $text, ( ShelfSort::tryFrom( $query->sort ) ?? ShelfSort::Recommended )->value, $width, $this->looks->attributes( $named ), $names, $this->hidden( $ask, $listing, $current, $brands ) );
	}

	/**
	 * The step shown, or null where the state is on none, and the build its picks count.
	 *
	 * @param State $state The build's state.
	 * @return array{StateStep|null, Picks}
	 */
	private static function current( State $state ): array {
		$current = null;
		$build   = Picks::none();
		foreach ( $state->steps as $step ) {
			if ( $step->slot->key === $state->step ) {
				$current = $step;
			}
			$counts = $step->counted();
			if ( null !== $counts ) {
				$build = $build->with( $step->slot->key, $counts->part );
			}
		}
		return array( $current, $build );
	}

	/**
	 * A part's attributes as the shelf reads them: the value of each it has one of, the folded words its values
	 * search by, each value's folded word and each value's label.
	 *
	 * @param LookFact                    $fact       What is known of the part's look.
	 * @param array<string, list<string>> $attributes Its attributes, the slot's size left out.
	 * @return array{array<string, string>, list<string>, array<string, array<string, string>>, array<string, array<string, string>>}
	 */
	private function folded( LookFact $fact, array $attributes ): array {
		$choices = array();
		$own     = array();
		$folded  = array();
		$labels  = array();
		foreach ( $attributes as $taxonomy => $values ) {
			if ( 1 === count( $values ) ) {
				$choices[ $taxonomy ] = $values[0];
			}
			foreach ( $values as $value ) {
				$label                         = $fact->labels[ $taxonomy ][ $value ] ?? $value;
				$labels[ $taxonomy ][ $value ] = $label;
				$fold                          = $this->folding->fold( $label );
				$own[]                         = $fold;
				$folded[ $taxonomy ][ $value ] = $fold;
			}
		}
		return array( $choices, $own, $folded, $labels );
	}

	/**
	 * Each part the step offers as the shelf holds it, with the products' names, the values' labels and the sizes.
	 *
	 * @param string                $slot    The step's slot.
	 * @param list<Option>          $offered The parts the step offers.
	 * @param array<int, LookFact>  $facts   What is known of each part's look, by ID.
	 * @param array<string, string> $brands  The brands' names, by slug.
	 * @return array{array<int, Shelved>, array<int, string>, array<string, array<string, string>>, array<string, Measure>}
	 */
	private function shelve( string $slot, array $offered, array $facts, array $brands ): array {
		// The attribute the shop mapped to the slot's size is the size, not a choice.
		$spec  = SlotSize::spec( $slot );
		$sized = array();
		foreach ( $this->settings->attributeMapping() as $map ) {
			if ( $map->spec === $spec ) {
				$sized[] = $map->attribute;
			}
		}
		$shelved = array();
		$names   = array();
		$labels  = array( Shelf::BRAND => $brands );
		$sizes   = array();
		foreach ( $offered as $option ) {
			$fact = $facts[ $option->part->id ] ?? null;
			if ( null === $fact ) {
				continue;
			}
			$attributes                         = array_diff_key( $fact->attributes, array_flip( $sized ) );
			[ $choices, $own, $folded, $named ] = $this->folded( $fact, $attributes );
			$labels                             = array_replace_recursive( $labels, $named );
			$brand                              = $option->part->brand;
			$size                               = null === $spec ? null : $option->part->specs->measure( $spec );
			$words                              = $this->words( $option->part, $fact, $brands, $size );
			$folded[ Shelf::BRAND ][ $brand ]   = $words[0];
			if ( null !== $size ) {
				$sizes[ SizeName::of( $size ) ] = $size;
			}
			$names[ $fact->product ]      = $fact->name;
			$shelved[ $option->part->id ] = new Shelved( $fact->product, $fact->photo, $fact->layer, $choices, $attributes, $words, $own, $fact->featured, $fact->sales, $fact->created, $words[1], $fact->menuOrder, $folded );
		}
		return array( $shelved, $names, $labels, $sizes );
	}

	/**
	 * What the shelf is asked: the width, the chips, the search, ranked by a search engine where the kit allows it,
	 * the sort and the page.
	 *
	 * @param State      $state   The build's state.
	 * @param ShelfQuery $query   What the route asks.
	 * @param StateStep  $current The step.
	 * @param string     $text    The search, trimmed and cut to its length.
	 * @param list<int>  $ids     The parts the step offers.
	 */
	private function ask( State $state, ShelfQuery $query, StateStep $current, string $text, array $ids ): ShelfAsk {
		$ranked    = null;
		$corrected = null;
		// A kit whose Search is its own never asks a search engine (D-255); one that allows it asks where one answers.
		if ( '' !== $text && $query->ranked && ShelfSearch::CreativeSearch->value === $state->kit->layout->search ) {
			$ranking = $this->ranking->ranked( $text, $ids );
			if ( null !== $ranking ) {
				$ranked    = $ranking['ids'];
				$corrected = null === $ranking['corrected'] ? null : $this->folding->fold( $ranking['corrected'] );
			}
		}
		// A deck the build holds brings its width, as a preset, a link or a saved build does, and skips the question.
		$held = SlotKey::DECK === $current->slot->key ? $current->picked?->part->specs->measure( SpecKey::DeckWidth ) : null;
		return new ShelfAsk(
			SizeName::read( $query->width ) ?? $held,
			$query->chips,
			$this->folding->fold( $text ),
			$ranked,
			$corrected,
			$query->sort,
			max( 0, $query->from ),
			max( 1, $query->shown ),
			AllWidths::VALUE === $query->width
		);
	}

	/**
	 * A search that finds nothing to list, here or in another width: how many of the parts that don't fit match it,
	 * for "2 trucks match, but they don't fit" (spec: Search, when nothing is found).
	 *
	 * @param ShelfAsk              $ask     What the shelf was asked.
	 * @param Listing               $listing What it lists.
	 * @param StateStep             $current The step.
	 * @param array<string, string> $brands  The brands' names, by slug.
	 */
	private function hidden( ShelfAsk $ask, Listing $listing, StateStep $current, array $brands ): int {
		$hidden = 0;
		if ( '' !== $ask->query && array() === $listing->looks && array() === $listing->soldOut && array() === $listing->elsewhere ) {
			$parts = array_map( static fn( $option ) => $option->part, $current->options->hidden );
			$known = $this->looks->looks( array_map( static fn( $part ): int => $part->id, $parts ) );
			$spec  = SlotSize::spec( $current->slot->key );
			foreach ( $parts as $part ) {
				$fact = $known[ $part->id ] ?? null;
				// Matched by the words the shelf matches a part by, its size's name among them (W2-12, D-3929).
				if ( null !== $fact && Query::matches( $ask->query, $this->words( $part, $fact, $brands, null === $spec ? null : $part->specs->measure( $spec ) ) ) ) {
					++$hidden;
				}
			}
		}
		return $hidden;
	}

	/**
	 * The words a search matches a part by: its brand's name and its own, folded, and its size's name where the step
	 * has a size. The shelf and the count of the parts that don't fit ask it, so one search means one thing to both
	 * (W2-12, D-3929).
	 *
	 * @param Part                  $part   The part.
	 * @param LookFact              $fact   What is known of its look.
	 * @param array<string, string> $brands The brands' names, by slug.
	 * @param Measure|null          $size   Its size on the step, or null where the step has none or the part lacks it.
	 * @return list<string> The brand's, the name's, then the size's.
	 */
	private function words( Part $part, LookFact $fact, array $brands, ?Measure $size ): array {
		$words = array( $this->folding->fold( $brands[ $part->brand ] ?? $part->brand ), $this->folding->fold( $fact->name ) );
		if ( null !== $size ) {
			$words[] = SizeName::of( $size );
		}
		return $words;
	}
}
