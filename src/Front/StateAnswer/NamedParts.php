<?php
/**
 * The parts and brands the answer names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Swap;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfLook;
use CreativeBranding\SkateboardBuilder\Service\ShelfView;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gathers the parts and the brands the answer names, so each is asked for in one call (S3-8).
 *
 * @since 1.7.0
 */
final class NamedParts {
	/**
	 * Every part the answer names, for one call to the cards: the options listed, the parts the total counts, the
	 * shelf's looks, each preset's first part, the parts that keep a ready build from the cart, the parts a change
	 * names and the parts the swaps offered put in.
	 *
	 * @since 1.7.0
	 *
	 * @param State                                $state  The build's state.
	 * @param list<Option>                         $listed The options listed, offered then hidden.
	 * @param ShelfView|null                       $view   The step's shelf.
	 * @param list<array{swap: Swap, change: int}> $swaps  The swaps offered.
	 * @return list<int>
	 */
	public static function parts( State $state, array $listed, ?ShelfView $view, array $swaps ): array {
		$ids = array_map( static fn( Option $option ): int => $option->part->id, $listed );
		foreach ( $state->quote->lines as $line ) {
			$ids[] = $line->part;
		}
		foreach ( self::looks( $view ) as $look ) {
			$ids[] = $look->option->part->id;
		}
		foreach ( $state->kit->presets as $preset ) {
			// Its first slot's part, for the tile's picture.
			$ids[] = PresetAnswers::first( $preset->picks );
		}
		foreach ( $state->presets as $preset ) {
			foreach ( $preset->problems() as $kept ) {
				$ids[] = $kept->part;
			}
		}
		foreach ( $state->changes->changes ?? array() as $change ) {
			$ids[] = $change->was->id;
			$ids[] = $change->closest?->part->id;
		}
		foreach ( $swaps as $priced ) {
			foreach ( $priced['swap']->to as $swapped ) {
				$ids[] = $swapped->part->id;
			}
		}
		return array_values( array_unique( array_filter( $ids, static fn( ?int $id ): bool => null !== $id ) ) );
	}

	/**
	 * The brands the answer names, for one call: those of the step's parts, for its filter, and of the parts the
	 * total counts.
	 *
	 * @since 1.7.0
	 *
	 * @param list<Option>        $offered Every part the step offers.
	 * @param array<string, Part> $counted The part each slot counts.
	 * @return list<string>
	 */
	public static function brands( array $offered, array $counted ): array {
		$slugs = array_map( static fn( Option $option ): string => $option->part->brand, $offered );
		foreach ( $counted as $part ) {
			$slugs[] = $part->brand;
		}
		return array_values( array_diff( array_unique( $slugs ), array( '' ) ) );
	}

	/**
	 * The shelf's looks, in stock then sold out.
	 *
	 * @since 1.7.0
	 *
	 * @param ShelfView|null $view The step's shelf.
	 * @return list<ShelfLook>
	 */
	public static function looks( ?ShelfView $view ): array {
		return null === $view ? array() : array_merge( $view->listing->looks, $view->listing->soldOut );
	}
}
