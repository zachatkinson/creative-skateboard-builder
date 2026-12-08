<?php
/**
 * The kit's ready builds, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use Closure;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuildStart;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries each of the kit's ready builds: its name, its picks, its tile's picture, its total and what keeps it from
 * the cart (spec: Presets; S3-8).
 *
 * @since 1.7.0
 */
final class PresetAnswers {
	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartCards                                        $cards    What a card shows of a part, for a rider photo.
	 * @param (Closure(int, array<string, int>): ?string)|null $pictures A preset's composed picture's address, or none
	 *                                                                    from an earlier release's container (D-208).
	 */
	public function __construct( private PartCards $cards, private ?Closure $pictures ) {}

	/**
	 * Every preset, in the kit's order, so an entry's place is its `cbuild[preset]` as in 1.0 (the auditor's 1.1.0
	 * should-fix 2, D-336). Each says whether a shopper is offered it (#104): not where the kit's Show ready builds is
	 * off, nor where a problem keeps it from the cart, which the Catalogue check lists. The page leaves those out.
	 *
	 * @since 1.7.0
	 *
	 * @param State                                                                                                                                                                                                                                                                                                                                          $state   The build's state.
	 * @param array<string, string>                                                                                                                                                                                                                                                                                                                          $labels  The slots' labels.
	 * @param array<int, array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null}> $cards The cards.
	 * @param Amounts                                                                                                                                                                                                                                                                                                                                        $amounts Writes an amount as the shop does.
	 * @param BuildLink|null                                                                                                                                                                                                                                                                                                                                 $link    The address, whose start `BuildStart::is()` reads as the page does (from 1.9.0); none for one with nothing in it.
	 * @return list<array<string, mixed>>
	 */
	public function of( State $state, array $labels, array $cards, Amounts $amounts, ?BuildLink $link = null ): array {
		$presets = array();
		// The tiles show at the start alone, so only there are their pictures looked for (D-252), the start as the page
		// tells it (the 1.9.0 release audit's COH-B3-1, D-2333).
		$begun = ! BuildStart::is( $state, $link ?? new BuildLink() );
		$tiled = $state->shownPresets();
		$tiles = new PresetTile( $this->cards, $this->pictures );
		foreach ( $state->kit->presets as $at => $preset ) {
			$shown = in_array( $at, $tiled, true );
			$picks = array();
			foreach ( $preset->picks as $slot => $part ) {
				$picks[] = compact( 'slot', 'part' );
			}
			$built     = $state->presets[ $at ] ?? null;
			$kept      = null === $built ? array() : $built->problems();
			$tile      = $tiles->of( $state->id, $preset->picks, $preset->image, $begun || ! $shown, $cards );
			$presets[] = array(
				// From 1.1.0: its place among the kit's, which `cbuild[preset]` takes, and its own in the list.
				'at'          => $at,
				// From 1.1.0: whether the builder shows its tile (#104).
				'shown'       => $shown,
				'name'        => OwnerWords::preset( $preset->name, $at, $state->id ),
				'description' => OwnerWords::text( $preset->description, 'preset_description', $state->id, (string) $at ),
				'picks'       => $picks,
				'image'       => $tile['image'],
				// From 1.4.0: whether that picture is drawn from the parts' layers, the build's composed picture or its first
				// part's layer image where it has no photo (D-282), so another plugin can tell it from a photo (F41, #164).
				'drawn'       => $tile['drawn'],
				'total'       => $amounts->of( $built->quote->total ?? 0 ),
				'ready'       => array() === $kept,
				// What keeps it from the cart, each part named for its tile (spec: Presets).
				'problems'    => array_map( static fn( BuildProblem $kept ): array => ProblemAnswer::of( $kept, $labels ) + array( 'name' => null === $kept->part ? '' : ( $cards[ $kept->part ]['name'] ?? '' ) ), $kept ),
			);
		}
		return $presets;
	}

	/**
	 * The first part a preset picks, or null for a preset that picks none.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, int> $picks The preset's picks.
	 */
	public static function first( array $picks ): ?int {
		return array_values( $picks )[0] ?? null;
	}
}
