<?php
/**
 * The kit's ready builds, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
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
	 * @return list<array<string, mixed>>
	 */
	public function of( State $state, array $labels, array $cards, Amounts $amounts ): array {
		$presets = array();
		$begun   = self::begun( $state );
		$tiled   = $state->shownPresets();
		foreach ( $state->kit->presets as $at => $preset ) {
			$shown = in_array( $at, $tiled, true );
			$picks = array();
			foreach ( $preset->picks as $slot => $part ) {
				$picks[] = compact( 'slot', 'part' );
			}
			$built     = $state->presets[ $at ] ?? null;
			$kept      = null === $built ? array() : $built->problems();
			$first     = self::first( $preset->picks );
			$tile      = $this->tile( $state->id, $preset->picks, $preset->image, $begun || ! $shown );
			$presets[] = array(
				// From 1.1.0: its place among the kit's, which `cbuild[preset]` takes, and its own in the list.
				'at'          => $at,
				// From 1.1.0: whether the builder shows its tile (#104).
				'shown'       => $shown,
				'name'        => OwnerWords::preset( $preset->name, $at, $state->id ),
				'description' => OwnerWords::text( $preset->description, 'preset_description', $state->id, (string) $at ),
				'picks'       => $picks,
				// A tile not shown asks for no picture to be made: its first part's photo will do, whole, as a tile shows
				// every picture (D-461).
				'image'       => $tile['image'] ?? ( null === $first ? null : ( $cards[ $first ]['large'] ?? $cards[ $first ]['image'] ?? null ) ),
				// From 1.4.0: whether that picture is drawn from the parts' layers, the build's composed picture or its first
				// part's layer image where it has no photo (D-282), so another plugin can tell it from a photo (F41, #164).
				'drawn'       => null !== $tile ? $tile['drawn'] : ( null !== $first && false === ( $cards[ $first ]['photo'] ?? null ) ),
				'total'       => $amounts->of( $built->quote->total ?? 0 ),
				'ready'       => array() === $kept,
				// What keeps it from the cart, each part named for its tile (spec: Presets).
				'problems'    => array_map( static fn( BuildProblem $kept ): array => ProblemAnswer::of( $kept, $labels ) + array( 'name' => null === $kept->part ? '' : ( $cards[ $kept->part ]['name'] ?? '' ) ), $kept ),
			);
		}
		return $presets;
	}

	/**
	 * Whether the build is begun: past its first step, or with a part counted. The tiles show at the start alone, so
	 * only there are their pictures looked for (D-252).
	 *
	 * @param State $state The build's state.
	 */
	private static function begun( State $state ): bool {
		$begun = ( $state->kit->slots->keys()[0] ?? '' ) !== $state->step;
		foreach ( $state->steps as $step ) {
			$begun = $begun || null !== $step->counted();
		}
		return $begun;
	}

	/**
	 * A preset's tile photo: the rider photo it names, else the build's composed picture once made; null for the
	 * first part's photo meanwhile, and on a build begun, which shows no tiles (D-252).
	 *
	 * @param int                $kit   The kit product's ID.
	 * @param array<string, int> $picks The preset's picks.
	 * @param int|null           $image The rider photo it names, or null.
	 * @param bool               $begun Whether the build is begun.
	 * @return array{image: array{src: string, width: int, height: int, srcset: string, sizes: string}, drawn: bool}|null The picture, and whether it is drawn from the layers.
	 */
	private function tile( int $kit, array $picks, ?int $image, bool $begun ): ?array {
		if ( $begun ) {
			return null;
		}
		$photo = null === $image ? null : $this->cards->photo( $image );
		if ( null !== $photo ) {
			return array(
				'image' => $photo,
				'drawn' => false,
			);
		}
		$url                = null === $this->pictures ? null : ( $this->pictures )( $kit, $picks );
		[ $width, $height ] = ComposedPictures::CANVASES[ ComposedPictures::CART ];
		return null === $url ? null : array(
			'image' => array(
				'src'    => $url,
				'width'  => $width,
				'height' => $height,
				'srcset' => '',
				'sizes'  => '',
			),
			'drawn' => true,
		);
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
