<?php
/**
 * The ready builds the guided start recommends.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Guide\BudgetCover;
use CreativeBranding\SkateboardBuilder\Domain\Guide\ReadyBuilds;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Pricer;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\PartCards;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The guided start's use case (#134): the deck width a row of the width guide comes to among the decks the shop holds,
 * and the ready builds the shop can make at a width and wheel sizes (`ReadyBuilds`), each checked and priced as the
 * cart checks and prices a build, and kept within a budget. The builds come from the parts the state has already read,
 * so they cost no query of their own but the decks' cards. `Front\GuidedStart` reads the answers and the kit's guides,
 * and asks a plugin, around it.
 *
 * @since 1.3.0
 */
final readonly class GuidedBuilds {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 *
	 * @param Kits|null $kits  Nothing here reads it; null from this release's callers.
	 * @param PartCards $cards The parts' cards, for a build's picture.
	 * @param Money     $money Writes an amount as the shop does.
	 * @param ShopFit   $fit   The shop's one fit engine (S2-22, D-1630), required from 1.8.0 (D-1956).
	 */
	public function __construct(
		/**
		 * The kits, which this release no longer reads: the decimals come from `$money` (C-64, D-1131).
		 *
		 * @api The previous release's GuidedStart builds guided builds with the kits' place first, as null
		 *      (`src/Front/GuidedStart.php:106` at v1.8.0, as 1.9.0's does), and in the update's request its code may
		 *      still run on this class (D-208, D-1450, D-1343); 1.6.0's passed the kits there. It goes in the release
		 *      after the first whose GuidedStart passes it no longer.
		 */
		public ?Kits $kits,
		private PartCards $cards,
		private Money $money,
		private ShopFit $fit
	) {}

	/**
	 * Each slot's parts at a build's start, by slot key: at the start the state holds every slot's parts against no
	 * pick, and offered or hidden, each is one.
	 *
	 * @since 1.3.0
	 *
	 * @param State $state The build's state, at its start.
	 * @return array<string, list<Part>>
	 */
	public static function candidates( State $state ): array {
		$candidates = array();
		foreach ( $state->steps as $step ) {
			$candidates[ $step->slot->key ] = array_map( static fn( Option $option ): Part => $option->part, array( ...$step->options->offered, ...$step->options->hidden ) );
		}
		return $candidates;
	}

	/**
	 * The deck width a row of the width guide comes to among the decks the shop holds, or null where none is in it.
	 *
	 * @since 1.3.0
	 *
	 * @param State $state The build's state, at its start.
	 * @param Span  $row   The row's widths.
	 */
	public static function width( State $state, Span $row ): ?Measure {
		foreach ( $state->steps as $step ) {
			if ( SlotKey::DECK === $step->slot->key ) {
				return ReadyBuilds::width( $row, array( ...$step->options->offered, ...$step->options->hidden ) );
			}
		}
		return null;
	}

	/**
	 * The ready builds at a width and wheel sizes, within a budget where there is one, or the closest, and how many fit.
	 *
	 * @since 1.3.0
	 *
	 * @param State        $state  The build's state, at its start.
	 * @param Measure|null $width  The deck width, or null for any.
	 * @param Span|null    $wheels The wheel sizes, or null for any.
	 * @param int|null     $budget A whole amount of the shop's currency, or null for none.
	 * @return array{budget: int|null, over: bool, fit: int, builds: list<array{tier: Tier, picks: array<string, int>, total: string, amount: int, over: string, image: mixed, drawn: bool, deck: int}>}
	 * @throws InvalidMoney When a build cannot be priced in the shop's currency settings.
	 */
	public function of( State $state, ?Measure $width, ?Span $wheels, ?int $budget ): array {
		$kit        = $state->kit;
		$candidates = self::candidates( $state );
		$engine     = $this->fit->engine;
		$pricer     = new Pricer();
		$decimals   = ShopDecimals::of( $this->money );
		$made       = array();
		$totals     = array();
		foreach ( ( new ReadyBuilds( $engine ) )->choose( $kit, $candidates, $width, $wheels ) as $build ) {
			// Priced as the cart prices a build: each part with the quantity the engine gives it.
			$built    = $engine->build( $kit, $build->picks );
			$totals[] = $pricer->quote( $kit, $built, BuildAssembly::of( $kit, null, $built ), $state->discount, $decimals )->total;
			$picks    = array();
			foreach ( $kit->slots->keys() as $slot ) {
				$part = $build->picks->part( $slot );
				if ( null !== $part ) {
					$picks[ $slot ] = $part->id;
				}
			}
			$made[] = array( $build->tier, $picks );
		}
		// The budget is a whole amount; the totals are in the currency's smallest units (COH-A12, D-2336).
		[ 'budget' => $budget, 'kept' => $kept, 'over' => $over ] = BudgetCover::of( $totals, $budget, $decimals );
		$decks = array();
		foreach ( $kept as $at ) {
			$decks[] = $made[ $at ][1][ SlotKey::DECK ] ?? 0;
		}
		$cards  = array() === $decks ? array() : $this->cards->cards( array_values( array_unique( $decks ) ) );
		$builds = array();
		foreach ( $kept as $at ) {
			[ $tier, $picks ] = $made[ $at ];
			$deck             = $picks[ SlotKey::DECK ] ?? 0;
			$builds[]         = array(
				'tier'   => $tier,
				'picks'  => $picks,
				'total'  => $this->money->text( $totals[ $at ], $decimals ),
				'amount' => $totals[ $at ],
				'over'   => $over && null !== $budget ? $this->money->text( $totals[ $at ] - $budget, $decimals ) : '',
				// A tile shows its picture whole (D-461): a photo in the shop's single-product size, never cropped, not its
				// thumbnail, which WooCommerce crops square; a layer image as the card has it, never cropped either.
				'image'  => $cards[ $deck ]['large'] ?? $cards[ $deck ]['image'] ?? null,
				// The deck's card picture is its layer image where it has no photo (D-282): marked drawn, as the card's is.
				'drawn'  => null !== ( $cards[ $deck ]['image'] ?? null ) && false === ( $cards[ $deck ]['photo'] ?? true ),
				'deck'   => $deck,
			);
		}
		return array(
			'budget' => $budget,
			'over'   => $over,
			// How many builds fit and are in stock, before the budget: over it, the closest is shown alone (F40, #163).
			'fit'    => count( $made ),
			'builds' => $builds,
		);
	}
}
